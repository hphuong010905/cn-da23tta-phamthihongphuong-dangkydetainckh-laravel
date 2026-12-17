<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_report_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->unsignedInteger('period_number');
            $table->string('period_name');
            $table->date('period_start_on');
            $table->date('period_end_on');
            $table->dateTime('due_at');
            $table->text('instructions')->nullable();
            $table->foreignId('created_by_user_id');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['project_id', 'period_number'], 'uq_progress_report_periods_project_id_period_number');
            $table->index(['due_at', 'published_at'], 'ix_progress_report_periods_due_at_published_at');
            $table->index('created_by_user_id', 'ix_progress_report_periods_created_by_user_id');

            $table->foreign('project_id', 'fk_progress_report_periods_project_id')
                ->references('id')->on('projects')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('created_by_user_id', 'fk_progress_report_periods_created_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_report_periods');
    }
};
