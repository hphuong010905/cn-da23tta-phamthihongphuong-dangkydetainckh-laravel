@extends('layouts.portal')

@section('title', 'Thông báo')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Tài khoản của tôi</p>
            <h1 class="mt-1 text-2xl font-bold text-site-footer sm:text-3xl">Thông báo</h1>
            <p class="mt-2 text-sm text-slate-600">Các cập nhật được ghi nhận trong ứng dụng dành cho tài khoản của bạn.</p>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="min-h-11 rounded-lg border border-blue-300 bg-white px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">Đánh dấu tất cả đã đọc</button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $notification)
            @php($type = \App\Enums\InAppNotificationType::tryFrom($notification->type))
            <article @class([
                'min-w-0 rounded-xl border p-4 shadow-sm sm:p-5',
                'border-blue-200 bg-blue-50' => $notification->unread(),
                'border-slate-200 bg-white' => $notification->read(),
            ])>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="flex items-center gap-2 text-xs font-bold text-blue-800">
                        @if ($notification->unread())<span class="size-2 shrink-0 rounded-full bg-blue-600" aria-hidden="true"></span>@endif
                        {{ $type?->label() ?? 'Thông báo' }}
                        <span class="font-normal text-slate-600">· {{ $notification->unread() ? 'Chưa đọc' : 'Đã đọc' }}</span>
                    </p>
                    <time class="text-xs text-slate-600" datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</time>
                </div>
                <h2 class="mt-2 break-words text-base font-bold text-slate-900">{{ $notification->data['title'] ?? 'Thông báo' }}</h2>
                <p class="mt-1 break-words text-sm leading-6 text-slate-700">{{ $notification->data['message'] ?? '' }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                        @csrf
                        <button type="submit" class="min-h-10 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Mở nội dung</button>
                    </form>
                    @if ($notification->unread())
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="min-h-10 rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100">Đánh dấu đã đọc</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
                <p class="font-semibold text-site-footer">Chưa có thông báo</p>
                <p class="mt-2 text-sm text-slate-600">Các cập nhật liên quan sẽ xuất hiện tại đây sau khi được ghi nhận.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $notifications->links() }}</div>
@endsection
