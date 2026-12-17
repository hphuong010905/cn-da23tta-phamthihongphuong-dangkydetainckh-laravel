# Checkpoint 17/12/2026 — Khóa kết quả xét duyệt và nghiệm thu sau công bố

## Quyết định và triển khai

- BE-04B và BE-08 cho cán bộ ghi nhận kết quả chính thức và sửa trên cùng bản ghi chưa công bố. Việc công bố cần xác nhận rằng kết quả sẽ bị khóa. Backend khóa theo đề tài trong giao dịch và từ chối chỉnh sửa, công bố lại hoặc ghi bản thay thế cho cùng lần xử lý. Route hiệu chỉnh BE-04B đã được gỡ. BE-08 tách ghi lần đầu và chỉnh sửa bản đang chuẩn bị.
- Với dữ liệu cũ, bản đã công bố mới nhất là căn cứ hiện hành. Bản hiệu chỉnh cũ chưa công bố chỉ để tra cứu nội bộ. Cơ chế dọn chứng cứ BE-04B giữ lại cả chứng cứ chờ xử lý nếu thuộc bản đã khóa hoặc lịch sử.
- Giữ quyền lập yêu cầu hoàn thiện thay thế từ căn cứ công bố đã tồn tại trong lịch sử và tính lượt theo cùng vòng. Luồng quyết định giao nhiệm vụ, hoàn thiện sau nghiệm thu và mở lượt nghiệm thu lại bằng văn bản có thẩm quyền tiếp tục hoạt động.
- Hai lược đồ cán bộ quản lý NCKH phần 1 và 2 được ghi dưới dạng Mermaid trong [đặc tả Use Case](../setup/analysis/AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md). Workspace không có tệp sơ đồ nguồn riêng để chỉnh trực tiếp.
- Không có migration mới. Kiểm tra chỉ đọc MySQL thật cho kết quả **0 bản hiệu chỉnh chưa công bố tại BE-04B** và **0 tại BE-08**. Giữ bản ghi, cấu trúc và tệp lịch sử.

## Kiểm thử

- **275 PHPUnit tests, 4.105 assertions**, không có lỗi hoặc kiểm thử thất bại. SQLite in-memory và private storage biệt lập. Kiểm tra sửa trước công bố, xác nhận công bố, khóa sau công bố, quyền truy cập, tệp chứng cứ, căn cứ kết quả cho BE-04C/BE-05 và nghiệm thu lại với kết quả mới đủ thẩm quyền. Bộ chạy còn bao gồm tiến độ và gia hạn.
- Cập nhật một assertion trang public để phản ánh liên kết biểu mẫu đã có từ BR-XN-18. Thay đổi này chỉ nằm trong kiểm thử.
- Kiểm tra route xác nhận hai route PATCH cho bản chưa công bố và route hiệu chỉnh cũ đã bị gỡ. PHP lint, Blade cache, Vite build, SHA-256 bộ thiết kế V2 và kiểm tra Git diff đều đạt.
- 135 tệp đã stage từ lượt trước giữ nguyên trong index. Thay đổi của lượt này nằm ở working tree.

## Danh sách tệp thay đổi

### Mã nguồn và giao diện

- `scr/nckh-web/app/Actions/Projects/AddReviewResultAttachments.php`
- `scr/nckh-web/app/Actions/Projects/CreatePostReviewRequest.php`
- `scr/nckh-web/app/Actions/Projects/FinalizePendingReviewResultAttachment.php`
- `scr/nckh-web/app/Actions/Projects/PublishPostReviewRequest.php`
- `scr/nckh-web/app/Actions/Projects/PublishProjectReviewResult.php`
- `scr/nckh-web/app/Actions/Projects/RecordProjectReviewResult.php`
- `scr/nckh-web/app/Actions/Projects/RecordReviewMinute.php`
- `scr/nckh-web/app/Actions/Projects/RemoveReviewResultAttachment.php`
- `scr/nckh-web/app/Http/Controllers/Projects/AcceptanceController.php`
- `scr/nckh-web/app/Http/Controllers/SchoolStaff/ProjectController.php`
- `scr/nckh-web/app/Http/Controllers/SchoolStaff/ProjectReviewResultController.php`
- `scr/nckh-web/app/Http/Controllers/SchoolStaff/ReviewMinuteController.php`
- `scr/nckh-web/app/Http/Requests/Projects/AcceptanceRequest.php`
- `scr/nckh-web/app/Http/Requests/SchoolStaff/CorrectReviewResultRequest.php` (gỡ)
- `scr/nckh-web/app/Http/Requests/SchoolStaff/PublishReviewResultRequest.php`
- `scr/nckh-web/app/Http/Requests/SchoolStaff/StoreReviewResultRequest.php`
- `scr/nckh-web/app/Models/ProjectAcceptanceResult.php`
- `scr/nckh-web/app/Models/ProjectReviewResult.php`
- `scr/nckh-web/app/Services/Projects/ProjectAcceptance.php`
- `scr/nckh-web/app/Support/PostReviewWorkflow.php`
- `scr/nckh-web/resources/views/components/projects/extension-note.blade.php`
- `scr/nckh-web/resources/views/projects/acceptance/result.blade.php`
- `scr/nckh-web/resources/views/projects/acceptance/staff-application.blade.php`
- `scr/nckh-web/resources/views/school-staff/projects/partials/history-review-results.blade.php`
- `scr/nckh-web/resources/views/school-staff/projects/partials/post-review.blade.php`
- `scr/nckh-web/resources/views/school-staff/projects/partials/review-result-attachments.blade.php`
- `scr/nckh-web/resources/views/school-staff/projects/partials/review-result-form.blade.php`
- `scr/nckh-web/resources/views/school-staff/projects/partials/review-results.blade.php`
- `scr/nckh-web/resources/views/school-staff/projects/show.blade.php`
- `scr/nckh-web/routes/web.php`

### Kiểm thử

- `scr/nckh-web/tests/Feature/Projects/Be04cCompletionTest.php`
- `scr/nckh-web/tests/Feature/Projects/ExecutionDocumentsTest.php`
- `scr/nckh-web/tests/Feature/Projects/ProjectAcceptanceTest.php`
- `scr/nckh-web/tests/Feature/PublicHomeTest.php`
- `scr/nckh-web/tests/Feature/SchoolStaff/Be04cStaffWorkflowTest.php`
- `scr/nckh-web/tests/Feature/SchoolStaff/ProjectDetailInterfaceTest.php`
- `scr/nckh-web/tests/Feature/SchoolStaff/ProjectReviewResultAttachmentTest.php`
- `scr/nckh-web/tests/Feature/SchoolStaff/ProjectReviewResultTest.php`

### Tài liệu

- `progress-report/2026-12-05-be-04c-uat.md`
- `progress-report/2026-12-16-be-04bc-qa.md`
- `progress-report/2026-12-16-be-08.md`
- `progress-report/2026-12-17-lock-published-results.md` (mới)
- `progress-report/KE_HOACH_TRIEN_KHAI_THEO_GIAI_DOAN.md`
- `setup/analysis/03_MA_TRAN_PHAN_QUYEN_v0.2.md`
- `setup/analysis/05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md`
- `setup/analysis/AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md`
- `setup/analysis/AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md`
- `setup/design/NCKH_DESIGN_V2/SHA256SUMS.txt`
- `setup/design/NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md`
