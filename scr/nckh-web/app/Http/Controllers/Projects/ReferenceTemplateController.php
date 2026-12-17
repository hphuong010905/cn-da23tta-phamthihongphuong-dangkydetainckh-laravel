<?php

namespace App\Http\Controllers\Projects;

use App\Actions\Projects\ManageReferenceTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\StoreReferenceTemplateRequest;
use App\Models\ReferenceTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReferenceTemplateController extends Controller
{
    public function index(): View
    {
        $templates = ReferenceTemplate::publicationReady()
            ? ReferenceTemplate::published()->orderBy('category')->orderBy('template_name')->orderBy('id')->paginate(20)
            : collect();

        return view('reference-templates.index', compact('templates'));
    }

    public function download(int $template): StreamedResponse
    {
        abort_unless(ReferenceTemplate::publicationReady(), 404);

        return $this->stream(ReferenceTemplate::published()->findOrFail($template));
    }

    public function manage(): View
    {
        $this->ensureReady();

        $groups = ReferenceTemplate::query()->select('template_code')->groupBy('template_code')->orderBy('template_code')->paginate(20);
        $versionsByCode = ReferenceTemplate::with(['uploader', 'publisher', 'retirer'])
            ->whereIn('template_code', $groups->pluck('template_code'))->latest('version_number')->get()->groupBy('template_code');

        return view('reference-templates.manage', compact('groups', 'versionsByCode'));
    }

    public function store(StoreReferenceTemplateRequest $request, ManageReferenceTemplate $actions): RedirectResponse
    {
        $this->ensureReady();
        $actions->store($request->user(), $request->safe()->except('file'), $request->file('file'));

        return back()->with('status', 'Đã lưu phiên bản biểu mẫu. Phiên bản này đang chờ công bố.');
    }

    public function update(StoreReferenceTemplateRequest $request, int $template, ManageReferenceTemplate $actions): RedirectResponse
    {
        $this->ensureReady();
        $actions->update($request->user(), ReferenceTemplate::findOrFail($template), $request->safe()->except('file'), $request->file('file'));

        return back()->with('status', $request->hasFile('file')
            ? 'Đã cập nhật biểu mẫu và tạo phiên bản mới chờ công bố.'
            : 'Đã cập nhật thông tin biểu mẫu.');
    }

    public function publish(Request $request, int $template, ManageReferenceTemplate $actions): RedirectResponse
    {
        $this->ensureReady();
        $actions->publish($request->user(), ReferenceTemplate::findOrFail($template));

        return back()->with('status', 'Đã công bố phiên bản biểu mẫu.');
    }

    public function unpublish(Request $request, int $template, ManageReferenceTemplate $actions): RedirectResponse
    {
        $this->ensureReady();
        $actions->unpublish($request->user(), ReferenceTemplate::findOrFail($template));

        return back()->with('status', 'Đã ngừng công bố phiên bản biểu mẫu.');
    }

    public function destroy(Request $request, int $template, ManageReferenceTemplate $actions): RedirectResponse
    {
        $this->ensureReady();
        $actions->archive($request->user(), ReferenceTemplate::findOrFail($template));

        return back()->with('status', 'Đã xóa biểu mẫu khỏi danh sách công khai và giữ lại lịch sử.');
    }

    public function downloadManaged(int $template): StreamedResponse
    {
        $this->ensureReady();

        return $this->stream(ReferenceTemplate::findOrFail($template));
    }

    private function stream(ReferenceTemplate $template): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($template->stored_path), 404);

        return $disk->download($template->stored_path, $template->original_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $template->mime_type,
        ]);
    }

    private function ensureReady(): void
    {
        abort_unless(ReferenceTemplate::publicationReady(), 503, 'Chức năng biểu mẫu đang chờ cập nhật.');
    }
}
