<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_post_review_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_post_review_request_id')
                ->unique('pprs_request_unique')
                ->constrained('project_post_review_requests', indexName: 'pprs_request_fk')->restrictOnDelete();
            $table->foreignId('project_document_id')
                ->unique('pprs_document_unique')
                ->constrained('project_documents', indexName: 'pprs_document_fk')->restrictOnDelete();
            $table->foreignId('submitted_by_user_id')
                ->constrained('users', indexName: 'pprs_submitted_by_fk')->restrictOnDelete();
            $table->timestamp('submitted_at');

            $table->index('submitted_at', 'pprs_submitted_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_post_review_submissions');
    }
};
