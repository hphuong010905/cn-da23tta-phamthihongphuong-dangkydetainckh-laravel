<?php

namespace App\Http\Middleware;

use App\Support\PostReviewWorkflow;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureExecutionDocumentsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            Schema::hasTable('project_decision_projects')
            && Schema::hasColumns('project_contracts', ['published_at', 'published_by_user_id'])
            && Schema::hasColumn('project_lifecycle_events', 'contract_id')
            && app(PostReviewWorkflow::class)->ready(),
            503,
            'Quản lý quyết định và hợp đồng chưa sẵn sàng. Vui lòng thử lại sau.',
        );

        return $next($request);
    }
}
