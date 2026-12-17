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
    case AssignmentPublished = 'assignment_published';
    case ContractPublished = 'contract_published';
    case ExecutionStarted = 'execution_started';
    case PlanSubmitted = 'plan_submitted';
    case PlanReviewed = 'plan_reviewed';
    case MilestoneUpdated = 'milestone_updated';
    case MilestoneReviewed = 'milestone_reviewed';
    case ProgressPeriodPublished = 'progress_period_published';
    case ProgressPeriodCancelled = 'progress_period_cancelled';
    case ProgressReportSubmitted = 'progress_report_submitted';
    case ProgressReportReviewed = 'progress_report_reviewed';
    case ProgressReportReady = 'progress_report_ready';
    case ExtensionSubmitted = 'extension_submitted';
    case ExtensionReviewed = 'extension_reviewed';
    case ExtensionPublished = 'extension_published';
    case AcceptanceSubmitted = 'acceptance_submitted';
    case AcceptanceReviewed = 'acceptance_reviewed';
    case AcceptanceInspected = 'acceptance_inspected';
    case AcceptanceScheduled = 'acceptance_scheduled';
    case AcceptancePublished = 'acceptance_published';
    case AcceptanceFinalSubmitted = 'acceptance_final_submitted';
    case AcceptanceFinalReviewed = 'acceptance_final_reviewed';
    case AcceptanceClosed = 'acceptance_closed';

    public function label(): string
    {
        return match ($this) {
            self::AcceptanceSubmitted, self::AcceptanceReviewed, self::AcceptanceInspected, self::AcceptanceScheduled,
            self::AcceptancePublished, self::AcceptanceFinalSubmitted, self::AcceptanceFinalReviewed, self::AcceptanceClosed => 'Nghiệm thu đề tài',
            self::ExtensionSubmitted, self::ExtensionReviewed, self::ExtensionPublished => 'Gia hạn đề tài',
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
            self::AssignmentPublished => 'Quyết định giao nhiệm vụ',
            self::ContractPublished => 'Hợp đồng',
            self::ExecutionStarted => 'Thực hiện đề tài',
            self::PlanSubmitted, self::PlanReviewed, self::MilestoneUpdated, self::MilestoneReviewed => 'Kế hoạch và mốc công việc',
            self::ProgressPeriodPublished, self::ProgressPeriodCancelled, self::ProgressReportSubmitted, self::ProgressReportReviewed, self::ProgressReportReady => 'Báo cáo tiến độ',
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::AcceptanceSubmitted => 'Có hồ sơ nghiệm thu chờ xác nhận',
            self::AcceptanceReviewed => 'GVHD đã xem xét hồ sơ nghiệm thu',
            self::AcceptanceInspected => 'Đã kiểm tra hồ sơ nghiệm thu',
            self::AcceptanceScheduled => 'Lịch nghiệm thu đã được cập nhật',
            self::AcceptancePublished => 'Đã công bố kết quả nghiệm thu',
            self::AcceptanceFinalSubmitted => 'Có đợt hoàn thiện sau nghiệm thu',
            self::AcceptanceFinalReviewed => 'Đã có kết luận hoàn thiện sau nghiệm thu',
            self::AcceptanceClosed => 'Đã ghi nhận đóng đề tài',
            self::ExtensionSubmitted => 'Có đơn gia hạn chờ GVHD xem xét',
            self::ExtensionReviewed => 'GVHD đã xem xét đơn gia hạn',
            self::ExtensionPublished => 'Đã công bố quyết định gia hạn',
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
            self::AssignmentPublished => 'Đã công bố quyết định giao nhiệm vụ',
            self::ContractPublished => 'Đã công bố hợp đồng',
            self::ExecutionStarted => 'Đề tài được xác nhận cho phép thực hiện',
            self::PlanSubmitted => 'Có kế hoạch chờ GVHD xem xét',
            self::PlanReviewed => 'GVHD đã xem xét kế hoạch',
            self::MilestoneUpdated => 'Có lượt cập nhật mốc công việc',
            self::MilestoneReviewed => 'GVHD đã phản hồi cập nhật mốc',
            self::ProgressPeriodPublished => 'Đã công bố kỳ báo cáo tiến độ',
            self::ProgressPeriodCancelled => 'Đã hủy kỳ báo cáo tiến độ',
            self::ProgressReportSubmitted => 'Có báo cáo tiến độ mới',
            self::ProgressReportReviewed => 'Báo cáo tiến độ đã có kết luận',
            self::ProgressReportReady => 'Báo cáo đã được GVHD xác nhận',
        };
    }

    public function message(?int $projectId): string
    {
        if ($this === self::LecturerApproved) {
            return 'Bạn có thể truy cập khu vực dành cho giảng viên.';
        }

        return match ($this) {
            self::AcceptanceSubmitted, self::AcceptanceReviewed, self::AcceptanceInspected, self::AcceptanceScheduled,
            self::AcceptancePublished, self::AcceptanceFinalSubmitted, self::AcceptanceFinalReviewed, self::AcceptanceClosed => 'Mở mục Nghiệm thu đề tài để xem chi tiết.',
            self::ExtensionSubmitted, self::ExtensionReviewed, self::ExtensionPublished => 'Mở mục Gia hạn đề tài để xem nội dung và căn cứ.',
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
            self::AssignmentPublished => 'Quyết định giao nhiệm vụ đã sẵn sàng trong mục Văn bản và thực hiện.',
            self::ContractPublished => 'Hợp đồng đã sẵn sàng trong mục Văn bản và thực hiện.',
            self::ExecutionStarted => 'Mở mục Văn bản và thực hiện để xem ngày bắt đầu và hạn thực hiện.',
            self::PlanSubmitted, self::PlanReviewed, self::MilestoneUpdated, self::MilestoneReviewed,
            self::ProgressPeriodPublished, self::ProgressPeriodCancelled, self::ProgressReportSubmitted, self::ProgressReportReviewed, self::ProgressReportReady => 'Mở mục Kế hoạch và tiến độ của đề tài để xem chi tiết.',
            self::LecturerApproved => '',
        };
    }

    public function action(): string
    {
        return match ($this) {
            self::AcceptanceSubmitted, self::AcceptanceReviewed, self::AcceptanceInspected, self::AcceptanceScheduled,
            self::AcceptancePublished, self::AcceptanceFinalSubmitted, self::AcceptanceFinalReviewed, self::AcceptanceClosed => 'project_acceptance',
            self::ExtensionSubmitted, self::ExtensionReviewed, self::ExtensionPublished => 'project_extensions',
            self::ProjectSubmitted, self::ProjectRevisionSubmitted, self::PostReviewProposalSubmitted => 'staff_project',
            self::SupplementationRequested, self::ProjectReceived,
            self::ReviewScheduled, self::ReviewRescheduled, self::ReviewCancelled,
            self::ReviewResultPublished, self::PostReviewRequestPublished, self::PostReviewProposalInspected => 'student_project',
            self::LecturerApproved => 'lecturer_home',
            self::AssignmentPublished, self::ContractPublished, self::ExecutionStarted => 'execution_documents',
            self::PlanSubmitted, self::PlanReviewed, self::MilestoneUpdated, self::MilestoneReviewed,
            self::ProgressPeriodPublished, self::ProgressPeriodCancelled, self::ProgressReportSubmitted, self::ProgressReportReviewed, self::ProgressReportReady => 'project_progress',
        };
    }
}
