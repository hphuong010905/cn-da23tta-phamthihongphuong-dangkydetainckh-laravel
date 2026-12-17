<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class V2SchemaTest extends TestCase
{
    use RefreshDatabase;

    public static function newTables(): array
    {
        $tables = [
            'project_decisions', 'project_decision_projects', 'project_contracts',
            'project_milestones', 'project_milestone_updates', 'progress_report_periods',
            'project_progress_reports', 'project_progress_report_items', 'project_progress_reviews',
            'project_extension_requests', 'project_extension_decisions',
            'project_acceptance_requests', 'project_acceptance_documents', 'project_acceptance_schedule_events',
            'project_acceptance_results', 'project_acceptance_result_attachments', 'project_acceptance_result_publications',
            'project_lifecycle_events', 'reference_templates',
        ];

        return array_combine($tables, array_map(fn ($table) => [$table], $tables));
    }

    #[DataProvider('newTables')]
    public function test_new_table_matches_the_versioned_design(string $table): void
    {
        $json = file_get_contents(base_path('../../setup/design/NCKH_DESIGN_V2/V2_SCHEMA_INDEX.json'));
        $design = json_decode($json, true, flags: JSON_THROW_ON_ERROR)['tables'][$table];
        $additions = match ($table) {
            'project_contracts' => ['published_at' => null, 'published_by_user_id' => 'users'],
            'project_lifecycle_events' => ['contract_id' => 'project_contracts', 'sequence_number' => null,
                'related_event_id' => 'project_lifecycle_events', 'decision_link_id' => 'project_decision_projects'],
            'project_milestones', 'project_progress_reports' => ['plan_submission_event_id' => 'project_lifecycle_events'],
            'progress_report_periods' => ['published_by_user_id' => 'users', 'cancelled_by_user_id' => 'users'],
            'project_extension_requests' => [
                'supervisor_reviewed_by_user_id' => 'users', 'supervisor_reviewed_at' => null,
                'supervisor_review_outcome' => null, 'supervisor_feedback' => null,
            ],
            'project_extension_decisions' => ['exception_reason' => null],
            'project_acceptance_requests' => ['supervisor_reviewed_by_user_id' => 'users', 'supervisor_reviewed_at' => null,
                'supervisor_review_outcome' => null, 'supervisor_feedback' => null,
                'previous_acceptance_result_id' => 'project_acceptance_results', 'authorization_decision_link_id' => 'project_decision_projects'],
            'project_acceptance_documents' => ['finalization_submission_event_id' => 'project_lifecycle_events'],
            'project_acceptance_results' => ['finalization_due_at' => null],
            'reference_templates' => ['published_by_user_id' => 'users', 'retired_by_user_id' => 'users'],
            default => [],
        };

        $columns = array_column(Schema::getColumns($table), null, 'name');
        $this->assertSame([...array_column($design['columns'], 'name'), ...array_keys($additions)], array_keys($columns));
        foreach ($design['columns'] as $column) {
            $definition = explode(' COMMENT ', $column['sql_definition'])[0];
            $actual = $columns[$column['name']];
            $this->assertSame(! str_contains($definition, 'NOT NULL'), $actual['nullable'], $column['name']);
            $this->assertNull($actual['default'], $column['name']);
            $this->assertSame(str_contains($definition, 'AUTO_INCREMENT'), $actual['auto_increment'], $column['name']);
        }

        $indexes = collect(Schema::getIndexes($table));
        $this->assertSame($design['primary_key'], $indexes->sole('primary', true)['columns']);
        $secondary = $indexes->where('primary', false);
        $unique = match ($table) {
            'project_lifecycle_events' => ['uq_ple_project_type_sequence' => ['project_id', 'event_type', 'sequence_number'],
                'uq_ple_related_event' => ['related_event_id']],
            'project_milestones' => ['uq_pm_plan_sequence' => ['plan_submission_event_id', 'sequence_number']],
            'project_progress_reviews' => ['uq_ppr_report_role' => ['progress_report_id', 'reviewer_role']],
            default => [],
        };
        $this->assertEquals($design['unique_keys'] + $unique, $secondary->where('unique', true)->pluck('columns', 'name')->all());
        $this->assertEquals($design['indexes'], $secondary->where('unique', false)->pluck('columns', 'name')->all());

        $foreignKeys = collect(Schema::getForeignKeys($table));
        foreach ($additions as $column => $parent) {
            $this->assertSame($column !== 'plan_submission_event_id', $columns[$column]['nullable']);
            $this->assertNull($columns[$column]['default']);
            if ($column === 'supervisor_reviewed_by_user_id') {
                $this->assertSame('restrict', $foreignKeys->sole(fn ($key) => $key['columns'] === [$column])['on_update']);
            }
            if ($parent !== null) {
                $key = $foreignKeys->sole(fn ($fk) => $fk['columns'] === [$column]);
                $this->assertSame($parent, $key['foreign_table']);
                $this->assertSame(['id'], $key['foreign_columns']);
                $this->assertSame('restrict', $key['on_delete']);
            }
        }
        $this->assertCount(count($design['references']) + count(array_filter($additions)), $foreignKeys);
        foreach ($design['references'] as $reference) {
            $key = $foreignKeys->sole(fn ($fk) => $fk['columns'] === $reference['columns']);
            $this->assertSame($reference['parent_table'], $key['foreign_table']);
            $this->assertSame($reference['parent_columns'], $key['foreign_columns']);
            $this->assertSame(strtolower($reference['on_delete_sql']), $key['on_delete']);
            $this->assertSame(strtolower($reference['on_update_sql']), $key['on_update']);
        }
    }

    public function test_project_lifecycle_fields_can_remain_unknown(): void
    {
        $columns = array_column(Schema::getColumns('projects'), null, 'name');
        foreach (['official_code', 'lifecycle_stage', 'execution_started_on', 'original_due_on', 'current_due_on', 'closed_at'] as $field) {
            $this->assertTrue($columns[$field]['nullable'], $field);
            $this->assertNull($columns[$field]['default'], $field);
        }
    }
}
