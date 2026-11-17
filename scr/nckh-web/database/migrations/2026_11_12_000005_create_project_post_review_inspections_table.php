<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_post_review_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_post_review_submission_id')
                ->unique('ppri_submission_unique')
                ->constrained('project_post_review_submissions', indexName: 'ppri_submission_fk')->restrictOnDelete();
            $table->foreignId('checked_by_user_id')
                ->constrained('users', indexName: 'ppri_checked_by_fk')->restrictOnDelete();
            $table->timestamp('checked_at');
            $table->boolean('content_matches_file')->nullable();
            $table->text('discrepancy_note')->nullable();
            $table->text('internal_note')->nullable();

            $table->index('checked_at', 'ppri_checked_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_post_review_inspections');
    }
};
