# Phân loại sản phẩm, thống kê và kết xuất XLSX

**Checkpoint 24/12/2026.** Phạm vi theo FR-16 và yêu cầu phân loại sản phẩm khi gửi thuyết minh. Dữ liệu kiểm thử được tạo riêng.

## Nghiệp vụ đã triển khai

| Vai trò | Điểm vào | Phạm vi |
|---|---|---|
| Sinh viên | `/app/student`, `/app/student/projects/create` | Chỉ số về dự án tham gia, phân biệt chủ nhiệm và thành viên. Công việc và kỳ sắp đến hạn của chủ nhiệm. Khai báo nhiều loại sản phẩm khi đăng ký và cập nhật theo bản nộp bổ sung hoặc hoàn thiện. |
| GVHD | `/app/lecturer/statistics` | Các đề tài có quan hệ hướng dẫn, chỉ số và nhóm sản phẩm, hàng chờ xem xét tiến độ và xuất danh sách XLSX. Danh sách văn bản đề tài hướng dẫn có lọc sản phẩm. |
| Cán bộ NCKH | `/app/school-staff/statistics` | Bốn nhóm đăng ký và xét duyệt, sản phẩm, tiến độ, nghiệm thu. Bộ lọc năm hoặc khoảng ngày đăng ký, trạng thái, giai đoạn, sản phẩm, người tham gia, kết quả công bố và kỳ tiến độ. |
| Quản trị viên | `/app/admin/accounts` | Thống kê tài khoản và xuất danh sách theo vai trò, hoạt động, xác minh, phê duyệt giảng viên, họ tên và email. |

Cán bộ xuất năm tệp XLSX gồm danh sách đề tài đăng ký, tổng hợp kết quả xét duyệt, tổng hợp tiến độ thực hiện, tổng hợp kết quả nghiệm thu và thống kê sản phẩm. BM11 được đối chiếu ở các cột đề tài, chủ nhiệm, kết quả và kết luận. BM15 được đối chiếu ở các cột đề tài, thời gian thực hiện, gia hạn và ghi chú. Hai báo cáo dùng trường có trong hệ thống, bỏ các mục hành chính hoặc tài chính nằm ngoài phạm vi. Các tệp là bản trích xuất tham khảo, gồm thời điểm tạo, phạm vi, điều kiện lọc và số liệu tổng hợp.

XLSX được tạo bằng ZIP và XML theo cấu trúc Office Open XML, qua các extension PHP có sẵn. Giá trị văn bản được ghi kiểu chuỗi, kể cả giá trị bắt đầu bằng ký tự công thức. Báo cáo không để lại bản sao trong thư mục công khai. Bộ lọc và tập dữ liệu dùng chung cho hiển thị và kết xuất, chỉ phân trang phần hiển thị.

## Căn cứ số liệu và dữ liệu

- Đăng ký mới chọn ít nhất một trong tám loại sản phẩm khi schema sẵn sàng. Số lượng dự kiến có thể bỏ trống. Đề tài có nhiều loại được tính vào từng loại, tổng chỉ tính một đề tài.
- Phân loại ưu tiên thuyết minh được ghi làm căn cứ giao nhiệm vụ, sau đó đến căn cứ hoàn thiện được chấp nhận hoặc miễn hoàn thiện, bản được xét duyệt, hoặc bản hiện hành khi chưa có kết quả. GVHD chỉ thấy phân loại theo phiên bản được phép chia sẻ. Hồ sơ có dữ liệu NULL hiển thị Chưa phân loại.
- Các báo cáo đề tài lọc theo ngày đăng ký, mặc định năm hiện tại. Bộ lọc kỳ có thể chọn tháng trong kỳ hoặc mã kỳ cụ thể. Một đề tài có thể vừa có kỳ đã nộp vừa có kỳ chưa nộp. Kỳ đã công bố rồi hủy được ghi nhận riêng. Chỉ kỳ đã công bố, chưa hủy và chưa có lượt nộp mới được tính quá hạn.
- Chỉ đếm kết quả đã công bố theo căn cứ hiện hành. Đã hoàn thành được xác định bằng giai đoạn. Tiến độ dùng hạn hiện hành sau gia hạn.

Migration `2026_12_24_000001_add_product_classifications_to_project_documents_table.php` bổ sung `project_documents.product_classifications` JSON nullable. Bản cũ giữ NULL. Không thêm bảng, không sửa migration đã chạy. MySQL vận hành chỉ sử dụng được trường phân loại sau khi migration được phê duyệt và áp dụng. SQL bàn giao và mô hình PowerDesigner được giữ tại mốc hiện có.

## Kiểm thử

- MySQL 8.0.30 biệt lập. Dựng mới và nâng cấp 48 → 50 migration đều đạt 44 bảng, cùng schema cột. Dữ liệu mẫu trước nâng cấp được giữ, trường cũ giữ NULL và truy vấn JSON hoạt động.
- Chrome biệt lập tại 390, 768, 1366, 1920 px. Đã đăng nhập bốn vai trò, kiểm tra trang chính và trang liên quan, kiểm tra tràn ngang, thử chọn phân loại, chuyển tab, lọc và tải tệp. Đọc được XML dữ liệu của ba tệp tải qua trình duyệt với tiếng Việt.
- PHPUnit SQLite in-memory đạt **296 test, 4.569 assertion**. Năm ca phân loại, phiên bản, thống kê, phạm vi và kết xuất chạy lại trên MySQL 8.0.30 biệt lập đạt **109 assertion**. Microsoft Excel mở được ba tệp tải mẫu của ba vai trò có quyền xuất. Xét duyệt, tiến độ, nghiệm thu, sản phẩm và đăng ký đều có kiểm thử nội dung XLSX.
- PHP lint, Blade cache, Vite build, 130 route ứng dụng và `git diff --check` đạt. MySQL vận hành chưa mở cổng 3306 khi đối chiếu lượt này, nên chỉ tham chiếu checkpoint gần nhất 49 migration đã chạy. Migration 24/12 chưa được áp dụng vào cơ sở dữ liệu thật.

## Checkpoint MySQL và SQL bàn giao ngày 28/12/2026

- Áp dụng riêng migration `2026_12_24_000001_add_product_classifications_to_project_documents_table.php` ở batch 19 trên MySQL 8.0.30. Sau nâng cấp có **51 Ran, 0 Pending**, **44 bảng** và **472 cột**.
- Laravel trả HTTP 503 trong thời gian bảo trì. Trước khi nâng cấp, đã sao lưu cấu trúc và dữ liệu MySQL cùng toàn bộ `storage/app` rồi kiểm chứng phục hồi trên MySQL biệt lập. Đối chiếu trước và sau giữ nguyên nội dung **156 bản ghi ngoài bảng migration** và SHA-256 của **29 tệp storage**, gồm cả 3 tệp placeholder.
- Bản SQL cấu trúc mới được xuất trực tiếp từ schema vận hành, gồm 36 bảng nghiệp vụ và 8 bảng kỹ thuật. SQL bàn giao chỉ chứa DDL. Bản sao đầy đủ và manifest được lưu bên ngoài repository.
- Ứng dụng đã rời chế độ bảo trì. Các đề tài cũ giữ giá trị NULL cho phân loại. Xem [hướng dẫn cài mới](../setup/database/README.md) để dựng lại schema ở cùng mốc.

## Tệp thuộc lượt triển khai

Danh sách dưới đây phân biệt thay đổi FR-16 với các thay đổi hồ sơ cá nhân và giao diện đã có trong working tree trước lượt này. Một số tệp dùng chung có cả hai nhóm diff. Git HEAD lúc kiểm tra là `29f9cda`, staging rỗng.

**Theo đường dẫn từ `scr/nckh-web`**

- `app/Actions/Projects/SubmitProject.php`, `SubmitProjectRevision.php`, `SubmitPostReviewProposal.php`.
- `app/Enums/ResearchProductType.php`, `app/Models/ProjectDocument.php`, `app/Models/ProjectMilestoneUpdate.php`.
- `app/Http/Controllers/Accounts/AccountStatusController.php`, `app/Http/Controllers/Auth/RoleHomeController.php`, `app/Http/Controllers/Projects/ExecutionDocumentController.php`, `app/Http/Controllers/Projects/ResearchStatisticsController.php`, `app/Http/Controllers/SchoolStaff/ProjectController.php`, `app/Http/Controllers/Student/ProjectController.php`, `app/Http/Controllers/Student/ProjectRevisionController.php`.
- `app/Http/Requests/Accounts/AccountStatusFilterRequest.php`, `app/Http/Requests/Projects/StatisticsFilterRequest.php`, `app/Http/Requests/Student/StoreProjectRequest.php`, `SubmitProjectRevisionRequest.php`, `StorePostReviewSubmissionRequest.php`, `ValidatesProductClassifications.php`.
- `app/Services/Projects/ProposalClassifications.php`, `ResearchStatistics.php`, `StudentResearchOverview.php`, `app/Services/Reporting/AccountStatistics.php`, `ExcelDownload.php`.
- `database/migrations/2026_12_24_000001_add_product_classifications_to_project_documents_table.php` và `routes/web.php`.
- `resources/views/accounts/status/index.blade.php`, `resources/views/auth/role-home.blade.php`, `resources/views/components/site/header.blade.php`, `metrics.blade.php`, `product-filter.blade.php`, `product-form.blade.php`, `project-products.blade.php`.
- `resources/views/projects/execution/show.blade.php`, `supervised.blade.php`, `resources/views/projects/statistics/index.blade.php`, `resources/views/school-staff/projects/index.blade.php`, `resources/views/school-staff/projects/partials/overview.blade.php`.
- `resources/views/student/projects/create.blade.php`, `index.blade.php`, `show.blade.php`, `resources/views/student/projects/partials/post-review-form.blade.php`.
- `tests/Feature/Notifications/NotificationDispatchTest.php`, `tests/Feature/Projects/Be04cCompletionTest.php`, `ResearchStatisticsTest.php`, `tests/Feature/Student/ProjectRevisionTest.php`, `ProjectSubmissionTest.php`.

**Tài liệu trong Git root**

- `setup/analysis/AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md`, `AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md`, `03_MA_TRAN_PHAN_QUYEN_v0.2.md`, `05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md`.
- `setup/design/DOI_CHIEU_SCHEMA_NCKH_V2_2026-12-09.md` cập nhật phần bổ sung từ điển dữ liệu.
- `progress-report/KE_HOACH_TRIEN_KHAI_THEO_GIAI_DOAN.md`, `TINH_NANG_HE_THONG_NCKH_PHUC_VU_VIET_BAO_CAO.md` và báo cáo này.

## Nghiệm thu trên trình duyệt

1. **Sinh viên.** Mở trang chủ, đối chiếu số đề tài chủ nhiệm và thành viên. Thử chọn một và nhiều loại khi đăng ký trên dữ liệu thử. Sau khi được yêu cầu bổ sung, nộp tệp mới với phân loại khác rồi đối chiếu bản cũ. Kiểm tra trường hợp kỳ sắp đến hạn.
2. **GVHD.** Mở Thống kê, lọc theo giai đoạn, sản phẩm và chủ nhiệm. So sánh số hồ sơ với dữ liệu XLSX, kể cả khi danh sách có nhiều trang. Kiểm tra hồ sơ ngoài phạm vi không xuất hiện.
3. **Cán bộ.** Đổi giữa bốn nhóm thống kê, chọn loại sản phẩm hoặc kỳ cần xem. Kiểm tra kỳ đã hủy không tính quá hạn. Tải năm báo cáo và đối chiếu số liệu từ cùng bộ lọc.
4. **Quản trị viên.** Tại Trạng thái tài khoản, thử lọc kết hợp rồi xuất XLSX. Đối chiếu số tài khoản và cột được phép. Kiểm tra URL thống kê cán bộ bị từ chối khi đăng nhập với vai trò quản trị.
