<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            // Position in the approved ranking among eligible applicants only;
            // replacements after a withdrawal follow it (review of 7 Dec 2026).
            $table->unsignedInteger('screening_rank')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn('screening_rank'));
    }
};
