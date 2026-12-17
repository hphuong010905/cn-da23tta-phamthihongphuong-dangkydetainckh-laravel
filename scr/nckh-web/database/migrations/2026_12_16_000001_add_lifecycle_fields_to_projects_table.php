<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('official_code', 100)->nullable();
            // Historical projects have no verified lifecycle stage yet.
            $table->string('lifecycle_stage', 40)->nullable();
            $table->date('execution_started_on')->nullable();
            $table->date('original_due_on')->nullable();
            $table->date('current_due_on')->nullable();
            $table->timestamp('closed_at')->nullable();

            $table->index(['principal_student_id', 'lifecycle_stage'], 'ix_projects_principal_student_id_lifecycle_stage');
            $table->index(['supervisor_lecturer_id', 'lifecycle_stage'], 'ix_projects_supervisor_lecturer_id_lifecycle_stage');
            $table->index(['status', 'submitted_at'], 'ix_projects_status_submitted_at');
            $table->index('official_code', 'ix_projects_official_code');
            $table->index('current_due_on', 'ix_projects_current_due_on');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('ix_projects_principal_student_id_lifecycle_stage');
            $table->dropIndex('ix_projects_supervisor_lecturer_id_lifecycle_stage');
            $table->dropIndex('ix_projects_status_submitted_at');
            $table->dropIndex('ix_projects_official_code');
            $table->dropIndex('ix_projects_current_due_on');
            $table->dropColumn([
                'official_code', 'lifecycle_stage', 'execution_started_on',
                'original_due_on', 'current_due_on', 'closed_at',
            ]);
        });
    }
};
