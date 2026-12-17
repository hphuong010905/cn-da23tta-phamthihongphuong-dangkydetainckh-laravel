<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_decision_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_decision_id');
            $table->foreignId('project_id');
            $table->foreignId('approved_document_id')->nullable();
            $table->date('assigned_start_on')->nullable();
            $table->date('assigned_due_on')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by_user_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['project_decision_id', 'project_id'], 'uq_project_decision_projects_project_decision_id_project_id');
            $table->index(['project_id', 'published_at'], 'ix_project_decision_projects_project_id_published_at');
            $table->index('approved_document_id', 'ix_project_decision_projects_approved_document_id');
            $table->index('published_by_user_id', 'ix_project_decision_projects_published_by_user_id');

            $table->foreign('project_decision_id', 'fk_project_decision_projects_project_decision_id')
                ->references('id')->on('project_decisions')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('project_id', 'fk_project_decision_projects_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('approved_document_id', 'fk_project_decision_projects_approved_document_id')
                ->references('id')->on('project_documents')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('published_by_user_id', 'fk_project_decision_projects_published_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_decision_projects');
    }
};
