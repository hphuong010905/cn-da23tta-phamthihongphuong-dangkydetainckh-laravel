<?php

namespace App\Support;

use App\Enums\ReviewScheduleEventType;
use App\Models\ProjectReviewScheduleEvent;
use Carbon\CarbonImmutable;

class ReviewResultSchedule
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function blockingReason(?ProjectReviewScheduleEvent $schedule): ?string
    {
        if ($schedule === null) {
            return 'Chưa có lịch thẩm định. Cần lập lịch trước khi ghi kết quả hội đồng.';
        }

        if ($schedule->event_type === ReviewScheduleEventType::Cancelled) {
            return 'Lịch thẩm định đã hủy. Cần lập lịch mới trước khi ghi kết quả hội đồng.';
        }

        if ($schedule->scheduled_at === null) {
            return 'Lịch thẩm định hiện hành không có thời gian hợp lệ.';
        }

        if (CarbonImmutable::now(self::TIMEZONE)->lessThan($schedule->scheduled_at)) {
            return 'Chưa đến thời điểm thẩm định theo lịch hiện hành.';
        }

        return null;
    }
}
