<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureProgressReady
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Schema::hasColumn('project_lifecycle_events', 'contract_id')
            && Schema::hasColumn('project_progress_reports', 'plan_submission_event_id')
            && Schema::hasColumn('progress_report_periods', 'cancelled_by_user_id'), 503,
            'Kế hoạch và báo cáo tiến độ chưa sẵn sàng.');

        return $next($request);
    }
}
