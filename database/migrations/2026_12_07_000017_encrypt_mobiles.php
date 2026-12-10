<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data classification: mobile numbers are stored encrypted (review of 7 Dec 2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->text('mobile')->nullable()->change();
            $table->text('mobile_alt')->nullable()->change();
        });

        DB::table('applications')->select(['id', 'mobile', 'mobile_alt'])->orderBy('id')->each(function ($row) {
            DB::table('applications')->where('id', $row->id)->update([
                'mobile' => $row->mobile === null ? null : Crypt::encryptString($row->mobile),
                'mobile_alt' => $row->mobile_alt === null ? null : Crypt::encryptString($row->mobile_alt),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('applications')->select(['id', 'mobile', 'mobile_alt'])->orderBy('id')->each(function ($row) {
            DB::table('applications')->where('id', $row->id)->update([
                'mobile' => $row->mobile === null ? null : Crypt::decryptString($row->mobile),
                'mobile_alt' => $row->mobile_alt === null ? null : Crypt::decryptString($row->mobile_alt),
            ]);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('mobile', 10)->nullable()->change();
            $table->string('mobile_alt', 10)->nullable()->change();
        });
    }
};
