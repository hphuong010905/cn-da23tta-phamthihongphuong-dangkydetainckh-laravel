@props(['recentNotifications', 'unreadCount' => 0, 'mobile' => false])

<details @class(['w-full min-w-0' => $mobile, 'relative shrink-0' => ! $mobile])>
    <summary @class([
        'flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-site-footer transition-colors hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 [&::-webkit-details-marker]:hidden',
        'absolute right-28 top-0' => $mobile,
    ]) aria-label="Thông báo{{ $unreadCount > 0 ? ': '.$unreadCount.' chưa đọc' : '' }}">
        <span class="flex items-center gap-2">
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
            </svg>
            @if ($mobile)<span>Thông báo</span>@else<span class="sr-only">Thông báo</span>@endif
        </span>
        @if ($unreadCount > 0)
            <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-blue-700 px-1.5 py-0.5 text-xs font-bold text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </summary>

    <div @class([
        'z-30 rounded-xl border border-slate-200 bg-white p-3 text-slate-800 shadow-lg',
        'mt-14 w-full' => $mobile,
        'absolute right-0 top-full mt-2 w-[min(24rem,calc(100vw-2rem))]' => ! $mobile,
    ])>
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
            <h2 class="text-sm font-bold text-site-footer">Thông báo gần đây</h2>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600">Đánh dấu tất cả đã đọc</button>
                </form>
            @endif
        </div>

        <div class="max-h-[55dvh] space-y-2 overflow-y-auto py-2">
            @forelse ($recentNotifications as $notification)
                @php($type = \App\Enums\InAppNotificationType::tryFrom($notification->type))
                <article @class([
                    'min-w-0 rounded-lg border p-3',
                    'border-blue-200 bg-blue-50' => $notification->unread(),
                    'border-slate-200 bg-slate-50' => $notification->read(),
                ])>
                    <p class="flex items-center gap-2 text-xs font-semibold text-blue-800">
                        @if ($notification->unread())<span class="size-2 shrink-0 rounded-full bg-blue-600" aria-hidden="true"></span>@endif
                        {{ $type?->label() ?? 'Thông báo' }}
                    </p>
                    <h3 class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Thông báo' }}</h3>
                    <p class="mt-1 break-words text-xs leading-5 text-slate-700">{{ $notification->data['message'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $notification->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                            @csrf
                            <button type="submit" class="min-h-9 rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">Mở nội dung</button>
                        </form>
                        @if ($notification->unread())
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="min-h-9 rounded-lg px-2 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-100">Đánh dấu đã đọc</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="px-2 py-5 text-center text-sm text-slate-600">Chưa có thông báo.</p>
            @endforelse
        </div>

        <a href="{{ route('notifications.index') }}" class="block rounded-lg border-t border-slate-200 px-2 py-3 text-center text-sm font-semibold text-blue-700 hover:bg-blue-50">Xem tất cả</a>
    </div>
</details>
