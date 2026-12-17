# Nhật ký đối chiếu V2 và quyết định nghiệp vụ cập nhật

Ngày lập: 09/12/2026. Nguồn: quyết định người dùng trong trao đổi và báo cáo Codex đến commit cbd8a12. Không truy cập trực tiếp repository/MySQL của người dùng trong lần đóng gói. Không sửa các mô hình gốc. Đây là phụ lục ưu tiên cho từ điển ngày 01/12, không phải một SRS thay thế.

## 1. Nhật ký thiết kế và giới hạn phạm vi

- 01/12: baseline DDL 36 bảng → PDM → LDM → CDM. Bản SQL chuyên PowerDesigner tách 104 index thường khỏi CREATE TABLE, dùng comment không dấu. PDM đã sửa cardinality 0..1 cho 7 FK UNIQUE đơn; không thay đổi tập cột hoặc khóa của DDL. CDM loại 11 định danh rỗng và 13 định danh thiếu thuộc tính, ghi chú các quy tắc nghiệp vụ. LDM/PDM giữ nguyên khóa gốc. Không dùng CDM 50 identifier để thay thế 74 key của PDM.
- Sau rà soát, người dùng giữ 36 bảng. Không tạo `project_execution_plans` hoặc `project_acceptance_finalizations` ở giai đoạn này. Hai bảng chỉ có thể xem xét lại khi đến nghiệp vụ tương ứng và có xác nhận mới; các giải pháp dùng event trong từ điển vẫn là phương án đề xuất.
- Người dùng quyết định không thiết kế DFD; tài liệu cũ chỉ tham khảo. Không bổ sung UML khác chỉ để thay DFD.
- 19 quyết định nghiệp vụ và các quy tắc bổ sung BE-04C ở dưới ưu tiên hơn nội dung cũ trong DDL/comment/từ điển. Không tự áp dụng 30 BS và 3 ĐK vào migration; số cột/FK/index dự kiến sau bổ sung không phải baseline chính thức.

## 2. 19 quyết định đã xác nhận (BR-XN, mã truy vết; không thay mã BR trong repository)

| Mã | Quyết định |
|---|---|
| 01 | Hội đồng Đạt, không cần chỉnh sửa: cán bộ xác nhận không cần hoàn thiện, lưu căn cứ và lịch sử. |
| 02 | Quá hạn: khóa chức năng nộp bản hoàn thiện ở backend. |
| 03 | Tối đa 3 lượt nộp thành công trong cùng một vòng hoàn thiện, không phải giới hạn tùy chọn mỗi yêu cầu. |
| 04 | Cập nhật 17/12/2026. Cán bộ được chỉnh sửa kết quả xét duyệt và nghiệm thu trước công bố. Việc công bố có xác nhận và khóa kết quả. Sau công bố chỉ xem và xử lý các bước tiếp theo; giữ lịch sử, xử lý sai sót ngoài hệ thống. |
| 05 | Bắt buộc có quyết định giao nhiệm vụ và hợp đồng đã ký trước khi cán bộ cho phép thực hiện. |
| 06 | Chủ nhiệm và GVHD đúng đề tài được tải cả quyết định lẫn hợp đồng của đề tài theo quyền công bố; không công khai tệp private. |
| 07 | Chủ nhiệm lập kế hoạch/mốc, GVHD xác nhận. |
| 08 | Hệ thống đề xuất kỳ báo cáo hằng tháng theo thời gian thực hiện; cán bộ kiểm tra và công bố. |
| 09 | Chủ nhiệm nộp báo cáo → GVHD nhận xét/xác nhận → cán bộ tiếp nhận/tổng hợp. |
| 10 | Báo cáo chưa đáp ứng: cho nộp lại, lưu từng phiên bản. |
| 11 | GVHD xác nhận hoặc nhận xét đơn gia hạn trước khi cán bộ tiếp nhận. |
| 12 | Cán bộ ghi nhận quyết định gia hạn hợp lệ; cảnh báo giới hạn và lưu căn cứ ngoại lệ. Không tự cấp gia hạn. |
| 13 | GVHD xác nhận chuyên môn hồ sơ nghiệm thu trước khi cán bộ tiếp nhận. |
| 14 | Nghiệm thu Đạt chưa đóng đề tài; chủ nhiệm hoàn thiện và giao nộp báo cáo/sản phẩm cuối, cán bộ xác nhận rồi kết thúc. |
| 15 | Nghiệm thu Không đạt: giữ chưa kết thúc; cán bộ ghi nhận hướng xử lý có thẩm quyền (nghiệm thu lại hoặc đóng). |
| 16 | Hủy/dừng: cán bộ ghi căn cứ, lý do và đóng, giữ lịch sử. |
| 17 | Thành viên nhóm xem thêm mốc, tiến độ và kết quả công bố; không nộp hoặc sửa hồ sơ, không mặc nhiên có quyền tải nội bộ. |
| 18 | Cán bộ quản lý metadata, công bố, ngừng công bố và xóa logic biểu mẫu. Tệp cập nhật tạo phiên bản mới, giữ lịch sử. Công khai duy nhất phiên bản đang công bố. |
| 19 | Admin khóa/mở tài khoản, giữ dữ liệu nghiệp vụ; kiểm tra cơ chế hiện có trước khi bổ sung trường. |

Các nguyên tắc đã thống nhất khác: một sinh viên chỉ chủ nhiệm một đề tài chưa kết thúc tại một thời điểm; có thể tham gia nhiều đề tài với vai trò thành viên. Không ghi kết quả thẩm định lần đầu trước thời điểm lịch hiện hành; BM8/BM9/chứng cứ nội bộ private; BM11/BM15 là dữ liệu tổng hợp đầu ra. Không bỏ phiếu/chấm điểm hội đồng trực tuyến, ký số, ban hành văn bản pháp lý trên hệ thống, tài chính/giải ngân/quyết toán. Giữ lịch sử, kiểm tra cùng đề tài và quyền từng thao tác, dùng transaction khi tạo phiên bản, kiểm soát vòng lặp tự tham chiếu.

### Thay đổi phạm vi ngày 17/12/2026

Quyết định này thay thế BR-XN-04 trước đây và các mô tả cho phép công bố bản hiệu chỉnh trong từ điển gốc hoặc checkpoint cũ. Bảng, cột phiên bản, kết quả đã ghi và tệp lịch sử tiếp tục được bảo toàn. Bản cũ chưa công bố chỉ để tra cứu nội bộ và không làm đổi căn cứ đã công bố. Thay thế yêu cầu hoàn thiện đủ căn cứ vẫn dùng cùng vòng và giữ các lượt đã nộp. Nghiệm thu lại theo văn bản thẩm quyền là một lượt mới với kết quả riêng.

## 3. Đính chính BE-04C so với từ điển gốc

- BR-XN-03 và mọi câu "chưa chốt giới hạn" hoặc "cán bộ thiết lập max_submission_attempts" trong từ điển 01/12 đã hết hiệu lực. Giới hạn là 3 lần thành công mỗi `(project_id, round_number)`; đổi yêu cầu trong cùng vòng không reset. Không tạo trường cấu hình max_submission_attempts chỉ vì thấy BS trong bản cũ. Lỗi validation/lưu file/giao dịch không tiêu hao lượt; backend khóa nộp khi quá hạn/hết lượt, đang chờ xử lý/đã chấp nhận hoặc căn cứ không còn hiệu lực.
- Nội dung không khớp tệp hoặc không đáp ứng yêu cầu: cán bộ lưu lý do, trả để nộp lại nếu còn hạn và còn lượt. Nếu hết điều kiện vẫn lưu kết quả không đạt yêu cầu, không mở thêm lượt, không tự hủy/đóng đề tài. Không tự thêm OCR/AI đối chiếu.
- Nhánh không cần hoàn thiện: báo cáo Codex cho biết migration lưu căn cứ/người/thời điểm ở `project_review_result_publications`. Không bắt buộc thêm event riêng chỉ vì phương án cũ BR-XN-01 đề xuất `project_lifecycle_events` (bảng chưa triển khai). Đối chiếu lịch sử hiện có; không tạo lượt nộp giả.
- Từ điển/PDM V2 có `project_post_review_inspections.conclusion`; migration BE-04C được báo cáo thêm `outcome` nullable. Chưa được đọc source migration trực tiếp trong gói này. Không tạo thêm `conclusion` trùng nghĩa hoặc đổi tên tự động; đối chiếu enum, tên cột, kiểu, NULL, giá trị và luồng sử dụng thật. Tương tự, V2 có `student_explanation`, `student_feedback`, `inspected_at`; kiểm tra cách hiện thực trước khi kết luận thiếu hoặc thừa.
- Cơ chế khóa căn cứ cũ đã được báo cáo hoạt động; các trường BS `suspended_at`, `suspended_by_user_id`, `suspension_reason` chưa tự động trở thành bắt buộc. Kiểm tra bằng chứng lưu lịch sử và đánh giá nhu cầu thực tế.
- Quyền thành viên, GVHD, chủ nhiệm kiểm tra tại backend; việc nhìn thấy kết quả không cấp quyền tải chứng cứ hội đồng nội bộ. Kết quả Đạt và hoàn thiện/miễn hoàn thiện chỉ là điều kiện trước, chưa tự chuyển đề tài sang thực hiện.

## 4. Checkpoint triển khai theo báo cáo Codex (không phải xác minh mới)

- BE-04B commit `f3bf9e7`; BE-04C `175931d`; đồng bộ 9 tài liệu `cbd8a12`. Tại thời điểm báo cáo main trước origin/main 3 commit, chưa push. Cần đọc lại HEAD thực tế.
- 223 test / 2.238 assertion đạt (SQLite biệt lập), 65 route. HTTP đạt. MySQL 8.0.30/InnoDB biệt lập: nâng cấp 21→22 migration giữ dữ liệu cũ, thử cạnh tranh ở lượt 3 chỉ một request thành công. Chưa nghiệm thu trình duyệt.
- MySQL thật `nckh_management`: 21 migration đã chạy; `2026_12_05_000001_complete_post_review_workflow.php` là Pending duy nhất. Ba bảng thay đổi theo báo cáo: submissions thêm attempt_number + UNIQUE yêu cầu/lượt trước bỏ UNIQUE cũ; inspections thêm outcome nullable; publications thêm căn cứ/người/thời điểm miễn hoàn thiện và FK người xác nhận. Không thêm bảng. Số bản nộp/kiểm tra thật được báo cáo bằng 0. Phải xác minh lại trước triển khai.
- DOCX kiểm thử BE-04B còn sót: `storage/app/private/review-result-attachments/1/4d3a438a-bbe2-4bce-ad24-a583296b61eb.docx` (tương đối từ scr/nckh-web). Đã được báo cáo khớp checksum, không tham chiếu MySQL, công cụ chặn xóa. Chưa xóa; không chạy cleanup hàng loạt hoặc vượt giới hạn công cụ. Chỉ người dùng xóa đúng tệp nếu xác minh vẫn an toàn.
- Chưa có BE-05. Ưu tiên tích hợp tài liệu, backup mới ngoài Git, kiểm tra migration, phê duyệt riêng trước chạy MySQL thật; nghiệm thu trình duyệt BE-04B/C theo checklist trong repo.

## 5. Chuẩn bị BE-05 (chưa được phép lập trình trong lượt tích hợp tài liệu)

PDM V2 xác định bốn bảng trọng tâm: `project_decisions` (văn bản đã ban hành), `project_decision_projects` (liên kết N:N văn bản–đề tài, UNIQUE cặp, thuyết minh được duyệt, ngày và công bố), `project_contracts` (hợp đồng đã ký, FK đề tài và assignment_link_id), `project_lifecycle_events` (lịch sử chuyển giai đoạn); bảng `projects` cần đối chiếu trường vòng đời. Căn cứ xét duyệt/hoàn thiện lấy từ BE-04B/C hiện hành. Chi tiết cột và FK đọc JSON/DDL/từ điển, không tự dựng lại từ tên bảng.

Đã chốt: cán bộ quản lý ghi nhận văn bản chính thức, không ban hành/ký online; có cả quyết định giao nhiệm vụ lẫn hợp đồng đã ký mới cho phép thực hiện; chủ nhiệm và GVHD đúng đề tài được tải cả hai; cán bộ xác nhận bắt đầu, không tự động chuyển khi upload. V2 hỗ trợ một quyết định cho nhiều đề tài. Chưa chốt: số hợp đồng hiệu lực tại một thời điểm, điều kiện công bố từng loại, hiệu lực/thay thế văn bản trong từng trường hợp, xử lý quyết định nhiều đề tài khi chỉ một đề tài thay đổi, cách truy vết đúng phiên bản thuyết minh và căn cứ miễn hoàn thiện, giá trị enum và ngày bắt đầu/hạn khi văn bản không khớp. Rà soát source + tài liệu quy chế/biểu mẫu trong repo, trình phương án và chỉ hỏi điểm chưa xác nhận thực sự ảnh hưởng thiết kế.

### Điều chỉnh BE-05 ngày 17/12/2026

BR-XN-05 và BR-XN-06 giữ điều kiện xác nhận thực hiện và quyền công bố. Cán bộ chỉnh sửa thông tin văn bản nội bộ trước khi công bố hoặc sử dụng làm căn cứ. Lần công bố đầu khóa toàn bộ nội dung quyết định nhiều đề tài, vẫn cho công bố riêng các đề tài đã liên kết hợp lệ. Hợp đồng khóa khi công bố. Thay thế, thu hồi và đính chính văn bản đã công bố nằm ngoài phạm vi. Các cột tự tham chiếu và bản ghi lịch sử vẫn được bảo toàn.

### Điều chỉnh BR-XN-18 ngày 17/12/2026

Biểu mẫu tham khảo được cập nhật sau công bố. Dùng `retired_at` và `retired_by_user_id` hiện có để ngừng công bố phiên bản hoặc lưu trữ toàn nhóm khi xóa. Cả hai thao tác giữ dữ liệu và tệp private. Cán bộ tải lại tệp thành phiên bản mới nếu cần công bố sau khi ngừng. Thay đổi này không áp dụng cho quyết định, hợp đồng hay kết quả đã khóa.

## 6. Đầu ra đối chiếu cần Codex lập

Bảng đối chiếu 36 thực thể: bảng, trạng thái tồn tại, cột/kiểu/NULL/default, PK/FK/UQ/index, khác biệt V2–migration–schema thật, quy tắc liên quan, đề xuất xử lý, trạng thái phê duyệt. Chia rõ 17 bảng nghiệp vụ đã có theo báo cáo cũ và 19 bảng dự kiến; kiểm chứng thay vì coi số liệu cũ là hiện tại. Không ép notification polymorphic thành FK users chỉ vì sơ đồ; không sửa schema cho đẹp mô hình. Các BS/ĐK chưa duyệt đưa vào backlog theo nghiệp vụ, không migration hàng loạt.
