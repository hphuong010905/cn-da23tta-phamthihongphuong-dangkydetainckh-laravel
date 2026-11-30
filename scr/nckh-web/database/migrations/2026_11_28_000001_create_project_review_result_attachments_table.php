<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_review_result_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_review_result_id');
            $table->string('upload_batch_id', 36);
            $table->string('status', 24);
            $table->string('type', 16);
            $table->string('original_name');
            $table->string('stored_path')->unique();
            $table->string('mime_type', 255);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by_user_id');
            $table->timestamp('uploaded_at');
            $table->timestamp('deletion_requested_at')->nullable();

            $table->foreign('project_review_result_id', 'prra_result_fk')
                ->references('id')->on('project_review_results')->restrictOnDelete();
            $table->foreign('uploaded_by_user_id', 'prra_uploader_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->index(['project_review_result_id', 'type'], 'prra_result_type_idx');
            $table->index(['upload_batch_id', 'id'], 'prra_batch_idx');
            $table->index(['status', 'id'], 'prra_status_idx');
            $table->index(['deletion_requested_at', 'id'], 'prra_pending_delete_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_result_attachments');
    }
};
