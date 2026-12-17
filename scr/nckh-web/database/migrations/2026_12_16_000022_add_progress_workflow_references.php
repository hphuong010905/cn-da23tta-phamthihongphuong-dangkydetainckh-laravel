<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('project_milestones')->exists() || DB::table('project_progress_reports')->exists()) {
            throw new RuntimeException('Dữ liệu tiến độ hiện hữu cần được đối chiếu đợt kế hoạch trước khi nâng cấp.');
        }

        Schema::table('project_lifecycle_events', function (Blueprint $table) {
            $table->unsignedInteger('sequence_number')->nullable();
            $table->foreignId('related_event_id')->nullable()->constrained('project_lifecycle_events', indexName: 'ple_related_event_fk')->restrictOnDelete();
            $table->unique(['project_id', 'event_type', 'sequence_number'], 'uq_ple_project_type_sequence');
            $table->unique('related_event_id', 'uq_ple_related_event');
        });
        Schema::table('project_milestones', function (Blueprint $table) {
            $table->foreignId('plan_submission_event_id')->constrained('project_lifecycle_events', indexName: 'pm_plan_event_fk')->restrictOnDelete();
            $table->unique(['plan_submission_event_id', 'sequence_number'], 'uq_pm_plan_sequence');
        });
        Schema::table('project_progress_reports', function (Blueprint $table) {
            $table->foreignId('plan_submission_event_id')->constrained('project_lifecycle_events', indexName: 'ppr_plan_event_fk')->restrictOnDelete();
        });
        Schema::table('progress_report_periods', function (Blueprint $table) {
            $table->foreignId('published_by_user_id')->nullable()->constrained('users', indexName: 'prp_publisher_fk')->restrictOnDelete();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users', indexName: 'prp_canceller_fk')->restrictOnDelete();
        });
        Schema::table('project_progress_reviews', function (Blueprint $table) {
            $table->unique(['progress_report_id', 'reviewer_role'], 'uq_ppr_report_role');
        });
    }

    public function down(): void
    {
        if (DB::table('project_milestones')->exists() || DB::table('project_progress_reports')->exists()
            || DB::table('project_lifecycle_events')->whereNotNull('sequence_number')->orWhereNotNull('related_event_id')->exists()
            || DB::table('progress_report_periods')->whereNotNull('published_by_user_id')->orWhereNotNull('cancelled_by_user_id')->exists()) {
            throw new RuntimeException('Không thể hoàn tác khi đã phát sinh lịch sử kế hoạch hoặc tiến độ.');
        }

        Schema::table('project_progress_reviews', fn (Blueprint $table) => $table->dropUnique('uq_ppr_report_role'));
        $this->removeReferences('progress_report_periods', ['published_by_user_id' => 'prp_publisher_fk', 'cancelled_by_user_id' => 'prp_canceller_fk']);
        $this->removeReferences('project_progress_reports', ['plan_submission_event_id' => 'ppr_plan_event_fk']);
        Schema::table('project_milestones', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite'
            ? ['plan_submission_event_id'] : 'pm_plan_event_fk'));
        Schema::table('project_milestones', function (Blueprint $table) {
            $table->dropUnique('uq_pm_plan_sequence');
            $table->dropColumn('plan_submission_event_id');
        });
        Schema::table('project_lifecycle_events', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite'
            ? ['related_event_id'] : 'ple_related_event_fk'));
        Schema::table('project_lifecycle_events', function (Blueprint $table) {
            $table->dropUnique('uq_ple_project_type_sequence');
            $table->dropUnique('uq_ple_related_event');
            $table->dropColumn(['sequence_number', 'related_event_id']);
        });
    }

    private function removeReferences(string $name, array $references): void
    {
        Schema::table($name, function (Blueprint $table) use ($references) {
            foreach ($references as $column => $key) {
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? [$column] : $key);
            }
        });
        Schema::table($name, fn (Blueprint $table) => $table->dropColumn(array_keys($references)));
    }
};
