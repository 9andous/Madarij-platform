<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->string('reference', 20)->nullable()->unique();

            // Personal data: the national ID is encrypted; a keyed hash finds duplicates.
            $table->text('national_id')->nullable();
            $table->char('national_id_hash', 64)->nullable();
            $table->string('full_name', 150)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('mobile', 10)->nullable();
            $table->string('mobile_alt', 10)->nullable();

            $table->string('qualification', 20)->nullable();
            $table->boolean('wrote_research')->nullable();
            $table->string('grade', 20)->nullable();
            $table->string('specialization', 20)->nullable();
            $table->boolean('prior_courses')->nullable();
            $table->string('employment', 20)->nullable();
            $table->boolean('presidency_employee')->nullable();
            $table->string('field', 30)->nullable();
            $table->text('topic_idea')->nullable();
            $table->text('presidency_need')->nullable();

            $table->boolean('pledge_attendance')->default(false);
            $table->boolean('pledge_commitment')->default(false);
            $table->boolean('pledge_conduct')->default(false);
            $table->boolean('pledge_data')->default(false);

            $table->string('qualification_file')->nullable();
            $table->string('cv_file')->nullable();

            $table->boolean('meets_requirements')->nullable();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['cohort_id', 'user_id']);
            $table->unique(['cohort_id', 'national_id_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
