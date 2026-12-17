<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_acceptance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->unsignedInteger('attempt_number');
            $table->foreignId('contract_id')->nullable();
            $table->text('completion_summary');
            $table->text('products_summary');
            $table->foreignId('submitted_by_user_id');
            $table->timestamp('submitted_at');
            $table->string('inspection_outcome', 30)->nullable();
            $table->text('inspection_feedback')->nullable();
            $table->foreignId('inspected_by_user_id')->nullable();
            $table->timestamp('inspected_at')->nullable();

            $table->unique(['project_id', 'attempt_number'], 'uq_project_acceptance_requests_project_id_attempt_number');
            $table->index(['inspection_outcome', 'submitted_at'], 'ix_project_acceptance_requests_inspection_outcome_submitted_at');
            $table->index('contract_id', 'ix_project_acceptance_requests_contract_id');
            $table->index('submitted_by_user_id', 'ix_project_acceptance_requests_submitted_by_user_id');
            $table->index('inspected_by_user_id', 'ix_project_acceptance_requests_inspected_by_user_id');

            $table->foreign('project_id', 'fk_project_acceptance_requests_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('contract_id', 'fk_project_acceptance_requests_contract_id')
                ->references('id')->on('project_contracts')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('submitted_by_user_id', 'fk_project_acceptance_requests_submitted_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('inspected_by_user_id', 'fk_project_acceptance_requests_inspected_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_acceptance_requests');
    }
};
