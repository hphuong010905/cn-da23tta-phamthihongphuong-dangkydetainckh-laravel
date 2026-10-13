@extends('layouts.app')

@section('title', 'Hồ sơ minh họa')

@section('content')
    <div class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Không gian nghiên cứu</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">Hồ sơ minh họa</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Danh sách giả định để xem thử cách trình bày thông tin đề tài.</p>
    </div>

    <x-prototype.notice />

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="projects-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h2 id="projects-title" class="text-base font-semibold text-slate-900">Danh sách hồ sơ mẫu</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">Tên, lĩnh vực và nhóm bên dưới đều là dữ liệu minh họa.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ count($sampleProjects) }} hồ sơ mẫu</span>
                <a href="{{ route('prototype.projects.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-150 hover:bg-slate-700">
                    Đăng ký đề tài
                    <x-prototype.icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Bảng hồ sơ minh họa, có thể cuộn ngang trên màn hình nhỏ">
            <table class="w-full min-w-[580px] text-left text-sm">
                <caption class="sr-only">Hồ sơ giả định, không thể hiện trạng thái hay kết quả xét duyệt.</caption>
                <thead class="border-b border-slate-100 bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium sm:px-6">Đề tài</th>
                        <th scope="col" class="px-4 py-3 font-medium">Lĩnh vực minh họa</th>
                        <th scope="col" class="px-5 py-3 font-medium sm:px-6">Nhóm minh họa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($sampleProjects as $project)
                        <tr class="hover:bg-slate-50/70">
                            <th scope="row" class="px-5 py-5 font-normal sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500"><x-prototype.icon name="file" /></span>
                                    <div>
                                        <p class="max-w-sm leading-6 font-semibold text-slate-800">{{ $project['title'] }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $project['code'] }} · Dữ liệu minh họa</p>
                                    </div>
                                </div>
                            </th>
                            <td class="px-4 py-5 leading-6 text-slate-500">{{ $project['field'] }}</td>
                            <td class="px-5 py-5 whitespace-nowrap text-slate-500 sm:px-6">{{ $project['group'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
