<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_acceptance_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_acceptance_request_id');
            $table->foreignId('acceptance_schedule_event_id');
            $table->unsignedInteger('version_number');
            $table->date('evaluated_on');
            $table->string('result', 20);
            $table->string('classification', 30)->nullable();
            $table->decimal('average_score', 5, 2)->nullable();
            $table->unsignedInteger('vote_count')->nullable();
            $table->text('conclusion');
            $table->text('feedback')->nullable();
            $table->string('source_reference')->nullable();
            $table->text('correction_reason')->nullable();
            $table->foreignId('recorded_by_user_id');
            $table->timestamp('recorded_at');

            $table->unique(['project_acceptance_request_id', 'version_number'], 'uq_project_acceptance_results_project_acceptance_req_f194be3e');
            $table->index(['result', 'evaluated_on'], 'ix_project_acceptance_results_result_evaluated_on');
            $table->index('acceptance_schedule_event_id', 'ix_project_acceptance_results_acceptance_schedule_event_id');
            $table->index('recorded_by_user_id', 'ix_project_acceptance_results_recorded_by_user_id');

            $table->foreign('project_acceptance_request_id', 'fk_project_acceptance_results_project_acceptance_request_id')
                ->references('id')->on('project_acceptance_requests')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('acceptance_schedule_event_id', 'fk_project_acceptance_results_acceptance_schedule_event_id')
                ->references('id')->on('project_acceptance_schedule_events')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('recorded_by_user_id', 'fk_project_acceptance_results_recorded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_acceptance_results');
    }
};
