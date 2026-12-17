<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_progress_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_report_period_id');
            $table->unsignedInteger('attempt_number');
            $table->text('summary');
            $table->text('uncompleted_explanation')->nullable();
            $table->text('proposals')->nullable();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('submitted_by_user_id');
            $table->timestamp('submitted_at');

            $table->unique(['progress_report_period_id', 'attempt_number'], 'uq_project_progress_reports_progress_report_period_i_46bd1b0e');
            $table->unique('stored_path', 'uq_project_progress_reports_stored_path');
            $table->index('submitted_at', 'ix_project_progress_reports_submitted_at');
            $table->index('submitted_by_user_id', 'ix_project_progress_reports_submitted_by_user_id');

            $table->foreign('progress_report_period_id', 'fk_project_progress_reports_progress_report_period_id')
                ->references('id')->on('progress_report_periods')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('submitted_by_user_id', 'fk_project_progress_reports_submitted_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_progress_reports');
    }
};
