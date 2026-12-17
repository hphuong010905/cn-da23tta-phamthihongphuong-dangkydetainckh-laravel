<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->foreignId('assignment_link_id')->nullable();
            $table->string('contract_number', 100);
            $table->string('contract_title');
            $table->date('signed_on');
            $table->date('research_start_on')->nullable();
            $table->date('research_due_on')->nullable();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('supersedes_contract_id')->nullable();
            $table->foreignId('recorded_by_user_id');
            $table->timestamp('recorded_at');
            $table->text('internal_note')->nullable();

            $table->unique('stored_path', 'uq_project_contracts_stored_path');
            $table->index(['project_id', 'signed_on'], 'ix_project_contracts_project_id_signed_on');
            $table->index('contract_number', 'ix_project_contracts_contract_number');
            $table->index('assignment_link_id', 'ix_project_contracts_assignment_link_id');
            $table->index('supersedes_contract_id', 'ix_project_contracts_supersedes_contract_id');
            $table->index('recorded_by_user_id', 'ix_project_contracts_recorded_by_user_id');

            $table->foreign('project_id', 'fk_project_contracts_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('assignment_link_id', 'fk_project_contracts_assignment_link_id')
                ->references('id')->on('project_decision_projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('supersedes_contract_id', 'fk_project_contracts_supersedes_contract_id')
                ->references('id')->on('project_contracts')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('recorded_by_user_id', 'fk_project_contracts_recorded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_contracts');
    }
};
