<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_post_review_requests', function (Blueprint $table) {
            $table->unsignedInteger('revision_number')->default(1);
            $table->timestamp('superseded_at')->nullable();
            $table->foreignId('superseded_by_user_id')->nullable()
                ->constrained('users', indexName: 'ppr_superseded_by_fk')->restrictOnDelete();
            $table->foreignId('supersedes_request_id')->nullable()
                ->constrained('project_post_review_requests', indexName: 'ppr_supersedes_fk')->restrictOnDelete();
            $table->unique(['project_id', 'round_number', 'revision_number'], 'ppr_project_round_revision_unique');
            $table->unique('supersedes_request_id', 'ppr_supersedes_unique');
        });

        // The new index already supports project_id before the old index is removed.
        Schema::table('project_post_review_requests', function (Blueprint $table) {
            $table->dropUnique('ppr_project_round_unique');
        });
    }

    public function down(): void
    {
        $hasRevisionHistory = DB::table('project_post_review_requests')
            ->where('revision_number', '<>', 1)
            ->orWhereNotNull('superseded_at')
            ->orWhereNotNull('superseded_by_user_id')
            ->orWhereNotNull('supersedes_request_id')
            ->exists();
        if ($hasRevisionHistory) {
            throw new RuntimeException('Không thể rollback schema khi đã có lịch sử thay thế yêu cầu hoàn thiện.');
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->restoreOriginalSqliteTable();

            return;
        }

        Schema::table('project_post_review_requests', function (Blueprint $table) {
            $table->unique(['project_id', 'round_number'], 'ppr_project_round_unique');
        });
        Schema::table('project_post_review_requests', function (Blueprint $table) {
            $table->dropForeign('ppr_supersedes_fk');
            $table->dropForeign('ppr_superseded_by_fk');
        });
        Schema::table('project_post_review_requests', function (Blueprint $table) {
            $table->dropUnique('ppr_supersedes_unique');
            $table->dropUnique('ppr_project_round_revision_unique');
            $table->dropColumn(['revision_number', 'superseded_at', 'superseded_by_user_id', 'supersedes_request_id']);
        });
    }

    private function restoreOriginalSqliteTable(): void
    {
        if (Schema::hasTable('project_post_review_submissions')
            && DB::table('project_post_review_submissions')->exists()) {
            throw new RuntimeException('Không thể rollback schema khi yêu cầu hoàn thiện đã có bản nộp liên kết.');
        }

        // SQLite cannot drop a named FK. Rebuild the table only when no revision
        // history or dependent submissions exist, preserving all original columns.
        Schema::create('ppr_down_restore', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('basis_review_result_id')->constrained('project_review_results')->restrictOnDelete();
            $table->foreignId('baseline_document_id')->constrained('project_documents')->restrictOnDelete();
            $table->foreignId('project_review_minute_id')->nullable()->constrained('project_review_minutes')->restrictOnDelete();
            $table->unsignedInteger('round_number');
            $table->text('instructions');
            $table->text('internal_note')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->timestamp('updated_at');
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
        });
        DB::statement('INSERT INTO "ppr_down_restore" ("id", "project_id", "basis_review_result_id", "baseline_document_id", "project_review_minute_id", "round_number", "instructions", "internal_note", "due_at", "created_by_user_id", "created_at", "updated_at", "published_by_user_id", "published_at") SELECT "id", "project_id", "basis_review_result_id", "baseline_document_id", "project_review_minute_id", "round_number", "instructions", "internal_note", "due_at", "created_by_user_id", "created_at", "updated_at", "published_by_user_id", "published_at" FROM "project_post_review_requests"');
        Schema::drop('project_post_review_requests');
        Schema::rename('ppr_down_restore', 'project_post_review_requests');
        Schema::table('project_post_review_requests', function (Blueprint $table) {
            $table->unique(['project_id', 'round_number'], 'ppr_project_round_unique');
            $table->index(['project_id', 'published_at'], 'ppr_project_published_idx');
            $table->index('due_at', 'ppr_due_at_idx');
        });
    }
};
