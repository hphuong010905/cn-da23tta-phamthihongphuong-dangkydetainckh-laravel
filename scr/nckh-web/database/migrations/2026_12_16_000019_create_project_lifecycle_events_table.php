<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_lifecycle_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->string('event_type', 40);
            $table->string('from_stage', 40)->nullable();
            $table->string('to_stage', 40);
            $table->foreignId('review_result_id')->nullable();
            $table->foreignId('inspection_id')->nullable();
            $table->foreignId('assignment_link_id')->nullable();
            $table->foreignId('extension_decision_id')->nullable();
            $table->foreignId('acceptance_result_id')->nullable();
            $table->foreignId('changed_by_user_id');
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['project_id', 'occurred_at'], 'ix_project_lifecycle_events_project_id_occurred_at');
            $table->index(['project_id', 'to_stage'], 'ix_project_lifecycle_events_project_id_to_stage');
            $table->index('review_result_id', 'ix_project_lifecycle_events_review_result_id');
            $table->index('inspection_id', 'ix_project_lifecycle_events_inspection_id');
            $table->index('assignment_link_id', 'ix_project_lifecycle_events_assignment_link_id');
            $table->index('extension_decision_id', 'ix_project_lifecycle_events_extension_decision_id');
            $table->index('acceptance_result_id', 'ix_project_lifecycle_events_acceptance_result_id');
            $table->index('changed_by_user_id', 'ix_project_lifecycle_events_changed_by_user_id');

            $table->foreign('project_id', 'fk_project_lifecycle_events_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('review_result_id', 'fk_project_lifecycle_events_review_result_id')
                ->references('id')->on('project_review_results')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('inspection_id', 'fk_project_lifecycle_events_inspection_id')
                ->references('id')->on('project_post_review_inspections')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('assignment_link_id', 'fk_project_lifecycle_events_assignment_link_id')
                ->references('id')->on('project_decision_projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('extension_decision_id', 'fk_project_lifecycle_events_extension_decision_id')
                ->references('id')->on('project_extension_decisions')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('acceptance_result_id', 'fk_project_lifecycle_events_acceptance_result_id')
                ->references('id')->on('project_acceptance_results')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('changed_by_user_id', 'fk_project_lifecycle_events_changed_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_lifecycle_events');
    }
};
