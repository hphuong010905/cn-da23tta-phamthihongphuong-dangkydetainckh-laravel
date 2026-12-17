<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REFERENCES = [
        'project_acceptance_requests' => [
            'supervisor_reviewed_by_user_id' => ['users', 'acceptance_supervisor_fk'],
            'previous_acceptance_result_id' => ['project_acceptance_results', 'acceptance_previous_result_fk'],
            'authorization_decision_link_id' => ['project_decision_projects', 'acceptance_authorization_fk'],
        ],
        'project_acceptance_documents' => [
            'finalization_submission_event_id' => ['project_lifecycle_events', 'acceptance_finalization_fk'],
        ],
        'project_lifecycle_events' => [
            'decision_link_id' => ['project_decision_projects', 'lifecycle_authority_fk'],
        ],
    ];

    public function up(): void
    {
        Schema::table('project_acceptance_requests', function (Blueprint $table) {
            $table->foreignId('supervisor_reviewed_by_user_id')->nullable()
                ->constrained('users', indexName: 'acceptance_supervisor_fk')->restrictOnDelete()->restrictOnUpdate();
            $table->timestamp('supervisor_reviewed_at')->nullable();
            $table->string('supervisor_review_outcome', 30)->nullable();
            $table->text('supervisor_feedback')->nullable();
            $table->foreignId('previous_acceptance_result_id')->nullable()
                ->constrained('project_acceptance_results', indexName: 'acceptance_previous_result_fk')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('authorization_decision_link_id')->nullable()
                ->constrained('project_decision_projects', indexName: 'acceptance_authorization_fk')->restrictOnDelete()->restrictOnUpdate();
        });
        Schema::table('project_acceptance_documents', fn (Blueprint $table) => $table->foreignId('finalization_submission_event_id')->nullable()
            ->constrained('project_lifecycle_events', indexName: 'acceptance_finalization_fk')->restrictOnDelete()->restrictOnUpdate());
        Schema::table('project_acceptance_results', fn (Blueprint $table) => $table->timestamp('finalization_due_at')->nullable());
        Schema::table('project_lifecycle_events', fn (Blueprint $table) => $table->foreignId('decision_link_id')->nullable()
            ->constrained('project_decision_projects', indexName: 'lifecycle_authority_fk')->restrictOnDelete()->restrictOnUpdate());
    }

    public function down(): void
    {
        $columns = [
            'project_acceptance_requests' => [
                'supervisor_reviewed_at', 'supervisor_review_outcome', 'supervisor_feedback',
            ],
            'project_acceptance_results' => ['finalization_due_at'],
        ];
        foreach (self::REFERENCES as $table => $refs) {
            $columns[$table] = [...($columns[$table] ?? []), ...array_keys($refs)];
        }
        foreach ($columns as $table => $fields) {
            $query = DB::table($table);
            foreach ($fields as $field) {
                $query->orWhereNotNull($field);
            }
            if ($query->exists()) {
                throw new RuntimeException('Không thể hoàn tác khi đã ghi nhận căn cứ nghiệm thu.');
            }
        }

        foreach (self::REFERENCES as $table => $refs) {
            Schema::table($table, function (Blueprint $blueprint) use ($refs) {
                foreach ($refs as $column => [, $key]) {
                    $blueprint->dropForeign(DB::getDriverName() === 'sqlite' ? [$column] : $key);
                }
            });
        }
        foreach ($columns as $table => $fields) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($fields));
        }
    }
};
