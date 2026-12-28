# Đối chiếu thiết kế dữ liệu NCKH V2 với Laravel và MySQL

**Ngày kiểm tra 09/12/2026.** Git HEAD `7ceec14`, baseline V2 ngày 01/12/2026 và nhật ký nghiệp vụ ngày 09/12/2026. [README bộ V2](NCKH_DESIGN_V2/README.md) · [Nhật ký nghiệp vụ](NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md) · [Checklist nghiệm thu](../../progress-report/2026-12-05-be-04c-uat.md)

## Kết quả và cách kiểm tra

- SHA-256 khớp **8/8 tệp** trong manifest. PDM, DDL và JSON khớp danh mục **36 bảng, 398 cột, 36 PK, 38 UNIQUE, 95 FK, 104 index thường**. Đã so sánh tên và thứ tự cột, kiểu kể cả `UNSIGNED`, NULL, tự tăng, tập cột của khóa/index và cặp cột tham chiếu. DDL không đặt `DEFAULT` tường minh. PDM còn xác nhận 88 quan hệ `0..*` và 7 quan hệ `0..1`. LDM có 36 thực thể, 398 thuộc tính, 74 định danh, 95 quan hệ. CDM có 36 thực thể, 303 thuộc tính, 50 định danh, 95 quan hệ. Kiểm tra XML trực tiếp, chưa kiểm tra bố cục trên giao diện PowerDesigner. [JSON baseline](NCKH_DESIGN_V2/V2_SCHEMA_INDEX.json) · [Manifest](NCKH_DESIGN_V2/SHA256SUMS.txt)
- Từ điển có **398 thuộc tính V2**, **30 BS** và **3 ĐK**. Tên, thứ tự, kiểu, NULL và cách ghi mặc định của 398 thuộc tính baseline khớp. BS/ĐK là phương án cần phê duyệt riêng. Nhật ký 09/12 ưu tiên hơn nội dung cũ, đặc biệt giới hạn lượt nộp và quyền tải sau công bố. [Từ điển](NCKH_DESIGN_V2/reference/AN-04_TU_DIEN_DU_LIEU_NCKH_36_BANG.md)
- MySQL **8.0.30**, database **`nckh_management`**, có **17/36 bảng nghiệp vụ** và 8 bảng kỹ thuật, tất cả dùng InnoDB. Kiểm tra trong giao dịch chỉ đọc, lấy metadata từ `information_schema` và trạng thái từ bảng `migrations`. Các bảng kỹ thuật `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions` nằm ngoài ERD. Không đọc bản ghi nghiệp vụ.
- Đã biên dịch SQL bằng MySQL grammar của Laravel trên kết nối giả không có PDO. So sánh schema từ 21 migration đã chạy với MySQL cho thấy các cột, thứ tự cột, kiểu, NULL, default, tự tăng, PK, UNIQUE, FK và index tường minh đều khớp. Có **22 index InnoDB hỗ trợ FK** ngoài khai báo Blueprint. Khi so mục đích khóa, tên khác được giữ nguyên và `NO ACTION`/`RESTRICT` được xem là tương đương trên InnoDB. `BOOLEAN` trong thiết kế tương ứng `TINYINT(1)`. Không chạy DDL V2, migration, truy vấn cập nhật hay test trên dữ liệu thật.
- Có **21 migration Ran**. Migration chứng cứ BE-04B ở batch 9. `2026_12_05_000001_complete_post_review_workflow` là **Pending duy nhất**. Cột **Sau BE-04C** trong phụ lục là kết quả biên dịch offline. Việc đánh số lại dữ liệu cũ được kiểm tra bằng cách đọc code, không thực hiện lượt backfill trong lần đối chiếu này.
- DFD v0.1 tiếp tục dùng để tham khảo lịch sử. Phạm vi thiết kế và điều kiện nghiệm thu dùng kế hoạch sáu giai đoạn hiện hành. [Chỉ mục tài liệu](../analysis/README.md)

## Khác biệt cần xử lý theo giai đoạn

| Thời điểm | Quyết định xử lý |
| --- | --- |
| Giai đoạn 1, chốt BE-04B/BE-04C | Giữ các tên cột và ràng buộc đang phục vụ chức năng. Giữ FK `SET NULL` đã duyệt cho `users.approved_by_user_id` và `project_members.user_id`. Giữ notification polymorphic của Laravel. Kiểm tra BE-04C theo checklist sau checkpoint sao lưu, SQL dự kiến và phê duyệt migration riêng. |
| Giai đoạn 2, BE-05 | Chốt phạm vi cột vòng đời trong `projects`, bản thuyết minh và cặp văn bản làm căn cứ. Chốt dữ liệu công bố hợp đồng và truy vết hợp đồng tại thời điểm cho phép thực hiện. Tách bước lưu, công bố và xác nhận cho phép thực hiện. |
| Giai đoạn 3, BE-06 | Chốt liên kết phiên bản kế hoạch–mốc–báo cáo và quy tắc đề xuất kỳ tháng. Giữ phạm vi 36 bảng. Các cột gắn đợt kế hoạch với event trong từ điển còn là BS. |
| Giai đoạn 4, BE-07 | Chốt luồng nhận xét GVHD, nguồn quyết định, cảnh báo giới hạn, căn cứ ngoại lệ và cập nhật `current_due_on`. Chỉ xử lý FK tới các bảng đã triển khai khi đến module. |
| Giai đoạn 5, BE-08 | Tách hoàn thiện/giao nộp sau nghiệm thu khỏi ghi kết quả. Chốt điều kiện nghiệm thu lại, kết thúc hoặc hủy/dừng và lưu lịch sử. Khóa đăng ký chủ nhiệm cần được kiểm tra hồi quy khi có trạng thái kết thúc đã duyệt. |
| Giai đoạn 6 | Đối chiếu quyền xem của thành viên, tra cứu của GVHD, vòng đời biểu mẫu, quyền Admin khóa/mở tài khoản và index cho các truy vấn báo cáo thực tế. Các trường ĐK của `users` vẫn chờ xác nhận nhu cầu. |

### BE-04C — đối chiếu nghiệp vụ trọng tâm

| Vấn đề | Hiện thực và kết luận |
| --- | --- |
| Kết quả hội đồng và kết quả kiểm tra | Trong BE-04B, `project_review_results.outcome` là `passed`/`failed`, `conclusion` là nội dung kết luận và `recommendation_note` là nhận xét/đề nghị hiển thị sau công bố. Trong BE-04C, `conclusion` của **bảng kiểm tra** V2 tương ứng với `outcome VARCHAR(16) NULL` đang Pending, dùng `accepted`, `returned`, `unresolved`. Giữ `NULL` cho bản kiểm tra cũ, chưa có căn cứ suy ra kết luận. Giữ tên `checked_by_user_id` và `checked_at` cho người và thời điểm kiểm tra. |
| Giải trình của sinh viên | V2 có `student_explanation`. Form hiện thu tên đề tài, lĩnh vực, mục tiêu, phương pháp và sản phẩm dự kiến, lưu theo tệp trong `project_document_contents`. Chưa có trường riêng để sinh viên giải thích đã sửa gì theo yêu cầu. Đây là khác biệt nghiệp vụ. Cần xác nhận có yêu cầu giải trình riêng theo mẫu/nghiệm thu hay bản khai hiện tại đủ đáp ứng. |
| Phản hồi kiểm tra | `discrepancy_note` đã dùng làm phản hồi gửi chủ nhiệm và bắt buộc khi chưa đáp ứng. `internal_note` phục vụ cán bộ. Giữ các trường này. Chỉ xem xét `student_feedback` riêng khi có yêu cầu phản hồi khác nội dung hiện có. `content_matches_file` nullable để giữ dữ liệu cũ, trong khi form mới yêu cầu xác nhận boolean. |
| Xác nhận không cần hoàn thiện | Migration Pending đặt căn cứ, cán bộ xác nhận và thời điểm tại `project_review_result_publications`. Action ràng buộc kết quả Đạt mới nhất đã công bố, kiểm tra chưa xác nhận và chưa có yêu cầu chưa bị thay thế dựa trên kết quả đó. Code lưu căn cứ do cán bộ nhập. Cần xác minh cách truy vết biên bản làm căn cứ BE-05 nếu đòi hỏi liên kết có cấu trúc. Giữ lịch sử theo phiên bản công bố, không tạo lượt nộp giả hoặc bắt buộc thêm event riêng ở BE-04C. |
| Giới hạn 3 lượt thành công | `PostReviewWorkflow::MAX_ATTEMPTS = 3` và truy vấn đếm theo `(project_id, round_number)`. Khóa đề tài trong transaction khi nộp và kiểm tra lại lượt, hạn, kết quả hiện hành. Migration Pending cho phép UNIQUE `(project_post_review_request_id, attempt_number)` và đánh số qua các phiên bản trong cùng vòng. UNIQUE hỗ trợ ràng buộc từng yêu cầu, còn giới hạn xuyên phiên bản do backend thực thi. Giữ tối đa 3 lượt và loại `max_submission_attempts` khỏi đề xuất triển khai. |

[Luồng BE-04C](../../scr/nckh-web/app/Support/PostReviewWorkflow.php) · [Lưu bản nộp](../../scr/nckh-web/app/Actions/Projects/SubmitPostReviewProposal.php) · [Kiểm tra bản nộp](../../scr/nckh-web/app/Actions/Projects/InspectPostReviewProposal.php) · [Xác nhận không cần hoàn thiện](../../scr/nckh-web/app/Actions/Projects/ConfirmPostReviewNotRequired.php) · [Phản hồi chủ nhiệm](../../scr/nckh-web/resources/views/projects/post-review-submission.blade.php)

## Chuẩn bị BE-05

### Quy tắc đã xác nhận

Cán bộ ghi nhận quyết định đã ban hành và hợp đồng đã ký. Một quyết định có thể áp dụng cho nhiều đề tài. Chủ nhiệm và GVHD đúng đề tài được tải cả hai loại tài liệu theo quyền công bố. Cán bộ thực hiện thao tác riêng để xác nhận cho phép thực hiện sau khi có đủ quyết định giao nhiệm vụ và hợp đồng đã ký. Các bước giữ lịch sử và căn cứ. Upload tệp không làm chuyển giai đoạn. [BR-XN-05–06](NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md) · [BR-04C-10](../analysis/05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md#quy-tắc-be-04c-đã-chốt)

### Tổ chức dữ liệu và trình tự đề xuất

| Bảng | Phương án theo baseline và điểm cần xử lý |
| --- | --- |
| `project_decisions` | Một hồ sơ văn bản dùng chung file private, metadata, người/thời điểm nhập và FK `supersedes_decision_id`. Ghi loại văn bản để chỉ quyết định giao nhiệm vụ được dùng làm căn cứ bắt đầu. Baseline chỉ UNIQUE `stored_path`, còn cách xác định trùng số văn bản cần chốt. |
| `project_decision_projects` | Liên kết N:N bằng UNIQUE `(project_decision_id, project_id)`. `approved_document_id`, ngày giao/hạn và cặp thông tin công bố theo đề tài. Kiểm tra tệp thuyết minh và cặp công bố cùng đề tài ở backend. |
| `project_contracts` | Có `project_id`, `assignment_link_id` nullable, ngày ký, ngày triển khai/hạn nếu có, bản gốc private và FK bản bị thay thế. Cần xác nhận liên kết bắt buộc ở bước cho phép thực hiện. Baseline chưa có metadata công bố hợp đồng. Cặp `published_at`/`published_by_user_id` là BS cần phê duyệt để áp dụng quyền công bố đã chốt. |
| `project_lifecycle_events` | Event giữ đề tài, thời điểm, cán bộ, chuyển giai đoạn, lý do và FK kết quả, kiểm tra, nhánh quyết định. Baseline chưa có FK hợp đồng trực tiếp. `contract_id` là BS cần phê duyệt nếu dùng để cố định bản hợp đồng làm căn cứ. FK gia hạn và nghiệm thu phụ thuộc bảng BE-07/BE-08, nên triển khai cùng module đích để giữ thứ tự migration. |
| `projects` | Hiện có `status` của bước tiếp nhận. Baseline bổ sung `official_code`, `lifecycle_stage`, `execution_started_on`, `original_due_on`, `current_due_on`, `closed_at`. Chốt những trường cần ở BE-05, cách khởi tạo đề tài cũ và quy tắc ngày. Không tự suy từ `received` hoặc `passed` rằng đề tài đã bắt đầu. |

1. Ghi hồ sơ văn bản và liên kết từng đề tài, bảo toàn bản cũ và kiểm tra trùng, vòng lặp thay thế, quan hệ khác đề tài. Tài liệu lưu private và tải qua controller có Policy. Tách quyền ghi nhận, công bố, tải và xác nhận cho phép thực hiện.
2. Tại bước xác nhận, đề xuất khóa `projects` trong transaction, kiểm tra lại cả hai văn bản còn đủ hiệu lực và cùng nhánh đề tài. Truy vết tới `project_review_results` mới nhất đã công bố và Đạt. Với hồ sơ cần hoàn thiện, lấy `project_post_review_submissions.project_document_id` từ lượt có kiểm tra `accepted` thuộc yêu cầu hiện hành. Với hồ sơ không cần hoàn thiện, lấy `reviewed_document_id` của kết quả và ba trường xác nhận trên chính bản công bố. Kiểm tra biên bản và tài liệu nền theo quan hệ BE-04C trước khi dùng làm căn cứ. Giữ quan hệ lịch sử ngay cả khi văn bản sau đó bị thay thế.
3. Sau khi kiểm tra đủ điều kiện, ghi event và giai đoạn/ngày đã duyệt trong cùng transaction, có kiểm soát gửi lại và xử lý tệp thất bại. Khi công bố, Policy xác minh chủ nhiệm hoặc GVHD đúng đề tài và trạng thái công bố của văn bản. Đây là phương án thiết kế, chưa có code BE-05.

### Cần xác nhận trước khi lập migration BE-05

| Điểm còn mở | Tác động thiết kế |
| --- | --- |
| Định danh văn bản và hiệu lực | Phạm vi duy nhất của số quyết định/hợp đồng, loại quyết định nào được dùng làm căn cứ, một hay nhiều hợp đồng còn hiệu lực cho một đề tài, nhận diện phụ lục/hủy/thay thế. Với quyết định nhiều đề tài, xác định xử lý khi chỉ một liên kết bị đổi. |
| Công bố thực tế | Điều kiện công bố/thay thế/thu hồi từng loại, có công bố độc lập theo đề tài không, toàn văn hay bản trích lục khi một quyết định chứa dữ liệu nhiều đề tài. Xác nhận cách lưu trạng thái/người công bố hợp đồng và việc công bố có phải điều kiện trước khi cho phép thực hiện. Quyền người nhận đã chốt. |
| Căn cứ phiên bản | Quyết định cách chọn phiên bản thuyết minh được duyệt, cách xử lý khi hội đồng hiệu chỉnh sau khi văn bản đã ghi nhận, và có cần liên kết biên bản của xác nhận không cần hoàn thiện. Phê duyệt cách giữ đúng bản hợp đồng tại thời điểm ghi event. |
| Trạng thái và thời hạn | Chốt giá trị `lifecycle_stage`, giá trị mở đầu cho hồ sơ cũ, mốc ngày bắt đầu/hạn khi ngày trên quyết định và hợp đồng khác nhau, cách xử lý khi chỉ biết thời lượng hoặc văn bản bỏ trống ngày. |
| Căn cứ biểu mẫu và đề cương | Xác minh bộ mẫu và trường bắt buộc từ văn bản thực tế, mức lưu văn bản có đủ yêu cầu đề cương với GVHD. Bản hợp đồng tham khảo hiện có trong thư mục nội bộ. Lượt này đối chiếu metadata thiết kế, không rút ra quy tắc mới từ nội dung mẫu. |

## Ma trận đối chiếu 36 bảng

Mỗi ô số theo thứ tự **cột / PK / UNIQUE / FK / index thường**. Số index MySQL gồm cả index hỗ trợ FK do InnoDB tạo. Dấu **= migration** nghĩa là cấu trúc giống migration đã chạy. Dấu **—** chỉ mục không tồn tại.

| # | Bảng | V2 | Migration đã chạy | MySQL | Sau BE-04C | Quy tắc và cách xử lý |
| ---: | --- | --- | --- | --- | --- | --- |
| 1 | [users](#users) | 11/1/1/1/2 | 11/1/1/1/0 | 11/1/1/1/1 | = migration | BE-01. Vai trò, xác minh email và duyệt giảng viên. Giữ FK SET NULL đã duyệt. Kiểm tra nhu cầu khóa/mở ở giai đoạn 6. |
| 2 | [projects](#projects) | 14/1/0/2/5 | 8/1/0/2/2 | 8/1/0/2/2 | = migration | BE-02/BE-05. Một đề tài chưa kết thúc mỗi chủ nhiệm. Giữ status tiếp nhận. Chốt trường vòng đời và ngày/hạn. |
| 3 | [project_members](#project_members) | 7/1/2/2/1 | 8/1/1/2/0 | 8/1/1/2/1 | = migration | BE-02. Thành viên có thể không có tài khoản. Giữ UNIQUE theo đề tài/email, SET NULL và student_code. Đánh giá UNIQUE đề tài/user khi mở rộng quyền. |
| 4 | [project_documents](#project_documents) | 9/1/2/2/1 | 10/1/2/2/0 | 10/1/2/2/1 | = migration | BE-02/BE-03B/BE-04C. Giữ phiên bản, file private, MIME và thời điểm tạo. |
| 5 | [project_document_contents](#project_document_contents) | 12/1/1/1/0 | 9/1/1/2/0 | 9/1/1/2/1 | = migration | BE-04C. Giữ bản khai theo tệp, người nhập và captured_at. Chỉ mở rộng theo mẫu đã chốt. |
| 6 | [project_revision_requests](#project_revision_requests) | 7/1/0/3/3 | 7/1/0/3/1 | 7/1/0/3/3 | = migration | BE-03B. Bổ sung trước tiếp nhận, giữ tệp giải quyết và lý do trong note. |
| 7 | [project_status_histories](#project_status_histories) | 7/1/0/2/2 | 7/1/0/2/1 | 7/1/0/2/2 | = migration | BE-03B. Giữ lịch sử trạng thái tiếp nhận. Event vòng đời phục vụ BE-05 trở đi. |
| 8 | [project_review_schedule_events](#project_review_schedule_events) | 9/1/1/2/2 | 9/1/1/2/1 | 9/1/1/2/2 | = migration | BE-04A. Lập/đổi/hủy theo phiên bản. note và created_at phục vụ lý do và thời điểm. |
| 9 | [project_review_results](#project_review_results) | 12/1/1/3/3 | 12/1/1/3/0 | 12/1/1/3/2 | = migration | BE-04B. Giữ outcome, conclusion, recommendation_note và reviewed_document_id. Kiểm tra cùng đề tài. |
| 10 | [project_review_result_publications](#project_review_result_publications) | 4/1/1/2/2 | 4/1/1/2/0 | 4/1/1/2/1 | 7/1/1/3/0 (Pending) | BE-04B/BE-04C. Công bố theo phiên bản. Pending bổ sung ba trường xác nhận không cần hoàn thiện. |
| 11 | [project_review_result_attachments](#project_review_result_attachments) | 12/1/1/2/5 | 12/1/1/2/4 | 12/1/1/2/5 | = migration | BE-04B. Tệp private, upload batch, trạng thái tệp và lịch sử yêu cầu xóa. |
| 12 | [project_review_minutes](#project_review_minutes) | 11/1/1/1/3 | 11/1/1/1/1 | 11/1/1/1/2 | = migration | BE-04C. Biên bản private. Quyền tải biên bản còn mở, độc lập với quyền BE-05. |
| 13 | [project_review_minute_results](#project_review_minute_results) | 5/1/1/2/1 | 5/1/1/3/1 | 5/1/1/3/2 | = migration | BE-04C. Một biên bản có thể gắn nhiều kết quả đúng đề tài. Giữ người và thời điểm liên kết. |
| 14 | [project_post_review_requests](#project_post_review_requests) | 18/1/2/8/8 | 18/1/2/8/2 | 18/1/2/8/8 | = migration | BE-04C. Công bố, thay thế và giữ căn cứ. Biên bản nullable ở DB, backend kiểm tra khi xử lý. Giữ giới hạn 3 trong source. |
| 15 | [project_post_review_submissions](#project_post_review_submissions) | 7/1/2/3/1 | 5/1/2/3/1 | 5/1/2/3/2 | 6/1/2/3/1 (Pending) | BE-04C. Pending bổ sung lượt và UNIQUE mới. Giải trình riêng cần xác nhận. |
| 16 | [project_post_review_inspections](#project_post_review_inspections) | 9/1/1/2/1 | 7/1/1/2/1 | 7/1/1/2/2 | 8/1/1/2/1 (Pending) | BE-04C. Pending bổ sung outcome. Phản hồi gửi chủ nhiệm tách khỏi ghi chú nội bộ. |
| 17 | [notifications](#notifications) | 8/1/0/1/2 | 8/1/0/0/3 | 8/1/0/0/3 | = migration | NT-01. Thông báo theo tài khoản và giữ quan hệ polymorphic. |
| 18 | [project_decisions](#project_decisions) | 15/1/1/2/4 | — | — | — | BE-05, BR-XN-05–06. Quyết định đã ban hành, văn bản thay thế và tệp private. |
| 19 | [project_decision_projects](#project_decision_projects) | 10/1/1/4/3 | — | — | — | BE-05, BR-XN-05–06. N:N, thuyết minh được duyệt, ngày giao/hạn và công bố theo đề tài. |
| 20 | [project_contracts](#project_contracts) | 16/1/1/4/5 | — | — | — | BE-05, BR-XN-05–06. Hợp đồng đã ký, cùng đề tài và nhánh giao nhiệm vụ. Chốt cách công bố. |
| 21 | [project_milestones](#project_milestones) | 14/1/1/4/4 | — | — | — | BE-06, BR-XN-07/17. Mốc do chủ nhiệm lập, GVHD xác nhận. Liên kết đợt kế hoạch là BS. |
| 22 | [project_milestone_updates](#project_milestone_updates) | 16/1/1/3/3 | — | — | — | BE-06, BR-XN-07/17. Lịch sử cập nhật mốc, người cập nhật và xử lý. |
| 23 | [progress_report_periods](#progress_report_periods) | 14/1/1/2/2 | — | — | — | BE-06, BR-XN-08. Đề xuất kỳ tháng để cán bộ kiểm tra và công bố. |
| 24 | [project_progress_reports](#project_progress_reports) | 12/1/2/2/2 | — | — | — | BE-06, BR-XN-09–10. Lưu phiên bản báo cáo và từng lần nộp lại. |
| 25 | [project_progress_report_items](#project_progress_report_items) | 8/1/1/3/2 | — | — | — | BE-06, BR-XN-09–10. Chi tiết theo mốc, đúng phiên bản và cùng đề tài. |
| 26 | [project_progress_reviews](#project_progress_reviews) | 8/1/0/2/2 | — | — | — | BE-06, BR-XN-09–10. GVHD nhận xét/xác nhận trước khi cán bộ tiếp nhận. |
| 27 | [project_extension_requests](#project_extension_requests) | 15/1/2/3/3 | — | — | — | BE-07, BR-XN-11–12. Chủ nhiệm đề nghị, GVHD phản hồi trước cán bộ tiếp nhận. |
| 28 | [project_extension_decisions](#project_extension_decisions) | 16/1/2/3/3 | — | — | — | BE-07, BR-XN-12. Quyết định hợp lệ, hạn mới và căn cứ ngoại lệ. |
| 29 | [project_acceptance_requests](#project_acceptance_requests) | 12/1/1/4/4 | — | — | — | BE-08, BR-XN-13–15. Hồ sơ theo vòng, GVHD xác nhận trước khi cán bộ tiếp nhận. |
| 30 | [project_acceptance_documents](#project_acceptance_documents) | 11/1/1/2/2 | — | — | — | BE-08, BR-XN-14. Báo cáo và sản phẩm cuối theo phiên bản, tệp private. |
| 31 | [project_acceptance_schedule_events](#project_acceptance_schedule_events) | 10/1/1/3/3 | — | — | — | BE-08, BR-XN-13–15. Lịch sử lập/đổi/hủy lịch nghiệm thu và căn cứ hội đồng. |
| 32 | [project_acceptance_results](#project_acceptance_results) | 15/1/1/3/3 | — | — | — | BE-08, BR-XN-14–15. Kết quả và hiệu chỉnh theo phiên bản. Đạt chưa đồng nghĩa kết thúc. |
| 33 | [project_acceptance_result_attachments](#project_acceptance_result_attachments) | 12/1/1/2/5 | — | — | — | BE-08, BR-XN-14–15. Chứng cứ private, theo phiên bản kết quả. |
| 34 | [project_acceptance_result_publications](#project_acceptance_result_publications) | 4/1/1/2/2 | — | — | — | BE-08, BR-XN-14–15/17. Công bố tách khỏi ghi kết quả và xác nhận giao nộp. |
| 35 | [project_lifecycle_events](#project_lifecycle_events) | 13/1/0/7/8 | — | — | — | BE-05 đến BE-08, BR-XN-05/07/14–16. Lưu vòng đời, cán bộ và căn cứ. FK theo module đích. |
| 36 | [reference_templates](#reference_templates) | 15/1/2/1/2 | — | — | — | Giai đoạn 6, BR-XN-18. Cán bộ công bố, thay thế và giữ phiên bản biểu mẫu. |

## Phụ lục cột và khóa

Cột nullable không khai báo DEFAULT có mặc định NULL ngầm định trên MySQL. Metadata không phân biệt cách ghi DEFAULT NULL với mặc định NULL ngầm định. D và U trong FK lần lượt là ON DELETE và ON UPDATE. Cột Sau BE-04C chỉ ghi index khai báo từ migration. InnoDB có thể tạo thêm index hỗ trợ FK khi áp dụng.

### users

Migration [`0001_01_01_000000_create_users_table`](../../scr/nckh-web/database/migrations/0001_01_01_000000_create_users_table.php). [`2026_10_24_000000_add_role_and_approval_to_users_table`](../../scr/nckh-web/database/migrations/2026_10_24_000000_add_role_and_approval_to_users_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `name` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `email` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `email_verified_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `password` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `role` | `varchar(30) NOT NULL` | `varchar(255) NULL` | = migration | = migration |
| `approved_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `approved_by_user_id` | `bigint unsigned NULL` | `bigint unsigned NULL` | = migration | = migration |
| `remember_token` | `varchar(100) NULL` | `varchar(100) NULL` | = migration | = migration |
| `created_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `updated_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_users_email(email)` | `users_email_unique(email)` | = migration | = migration |
| FK | `fk_users_approved_by_user_id` (approved_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `users_approved_by_user_id_foreign` (approved_by_user_id) → `users(id)`, D SET NULL, U RESTRICT | = migration | = migration |
| Index thường | `ix_users_role(role)`<br>`ix_users_approved_by_user_id(approved_by_user_id)` | — | Index tường minh như migration. Index hỗ trợ FK<br>`users_approved_by_user_id_foreign(approved_by_user_id)` | = migration |

**Bổ sung đối chiếu ngày 28/12/2026.** Bảng `users` có `student_code` chuỗi 50 ký tự nullable, `class_name` chuỗi 255 ký tự nullable và `password_version` số nguyên lớn không dấu, mặc định 0. Migration ngày 21/12 đã áp dụng ở batch 17. Migration ngày 28/12 đã áp dụng ở batch 18, bổ sung chỉ mục `UNIQUE users_student_code_unique (student_code)`. Giá trị NULL vẫn được chấp nhận cho tài khoản cũ. Bảng và mô hình V2 gốc được giữ tại mốc đối chiếu thiết kế.

### projects

Migration [`2026_10_24_000001_create_projects_table`](../../scr/nckh-web/database/migrations/2026_10_24_000001_create_projects_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `principal_student_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `supervisor_lecturer_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `title` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `status` | `varchar(40) NOT NULL` | `varchar(32) NOT NULL` | = migration | = migration |
| `submitted_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |
| `official_code` | `varchar(100) NULL` | — | — | — |
| `lifecycle_stage` | `varchar(40) NOT NULL` | — | — | — |
| `execution_started_on` | `date NULL` | — | — | — |
| `original_due_on` | `date NULL` | — | — | — |
| `current_due_on` | `date NULL` | — | — | — |
| `closed_at` | `timestamp NULL` | — | — | — |
| `created_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `updated_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | — | — | = migration | = migration |
| FK | `fk_projects_principal_student_id` (principal_student_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_projects_supervisor_lecturer_id` (supervisor_lecturer_id) → `users(id)`, D RESTRICT, U RESTRICT | `projects_principal_student_id_foreign` (principal_student_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`projects_supervisor_lecturer_id_foreign` (supervisor_lecturer_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_projects_principal_student_id_lifecycle_stage(principal_student_id, lifecycle_stage)`<br>`ix_projects_supervisor_lecturer_id_lifecycle_stage(supervisor_lecturer_id, lifecycle_stage)`<br>`ix_projects_status_submitted_at(status, submitted_at)`<br>`ix_projects_official_code(official_code)`<br>`ix_projects_current_due_on(current_due_on)` | `projects_principal_student_id_submitted_at_index(principal_student_id, submitted_at)`<br>`projects_supervisor_lecturer_id_index(supervisor_lecturer_id)` | = migration | = migration |

### project_members

Migration [`2026_10_24_000002_create_project_members_table`](../../scr/nckh-web/database/migrations/2026_10_24_000002_create_project_members_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `user_id` | `bigint unsigned NULL` | `bigint unsigned NULL` | = migration | = migration |
| `name` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `email` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `created_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `updated_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `student_code` | — | `varchar(50) NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_members_project_id_user_id(project_id, user_id)`<br>`uq_project_members_project_id_email(project_id, email)` | `project_members_project_id_email_unique(project_id, email)` | = migration | = migration |
| FK | `fk_project_members_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_members_user_id` (user_id) → `users(id)`, D RESTRICT, U RESTRICT | `project_members_project_id_foreign` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`project_members_user_id_foreign` (user_id) → `users(id)`, D SET NULL, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_members_user_id(user_id)` | — | Index tường minh như migration. Index hỗ trợ FK<br>`project_members_user_id_foreign(user_id)` | = migration |

### project_documents

Migration [`2026_10_24_000003_create_project_documents_table`](../../scr/nckh-web/database/migrations/2026_10_24_000003_create_project_documents_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `version_number` | `int unsigned NOT NULL` | `int unsigned NOT NULL` | = migration | = migration |
| `original_name` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `stored_path` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `mime_type` | `varchar(100) NOT NULL` | `varchar(127) NOT NULL` | = migration | = migration |
| `size_bytes` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `uploaded_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `uploaded_at` | `timestamp NOT NULL` | — | — | — |
| `created_at` | — | `timestamp NULL` | = migration | = migration |
| `updated_at` | — | `timestamp NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_documents_project_id_version_number(project_id, version_number)`<br>`uq_project_documents_stored_path(stored_path)` | `project_documents_project_id_version_number_unique(project_id, version_number)`<br>`project_documents_stored_path_unique(stored_path)` | = migration | = migration |
| FK | `fk_project_documents_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_documents_uploaded_by_user_id` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `project_documents_project_id_foreign` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`project_documents_uploaded_by_user_id_foreign` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_documents_uploaded_by_user_id(uploaded_by_user_id)` | — | Index tường minh như migration. Index hỗ trợ FK<br>`project_documents_uploaded_by_user_id_foreign(uploaded_by_user_id)` | = migration |

**Bổ sung từ điển dữ liệu ngày 24/12/2026.** Migration `2026_12_24_000001_add_product_classifications_to_project_documents_table.php` thêm `project_documents.product_classifications` kiểu JSON, NULL mặc định, không đổi PK, FK, UNIQUE hoặc index. Mảng có phần tử `type` theo enum `ResearchProductType` và `quantity` là số nguyên dương hoặc NULL. Dữ liệu gắn với phiên bản thuyết minh, trường NULL biểu thị chưa phân loại. Bảng số liệu baseline ở trên giữ nguyên mốc đối chiếu gốc. Migration đã áp dụng ở batch 19 trên MySQL vận hành. SQL bàn giao xuất lại sau kiểm tra 51 migration. Mô hình PowerDesigner và JSON V2 vẫn là bản thiết kế gốc; thay đổi triển khai được ghi trong phần đối chiếu này.

### project_document_contents

Migration [`2026_11_12_000006_create_project_document_contents_table`](../../scr/nckh-web/database/migrations/2026_11_12_000006_create_project_document_contents_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_document_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `declared_title` | `varchar(255) NULL` | `varchar(255) NULL` | = migration | = migration |
| `research_field` | `varchar(255) NULL` | `varchar(255) NULL` | = migration | = migration |
| `objectives` | `text NULL` | `text NULL` | = migration | = migration |
| `research_methods` | `text NULL` | `text NULL` | = migration | = migration |
| `expected_products` | `text NULL` | `text NULL` | = migration | = migration |
| `research_contents` | `text NULL` | — | — | — |
| `planned_duration_months` | `smallint unsigned NULL` | — | — | — |
| `host_unit` | `varchar(255) NULL` | — | — | — |
| `created_at` | `timestamp NULL` | — | — | — |
| `updated_at` | `timestamp NULL` | — | — | — |
| `entered_by_user_id` | — | `bigint unsigned NOT NULL` | = migration | = migration |
| `captured_at` | — | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_document_contents_project_document_id(project_document_id)` | `pdc_document_unique(project_document_id)` | = migration | = migration |
| FK | `fk_project_document_contents_project_document_id` (project_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT | `pdc_document_fk` (project_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`pdc_entered_by_fk` (entered_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | — | — | Index tường minh như migration. Index hỗ trợ FK<br>`pdc_entered_by_fk(entered_by_user_id)` | = migration |

### project_revision_requests

Migration [`2026_11_01_000001_create_project_revision_requests_table`](../../scr/nckh-web/database/migrations/2026_11_01_000001_create_project_revision_requests_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `requested_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `reason` | `text NOT NULL` | — | — | — |
| `requested_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |
| `resolved_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `resolved_document_id` | `bigint unsigned NULL` | `bigint unsigned NULL` | = migration | = migration |
| `note` | — | `text NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | — | — | = migration | = migration |
| FK | `fk_project_revision_requests_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_revision_requests_requested_by_user_id` (requested_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_revision_requests_resolved_document_id` (resolved_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT | `project_revision_requests_project_id_foreign` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`project_revision_requests_requested_by_user_id_foreign` (requested_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`project_revision_requests_resolved_document_id_foreign` (resolved_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_revision_requests_project_id_requested_at(project_id, requested_at)`<br>`ix_project_revision_requests_requested_by_user_id(requested_by_user_id)`<br>`ix_project_revision_requests_resolved_document_id(resolved_document_id)` | `project_revision_requests_project_id_resolved_at_index(project_id, resolved_at)` | Index tường minh như migration. Index hỗ trợ FK<br>`project_revision_requests_requested_by_user_id_foreign(requested_by_user_id)`<br>`project_revision_requests_resolved_document_id_foreign(resolved_document_id)` | = migration |

### project_status_histories

Migration [`2026_11_01_000002_create_project_status_histories_table`](../../scr/nckh-web/database/migrations/2026_11_01_000002_create_project_status_histories_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `from_status` | `varchar(40) NULL` | `varchar(32) NULL` | = migration | = migration |
| `to_status` | `varchar(40) NOT NULL` | `varchar(32) NOT NULL` | = migration | = migration |
| `changed_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `note` | `text NULL` | `text NULL` | = migration | = migration |
| `created_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | — | — | = migration | = migration |
| FK | `fk_project_status_histories_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_status_histories_changed_by_user_id` (changed_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `project_status_histories_project_id_foreign` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`project_status_histories_changed_by_user_id_foreign` (changed_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_status_histories_project_id_created_at(project_id, created_at)`<br>`ix_project_status_histories_changed_by_user_id(changed_by_user_id)` | `project_status_histories_project_id_created_at_id_index(project_id, created_at, id)` | Index tường minh như migration. Index hỗ trợ FK<br>`project_status_histories_changed_by_user_id_foreign(changed_by_user_id)` | = migration |

### project_review_schedule_events

Migration [`2026_11_02_000001_create_project_review_schedule_events_table`](../../scr/nckh-web/database/migrations/2026_11_02_000001_create_project_review_schedule_events_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `version_number` | `int unsigned NOT NULL` | `int unsigned NOT NULL` | = migration | = migration |
| `event_type` | `varchar(30) NOT NULL` | `varchar(16) NOT NULL` | = migration | = migration |
| `scheduled_at` | `datetime NULL` | `datetime NULL` | = migration | = migration |
| `location` | `varchar(255) NULL` | `varchar(255) NULL` | = migration | = migration |
| `reason` | `text NULL` | — | — | — |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `recorded_at` | `timestamp NOT NULL` | — | — | — |
| `note` | — | `text NULL` | = migration | = migration |
| `created_at` | — | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_review_schedule_events_project_id_version_number(project_id, version_number)` | `project_review_schedule_events_project_id_version_number_unique(project_id, version_number)` | = migration | = migration |
| FK | `fk_project_review_schedule_events_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_review_schedule_events_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `project_review_schedule_events_project_id_foreign` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`project_review_schedule_events_recorded_by_user_id_foreign` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_review_schedule_events_scheduled_at(scheduled_at)`<br>`ix_project_review_schedule_events_recorded_by_user_id(recorded_by_user_id)` | `project_review_schedule_events_project_id_created_at_id_index(project_id, created_at, id)` | Index tường minh như migration. Index hỗ trợ FK<br>`project_review_schedule_events_recorded_by_user_id_foreign(recorded_by_user_id)` | = migration |

### project_review_results

Migration [`2026_11_02_000003_create_project_review_results_table`](../../scr/nckh-web/database/migrations/2026_11_02_000003_create_project_review_results_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `project_document_id` | `bigint unsigned NOT NULL` | — | — | — |
| `version_number` | `int unsigned NOT NULL` | `int unsigned NOT NULL` | = migration | = migration |
| `result` | `varchar(20) NOT NULL` | — | — | — |
| `reviewed_on` | `date NOT NULL` | `date NOT NULL` | = migration | = migration |
| `conclusion` | `text NOT NULL` | `text NOT NULL` | = migration | = migration |
| `feedback` | `text NULL` | — | — | — |
| `source_reference` | `varchar(255) NULL` | `varchar(500) NOT NULL` | = migration | = migration |
| `correction_reason` | `text NULL` | `text NULL` | = migration | = migration |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `recorded_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |
| `outcome` | — | `varchar(16) NOT NULL` | = migration | = migration |
| `recommendation_note` | — | `text NULL` | = migration | = migration |
| `reviewed_document_id` | — | `bigint unsigned NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_review_results_project_id_version_number(project_id, version_number)` | `project_review_results_project_id_version_number_unique(project_id, version_number)` | = migration | = migration |
| FK | `fk_project_review_results_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_review_results_project_document_id` (project_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`fk_project_review_results_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `project_review_results_project_id_foreign` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`project_review_results_reviewed_document_id_foreign` (reviewed_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`project_review_results_recorded_by_user_id_foreign` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_review_results_result_reviewed_on(result, reviewed_on)`<br>`ix_project_review_results_project_document_id(project_document_id)`<br>`ix_project_review_results_recorded_by_user_id(recorded_by_user_id)` | — | Index tường minh như migration. Index hỗ trợ FK<br>`project_review_results_recorded_by_user_id_foreign(recorded_by_user_id)`<br>`project_review_results_reviewed_document_id_foreign(reviewed_document_id)` | = migration |

### project_review_result_publications

Migration [`2026_11_02_000004_create_project_review_result_publications_table`](../../scr/nckh-web/database/migrations/2026_11_02_000004_create_project_review_result_publications_table.php). [`2026_12_05_000001_complete_post_review_workflow` (Pending)](../../scr/nckh-web/database/migrations/2026_12_05_000001_complete_post_review_workflow.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_review_result_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `published_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `published_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |
| `completion_not_required_at` | — | — | — | `timestamp NULL` |
| `completion_not_required_by_user_id` | — | — | — | `bigint unsigned NULL` |
| `completion_not_required_basis` | — | — | — | `text NULL` |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_review_result_publications_project_review_result_id(project_review_result_id)` | `prr_publications_result_unique(project_review_result_id)` | = migration | = migration |
| FK | `fk_project_review_result_publications_project_review_result_id` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_review_result_publications_published_by_user_id` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `prr_publications_result_fk` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`project_review_result_publications_published_by_user_id_foreign` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | `prr_publications_result_fk` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`project_review_result_publications_published_by_user_id_foreign` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`prrp_completion_staff_fk` (completion_not_required_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_review_result_publications_published_at(published_at)`<br>`ix_project_review_result_publications_published_by_user_id(published_by_user_id)` | — | Index tường minh như migration. Index hỗ trợ FK<br>`project_review_result_publications_published_by_user_id_foreign(published_by_user_id)` | = migration |

### project_review_result_attachments

Migration [`2026_11_28_000001_create_project_review_result_attachments_table`](../../scr/nckh-web/database/migrations/2026_11_28_000001_create_project_review_result_attachments_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_review_result_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `uploaded_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `type` | `varchar(30) NOT NULL` | `varchar(16) NOT NULL` | = migration | = migration |
| `original_name` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `stored_path` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `mime_type` | `varchar(100) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `size_bytes` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `upload_batch_id` | `varchar(36) NOT NULL` | `varchar(36) NOT NULL` | = migration | = migration |
| `status` | `varchar(24) NOT NULL` | `varchar(24) NOT NULL` | = migration | = migration |
| `deletion_requested_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `uploaded_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_review_result_attachments_stored_path(stored_path)` | `project_review_result_attachments_stored_path_unique(stored_path)` | = migration | = migration |
| FK | `fk_project_review_result_attachments_project_review_result_id` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_review_result_attachments_uploaded_by_user_id` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `prra_result_fk` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`prra_uploader_fk` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_review_result_attachments_project_review__3c4644fc(project_review_result_id, type)`<br>`ix_project_review_result_attachments_upload_batch_id_id(upload_batch_id, id)`<br>`ix_project_review_result_attachments_status_id(status, id)`<br>`ix_project_review_result_attachments_deletion_requested_at_id(deletion_requested_at, id)`<br>`ix_project_review_result_attachments_uploaded_by_user_id(uploaded_by_user_id)` | `prra_result_type_idx(project_review_result_id, type)`<br>`prra_batch_idx(upload_batch_id, id)`<br>`prra_status_idx(status, id)`<br>`prra_pending_delete_idx(deletion_requested_at, id)` | Index tường minh như migration. Index hỗ trợ FK<br>`prra_uploader_fk(uploaded_by_user_id)` | = migration |

### project_review_minutes

Migration [`2026_11_12_000001_create_project_review_minutes_table`](../../scr/nckh-web/database/migrations/2026_11_12_000001_create_project_review_minutes_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `reference_code` | `varchar(100) NULL` | `varchar(100) NULL` | = migration | = migration |
| `source_reference` | `varchar(255) NULL` | `varchar(500) NULL` | = migration | = migration |
| `meeting_on` | `date NULL` | `date NULL` | = migration | = migration |
| `meeting_location` | `varchar(255) NULL` | `varchar(500) NULL` | = migration | = migration |
| `original_name` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `stored_path` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `mime_type` | `varchar(100) NOT NULL` | `varchar(127) NOT NULL` | = migration | = migration |
| `size_bytes` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `recorded_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_review_minutes_stored_path(stored_path)` | `prm_stored_path_unique(stored_path)` | = migration | = migration |
| FK | `fk_project_review_minutes_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `prm_recorded_by_fk` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_review_minutes_meeting_on(meeting_on)`<br>`ix_project_review_minutes_reference_code(reference_code)`<br>`ix_project_review_minutes_recorded_by_user_id(recorded_by_user_id)` | `prm_recorded_at_idx(recorded_at)` | Index tường minh như migration. Index hỗ trợ FK<br>`prm_recorded_by_fk(recorded_by_user_id)` | = migration |

### project_review_minute_results

Migration [`2026_11_12_000002_create_project_review_minute_results_table`](../../scr/nckh-web/database/migrations/2026_11_12_000002_create_project_review_minute_results_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_review_minute_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `project_review_result_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `created_at` | `timestamp NULL` | — | — | — |
| `updated_at` | `timestamp NULL` | — | — | — |
| `linked_by_user_id` | — | `bigint unsigned NOT NULL` | = migration | = migration |
| `linked_at` | — | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_review_minute_results_project_review_minu_4162df14(project_review_minute_id, project_review_result_id)` | `prmr_minute_result_unique(project_review_minute_id, project_review_result_id)` | = migration | = migration |
| FK | `fk_project_review_minute_results_project_review_minute_id` (project_review_minute_id) → `project_review_minutes(id)`, D RESTRICT, U RESTRICT<br>`fk_project_review_minute_results_project_review_result_id` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT | `prmr_minute_fk` (project_review_minute_id) → `project_review_minutes(id)`, D RESTRICT, U RESTRICT<br>`prmr_result_fk` (project_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`prmr_linked_by_fk` (linked_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_review_minute_results_project_review_result_id(project_review_result_id)` | `prmr_result_idx(project_review_result_id)` | Index tường minh như migration. Index hỗ trợ FK<br>`prmr_linked_by_fk(linked_by_user_id)` | = migration |

### project_post_review_requests

Migration [`2026_11_12_000003_create_project_post_review_requests_table`](../../scr/nckh-web/database/migrations/2026_11_12_000003_create_project_post_review_requests_table.php). [`2026_11_12_000007_add_revisions_to_project_post_review_requests_table`](../../scr/nckh-web/database/migrations/2026_11_12_000007_add_revisions_to_project_post_review_requests_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `basis_review_result_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `baseline_document_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `project_review_minute_id` | `bigint unsigned NOT NULL` | `bigint unsigned NULL` | = migration | = migration |
| `round_number` | `int unsigned NOT NULL` | `int unsigned NOT NULL` | = migration | = migration |
| `revision_number` | `int unsigned NOT NULL` | `int unsigned NOT NULL DEFAULT 1` | = migration | = migration |
| `instructions` | `text NOT NULL` | `text NOT NULL` | = migration | = migration |
| `due_at` | `datetime NULL` | `timestamp NULL` | = migration | = migration |
| `internal_note` | `text NULL` | `text NULL` | = migration | = migration |
| `requested_by_user_id` | `bigint unsigned NOT NULL` | — | — | — |
| `published_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `published_by_user_id` | `bigint unsigned NULL` | `bigint unsigned NULL` | = migration | = migration |
| `superseded_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `superseded_by_user_id` | `bigint unsigned NULL` | `bigint unsigned NULL` | = migration | = migration |
| `supersedes_request_id` | `bigint unsigned NULL` | `bigint unsigned NULL` | = migration | = migration |
| `created_at` | `timestamp NULL` | `timestamp NOT NULL` | = migration | = migration |
| `updated_at` | `timestamp NULL` | `timestamp NOT NULL` | = migration | = migration |
| `created_by_user_id` | — | `bigint unsigned NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_post_review_requests_project_id_round_num_6f6ac6fe(project_id, round_number, revision_number)`<br>`uq_project_post_review_requests_supersedes_request_id(supersedes_request_id)` | `ppr_project_round_revision_unique(project_id, round_number, revision_number)`<br>`ppr_supersedes_unique(supersedes_request_id)` | = migration | = migration |
| FK | `fk_project_post_review_requests_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_basis_review_result_id` (basis_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_baseline_document_id` (baseline_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_project_review_minute_id` (project_review_minute_id) → `project_review_minutes(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_requested_by_user_id` (requested_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_published_by_user_id` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_superseded_by_user_id` (superseded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_requests_supersedes_request_id` (supersedes_request_id) → `project_post_review_requests(id)`, D RESTRICT, U RESTRICT | `ppr_project_fk` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`ppr_result_fk` (basis_review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`ppr_document_fk` (baseline_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`ppr_minute_fk` (project_review_minute_id) → `project_review_minutes(id)`, D RESTRICT, U RESTRICT<br>`ppr_created_by_fk` (created_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`ppr_published_by_fk` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`ppr_superseded_by_fk` (superseded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`ppr_supersedes_fk` (supersedes_request_id) → `project_post_review_requests(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_post_review_requests_project_id_published_at(project_id, published_at)`<br>`ix_project_post_review_requests_due_at(due_at)`<br>`ix_project_post_review_requests_basis_review_result_id(basis_review_result_id)`<br>`ix_project_post_review_requests_baseline_document_id(baseline_document_id)`<br>`ix_project_post_review_requests_project_review_minute_id(project_review_minute_id)`<br>`ix_project_post_review_requests_requested_by_user_id(requested_by_user_id)`<br>`ix_project_post_review_requests_published_by_user_id(published_by_user_id)`<br>`ix_project_post_review_requests_superseded_by_user_id(superseded_by_user_id)` | `ppr_project_published_idx(project_id, published_at)`<br>`ppr_due_at_idx(due_at)` | Index tường minh như migration. Index hỗ trợ FK<br>`ppr_created_by_fk(created_by_user_id)`<br>`ppr_document_fk(baseline_document_id)`<br>`ppr_minute_fk(project_review_minute_id)`<br>`ppr_published_by_fk(published_by_user_id)`<br>`ppr_result_fk(basis_review_result_id)`<br>`ppr_superseded_by_fk(superseded_by_user_id)` | = migration |

### project_post_review_submissions

Migration [`2026_11_12_000004_create_project_post_review_submissions_table`](../../scr/nckh-web/database/migrations/2026_11_12_000004_create_project_post_review_submissions_table.php). [`2026_12_05_000001_complete_post_review_workflow` (Pending)](../../scr/nckh-web/database/migrations/2026_12_05_000001_complete_post_review_workflow.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_post_review_request_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `project_document_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `attempt_number` | `int unsigned NOT NULL` | — | — | `int unsigned NOT NULL DEFAULT 1` |
| `student_explanation` | `text NULL` | — | — | — |
| `submitted_by_user_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `submitted_at` | `timestamp NOT NULL` | `timestamp NOT NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_post_review_submissions_project_post_revi_1698ad25(project_post_review_request_id, attempt_number)`<br>`uq_project_post_review_submissions_project_document_id(project_document_id)` | `pprs_request_unique(project_post_review_request_id)`<br>`pprs_document_unique(project_document_id)` | = migration | `pprs_document_unique(project_document_id)`<br>`pprs_request_attempt_unique(project_post_review_request_id, attempt_number)` |
| FK | `fk_project_post_review_submissions_project_post_revi_2c13fd13` (project_post_review_request_id) → `project_post_review_requests(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_submissions_project_document_id` (project_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_submissions_submitted_by_user_id` (submitted_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `pprs_request_fk` (project_post_review_request_id) → `project_post_review_requests(id)`, D RESTRICT, U RESTRICT<br>`pprs_document_fk` (project_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`pprs_submitted_by_fk` (submitted_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_post_review_submissions_submitted_by_user_id(submitted_by_user_id)` | `pprs_submitted_at_idx(submitted_at)` | Index tường minh như migration. Index hỗ trợ FK<br>`pprs_submitted_by_fk(submitted_by_user_id)` | = migration |

### project_post_review_inspections

Migration [`2026_11_12_000005_create_project_post_review_inspections_table`](../../scr/nckh-web/database/migrations/2026_11_12_000005_create_project_post_review_inspections_table.php). [`2026_12_05_000001_complete_post_review_workflow` (Pending)](../../scr/nckh-web/database/migrations/2026_12_05_000001_complete_post_review_workflow.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` | `bigint unsigned NOT NULL AUTO_INCREMENT` | = migration | = migration |
| `project_post_review_submission_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `inspected_by_user_id` | `bigint unsigned NOT NULL` | — | — | — |
| `content_matches_file` | `tinyint(1) NOT NULL` | `tinyint(1) NULL` | = migration | = migration |
| `discrepancy_note` | `text NULL` | `text NULL` | = migration | = migration |
| `conclusion` | `varchar(30) NULL` | — | — | — |
| `student_feedback` | `text NULL` | — | — | — |
| `internal_note` | `text NULL` | `text NULL` | = migration | = migration |
| `inspected_at` | `timestamp NOT NULL` | — | — | — |
| `checked_by_user_id` | — | `bigint unsigned NOT NULL` | = migration | = migration |
| `checked_at` | — | `timestamp NOT NULL` | = migration | = migration |
| `outcome` | — | — | — | `varchar(16) NULL` |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | `uq_project_post_review_inspections_project_post_revi_9692790f(project_post_review_submission_id)` | `ppri_submission_unique(project_post_review_submission_id)` | = migration | = migration |
| FK | `fk_project_post_review_inspections_project_post_revi_c1b40181` (project_post_review_submission_id) → `project_post_review_submissions(id)`, D RESTRICT, U RESTRICT<br>`fk_project_post_review_inspections_inspected_by_user_id` (inspected_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | `ppri_submission_fk` (project_post_review_submission_id) → `project_post_review_submissions(id)`, D RESTRICT, U RESTRICT<br>`ppri_checked_by_fk` (checked_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT | = migration | = migration |
| Index thường | `ix_project_post_review_inspections_inspected_by_user_id(inspected_by_user_id)` | `ppri_checked_at_idx(checked_at)` | Index tường minh như migration. Index hỗ trợ FK<br>`ppri_checked_by_fk(checked_by_user_id)` | = migration |

### notifications

Migration [`2026_11_02_000002_create_notifications_table`](../../scr/nckh-web/database/migrations/2026_11_02_000002_create_notifications_table.php).

| Cột | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| `id` | `char(36) NOT NULL` | `char(36) NOT NULL` | = migration | = migration |
| `type` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `notifiable_type` | `varchar(255) NOT NULL` | `varchar(255) NOT NULL` | = migration | = migration |
| `notifiable_id` | `bigint unsigned NOT NULL` | `bigint unsigned NOT NULL` | = migration | = migration |
| `data` | `text NOT NULL` | `text NOT NULL` | = migration | = migration |
| `read_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `created_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |
| `updated_at` | `timestamp NULL` | `timestamp NULL` | = migration | = migration |

| Khóa / index | V2 | Migration đã chạy | MySQL | Sau BE-04C |
| --- | --- | --- | --- | --- |
| PK | `id` | `id` | = migration | = migration |
| UNIQUE | — | — | = migration | = migration |
| FK | `fk_notifications_notifiable_id` (notifiable_id) → `users(id)`, D RESTRICT, U RESTRICT | — | = migration | = migration |
| Index thường | `ix_notifications_notifiable_type_notifiable_id(notifiable_type, notifiable_id)`<br>`ix_notifications_notifiable_id_read_at(notifiable_id, read_at)` | `notifications_notifiable_type_notifiable_id_index(notifiable_type, notifiable_id)`<br>`notifications_recipient_created_index(notifiable_type, notifiable_id, created_at)`<br>`notifications_recipient_read_index(notifiable_type, notifiable_id, read_at)` | = migration | = migration |

### project_decisions

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `decision_number` | `varchar(100) NOT NULL` |
| `decision_type` | `varchar(40) NOT NULL` |
| `subject` | `varchar(255) NOT NULL` |
| `issuing_authority` | `varchar(255) NOT NULL` |
| `issued_on` | `date NOT NULL` |
| `effective_on` | `date NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` |
| `recorded_at` | `timestamp NOT NULL` |
| `supersedes_decision_id` | `bigint unsigned NULL` |
| `internal_note` | `text NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_decisions_stored_path(stored_path)` |
| FK | `fk_project_decisions_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_decisions_supersedes_decision_id` (supersedes_decision_id) → `project_decisions(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_decisions_decision_number(decision_number)`<br>`ix_project_decisions_decision_type_issued_on(decision_type, issued_on)`<br>`ix_project_decisions_recorded_by_user_id(recorded_by_user_id)`<br>`ix_project_decisions_supersedes_decision_id(supersedes_decision_id)` |

### project_decision_projects

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_decision_id` | `bigint unsigned NOT NULL` |
| `project_id` | `bigint unsigned NOT NULL` |
| `approved_document_id` | `bigint unsigned NULL` |
| `assigned_start_on` | `date NULL` |
| `assigned_due_on` | `date NULL` |
| `published_at` | `timestamp NULL` |
| `published_by_user_id` | `bigint unsigned NULL` |
| `created_at` | `timestamp NULL` |
| `updated_at` | `timestamp NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_decision_projects_project_decision_id_project_id(project_decision_id, project_id)` |
| FK | `fk_project_decision_projects_project_decision_id` (project_decision_id) → `project_decisions(id)`, D RESTRICT, U RESTRICT<br>`fk_project_decision_projects_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_decision_projects_approved_document_id` (approved_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`fk_project_decision_projects_published_by_user_id` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_decision_projects_project_id_published_at(project_id, published_at)`<br>`ix_project_decision_projects_approved_document_id(approved_document_id)`<br>`ix_project_decision_projects_published_by_user_id(published_by_user_id)` |

### project_contracts

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_id` | `bigint unsigned NOT NULL` |
| `assignment_link_id` | `bigint unsigned NULL` |
| `contract_number` | `varchar(100) NOT NULL` |
| `contract_title` | `varchar(255) NOT NULL` |
| `signed_on` | `date NOT NULL` |
| `research_start_on` | `date NULL` |
| `research_due_on` | `date NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `supersedes_contract_id` | `bigint unsigned NULL` |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` |
| `recorded_at` | `timestamp NOT NULL` |
| `internal_note` | `text NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_contracts_stored_path(stored_path)` |
| FK | `fk_project_contracts_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_contracts_assignment_link_id` (assignment_link_id) → `project_decision_projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_contracts_supersedes_contract_id` (supersedes_contract_id) → `project_contracts(id)`, D RESTRICT, U RESTRICT<br>`fk_project_contracts_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_contracts_project_id_signed_on(project_id, signed_on)`<br>`ix_project_contracts_contract_number(contract_number)`<br>`ix_project_contracts_assignment_link_id(assignment_link_id)`<br>`ix_project_contracts_supersedes_contract_id(supersedes_contract_id)`<br>`ix_project_contracts_recorded_by_user_id(recorded_by_user_id)` |

### project_milestones

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_id` | `bigint unsigned NOT NULL` |
| `baseline_document_id` | `bigint unsigned NOT NULL` |
| `sequence_number` | `int unsigned NOT NULL` |
| `title` | `varchar(255) NOT NULL` |
| `description` | `text NOT NULL` |
| `expected_output` | `text NULL` |
| `planned_start_on` | `date NOT NULL` |
| `planned_due_on` | `date NOT NULL` |
| `created_by_user_id` | `bigint unsigned NOT NULL` |
| `supersedes_milestone_id` | `bigint unsigned NULL` |
| `superseded_at` | `timestamp NULL` |
| `created_at` | `timestamp NULL` |
| `updated_at` | `timestamp NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_milestones_supersedes_milestone_id(supersedes_milestone_id)` |
| FK | `fk_project_milestones_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_milestones_baseline_document_id` (baseline_document_id) → `project_documents(id)`, D RESTRICT, U RESTRICT<br>`fk_project_milestones_created_by_user_id` (created_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_milestones_supersedes_milestone_id` (supersedes_milestone_id) → `project_milestones(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_milestones_project_id_sequence_number(project_id, sequence_number)`<br>`ix_project_milestones_project_id_planned_due_on(project_id, planned_due_on)`<br>`ix_project_milestones_baseline_document_id(baseline_document_id)`<br>`ix_project_milestones_created_by_user_id(created_by_user_id)` |

### project_milestone_updates

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_milestone_id` | `bigint unsigned NOT NULL` |
| `reported_status` | `varchar(30) NOT NULL` |
| `achieved_results` | `text NOT NULL` |
| `difficulties` | `text NULL` |
| `next_actions` | `text NULL` |
| `original_name` | `varchar(255) NULL` |
| `stored_path` | `varchar(255) NULL` |
| `mime_type` | `varchar(100) NULL` |
| `size_bytes` | `bigint unsigned NULL` |
| `updated_by_user_id` | `bigint unsigned NOT NULL` |
| `reported_at` | `timestamp NOT NULL` |
| `reviewed_by_user_id` | `bigint unsigned NULL` |
| `reviewed_at` | `timestamp NULL` |
| `review_outcome` | `varchar(30) NULL` |
| `supervisor_feedback` | `text NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_milestone_updates_stored_path(stored_path)` |
| FK | `fk_project_milestone_updates_project_milestone_id` (project_milestone_id) → `project_milestones(id)`, D RESTRICT, U RESTRICT<br>`fk_project_milestone_updates_updated_by_user_id` (updated_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_milestone_updates_reviewed_by_user_id` (reviewed_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_milestone_updates_project_milestone_id_reported_at(project_milestone_id, reported_at)`<br>`ix_project_milestone_updates_updated_by_user_id(updated_by_user_id)`<br>`ix_project_milestone_updates_reviewed_by_user_id(reviewed_by_user_id)` |

### progress_report_periods

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_id` | `bigint unsigned NOT NULL` |
| `period_number` | `int unsigned NOT NULL` |
| `period_name` | `varchar(255) NOT NULL` |
| `period_start_on` | `date NOT NULL` |
| `period_end_on` | `date NOT NULL` |
| `due_at` | `datetime NOT NULL` |
| `instructions` | `text NULL` |
| `created_by_user_id` | `bigint unsigned NOT NULL` |
| `published_at` | `timestamp NULL` |
| `cancelled_at` | `timestamp NULL` |
| `cancellation_reason` | `text NULL` |
| `created_at` | `timestamp NULL` |
| `updated_at` | `timestamp NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_progress_report_periods_project_id_period_number(project_id, period_number)` |
| FK | `fk_progress_report_periods_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_progress_report_periods_created_by_user_id` (created_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_progress_report_periods_due_at_published_at(due_at, published_at)`<br>`ix_progress_report_periods_created_by_user_id(created_by_user_id)` |

### project_progress_reports

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `progress_report_period_id` | `bigint unsigned NOT NULL` |
| `attempt_number` | `int unsigned NOT NULL` |
| `summary` | `text NOT NULL` |
| `uncompleted_explanation` | `text NULL` |
| `proposals` | `text NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `submitted_by_user_id` | `bigint unsigned NOT NULL` |
| `submitted_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_progress_reports_progress_report_period_i_46bd1b0e(progress_report_period_id, attempt_number)`<br>`uq_project_progress_reports_stored_path(stored_path)` |
| FK | `fk_project_progress_reports_progress_report_period_id` (progress_report_period_id) → `progress_report_periods(id)`, D RESTRICT, U RESTRICT<br>`fk_project_progress_reports_submitted_by_user_id` (submitted_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_progress_reports_submitted_at(submitted_at)`<br>`ix_project_progress_reports_submitted_by_user_id(submitted_by_user_id)` |

### project_progress_report_items

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `progress_report_id` | `bigint unsigned NOT NULL` |
| `project_milestone_id` | `bigint unsigned NOT NULL` |
| `milestone_update_id` | `bigint unsigned NULL` |
| `planned_work_snapshot` | `text NOT NULL` |
| `execution_status` | `varchar(30) NOT NULL` |
| `achieved_output` | `text NULL` |
| `note` | `text NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_progress_report_items_progress_report_id__272ff580(progress_report_id, project_milestone_id)` |
| FK | `fk_project_progress_report_items_progress_report_id` (progress_report_id) → `project_progress_reports(id)`, D RESTRICT, U RESTRICT<br>`fk_project_progress_report_items_project_milestone_id` (project_milestone_id) → `project_milestones(id)`, D RESTRICT, U RESTRICT<br>`fk_project_progress_report_items_milestone_update_id` (milestone_update_id) → `project_milestone_updates(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_progress_report_items_project_milestone_id(project_milestone_id)`<br>`ix_project_progress_report_items_milestone_update_id(milestone_update_id)` |

### project_progress_reviews

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `progress_report_id` | `bigint unsigned NOT NULL` |
| `reviewer_user_id` | `bigint unsigned NOT NULL` |
| `reviewer_role` | `varchar(30) NOT NULL` |
| `outcome` | `varchar(30) NOT NULL` |
| `feedback` | `text NULL` |
| `internal_note` | `text NULL` |
| `reviewed_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | — |
| FK | `fk_project_progress_reviews_progress_report_id` (progress_report_id) → `project_progress_reports(id)`, D RESTRICT, U RESTRICT<br>`fk_project_progress_reviews_reviewer_user_id` (reviewer_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_progress_reviews_progress_report_id_revie_e0648f88(progress_report_id, reviewer_role, reviewed_at)`<br>`ix_project_progress_reviews_reviewer_user_id(reviewer_user_id)` |

### project_extension_requests

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_id` | `bigint unsigned NOT NULL` |
| `request_number` | `int unsigned NOT NULL` |
| `contract_id` | `bigint unsigned NULL` |
| `previous_due_on` | `date NOT NULL` |
| `requested_due_on` | `date NOT NULL` |
| `completed_work` | `text NOT NULL` |
| `remaining_work` | `text NOT NULL` |
| `reason` | `text NOT NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `submitted_by_user_id` | `bigint unsigned NOT NULL` |
| `submitted_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_extension_requests_project_id_request_number(project_id, request_number)`<br>`uq_project_extension_requests_stored_path(stored_path)` |
| FK | `fk_project_extension_requests_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_extension_requests_contract_id` (contract_id) → `project_contracts(id)`, D RESTRICT, U RESTRICT<br>`fk_project_extension_requests_submitted_by_user_id` (submitted_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_extension_requests_submitted_at(submitted_at)`<br>`ix_project_extension_requests_contract_id(contract_id)`<br>`ix_project_extension_requests_submitted_by_user_id(submitted_by_user_id)` |

### project_extension_decisions

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_extension_request_id` | `bigint unsigned NOT NULL` |
| `version_number` | `int unsigned NOT NULL` |
| `outcome` | `varchar(20) NOT NULL` |
| `approved_due_on` | `date NULL` |
| `decided_on` | `date NOT NULL` |
| `source_reference` | `varchar(255) NOT NULL` |
| `original_name` | `varchar(255) NULL` |
| `stored_path` | `varchar(255) NULL` |
| `mime_type` | `varchar(100) NULL` |
| `size_bytes` | `bigint unsigned NULL` |
| `student_feedback` | `text NULL` |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` |
| `recorded_at` | `timestamp NOT NULL` |
| `published_at` | `timestamp NULL` |
| `published_by_user_id` | `bigint unsigned NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_extension_decisions_project_extension_req_0ef4679d(project_extension_request_id, version_number)`<br>`uq_project_extension_decisions_stored_path(stored_path)` |
| FK | `fk_project_extension_decisions_project_extension_request_id` (project_extension_request_id) → `project_extension_requests(id)`, D RESTRICT, U RESTRICT<br>`fk_project_extension_decisions_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_extension_decisions_published_by_user_id` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_extension_decisions_published_at(published_at)`<br>`ix_project_extension_decisions_recorded_by_user_id(recorded_by_user_id)`<br>`ix_project_extension_decisions_published_by_user_id(published_by_user_id)` |

### project_acceptance_requests

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_id` | `bigint unsigned NOT NULL` |
| `attempt_number` | `int unsigned NOT NULL` |
| `contract_id` | `bigint unsigned NULL` |
| `completion_summary` | `text NOT NULL` |
| `products_summary` | `text NOT NULL` |
| `submitted_by_user_id` | `bigint unsigned NOT NULL` |
| `submitted_at` | `timestamp NOT NULL` |
| `inspection_outcome` | `varchar(30) NULL` |
| `inspection_feedback` | `text NULL` |
| `inspected_by_user_id` | `bigint unsigned NULL` |
| `inspected_at` | `timestamp NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_acceptance_requests_project_id_attempt_number(project_id, attempt_number)` |
| FK | `fk_project_acceptance_requests_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_requests_contract_id` (contract_id) → `project_contracts(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_requests_submitted_by_user_id` (submitted_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_requests_inspected_by_user_id` (inspected_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_acceptance_requests_inspection_outcome_submitted_at(inspection_outcome, submitted_at)`<br>`ix_project_acceptance_requests_contract_id(contract_id)`<br>`ix_project_acceptance_requests_submitted_by_user_id(submitted_by_user_id)`<br>`ix_project_acceptance_requests_inspected_by_user_id(inspected_by_user_id)` |

### project_acceptance_documents

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_acceptance_request_id` | `bigint unsigned NOT NULL` |
| `document_type` | `varchar(40) NOT NULL` |
| `title` | `varchar(255) NOT NULL` |
| `description` | `text NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `uploaded_by_user_id` | `bigint unsigned NOT NULL` |
| `uploaded_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_acceptance_documents_stored_path(stored_path)` |
| FK | `fk_project_acceptance_documents_project_acceptance_request_id` (project_acceptance_request_id) → `project_acceptance_requests(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_documents_uploaded_by_user_id` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_acceptance_documents_project_acceptance_r_663081d0(project_acceptance_request_id, document_type)`<br>`ix_project_acceptance_documents_uploaded_by_user_id(uploaded_by_user_id)` |

### project_acceptance_schedule_events

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_acceptance_request_id` | `bigint unsigned NOT NULL` |
| `council_decision_link_id` | `bigint unsigned NULL` |
| `version_number` | `int unsigned NOT NULL` |
| `event_type` | `varchar(30) NOT NULL` |
| `scheduled_at` | `datetime NULL` |
| `location` | `varchar(255) NULL` |
| `reason` | `text NULL` |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` |
| `recorded_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_acceptance_schedule_events_project_accept_9cb2fd81(project_acceptance_request_id, version_number)` |
| FK | `fk_project_acceptance_schedule_events_project_accept_90c3dd43` (project_acceptance_request_id) → `project_acceptance_requests(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_schedule_events_council_decision_link_id` (council_decision_link_id) → `project_decision_projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_schedule_events_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_acceptance_schedule_events_scheduled_at(scheduled_at)`<br>`ix_project_acceptance_schedule_events_council_decision_link_id(council_decision_link_id)`<br>`ix_project_acceptance_schedule_events_recorded_by_user_id(recorded_by_user_id)` |

### project_acceptance_results

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_acceptance_request_id` | `bigint unsigned NOT NULL` |
| `acceptance_schedule_event_id` | `bigint unsigned NOT NULL` |
| `version_number` | `int unsigned NOT NULL` |
| `evaluated_on` | `date NOT NULL` |
| `result` | `varchar(20) NOT NULL` |
| `classification` | `varchar(30) NULL` |
| `average_score` | `decimal(5,2) NULL` |
| `vote_count` | `int unsigned NULL` |
| `conclusion` | `text NOT NULL` |
| `feedback` | `text NULL` |
| `source_reference` | `varchar(255) NULL` |
| `correction_reason` | `text NULL` |
| `recorded_by_user_id` | `bigint unsigned NOT NULL` |
| `recorded_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_acceptance_results_project_acceptance_req_f194be3e(project_acceptance_request_id, version_number)` |
| FK | `fk_project_acceptance_results_project_acceptance_request_id` (project_acceptance_request_id) → `project_acceptance_requests(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_results_acceptance_schedule_event_id` (acceptance_schedule_event_id) → `project_acceptance_schedule_events(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_results_recorded_by_user_id` (recorded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_acceptance_results_result_evaluated_on(result, evaluated_on)`<br>`ix_project_acceptance_results_acceptance_schedule_event_id(acceptance_schedule_event_id)`<br>`ix_project_acceptance_results_recorded_by_user_id(recorded_by_user_id)` |

### project_acceptance_result_attachments

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_acceptance_result_id` | `bigint unsigned NOT NULL` |
| `type` | `varchar(30) NOT NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `uploaded_by_user_id` | `bigint unsigned NOT NULL` |
| `upload_batch_id` | `varchar(36) NOT NULL` |
| `status` | `varchar(24) NOT NULL` |
| `deletion_requested_at` | `timestamp NULL` |
| `uploaded_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_acceptance_result_attachments_stored_path(stored_path)` |
| FK | `fk_project_acceptance_result_attachments_project_acc_e904c2f3` (project_acceptance_result_id) → `project_acceptance_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_result_attachments_uploaded_by_user_id` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_acceptance_result_attachments_project_acc_900a0396(project_acceptance_result_id, type)`<br>`ix_project_acceptance_result_attachments_upload_batch_id_id(upload_batch_id, id)`<br>`ix_project_acceptance_result_attachments_status_id(status, id)`<br>`ix_project_acceptance_result_attachments_deletion_re_390b9bb9(deletion_requested_at, id)`<br>`ix_project_acceptance_result_attachments_uploaded_by_user_id(uploaded_by_user_id)` |

### project_acceptance_result_publications

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_acceptance_result_id` | `bigint unsigned NOT NULL` |
| `published_by_user_id` | `bigint unsigned NOT NULL` |
| `published_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_project_acceptance_result_publications_project_ac_cec09997(project_acceptance_result_id)` |
| FK | `fk_project_acceptance_result_publications_project_ac_1b646eef` (project_acceptance_result_id) → `project_acceptance_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_acceptance_result_publications_published_by_user_id` (published_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_acceptance_result_publications_published_at(published_at)`<br>`ix_project_acceptance_result_publications_published_by_user_id(published_by_user_id)` |

### project_lifecycle_events

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `project_id` | `bigint unsigned NOT NULL` |
| `event_type` | `varchar(40) NOT NULL` |
| `from_stage` | `varchar(40) NULL` |
| `to_stage` | `varchar(40) NOT NULL` |
| `review_result_id` | `bigint unsigned NULL` |
| `inspection_id` | `bigint unsigned NULL` |
| `assignment_link_id` | `bigint unsigned NULL` |
| `extension_decision_id` | `bigint unsigned NULL` |
| `acceptance_result_id` | `bigint unsigned NULL` |
| `changed_by_user_id` | `bigint unsigned NOT NULL` |
| `reason` | `text NULL` |
| `occurred_at` | `timestamp NOT NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | — |
| FK | `fk_project_lifecycle_events_project_id` (project_id) → `projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_lifecycle_events_review_result_id` (review_result_id) → `project_review_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_lifecycle_events_inspection_id` (inspection_id) → `project_post_review_inspections(id)`, D RESTRICT, U RESTRICT<br>`fk_project_lifecycle_events_assignment_link_id` (assignment_link_id) → `project_decision_projects(id)`, D RESTRICT, U RESTRICT<br>`fk_project_lifecycle_events_extension_decision_id` (extension_decision_id) → `project_extension_decisions(id)`, D RESTRICT, U RESTRICT<br>`fk_project_lifecycle_events_acceptance_result_id` (acceptance_result_id) → `project_acceptance_results(id)`, D RESTRICT, U RESTRICT<br>`fk_project_lifecycle_events_changed_by_user_id` (changed_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_project_lifecycle_events_project_id_occurred_at(project_id, occurred_at)`<br>`ix_project_lifecycle_events_project_id_to_stage(project_id, to_stage)`<br>`ix_project_lifecycle_events_review_result_id(review_result_id)`<br>`ix_project_lifecycle_events_inspection_id(inspection_id)`<br>`ix_project_lifecycle_events_assignment_link_id(assignment_link_id)`<br>`ix_project_lifecycle_events_extension_decision_id(extension_decision_id)`<br>`ix_project_lifecycle_events_acceptance_result_id(acceptance_result_id)`<br>`ix_project_lifecycle_events_changed_by_user_id(changed_by_user_id)` |

### reference_templates

Chưa có bảng trong migration Laravel và MySQL. Migration BE-04C Pending không tạo bảng này.

| Cột baseline | Kiểu, NULL và default |
| --- | --- |
| `id` | `bigint unsigned NOT NULL AUTO_INCREMENT` |
| `template_code` | `varchar(50) NOT NULL` |
| `template_name` | `varchar(255) NOT NULL` |
| `category` | `varchar(40) NOT NULL` |
| `description` | `text NULL` |
| `version_number` | `int unsigned NOT NULL` |
| `original_name` | `varchar(255) NOT NULL` |
| `stored_path` | `varchar(255) NOT NULL` |
| `mime_type` | `varchar(100) NOT NULL` |
| `size_bytes` | `bigint unsigned NOT NULL` |
| `uploaded_by_user_id` | `bigint unsigned NOT NULL` |
| `published_at` | `timestamp NULL` |
| `retired_at` | `timestamp NULL` |
| `created_at` | `timestamp NULL` |
| `updated_at` | `timestamp NULL` |

| Khóa / index | Baseline V2 |
| --- | --- |
| PK | `id` |
| UNIQUE | `uq_reference_templates_template_code_version_number(template_code, version_number)`<br>`uq_reference_templates_stored_path(stored_path)` |
| FK | `fk_reference_templates_uploaded_by_user_id` (uploaded_by_user_id) → `users(id)`, D RESTRICT, U RESTRICT |
| Index thường | `ix_reference_templates_category_published_at(category, published_at)`<br>`ix_reference_templates_uploaded_by_user_id(uploaded_by_user_id)` |
