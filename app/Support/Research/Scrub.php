<?php

namespace App\Support\Research;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Throwable;
use ZipArchive;

/**
 * Blind review (data classification, threat T-10): the author's name must not
 * travel inside the file. PDFs are rebuilt by qpdf from their pages alone, so
 * the document information and XMP metadata are left behind, then checked
 * again in uncompressed form;
 * Word files have every author, editor and tracked-change name emptied.
 * A file that cannot be cleaned or checked is refused, never passed on.
 */
final class Scrub
{
    /**
     * The real type from the content, never the name the visitor sent.
     */
    public static function type(UploadedFile $file): string
    {
        return strtolower((string) $file->guessExtension());
    }

    /**
     * Cleans the uploaded file in place.
     *
     * @return string|null an error message, or null when the file is clean
     */
    public static function clean(UploadedFile $file): ?string
    {
        return match (self::type($file)) {
            'pdf' => self::pdf($file->getRealPath()),
            'docx' => self::docx($file->getRealPath()),
            default => 'يُقبل ملف PDF أو وورد (docx) فقط.',
        };
    }

    /**
     * Baseline 4.6: PDFs that run scripts, launch programs or carry files are
     * refused. Checked on the uncompressed file, so object streams and encoded
     * names do not hide anything. A file that cannot be read is refused.
     */
    public static function hasActiveContent(string $path): bool
    {
        $plain = self::normalized($path);

        return $plain === null || preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|EmbeddedFiles)\b#', $plain) !== 0;
    }

    private static function pdf(string $path): ?string
    {
        if (self::hasActiveContent($path)) {
            return 'الملف يحوي محتوى نشطاً أو مرفقات، أو تعذّرت قراءته. احفظيه PDF من جديد ثم ارفعيه.';
        }
        if (! config('madarij.research.scrub_pdf')) {
            return null;
        }

        $out = $path.'.clean.pdf';
        // A new file built from the pages alone: no document information, no
        // catalog metadata (works with qpdf 11 and later).
        if (! self::runQpdf($path, $out, fn (string $in) => ['--empty', '--pages', $in, '--', $out])) {
            @unlink($out);

            return 'تعذّر تجهيز الملف للتحكيم. احفظيه PDF من جديد ثم ارفعيه.';
        }

        $plain = self::normalized($out);
        if ($plain === null || preg_match('#/Author\b|/Metadata\b#', $plain) !== 0) {
            @unlink($out);

            return 'تعذّر حذف بيانات الكاتبة من الملف. احفظيه PDF من جديد ثم ارفعيه.';
        }
        // Comments and highlights carry their author in /T (Preview, Acrobat).
        if (preg_match('#/T\s*(\(|<[0-9A-Fa-f\s]*>|\d+\s+\d+\s+R)#', $plain) === 1) {
            @unlink($out);

            return 'في الملف تعليقات أو تظليل يحمل اسم كاتبته. احذفي التعليقات ثم احفظيه PDF من جديد وارفعيه.';
        }

        rename($out, $path);

        return null;
    }

    /**
     * The file with object streams opened and names normalised (so #-encoded
     * names show plainly), but stream data left compressed: a small file that
     * inflates to gigabytes cannot fill the disk or memory.
     */
    private static function normalized(string $path): ?string
    {
        if (! config('madarij.research.scrub_pdf')) {
            $bytes = @file_get_contents($path);

            return $bytes === false ? null : $bytes;
        }

        $tmp = $path.'.qdf';
        try {
            if (! self::runQpdf($path, $tmp, fn (string $in) => ['--qdf', '--normalize-content=n', '--object-streams=disable', '--stream-data=preserve', '--', $in, $tmp])) {
                return null;
            }
            $size = (int) filesize($tmp);
            if ($size > 4 * (int) filesize($path) + 10 * 1024 * 1024) {
                return null;
            }
            $plain = file_get_contents($tmp);

            return $plain === false ? null : $plain;
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Runs qpdf on a copy named *.pdf: Ubuntu's AppArmor profile for qpdf only
     * opens .pdf, .qdf and .json files, and PHP uploads have no extension.
     * The output path must end in one of those too.
     *
     * @param  Closure(string): list<string>  $args  qpdf arguments, given the input path
     */
    private static function runQpdf(string $path, string $out, Closure $args): bool
    {
        $in = $path.'.in.pdf';
        try {
            if (! copy($path, $in)) {
                return false;
            }
            $run = Process::timeout(60)->run([self::qpdf(), ...$args($in)]);

            return in_array($run->exitCode(), [0, 3], true) && is_file($out); // 3: warnings, usable file
        } catch (Throwable) {
            return false;
        } finally {
            @unlink($in);
        }
    }

    private static function qpdf(): string
    {
        return (string) config('madarij.research.qpdf', 'qpdf');
    }

    private static function docx(string $path): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return 'تعذّر تجهيز ملف وورد للتحكيم. ارفعي البحث بصيغة PDF.';
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return 'تعذّرت قراءة ملف وورد. ارفعي البحث بصيغة PDF.';
        }

        $rules = [
            '#<(dc:creator|cp:lastModifiedBy|cp:contentStatus)([^>]*)>.*?</\1>#s' => '<$1$2></$1>',
            '#<(Company|Manager)>.*?</\1>#s' => '<$1></$1>',
            '#\b(w:author|w15:author|w:initials|w15:userId|w15:providerId|w16du:dateUtc)="[^"]*"#' => '$1=""',
            // SharePoint people fields kept in customXml/ items.
            '#<((?:[\w-]+:)?(?:DisplayName|AccountId|AccountType|UserInfo|LookupId|Email))(\s[^>]*)?>.*?</\1>#s' => '<$1></$1>',
        ];

        $failed = false;
        $embedded = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if ($name === 'docProps/custom.xml') {
                $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/custom-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"/>');

                continue;
            }
            if (str_starts_with($name, 'word/embeddings/')) {
                $embedded = true;
            }
            if (! str_ends_with($name, '.xml') || ! (str_starts_with($name, 'word/') || str_starts_with($name, 'docProps/') || str_starts_with($name, 'customXml/'))) {
                continue;
            }
            $xml = $zip->getFromIndex($i);
            if ($xml === false) {
                $failed = true;
                break;
            }
            $clean = preg_replace(array_keys($rules), array_values($rules), $xml);
            if ($clean === null) {
                $failed = true;
                break;
            }
            if ($clean !== $xml) {
                $zip->addFromString($name, $clean);
            }
        }

        if (! $zip->close() || $failed) {
            return 'تعذّر تجهيز ملف وورد للتحكيم. ارفعي البحث بصيغة PDF.';
        }
        if ($embedded) {
            return 'في الملف مستندات مضمّنة قد تحمل اسم كاتبته. احذفيها أو ارفعي البحث بصيغة PDF.';
        }

        return null;
    }
}
