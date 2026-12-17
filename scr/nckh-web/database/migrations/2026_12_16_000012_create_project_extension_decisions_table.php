<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_extension_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_extension_request_id');
            $table->unsignedInteger('version_number');
            $table->string('outcome', 20);
            $table->date('approved_due_on')->nullable();
            $table->date('decided_on');
            $table->string('source_reference');
            $table->string('original_name')->nullable();
            $table->string('stored_path')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->text('student_feedback')->nullable();
            $table->foreignId('recorded_by_user_id');
            $table->timestamp('recorded_at');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by_user_id')->nullable();

            $table->unique(['project_extension_request_id', 'version_number'], 'uq_project_extension_decisions_project_extension_req_0ef4679d');
            $table->unique('stored_path', 'uq_project_extension_decisions_stored_path');
            $table->index('published_at', 'ix_project_extension_decisions_published_at');
            $table->index('recorded_by_user_id', 'ix_project_extension_decisions_recorded_by_user_id');
            $table->index('published_by_user_id', 'ix_project_extension_decisions_published_by_user_id');

            $table->foreign('project_extension_request_id', 'fk_project_extension_decisions_project_extension_request_id')
                ->references('id')->on('project_extension_requests')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('recorded_by_user_id', 'fk_project_extension_decisions_recorded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('published_by_user_id', 'fk_project_extension_decisions_published_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_extension_decisions');
    }
};
