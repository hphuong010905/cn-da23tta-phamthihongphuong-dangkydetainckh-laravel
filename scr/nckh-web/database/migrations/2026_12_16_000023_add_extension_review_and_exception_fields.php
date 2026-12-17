<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_extension_requests', function (Blueprint $table) {
            $table->foreignId('supervisor_reviewed_by_user_id')->nullable()
                ->constrained('users', indexName: 'extension_request_reviewer_fk')->restrictOnDelete()->restrictOnUpdate();
            $table->timestamp('supervisor_reviewed_at')->nullable();
            $table->string('supervisor_review_outcome', 30)->nullable();
            $table->text('supervisor_feedback')->nullable();
        });
        Schema::table('project_extension_decisions', function (Blueprint $table) {
            $table->text('exception_reason')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('project_extension_requests')->whereNotNull('supervisor_reviewed_by_user_id')
            ->orWhereNotNull('supervisor_reviewed_at')->orWhereNotNull('supervisor_review_outcome')
            ->orWhereNotNull('supervisor_feedback')->exists()
            || DB::table('project_extension_decisions')->whereNotNull('exception_reason')->exists()) {
            throw new RuntimeException('Không thể hoàn tác khi đã có lịch sử xem xét hoặc căn cứ ngoại lệ.');
        }

        Schema::table('project_extension_requests', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite'
            ? ['supervisor_reviewed_by_user_id'] : 'extension_request_reviewer_fk'));
        Schema::table('project_extension_requests', fn (Blueprint $table) => $table->dropColumn([
            'supervisor_reviewed_by_user_id', 'supervisor_reviewed_at', 'supervisor_review_outcome', 'supervisor_feedback',
        ]));
        Schema::table('project_extension_decisions', fn (Blueprint $table) => $table->dropColumn('exception_reason'));
    }
};
