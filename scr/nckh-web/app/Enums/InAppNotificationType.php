<?php

namespace App\Enums;

enum InAppNotificationType: string
{
    case ProjectSubmitted = 'project_submitted';
    case SupplementationRequested = 'supplementation_requested';
    case ProjectRevisionSubmitted = 'project_revision_submitted';
    case ProjectReceived = 'project_received';
    case ReviewScheduled = 'review_scheduled';
    case ReviewRescheduled = 'review_rescheduled';
    case ReviewCancelled = 'review_cancelled';
    case LecturerApproved = 'lecturer_approved';
    case ReviewResultPublished = 'review_result_published';
    case PostReviewRequestPublished = 'post_review_request_published';
    case PostReviewProposalSubmitted = 'post_review_proposal_submitted';
    case PostReviewProposalInspected = 'post_review_proposal_inspected';

    public function label(): string
    {
        return match ($this) {
            self::ProjectSubmitted => 'Hồ sơ mới',
            self::SupplementationRequested => 'Yêu cầu bổ sung',
            self::ProjectRevisionSubmitted => 'Hồ sơ bổ sung',
            self::ProjectReceived => 'Tiếp nhận hồ sơ',
            self::ReviewScheduled => 'Lịch thẩm định',
            self::ReviewRescheduled => 'Đổi lịch thẩm định',
            self::ReviewCancelled => 'Hủy lịch thẩm định',
            self::LecturerApproved => 'Tài khoản giảng viên',
            self::ReviewResultPublished => 'Kết quả thẩm định',
            self::PostReviewRequestPublished => 'Hoàn thiện thuyết minh',
            self::PostReviewProposalSubmitted, self::PostReviewProposalInspected => 'Hồ sơ hoàn thiện',
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::ProjectSubmitted => 'Có hồ sơ đề tài mới',
            self::SupplementationRequested => 'Hồ sơ cần bổ sung',
            self::ProjectRevisionSubmitted => 'Sinh viên đã nộp hồ sơ bổ sung',
            self::ProjectReceived => 'Hồ sơ đã được tiếp nhận',
            self::ReviewScheduled => 'Đã có lịch thẩm định',
            self::ReviewRescheduled => 'Lịch thẩm định đã thay đổi',
            self::ReviewCancelled => 'Lịch thẩm định đã hủy',
            self::LecturerApproved => 'Tài khoản giảng viên đã được xác nhận',
            self::ReviewResultPublished => 'Đã công bố kết quả thẩm định',
            self::PostReviewRequestPublished => 'Yêu cầu hoàn thiện thuyết minh',
            self::PostReviewProposalSubmitted => 'Có bản thuyết minh hoàn thiện chờ kiểm tra',
            self::PostReviewProposalInspected => 'Bản thuyết minh hoàn thiện đã được kiểm tra',
        };
    }

    public function message(?int $projectId): string
    {
        if ($this === self::LecturerApproved) {
            return 'Bạn có thể truy cập khu vực dành cho giảng viên.';
        }

        return match ($this) {
            self::ProjectSubmitted => "Hồ sơ #{$projectId} đã được gửi. Mở hồ sơ để xem chi tiết.",
            self::SupplementationRequested => "Hồ sơ #{$projectId} có yêu cầu bổ sung. Mở hồ sơ để xem nội dung.",
            self::ProjectRevisionSubmitted => "Hồ sơ #{$projectId} đã có bản bổ sung mới.",
            self::ProjectReceived => "Hồ sơ #{$projectId} đã được cán bộ NCKH tiếp nhận.",
            self::ReviewScheduled => "Hồ sơ #{$projectId} đã có lịch thẩm định. Mở hồ sơ để xem thời gian và địa điểm.",
            self::ReviewRescheduled => "Lịch thẩm định của hồ sơ #{$projectId} đã thay đổi. Mở hồ sơ để xem lịch mới.",
            self::ReviewCancelled => "Lịch thẩm định của hồ sơ #{$projectId} đã bị hủy.",
            self::ReviewResultPublished => 'Hồ sơ đề tài của bạn đã có kết quả hội đồng được công bố. Nhấn để xem chi tiết.',
            self::PostReviewRequestPublished => "Hồ sơ #{$projectId} có yêu cầu hoàn thiện thuyết minh sau hội đồng. Mở hồ sơ để xem nội dung.",
            self::PostReviewProposalSubmitted => "Hồ sơ #{$projectId} có lượt nộp hoàn thiện mới. Mở hồ sơ để kiểm tra.",
            self::PostReviewProposalInspected => "Hồ sơ #{$projectId} đã có kết quả kiểm tra bản thuyết minh hoàn thiện.",
            self::LecturerApproved => '',
        };
    }

    public function action(): string
    {
        return match ($this) {
            self::ProjectSubmitted, self::ProjectRevisionSubmitted, self::PostReviewProposalSubmitted => 'staff_project',
            self::SupplementationRequested, self::ProjectReceived,
            self::ReviewScheduled, self::ReviewRescheduled, self::ReviewCancelled,
            self::ReviewResultPublished, self::PostReviewRequestPublished, self::PostReviewProposalInspected => 'student_project',
            self::LecturerApproved => 'lecturer_home',
        };
    }
}
