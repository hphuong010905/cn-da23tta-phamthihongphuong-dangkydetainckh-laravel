<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_milestone_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_milestone_id');
            $table->string('reported_status', 30);
            $table->text('achieved_results');
            $table->text('difficulties')->nullable();
            $table->text('next_actions')->nullable();
            $table->string('original_name')->nullable();
            $table->string('stored_path')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->foreignId('updated_by_user_id');
            $table->timestamp('reported_at');
            $table->foreignId('reviewed_by_user_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_outcome', 30)->nullable();
            $table->text('supervisor_feedback')->nullable();

            $table->unique('stored_path', 'uq_project_milestone_updates_stored_path');
            $table->index(['project_milestone_id', 'reported_at'], 'ix_project_milestone_updates_project_milestone_id_reported_at');
            $table->index('updated_by_user_id', 'ix_project_milestone_updates_updated_by_user_id');
            $table->index('reviewed_by_user_id', 'ix_project_milestone_updates_reviewed_by_user_id');

            $table->foreign('project_milestone_id', 'fk_project_milestone_updates_project_milestone_id')
                ->references('id')->on('project_milestones')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('updated_by_user_id', 'fk_project_milestone_updates_updated_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('reviewed_by_user_id', 'fk_project_milestone_updates_reviewed_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestone_updates');
    }
};
