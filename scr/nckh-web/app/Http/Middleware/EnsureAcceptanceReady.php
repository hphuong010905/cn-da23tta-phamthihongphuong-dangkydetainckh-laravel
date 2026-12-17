<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureAcceptanceReady
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Schema::hasColumn('project_acceptance_requests', 'authorization_decision_link_id')
            && Schema::hasColumn('project_acceptance_documents', 'finalization_submission_event_id')
            && Schema::hasColumn('project_acceptance_results', 'finalization_due_at')
            && Schema::hasColumn('project_lifecycle_events', 'decision_link_id'), 503, 'Nghiệp vụ nghiệm thu chưa sẵn sàng.');

        return $next($request);
    }
}
