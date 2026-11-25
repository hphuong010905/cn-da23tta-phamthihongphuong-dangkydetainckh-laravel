<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Actions\Projects\RecordReviewMinute;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\StoreReviewMinuteRequest;
use App\Models\ProjectReviewMinute;
use App\Models\ProjectReviewResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewMinuteController extends Controller
{
    public function create(): View
    {
        $this->ensureSchema();
        $results = ProjectReviewResult::query()
            ->with('project:id,title,status')
            ->whereHas('project', fn ($query) => $query->where('status', ProjectStatus::Received->value))
            ->where('version_number', function ($query) {
                $query->selectRaw('MAX(latest.version_number)')
                    ->from('project_review_results as latest')
                    ->whereColumn('latest.project_id', 'project_review_results.project_id');
            })
            ->orderByDesc('id')->get();

        return view('school-staff.review-minutes.create', compact('results'));
    }

    public function store(StoreReviewMinuteRequest $request, RecordReviewMinute $record): RedirectResponse
    {
        $this->ensureSchema();
        $minute = $record->handle($request->user(), $request->validated(), $request->file('minute_file'));

        return redirect()->route('school-staff.review-minutes.show', $minute)
            ->with('status', 'Đã lưu biên bản xét duyệt và liên kết các kết quả.');
    }

    public function show(int $minute): View
    {
        $this->ensureSchema();
        $minute = ProjectReviewMinute::query()->with(['recordedBy:id,name', 'resultLinks.result.project:id,title'])
            ->findOrFail($minute);

        return view('school-staff.review-minutes.show', compact('minute'));
    }

    public function download(int $minute): StreamedResponse
    {
        $this->ensureSchema();
        $minute = ProjectReviewMinute::findOrFail($minute);
        abort_unless(Storage::disk('local')->exists($minute->stored_path), 404);

        return Storage::disk('local')->download($minute->stored_path, $minute->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ensureSchema(): void
    {
        abort_unless(Schema::hasTable('project_review_minutes') && Schema::hasTable('project_review_minute_results'), 503,
            'Chức năng biên bản chưa sẵn sàng trên cơ sở dữ liệu này.');
    }
}
