<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_acceptance_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_acceptance_request_id');
            $table->string('document_type', 40);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by_user_id');
            $table->timestamp('uploaded_at');

            $table->unique('stored_path', 'uq_project_acceptance_documents_stored_path');
            $table->index(['project_acceptance_request_id', 'document_type'], 'ix_project_acceptance_documents_project_acceptance_r_663081d0');
            $table->index('uploaded_by_user_id', 'ix_project_acceptance_documents_uploaded_by_user_id');

            $table->foreign('project_acceptance_request_id', 'fk_project_acceptance_documents_project_acceptance_request_id')
                ->references('id')->on('project_acceptance_requests')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('uploaded_by_user_id', 'fk_project_acceptance_documents_uploaded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_acceptance_documents');
    }
};
