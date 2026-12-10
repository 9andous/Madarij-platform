<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cohorts', function (Blueprint $table) {
            $table->timestamp('research_due_at')->nullable();
        });

        Schema::create('researches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 12)->unique();
            $table->string('status', 20)->default('submitted')->index();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selected_at')->nullable();
            $table->timestamps();
            $table->unique(['cohort_id', 'user_id']);
        });

        Schema::create('research_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_id')->constrained('researches')->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('file_path');
            $table->string('decision', 10)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['research_id', 'number']);
        });

        Schema::create('supervision_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_id')->constrained('researches')->cascadeOnDelete();
            $table->foreignId('version_id')->constrained('research_versions')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('paragraph', 60)->nullable();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('supervision_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_id')->constrained('researches')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->string('zoom_url', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_id')->constrained('researches')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->json('scores')->nullable();
            $table->string('recommendation', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['research_id', 'reviewer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('supervision_sessions');
        Schema::dropIfExists('supervision_notes');
        Schema::dropIfExists('research_versions');
        Schema::dropIfExists('researches');
        Schema::table('cohorts', function (Blueprint $table) {
            $table->dropColumn('research_due_at');
        });
    }
};
