<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_acceptance_schedule_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_acceptance_request_id');
            $table->foreignId('council_decision_link_id')->nullable();
            $table->unsignedInteger('version_number');
            $table->string('event_type', 30);
            $table->dateTime('scheduled_at')->nullable();
            $table->string('location')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('recorded_by_user_id');
            $table->timestamp('recorded_at');

            $table->unique(['project_acceptance_request_id', 'version_number'], 'uq_project_acceptance_schedule_events_project_accept_9cb2fd81');
            $table->index('scheduled_at', 'ix_project_acceptance_schedule_events_scheduled_at');
            $table->index('council_decision_link_id', 'ix_project_acceptance_schedule_events_council_decision_link_id');
            $table->index('recorded_by_user_id', 'ix_project_acceptance_schedule_events_recorded_by_user_id');

            $table->foreign('project_acceptance_request_id', 'fk_project_acceptance_schedule_events_project_accept_90c3dd43')
                ->references('id')->on('project_acceptance_requests')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('council_decision_link_id', 'fk_project_acceptance_schedule_events_council_decision_link_id')
                ->references('id')->on('project_decision_projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('recorded_by_user_id', 'fk_project_acceptance_schedule_events_recorded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_acceptance_schedule_events');
    }
};
