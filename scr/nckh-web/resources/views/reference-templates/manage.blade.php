@extends('layouts.portal')

@section('title', 'Quản lý biểu mẫu')

@section('content')
    <h1 class="text-2xl font-bold text-site-footer sm:text-3xl">Quản lý biểu mẫu</h1>

    @if ($errors->any())
        <ul class="mt-4 list-inside list-disc rounded-xl bg-red-50 p-4 text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <details class="my-5 rounded-xl border border-blue-200 bg-white p-4" @if (old('_template_form') === 'create') open @endif>
        <summary class="min-h-11 cursor-pointer py-2 font-semibold text-blue-700">Thêm biểu mẫu</summary>
        <form method="POST" action="{{ route('staff.templates.store') }}" enctype="multipart/form-data"
              class="mt-3 grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2">
            @csrf
            @include('reference-templates.fields', ['draft' => null, 'formKey' => 'create'])
            <div><button class="min-h-11 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Lưu biểu mẫu</button></div>
        </form>
    </details>

    <div class="mb-5 space-y-4">
        @forelse ($groups as $group)
            @php
                $versions = $versionsByCode->get($group->template_code, collect());
                $head = $versions->first();
            @endphp
            @continue($head === null)
            @php
                $published = $versions->first(fn ($version) => $version->isPublished());
                $visible = $published ?? $head;
                $latestPublishedNumber = $versions->first(fn ($version) => $version->published_at !== null)?->version_number ?? 0;
                $hasOpenVersions = $versions->contains(fn ($version) => $version->retired_at === null);
                $editKey = 'edit-'.$head->id;
            @endphp

            <article class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 [overflow-wrap:anywhere] sm:p-5">
                <header class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-slate-900">{{ $head->template_name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $head->template_code }} · {{ $head->category }}</p>
                    </div>
                    <span @class(['rounded-lg px-2 py-1 text-xs font-semibold',
                        'bg-emerald-50 text-emerald-800' => $published, 'bg-amber-50 text-amber-800' => ! $published])>
                        @if ($published)
                            Đang công bố · v{{ $published->version_number }}
                        @elseif ($hasOpenVersions)
                            Chưa công bố
                        @else
                            Đã lưu trữ
                        @endif
                    </span>
                </header>
                @if ($head->description)
                    <p class="mt-2 whitespace-pre-wrap text-sm text-slate-700">{{ $head->description }}</p>
                @endif
                @if ($head->retired_at === null && $head->version_number > $latestPublishedNumber)
                    <p class="mt-2 text-sm text-amber-800">Phiên bản {{ $head->version_number }} đang chờ công bố.</p>
                @endif

                <div class="my-3 flex flex-wrap items-center gap-2">
                    <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-3 text-sm font-semibold text-blue-700 hover:bg-blue-50"
                       href="{{ route('staff.templates.download', $visible) }}">Tải xuống v{{ $visible->version_number }}</a>
                    @if ($head->retired_at === null && $head->version_number > $latestPublishedNumber)
                        @include('reference-templates.publish-action', ['version' => $head])
                    @endif
                    @if ($published)
                        <form method="POST" action="{{ route('staff.templates.unpublish', $published) }}"
                            onsubmit="return window.confirm('Ngừng công bố phiên bản này? Người dùng sẽ không còn tải được tệp công khai.')">
                            @csrf
                            <button class="inline-flex min-h-11 items-center rounded-lg border border-amber-200 px-3 text-sm font-semibold text-amber-800 hover:bg-amber-50">Ngừng công bố</button>
                        </form>
                    @endif
                    @if ($hasOpenVersions)
                        <form method="POST" action="{{ route('staff.templates.destroy', $head) }}"
                            onsubmit="return window.confirm('Xóa biểu mẫu khỏi danh sách công khai? Các phiên bản và tệp vẫn được lưu trong lịch sử.')">
                            @csrf
                            @method('DELETE')
                            <button class="inline-flex min-h-11 items-center rounded-lg border border-red-200 px-3 text-sm font-semibold text-red-700 hover:bg-red-50">Xóa</button>
                        </form>
                    @endif
                </div>

                <details class="border-t border-slate-200" @if (old('_template_form') === $editKey) open @endif>
                    <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-blue-700">Chỉnh sửa</summary>
                    <form method="POST" action="{{ route('staff.templates.update', $head) }}" enctype="multipart/form-data"
                          class="mb-3 grid gap-4 rounded-lg bg-slate-50 p-3 sm:grid-cols-2">
                        @csrf
                        @method('PATCH')
                        @include('reference-templates.fields', ['draft' => $head, 'formKey' => $editKey])
                        <div><button class="min-h-11 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Lưu thay đổi</button></div>
                    </form>
                </details>

                <details class="border-t border-slate-200">
                    <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-blue-700">Lịch sử phiên bản ({{ $versions->count() }})</summary>
                    <ol class="space-y-2 text-sm">
                        @foreach ($versions as $version)
                            <li class="rounded-lg bg-slate-50 p-3">
                                <p class="font-semibold">Phiên bản {{ $version->version_number }} · {{ $version->original_name }}</p>
                                <p class="text-slate-600">{{ $version->uploader->name }} tải lên {{ $version->created_at?->format('H:i d/m/Y') }}</p>
                                @if ($version->published_at)
                                    <p class="text-slate-700">Công bố {{ $version->published_at->format('H:i d/m/Y') }} @if ($version->publisher) · {{ $version->publisher->name }} @endif</p>
                                @endif
                                @if ($version->retired_at)
                                    <p class="text-amber-800">{{ $version->published_at ? 'Ngừng công bố' : 'Lưu trữ' }} {{ $version->retired_at->format('H:i d/m/Y') }} @if ($version->retirer) · {{ $version->retirer->name }} @endif</p>
                                @elseif (! $version->published_at)
                                    <p class="text-amber-800">{{ $version->version_number > $latestPublishedNumber ? 'Chờ công bố' : 'Có bản công bố mới hơn' }}</p>
                                @endif
                                @if (! $version->is($visible))
                                    <a class="inline-flex min-h-11 items-center font-semibold text-blue-700 underline"
                                       href="{{ route('staff.templates.download', $version) }}">Tải xuống v{{ $version->version_number }}</a>
                                @endif
                                @if (! $version->is($head) && $version->retired_at === null && $version->version_number > $latestPublishedNumber)
                                    @include('reference-templates.publish-action', ['version' => $version])
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </details>
            </article>
        @empty
            <p class="text-slate-600">Chưa tải lên biểu mẫu.</p>
        @endforelse
    </div>

    {{ $groups->links() }}
@endsection
