<?php

namespace App\Services\Projects;

use App\Enums\ResearchProductType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDecision;
use App\Models\ProjectDocument;
use App\Models\ProjectLifecycleEvent;
use App\Support\PostReviewWorkflow;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ProposalClassifications
{
    public const UNCLASSIFIED = 'unclassified';

    public function __construct(private ExecutionDocuments $execution, private PostReviewWorkflow $workflow) {}

    public function forProjects(Collection $projects, UserRole $viewer): array
    {
        if ($projects->isEmpty() || ! ProjectDocument::supportsProductClassifications()) {
            return [];
        }

        $projects = new Collection($projects->map(fn (Project $project) => $project->withoutRelations())->all());
        $projects->load([
            'documents:id,project_id,version_number,product_classifications',
            'reviewResults' => fn ($query) => $query->whereHas('publication')->with('publication')
                ->orderByDesc('version_number')->limit(1),
            'assignmentLinks' => fn ($query) => $query
                ->whereHas('decision', fn ($decision) => $decision->where('decision_type', ProjectDecision::ASSIGNMENT))
                ->orderByDesc('id'),
            'lifecycleEvents' => fn ($query) => $query->where('event_type', ProjectLifecycleEvent::EXECUTION_STARTED)
                ->with('assignment')->orderByDesc('id')->limit(1),
        ]);

        return $projects->mapWithKeys(function (Project $project) use ($viewer) {
            $started = $project->lifecycleEvents->first();
            $assignment = $started ? $started->assignment : $project->assignmentLinks->first();
            $review = $project->reviewResults->first();
            $documentId = null;

            if ($assignment?->project_id === $project->id && $assignment->approved_document_id) {
                // A supervisor can report on the declared types, but an internal later version
                // becomes visible to them only when its assignment is published.
                if ($viewer === UserRole::Lecturer && ! $assignment->published_at
                    && $assignment->approved_document_id !== $review?->reviewed_document_id) {
                    return [$project->id => null];
                }
                $documentId = $assignment->approved_document_id;
            } elseif ($started) {
                return [$project->id => []];
            } elseif ($review) {
                $documentId = $this->workflow->isPublishedPass($project, $review)
                    ? ($this->execution->basis($project)['documentId'] ?? $review->reviewed_document_id)
                    : $review->reviewed_document_id;
                if ($viewer === UserRole::Lecturer && $documentId !== $review->reviewed_document_id) {
                    return [$project->id => null];
                }
            }

            $document = $documentId === null && ! $review
                ? $project->documents->sortByDesc('version_number')->first()
                : $project->documents->find($documentId);

            return [$project->id => $document?->product_classifications ?? []];
        })->all();
    }

    public function paginate(Builder $query, UserRole $viewer, ?string $filter, int $perPage): array
    {
        if ($filter === null) {
            $projects = $query->paginate($perPage)->withQueryString();

            return [$projects, $this->forProjects($projects->getCollection(), $viewer)];
        }

        $records = $query->get();
        $products = $this->forProjects($records, $viewer);
        $filtered = $records->filter(fn (Project $project) => self::matches(
            array_key_exists($project->id, $products) ? $products[$project->id] : [], $filter,
        ));
        $page = LengthAwarePaginator::resolveCurrentPage();
        $projects = (new LengthAwarePaginator($filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage,
            $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]))->withQueryString();

        return [$projects, $products];
    }

    public static function matches(?array $entries, ?string $type): bool
    {
        return $type === null || ($entries !== null && ($type === self::UNCLASSIFIED
            ? $entries === [] : in_array($type, array_column($entries, 'type'), true)));
    }

    public static function labels(?array $entries): array
    {
        if ($entries === null) {
            return ['Chưa công bố phân loại'];
        }

        return collect($entries)->map(fn (array $entry) => ResearchProductType::from($entry['type'])->label())->all();
    }
}
