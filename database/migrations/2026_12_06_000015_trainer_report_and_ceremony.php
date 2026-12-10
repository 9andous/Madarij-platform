<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('trainer_email')->nullable();
            $table->timestamp('report_sent_at')->nullable();
        });
        Schema::table('cohorts', function (Blueprint $table) {
            $table->timestamp('ceremony_at')->nullable();
        });
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('post_measure_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['trainer_email', 'report_sent_at']));
        Schema::table('cohorts', fn (Blueprint $table) => $table->dropColumn('ceremony_at'));
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn('post_measure_reminded_at'));
    }
};
