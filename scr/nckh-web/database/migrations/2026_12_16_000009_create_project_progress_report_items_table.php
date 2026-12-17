<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_progress_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_report_id');
            $table->foreignId('project_milestone_id');
            $table->foreignId('milestone_update_id')->nullable();
            $table->text('planned_work_snapshot');
            $table->string('execution_status', 30);
            $table->text('achieved_output')->nullable();
            $table->text('note')->nullable();

            $table->unique(['progress_report_id', 'project_milestone_id'], 'uq_project_progress_report_items_progress_report_id__272ff580');
            $table->index('project_milestone_id', 'ix_project_progress_report_items_project_milestone_id');
            $table->index('milestone_update_id', 'ix_project_progress_report_items_milestone_update_id');

            $table->foreign('progress_report_id', 'fk_project_progress_report_items_progress_report_id')
                ->references('id')->on('project_progress_reports')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('project_milestone_id', 'fk_project_progress_report_items_project_milestone_id')
                ->references('id')->on('project_milestones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('milestone_update_id', 'fk_project_progress_report_items_milestone_update_id')
                ->references('id')->on('project_milestone_updates')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_progress_report_items');
    }
};
