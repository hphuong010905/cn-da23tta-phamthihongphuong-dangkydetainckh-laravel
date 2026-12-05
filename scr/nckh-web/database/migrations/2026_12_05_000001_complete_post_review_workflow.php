<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_post_review_submissions', function (Blueprint $table) {
            $table->unsignedInteger('attempt_number')->default(1);
            $table->unique(['project_post_review_request_id', 'attempt_number'], 'pprs_request_attempt_unique');
        });

        // Legacy submissions were unique per request. Number them across revisions in insertion order.
        $rounds = [];
        DB::table('project_post_review_submissions as s')
            ->join('project_post_review_requests as r', 'r.id', '=', 's.project_post_review_request_id')
            ->select('s.id', 'r.project_id', 'r.round_number')
            ->chunkById(500, function ($submissions) use (&$rounds): void {
                foreach ($submissions as $submission) {
                    $key = $submission->project_id.':'.$submission->round_number;
                    $attempt = $rounds[$key] = ($rounds[$key] ?? 0) + 1;
                    if ($attempt > 1) {
                        DB::table('project_post_review_submissions')->where('id', $submission->id)
                            ->update(['attempt_number' => $attempt]);
                    }
                }
            }, 's.id', 'id');

        // Install the replacement index before dropping the index used by the request FK.
        Schema::table('project_post_review_submissions', function (Blueprint $table) {
            $table->dropUnique('pprs_request_unique');
        });
        Schema::table('project_post_review_inspections', function (Blueprint $table) {
            $table->string('outcome', 16)->nullable();
        });
        Schema::table('project_review_result_publications', function (Blueprint $table) {
            $table->timestamp('completion_not_required_at')->nullable();
            $table->foreignId('completion_not_required_by_user_id')->nullable()
                ->constrained('users', indexName: 'prrp_completion_staff_fk')->restrictOnDelete();
            $table->text('completion_not_required_basis')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('project_post_review_submissions')->where('attempt_number', '<>', 1)->exists()
            || DB::table('project_post_review_inspections')->whereNotNull('outcome')->exists()
            || DB::table('project_review_result_publications')->whereNotNull('completion_not_required_at')->exists()) {
            throw new RuntimeException('Không thể hoàn tác khi đã phát sinh lịch sử hoàn thiện hồ sơ.');
        }

        Schema::table('project_review_result_publications', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite'
                ? ['completion_not_required_by_user_id'] : 'prrp_completion_staff_fk');
        });
        Schema::table('project_review_result_publications', function (Blueprint $table) {
            $table->dropColumn(['completion_not_required_at', 'completion_not_required_by_user_id', 'completion_not_required_basis']);
        });
        Schema::table('project_post_review_inspections', fn (Blueprint $table) => $table->dropColumn('outcome'));
        Schema::table('project_post_review_submissions', function (Blueprint $table) {
            $table->unique('project_post_review_request_id', 'pprs_request_unique');
            $table->dropUnique('pprs_request_attempt_unique');
        });
        Schema::table('project_post_review_submissions', fn (Blueprint $table) => $table->dropColumn('attempt_number'));
    }
};
