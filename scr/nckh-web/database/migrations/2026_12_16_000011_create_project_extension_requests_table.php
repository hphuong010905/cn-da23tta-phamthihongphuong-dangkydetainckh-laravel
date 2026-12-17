<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_extension_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->unsignedInteger('request_number');
            $table->foreignId('contract_id')->nullable();
            $table->date('previous_due_on');
            $table->date('requested_due_on');
            $table->text('completed_work');
            $table->text('remaining_work');
            $table->text('reason');
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('submitted_by_user_id');
            $table->timestamp('submitted_at');

            $table->unique(['project_id', 'request_number'], 'uq_project_extension_requests_project_id_request_number');
            $table->unique('stored_path', 'uq_project_extension_requests_stored_path');
            $table->index('submitted_at', 'ix_project_extension_requests_submitted_at');
            $table->index('contract_id', 'ix_project_extension_requests_contract_id');
            $table->index('submitted_by_user_id', 'ix_project_extension_requests_submitted_by_user_id');

            $table->foreign('project_id', 'fk_project_extension_requests_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('contract_id', 'fk_project_extension_requests_contract_id')
                ->references('id')->on('project_contracts')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('submitted_by_user_id', 'fk_project_extension_requests_submitted_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_extension_requests');
    }
};
