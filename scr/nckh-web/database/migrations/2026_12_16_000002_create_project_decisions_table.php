<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('decision_number', 100);
            $table->string('decision_type', 40);
            $table->string('subject');
            $table->string('issuing_authority');
            $table->date('issued_on');
            $table->date('effective_on')->nullable();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('recorded_by_user_id');
            $table->timestamp('recorded_at');
            $table->foreignId('supersedes_decision_id')->nullable();
            $table->text('internal_note')->nullable();

            $table->unique('stored_path', 'uq_project_decisions_stored_path');
            $table->index('decision_number', 'ix_project_decisions_decision_number');
            $table->index(['decision_type', 'issued_on'], 'ix_project_decisions_decision_type_issued_on');
            $table->index('recorded_by_user_id', 'ix_project_decisions_recorded_by_user_id');
            $table->index('supersedes_decision_id', 'ix_project_decisions_supersedes_decision_id');

            $table->foreign('recorded_by_user_id', 'fk_project_decisions_recorded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('supersedes_decision_id', 'fk_project_decisions_supersedes_decision_id')
                ->references('id')->on('project_decisions')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_decisions');
    }
};
