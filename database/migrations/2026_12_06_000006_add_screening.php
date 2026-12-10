<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cohorts', function (Blueprint $table) {
            $table->json('screening')->nullable();
            $table->timestamp('screening_approved_at')->nullable();
            $table->foreignId('screening_approved_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('category', 20)->nullable();
            $table->decimal('screening_score', 5, 2)->nullable();
            $table->json('score_breakdown')->nullable();
            $table->string('selection', 20)->nullable()->index();
            $table->timestamp('excluded_at')->nullable();
            $table->foreignId('excluded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('exclusion_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('excluded_by');
            $table->dropColumn(['category', 'screening_score', 'score_breakdown', 'selection', 'excluded_at', 'exclusion_reason']);
        });

        Schema::table('cohorts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('screening_approved_by');
            $table->dropColumn(['screening', 'screening_approved_at']);
        });
    }
};
