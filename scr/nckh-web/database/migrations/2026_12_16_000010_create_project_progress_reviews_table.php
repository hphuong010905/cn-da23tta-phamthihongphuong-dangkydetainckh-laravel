<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_progress_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_report_id');
            $table->foreignId('reviewer_user_id');
            $table->string('reviewer_role', 30);
            $table->string('outcome', 30);
            $table->text('feedback')->nullable();
            $table->text('internal_note')->nullable();
            $table->timestamp('reviewed_at');

            $table->index(['progress_report_id', 'reviewer_role', 'reviewed_at'], 'ix_project_progress_reviews_progress_report_id_revie_e0648f88');
            $table->index('reviewer_user_id', 'ix_project_progress_reviews_reviewer_user_id');

            $table->foreign('progress_report_id', 'fk_project_progress_reviews_progress_report_id')
                ->references('id')->on('project_progress_reports')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('reviewer_user_id', 'fk_project_progress_reviews_reviewer_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_progress_reviews');
    }
};
