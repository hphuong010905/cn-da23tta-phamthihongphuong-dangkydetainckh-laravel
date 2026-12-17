<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->foreignId('baseline_document_id');
            $table->unsignedInteger('sequence_number');
            $table->string('title');
            $table->text('description');
            $table->text('expected_output')->nullable();
            $table->date('planned_start_on');
            $table->date('planned_due_on');
            $table->foreignId('created_by_user_id');
            $table->foreignId('supersedes_milestone_id')->nullable();
            $table->timestamp('superseded_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('supersedes_milestone_id', 'uq_project_milestones_supersedes_milestone_id');
            $table->index(['project_id', 'sequence_number'], 'ix_project_milestones_project_id_sequence_number');
            $table->index(['project_id', 'planned_due_on'], 'ix_project_milestones_project_id_planned_due_on');
            $table->index('baseline_document_id', 'ix_project_milestones_baseline_document_id');
            $table->index('created_by_user_id', 'ix_project_milestones_created_by_user_id');

            $table->foreign('project_id', 'fk_project_milestones_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('baseline_document_id', 'fk_project_milestones_baseline_document_id')
                ->references('id')->on('project_documents')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('created_by_user_id', 'fk_project_milestones_created_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('supersedes_milestone_id', 'fk_project_milestones_supersedes_milestone_id')
                ->references('id')->on('project_milestones')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
    }
};
