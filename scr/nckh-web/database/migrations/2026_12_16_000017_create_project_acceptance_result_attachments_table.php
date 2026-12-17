<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_acceptance_result_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_acceptance_result_id');
            $table->string('type', 30);
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by_user_id');
            $table->string('upload_batch_id', 36);
            $table->string('status', 24);
            $table->timestamp('deletion_requested_at')->nullable();
            $table->timestamp('uploaded_at');

            $table->unique('stored_path', 'uq_project_acceptance_result_attachments_stored_path');
            $table->index(['project_acceptance_result_id', 'type'], 'ix_project_acceptance_result_attachments_project_acc_900a0396');
            $table->index(['upload_batch_id', 'id'], 'ix_project_acceptance_result_attachments_upload_batch_id_id');
            $table->index(['status', 'id'], 'ix_project_acceptance_result_attachments_status_id');
            $table->index(['deletion_requested_at', 'id'], 'ix_project_acceptance_result_attachments_deletion_re_390b9bb9');
            $table->index('uploaded_by_user_id', 'ix_project_acceptance_result_attachments_uploaded_by_user_id');

            $table->foreign('project_acceptance_result_id', 'fk_project_acceptance_result_attachments_project_acc_e904c2f3')
                ->references('id')->on('project_acceptance_results')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('uploaded_by_user_id', 'fk_project_acceptance_result_attachments_uploaded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_acceptance_result_attachments');
    }
};
