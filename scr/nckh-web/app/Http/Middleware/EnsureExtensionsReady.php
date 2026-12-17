<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureExtensionsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Schema::hasColumn('project_extension_requests', 'supervisor_reviewed_by_user_id')
            && Schema::hasColumn('project_extension_decisions', 'exception_reason'), 503, 'Nghiệp vụ gia hạn chưa sẵn sàng.');

        return $next($request);
    }
}
