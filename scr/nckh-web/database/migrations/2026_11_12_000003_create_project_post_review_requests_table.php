<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_post_review_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects', indexName: 'ppr_project_fk')->restrictOnDelete();
            $table->foreignId('basis_review_result_id')
                ->constrained('project_review_results', indexName: 'ppr_result_fk')->restrictOnDelete();
            $table->foreignId('baseline_document_id')
                ->constrained('project_documents', indexName: 'ppr_document_fk')->restrictOnDelete();
            $table->foreignId('project_review_minute_id')->nullable()
                ->constrained('project_review_minutes', indexName: 'ppr_minute_fk')->restrictOnDelete();
            $table->unsignedInteger('round_number');
            $table->text('instructions');
            $table->text('internal_note')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->foreignId('created_by_user_id')
                ->constrained('users', indexName: 'ppr_created_by_fk')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->timestamp('updated_at');
            $table->foreignId('published_by_user_id')->nullable()
                ->constrained('users', indexName: 'ppr_published_by_fk')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();

            $table->unique(['project_id', 'round_number'], 'ppr_project_round_unique');
            $table->index(['project_id', 'published_at'], 'ppr_project_published_idx');
            $table->index('due_at', 'ppr_due_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_post_review_requests');
    }
};
