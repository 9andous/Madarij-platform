<?php

namespace App\Support\Research;

use App\Models\ResearchVersion;
use App\Support\Audit;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Research files are downloaded under the research code, never the name.
 */
final class Files
{
    public static function download(ResearchVersion $version): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($version->file_path), 404);
        Audit::record('research.file_downloaded', $version);

        $research = $version->research;

        return Storage::disk('local')->download($version->file_path, $research->code.'-v'.$version->number.'.'.pathinfo($version->file_path, PATHINFO_EXTENSION));
    }
}
