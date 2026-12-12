# AN-04 — Từ điển dữ liệu NCKH: 36 bảng nghiệp vụ

**Ngày:** 01/12/2026.  
**Phạm vi:** Thiết kế đích 36 bảng đã thống nhất; giữ nguyên số thực thể CDM/LDM/PDM.  
**Trạng thái:** Baseline V2 + đề xuất thuộc tính/ràng buộc để đáp ứng 19 quyết định đã xác nhận. Chưa thay đổi PowerDesigner, Laravel, Git hoặc MySQL. Không phải tập lệnh SQL/migration. Không coi trường đề xuất là đã được phê duyệt vật lý hoặc đã triển khai.

## 1. Cơ sở và nguyên tắc

- Nguồn trực tiếp: PDM `VatLy_NCKH_V2(1).pdm` (36 bảng, 398 cột, 95 quan hệ), đối chiếu LDM `Logic_NCKH_V2(1).ldm` và CDM `ERD_NCKH_V2(4).cdm` trong lần rà soát trước. CDM có 303 thuộc tính, 50 định danh, 95 quan hệ; không cố ép số thuộc tính CDM bằng PDM.
- Tài liệu AN-04 rà soát V2, SRS FR-01..16 và phụ lục FR-ADD-01..12, 17 biểu mẫu; quy chế 5692/QĐ-ĐHTV ngày 29/6/2023 (Điều 29–32, 36). Đây là các tài liệu được cung cấp, không xác nhận tình trạng hiệu lực pháp lý mới.
- Nguồn quyết định: 19 lựa chọn do người dùng xác nhận và quyết định sau đó giữ nguyên 36 bảng. Không thêm bảng kế hoạch, hoàn thiện sau nghiệm thu, hội đồng, sản phẩm, thống kê hay tài khoản.
- **V2** = tên, kiểu, NULL, khóa lấy từ PDM gốc (không đồng nghĩa schema MySQL thật giống hệt). **BS** = thuộc tính/ràng buộc bổ sung đề xuất. **ĐK** = chỉ thêm nếu chưa có giải pháp tương đương trong source. Đề xuất kiểu dữ liệu theo MySQL, không tự áp vào database.
- Không tự sửa tên file hoặc đổi phiên bản các mô hình của người dùng. Tất cả thuộc tính và khóa V2 được giữ trong phần baseline từ điển này.
- PK = khóa chính; FK = khóa ngoại; UQ = UNIQUE; AI = tự tăng; NULL = cho phép thiếu giá trị; NOT NULL = bắt buộc ở CSDL. Mặc định “—” nghĩa là PDM chưa mô tả mặc định, phải đối chiếu migration nếu cần; không có nghĩa mọi cột default NULL. Kiểu BOOLEAN biểu thị giá trị đúng/sai, MySQL có thể biểu diễn dưới dạng TINYINT.

## 2. Tác động định lượng và tình trạng


| Chỉ tiêu | V2 gốc | Đề xuất BS | ĐK | Tổng dự kiến nếu áp dụng toàn bộ |
| --- | --- | --- | --- | --- |
| Số bảng | 36 | 0 | 0 | 36 |
| Số cột | 398 | 30 | 3 | 431 |
| PK | 36 | 0 | 0 | 36 |
| UNIQUE | 38 | 4 | 0 | 42 |
| FK | 95 | 17 | 1 | 113 |
| Index thường mô tả trong PDM | 104 | Cần kiểm tra khi migration | Cần kiểm tra | Chưa chốt |


17 bảng đã hiện diện theo báo cáo Codex BE-04B (01/12/2026); 19 bảng thiết kế chờ triển khai, không bao gồm các bảng kỹ thuật ngoài phạm vi ERD. Báo cáo ghi 21 migrations đã chạy, 0 pending; chưa xác minh trực tiếp repository hoặc database. Việc tồn tại bảng không chứng minh chức năng hoàn tất.

### 2.1. Danh mục đầy đủ và mức ảnh hưởng


| STT | Bảng | Tên thực thể | Baseline triển khai (báo cáo) | Cột V2 | BS | ĐK |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | users | Tài khoản người dùng | Có bảng | 11 | 0 | 3 |
| 2 | projects | Đề tài nghiên cứu | Có bảng | 14 | 0 | 0 |
| 3 | project_members | Thành viên đề tài | Có bảng | 7 | 0 | 0 |
| 4 | project_documents | Phiên bản thuyết minh | Có bảng | 9 | 0 | 0 |
| 5 | project_document_contents | Nội dung thuyết minh | Có bảng | 12 | 0 | 0 |
| 6 | project_revision_requests | Yêu cầu bổ sung hồ sơ trước hội đồng | Có bảng | 7 | 0 | 0 |
| 7 | project_status_histories | Lịch sử trạng thái hồ sơ | Có bảng | 7 | 0 | 0 |
| 8 | project_review_schedule_events | Lịch xét duyệt/thẩm định | Có bảng | 9 | 0 | 0 |
| 9 | project_review_results | Kết quả thẩm định | Có bảng | 12 | 0 | 0 |
| 10 | project_review_result_publications | Công bố kết quả thẩm định | Có bảng | 4 | 0 | 0 |
| 11 | project_review_result_attachments | Chứng cứ thẩm định | Có bảng | 12 | 0 | 0 |
| 12 | project_review_minutes | Biên bản hội đồng xét duyệt | Có bảng | 11 | 0 | 0 |
| 13 | project_review_minute_results | Liên kết biên bản – kết quả | Có bảng | 5 | 0 | 0 |
| 14 | project_post_review_requests | Yêu cầu hoàn thiện sau thẩm định | Có bảng | 18 | 4 | 0 |
| 15 | project_post_review_submissions | Lượt nộp hoàn thiện | Có bảng | 7 | 0 | 0 |
| 16 | project_post_review_inspections | Kiểm tra bản hoàn thiện | Có bảng | 9 | 0 | 0 |
| 17 | notifications | Thông báo | Có bảng | 8 | 0 | 0 |
| 18 | project_decisions | Văn bản quyết định chính thức | Chưa triển khai | 15 | 0 | 0 |
| 19 | project_decision_projects | Quyết định áp dụng cho đề tài | Chưa triển khai | 10 | 0 | 0 |
| 20 | project_contracts | Hợp đồng triển khai | Chưa triển khai | 16 | 2 | 0 |
| 21 | project_milestones | Mốc công việc của kế hoạch | Chưa triển khai | 14 | 1 | 0 |
| 22 | project_milestone_updates | Cập nhật thực hiện mốc | Chưa triển khai | 16 | 0 | 0 |
| 23 | progress_report_periods | Kỳ báo cáo tiến độ tháng | Chưa triển khai | 14 | 2 | 0 |
| 24 | project_progress_reports | Phiên bản báo cáo tiến độ | Chưa triển khai | 12 | 1 | 0 |
| 25 | project_progress_report_items | Chi tiết báo cáo theo mốc | Chưa triển khai | 8 | 0 | 0 |
| 26 | project_progress_reviews | Kết luận của GVHD/cán bộ | Chưa triển khai | 8 | 0 | 0 |
| 27 | project_extension_requests | Đơn đề nghị gia hạn | Chưa triển khai | 15 | 4 | 0 |
| 28 | project_extension_decisions | Quyết định xử lý gia hạn | Chưa triển khai | 16 | 1 | 0 |
| 29 | project_acceptance_requests | Hồ sơ đề nghị nghiệm thu | Chưa triển khai | 12 | 6 | 0 |
| 30 | project_acceptance_documents | Tài liệu hồ sơ nghiệm thu và hoàn thiện | Chưa triển khai | 11 | 1 | 0 |
| 31 | project_acceptance_schedule_events | Lịch nghiệm thu | Chưa triển khai | 10 | 0 | 0 |
| 32 | project_acceptance_results | Kết quả nghiệm thu | Chưa triển khai | 15 | 1 | 0 |
| 33 | project_acceptance_result_attachments | Chứng cứ nghiệm thu | Chưa triển khai | 12 | 0 | 0 |
| 34 | project_acceptance_result_publications | Công bố kết quả nghiệm thu | Chưa triển khai | 4 | 0 | 0 |
| 35 | project_lifecycle_events | Lịch sử và căn cứ vòng đời | Chưa triển khai | 13 | 5 | 0 |
| 36 | reference_templates | Biểu mẫu tham khảo | Chưa triển khai | 15 | 2 | 0 |


## 3. Quy tắc nghiệp vụ đã chốt — ma trận truy vết BR-XN

Mã BR-XN-01…19 dưới đây là mã truy vết mới riêng cho 19 xác nhận, không ghi đè mã BR trong SRS. Cột vận hành/kiểm thử là cách biểu diễn đề xuất thực hiện các quyết định, không phải các lựa chọn mới đã được người dùng xác nhận.


| Mã | Quyết định | Quy tắc vận hành | Bảng liên quan | Kiểm thử và điều kiện |
| --- | --- | --- | --- | --- |
| BR-XN-01 | Hậu hội đồng: Đạt, không cần sửa | Cán bộ xác nhận miễn hoàn thiện chỉ khi kết quả Đạt hiện hành đã công bố và có căn cứ biên bản. Ghi sự kiện post_review_waived cùng kết quả, người, thời điểm, lý do; không tạo hồ sơ nộp/kiểm tra giả. | project_review_results; project_review_result_publications; project_review_minute_results; project_lifecycle_events | Không cho bỏ qua bước nếu hội đồng còn yêu cầu sửa; xác nhận miễn vẫn không đồng nghĩa giao nhiệm vụ. |
| BR-XN-02 | Khóa nộp quá hạn | Chỉ chủ nhiệm nộp vào yêu cầu hiện hành đã công bố, chưa bị đình chỉ/thay thế, còn hạn và còn lượt. Kiểm tra thời gian máy chủ trong transaction; hết hạn thì từ chối API, không chỉ ẩn nút. | project_post_review_requests; project_post_review_submissions | Kiểm thử tại ranh giới due_at và nộp trễ; đề xuất cho phép đúng thời điểm hạn. |
| BR-XN-03 | Giới hạn số lượt nộp | Cán bộ thiết lập max_submission_attempts dương trước công bố; đếm lượt hợp lệ toàn vòng (project_id, round_number), kể cả các phiên bản yêu cầu, không tự reset khi sửa yêu cầu. Gửi lỗi không lưu thành công không tính lượt; chống nộp đồng thời. | project_post_review_requests; project_post_review_submissions; project_post_review_inspections | Chưa chốt con số cố định; khi hết lượt khóa nộp, không tự tăng giới hạn hay sang vòng mới. |
| BR-XN-04 | Hiệu chỉnh kết quả sau công bố yêu cầu | Khi công bố kết quả hiệu chỉnh ảnh hưởng căn cứ, đình chỉ yêu cầu cũ và ghi lịch sử cùng transaction. Cán bộ xác lập yêu cầu mới từ kết quả/biên bản/bản hồ sơ đúng; nối supersedes_request_id, bảo toàn nộp và kiểm tra cũ. | project_review_results; project_review_result_publications; project_post_review_requests; project_lifecycle_events | Không nộp/duyệt yêu cầu đã đình chỉ; không ghi đè căn cứ cũ. Nếu không cần sửa, áp dụng BR-XN-01; giữ nguyên lịch sử. |
| BR-XN-05 | Điều kiện bắt đầu thực hiện | Hệ thống chỉ cho cán bộ chuyển sang thực hiện nếu quyết định giao nhiệm vụ hợp lệ đã được ghi nhận và hợp đồng đã ký tương ứng tồn tại; dùng đúng bản thuyết minh được duyệt và thời hạn. Lưu event execution_started với link giao nhiệm vụ và contract. | project_decisions; project_decision_projects; project_contracts; projects; project_lifecycle_events | Thiếu một trong hai văn bản thì từ chối chuyển giai đoạn; kiểm tra cùng đề tài, không dùng quyết định lập hội đồng thay thế. |
| BR-XN-06 | Quyền xem văn bản chính thức | Cho chủ nhiệm và GVHD đúng đề tài tải văn bản quyết định/hợp đồng đã công bố. Tệp private, authorize từng lần tải. | project_decision_projects; project_decisions; project_contracts; projects; users | Thành viên thường, người lạ, hồ sơ draft và phiên bản không còn hiệu lực không mặc nhiên được tải; lịch sử dành cho đối tượng được phép. |
| BR-XN-07 | Lập kế hoạch và xác nhận | Sinh viên chủ nhiệm nộp kế hoạch theo đợt; mỗi đợt gắn một event execution_plan_submitted và các mốc thuộc đợt, cùng baseline thuyết minh. GVHD xác nhận hoặc trả lại qua event liên kết. Chỉ đợt mới nhất đã xác nhận là kế hoạch hiệu lực; đợt đang chờ không thay bản cũ. | project_milestones; project_lifecycle_events; projects | Không sửa đợt đã nộp; sửa bằng đợt kế tiếp, chỉ một đợt chờ; không chấp nhận mốc ngoài khoảng thời gian được duyệt. |
| BR-XN-08 | Kỳ báo cáo tháng | Hệ thống đề xuất các kỳ theo khoảng thực hiện; cán bộ kiểm tra hạn và công bố từng kỳ hoặc nhóm kỳ. Tạo dự thảo qua thao tác cán bộ; giữ định danh kỳ duy nhất và lịch sử hủy. | progress_report_periods; projects | Không tạo trùng số kỳ; chưa công bố/đã hủy không cho gửi; gia hạn điều chỉnh kỳ tương lai có kiểm soát, không xóa báo cáo cũ. |
| BR-XN-09 | Luồng báo cáo tiến độ | Chủ nhiệm nộp phiên bản báo cáo dựa vào kỳ đã công bố và kế hoạch đã xác nhận; GVHD nhận xét/xác nhận trước khi cán bộ tiếp nhận/tổng hợp. Mỗi vai trò chỉ có kết luận chính thức một lần cho mỗi lượt nộp. | project_progress_reports; project_progress_report_items; project_progress_reviews; progress_report_periods | Kiểm tra thứ tự, vai trò, cùng đề tài/kế hoạch, không tiếp nhận khi chưa xác nhận chuyên môn. |
| BR-XN-10 | Báo cáo chưa đáp ứng | Người có quyền trả lại kèm lý do; chủ nhiệm nộp phiên bản tiếp theo trong kỳ còn được phép. Không sửa nội dung/nhận xét của phiên bản cũ, không tự mở hạn nộp. | project_progress_reports; project_progress_reviews; project_progress_report_items | UNIQUE kỳ+lượt; dùng bản được tiếp nhận theo quy tắc tổng hợp, tránh đếm trùng. Hạn nộp lại cụ thể chưa chốt. |
| BR-XN-11 | GVHD xem xét gia hạn | GVHD được phân công xác nhận hoặc nhận xét đề nghị trước khi cán bộ tiếp nhận. Lưu người, thời gian, kết quả, nhận xét trên từng đơn; không coi nhận xét là quyết định có thẩm quyền. | project_extension_requests; project_extension_decisions | Thiếu kết quả xem xét GVHD thì không tiếp nhận; đơn thay đổi nội dung tạo bản ghi mới. |
| BR-XN-12 | Giới hạn gia hạn | Cảnh báo số lần/thời gian theo quy chế áp dụng; cán bộ chỉ ghi nhận quyết định hợp lệ, lưu văn bản/số căn cứ, lý do ngoại lệ nếu vượt ngưỡng. Cập nhật hạn hiện hành khi quyết định có hiệu lực theo nghiệp vụ, ghi event, giữ hạn gốc. | project_extension_requests; project_extension_decisions; projects; project_lifecycle_events | Không tự cấp gia hạn. Quy chế cung cấp nêu thông thường 1 lần tối đa 6 tháng; phải xác nhận phạm vi, ngoại lệ và hiệu lực áp dụng trước khi cấu hình. |
| BR-XN-13 | GVHD xác nhận hồ sơ nghiệm thu | Chủ nhiệm nộp hồ sơ để GVHD xác nhận chuyên môn; cán bộ chỉ kiểm tra/tiếp nhận sau kết quả confirmed. Hồ sơ trả lại được nộp lượt mới với tài liệu mới, giữ lần cũ. | project_acceptance_requests; project_acceptance_documents | Không xóa hoặc sửa hồ sơ đã xác nhận; xác định attempt là lượt hồ sơ, không phải số hội đồng. |
| BR-XN-14 | Nghiệm thu Đạt chưa kết thúc | Công bố kết quả Đạt hiện hành thì chuyển chờ hoàn thiện. Chủ nhiệm nộp nhóm tệp báo cáo và sản phẩm cuối gắn event acceptance_finalization_submitted cùng kết quả. Cán bộ kiểm tra, trả lại hoặc xác nhận; chỉ xác nhận đầy đủ mới cập nhật stage completed và closed_at cùng transaction. | project_acceptance_results; project_acceptance_result_publications; project_acceptance_documents; project_lifecycle_events; projects | Không đóng ngay khi Đạt; không dùng nhóm tệp cũ hoặc tệp của kết quả bị hiệu chỉnh; hạn cụ thể theo văn bản áp dụng, không tự áp 3 tuần. |
| BR-XN-15 | Nghiệm thu Không đạt | Giữ chưa đóng. Cán bộ ghi nhận hướng xử lý có thẩm quyền: cho nghiệm thu lại nếu có quyết định hợp lệ, hoặc đóng với lý do không đạt. Lượt hồ sơ nghiệm thu lại liên kết kết quả không đạt và quyết định cho phép. | project_acceptance_results; project_acceptance_requests; project_decision_projects; project_lifecycle_events; projects | Không tự lập hội đồng lại; một lần nghiệm thu chính thức là nguyên tắc thông thường. Phiên bản hiệu chỉnh kết quả không tính là lần nghiệm thu mới. |
| BR-XN-16 | Hủy/dừng đề tài | Cán bộ ghi nhận lý do, quyết định/căn cứ hợp lệ, người và thời điểm; chuyển trạng thái đóng thích hợp và khóa các hành động nộp. Giữ mọi tệp/bản ghi đã phát sinh. | project_decisions; project_decision_projects; project_lifecycle_events; projects | Không hard-delete đề tài, không đồng nhất với completed hoặc thanh lý hợp đồng/tài chính. |
| BR-XN-17 | Thành viên nhóm chỉ xem | Thành viên đã liên kết tài khoản xem thông tin đề tài, mốc hiệu lực, tiến độ phù hợp và kết quả đã công bố. Không nộp/sửa/xóa; không mở thêm quyền tải hợp đồng, nội bộ của cán bộ. | project_members; projects; project_milestones; project_progress_reports; các bảng publication | Policy ở cả giao diện và API, kiểm tra membership; thành viên khai báo chưa có user_id không được cấp quyền qua email đơn thuần. |
| BR-XN-18 | Phiên bản biểu mẫu | Cán bộ tải và công bố mỗi phiên bản template_code; khi thay thế ngừng công bố bản cũ và lưu thời điểm/người thao tác. Cập nhật hai bản trong transaction; giữ tệp lịch sử. | reference_templates | Không ghi đè file/phiên bản; chỉ bản đang được công bố cho người dùng tải. Không xóa biểu mẫu đã dùng. |
| BR-XN-19 | Khóa/mở khóa tài khoản | Admin khóa/mở khóa nhưng giữ user ID và dữ liệu FK. Tách khóa tài khoản khỏi phê duyệt giảng viên; vô hiệu hóa phiên truy cập, kiểm tra account status trên request đã đăng nhập. | users | Đọc source/migration trước; chỉ thêm trường nếu chưa có cơ chế tương đương. Không xóa tài khoản để khóa. Quyền tự khóa hoặc khóa admin cuối cùng cần bảo vệ theo chính sách quản trị. |


## 4. Hai quy trình dùng lại bảng hiện có

### 4.1. Kế hoạch và mốc công việc (không thêm bảng execution_plans)

1. Chủ nhiệm nộp toàn bộ kế hoạch trong transaction: tạo một event `execution_plan_submitted`, cấp sequence_number theo đề tài và event_type, tạo các project_milestones với plan_submission_event_id và baseline_document_id đúng tài liệu được giao nhiệm vụ.
2. GVHD có đúng phân công tạo event `execution_plan_confirmed` hoặc `execution_plan_returned` với related_event_id trỏ đến đợt nộp; lưu người, lý do/nhận xét và thời điểm. Tại đây UNIQUE related_event_id ngăn hai kết luận cuối cho cùng đợt; các loại sự kiện khác không dùng trường này. Luật cùng dự án, đúng loại và đúng vai trò kiểm tra trong service.
3. Chỉ một đợt kế hoạch chờ xem xét trong đề tài; khóa hàng projects khi cấp số/kiểm tra. Khi bản mới được xác nhận, bản xác nhận trước không còn hiện hành; giữ toàn bộ mốc/báo cáo lịch sử, không đổi/xóa. Chỉ đánh dấu superseded_at cho thay thế thực tế theo mốc, không dùng nó để suy diễn kế hoạch chờ.
4. Khi nộp báo cáo, liên kết đợt kế hoạch đã xác nhận hiện hành. Mỗi item phải thuộc đợt và cùng đề tài; milestone_update_id (nếu có) phải thuộc đúng mốc. Lưu snapshot để lịch sử báo cáo không đổi.
5. Nộp kế hoạch là một batch bất biến, không đồng nhất với nháp đang chỉnh trên UI. Nếu yêu cầu lưu nháp lâu dài phát sinh, thiết kế lại cơ chế lưu nháp trong 36 bảng trước khi triển khai.

### 4.2. Hoàn thiện sau nghiệm thu (không thêm bảng finalizations)

1. Khi công bố kết quả Đạt, chuyển đề tài sang chờ hoàn thiện (mã minh họa `awaiting_acceptance_finalization`). Xác định bản kết quả hiện hành, căn cứ, hạn nếu áp dụng. Không cập nhật closed_at chỉ vì Đạt.
2. Chủ nhiệm gửi nhóm tệp cuối: tạo `acceptance_finalization_submitted` chứa acceptance_result_id, sequence_number, người gửi, thời điểm; các project_acceptance_documents mới gắn finalization_submission_event_id. Các tệp trước nghiệm thu giữ NULL tại trường đó.
3. Cán bộ xác nhận/từ chối nhóm tệp bằng event `acceptance_finalization_accepted` hoặc `acceptance_finalization_returned` tham chiếu related_event_id của đợt nộp, cùng đề tài và cùng bản kết quả; lưu reason nếu trả lại. Chỉ một kết luận cuối/đợt. Tối đa một đợt đang chờ; trả lại thì nộp đợt mới, không sửa tệp cũ.
4. Chỉ khi kết quả hiện hành còn hiệu lực, báo cáo và sản phẩm cuối đúng yêu cầu, cùng nhóm nộp và cán bộ xác nhận, transaction cập nhật stage hoàn thành (mã minh họa `completed`), closed_at và event. Nếu kết quả bị hiệu chỉnh, đợt thuộc kết quả cũ không được tiếp tục xác nhận. Giữ nguyên event cũ. Nếu đã đóng mà cần xử lý điều chỉnh, phải có thẩm quyền và quy tắc mở lại riêng, chưa được xác nhận nên không tự triển khai.
5. Kết quả Không đạt không kích hoạt hoàn thiện. Chỉ tạo hồ sơ nghiệm thu lại khi có kết quả Không đạt và liên kết quyết định cho phép hợp lệ cùng đề tài; giữ lịch sử. Hủy/dừng hoặc đóng do không đạt phải lưu lý do và căn cứ, không coi là hoàn thành.

Các mã sự kiện mới được đề xuất: `post_review_waived`, `post_review_suspended`, `post_review_reestablished`, `execution_started`, `execution_plan_submitted`, `execution_plan_confirmed`, `execution_plan_returned`, `acceptance_finalization_submitted`, `acceptance_finalization_accepted`, `acceptance_finalization_returned`, `acceptance_reexam_authorized`, `closed_unsuccessful`, `project_cancelled` / `project_stopped`. Đây là tên minh họa, hợp nhất với enum/service hiện có trước khi chốt mã kỹ thuật. Tất cả nằm trong VARCHAR(40). Sự kiện không đổi stage có from_stage = to_stage; sự kiện khởi tạo có thể không có from_stage. Không lưu sự kiện giả, lặp hoặc thay đổi lịch sử.

## 5. Chi tiết từ điển từng bảng

Mỗi bảng có mục đích, trạng thái baseline, tất cả thuộc tính vật lý, khóa và quan hệ. Các FK được mô tả chiều con → cha; nếu FK NOT NULL thì mỗi dòng con có đúng 1 cha; nullable thì 0..1 cha. Phía cha có 0..N con, hoặc 0..1 nếu FK đơn là UNIQUE (trong phạm vi FK không NULL). Quy tắc bắt buộc về số con tối thiểu, cùng đề tài, cùng phiên bản và loại bản ghi là logic nghiệp vụ bổ sung; không suy ra chỉ từ FK.


### 5.1. users — Tài khoản người dùng

**Mô tả:** Hệ thống xác thực và phân quyền 4 vai trò; giữ lịch sử tham chiếu, không xóa người có giao dịch. Phê duyệt giảng viên khác khóa tài khoản.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Họ và tên người dùng hoặc thành viên được khai báo. |
| 3 | `email` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Địa chỉ email; dùng làm định danh đăng nhập hoặc email thành viên theo ngữ cảnh. |
| 4 | `email_verified_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tài khoản xác minh email; NULL nếu chưa xác minh. |
| 5 | `password` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Mật khẩu đã băm, không lưu mật khẩu dạng văn bản thuần. |
| 6 | `role` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Vai trò tài khoản: student, lecturer, school_staff, admin. |
| 7 | `approved_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm giảng viên được phê duyệt; không đồng nhất với trạng thái khóa tài khoản. |
| 8 | `approved_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Quản trị viên thực hiện phê duyệt giảng viên. |
| 9 | `remember_token` | `VARCHAR(100)` | NULL | — | — | V2 | Token ghi nhớ đăng nhập do Laravel quản lý. |
| 10 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 11 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |
| 12 | `is_active` | `BOOLEAN` | NOT NULL | TRUE | — | ĐK | Tài khoản được phép truy cập; false khi bị khóa, không liên quan phê duyệt GVHD. Chỉ bổ sung nếu source chưa có cơ chế tương đương. [BR-XN 19] |
| 13 | `account_status_changed_at` | `TIMESTAMP` | NULL | — | — | ĐK | Thời điểm khóa/mở khóa gần nhất; không phải lịch sử nhiều lần. Chỉ bổ sung nếu chưa có cơ chế tương đương. [BR-XN 19] |
| 14 | `account_status_changed_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | ĐK | Admin thực hiện khóa/mở khóa gần nhất; chỉ bổ sung nếu chưa có cơ chế tương đương. [BR-XN 19] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_users_email` | `email` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `approved_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_users_approved_by_user_id |
| `account_status_changed_by_user_id` | `users.id` | 0..1 | 0..N | ĐK | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `users.approved_by_user_id`; `users.account_status_changed_by_user_id` [ĐK]; `projects.principal_student_id`; `projects.supervisor_lecturer_id`; `project_members.user_id`; `project_documents.uploaded_by_user_id`; `project_revision_requests.requested_by_user_id`; `project_status_histories.changed_by_user_id`; `project_review_schedule_events.recorded_by_user_id`; `project_review_results.recorded_by_user_id`; `project_review_result_publications.published_by_user_id`; `project_review_result_attachments.uploaded_by_user_id`; `project_review_minutes.recorded_by_user_id`; `project_post_review_requests.requested_by_user_id`; `project_post_review_requests.published_by_user_id`; `project_post_review_requests.superseded_by_user_id`; `project_post_review_requests.suspended_by_user_id` [BS]; `project_post_review_submissions.submitted_by_user_id`; `project_post_review_inspections.inspected_by_user_id`; `notifications.notifiable_id`; `project_decisions.recorded_by_user_id`; `project_decision_projects.published_by_user_id`; `project_contracts.recorded_by_user_id`; `project_contracts.published_by_user_id` [BS]; `project_milestones.created_by_user_id`; `project_milestone_updates.updated_by_user_id`; `project_milestone_updates.reviewed_by_user_id`; `progress_report_periods.created_by_user_id`; `progress_report_periods.published_by_user_id` [BS]; `progress_report_periods.cancelled_by_user_id` [BS]; `project_progress_reports.submitted_by_user_id`; `project_progress_reviews.reviewer_user_id`; `project_extension_requests.submitted_by_user_id`; `project_extension_requests.supervisor_reviewed_by_user_id` [BS]; `project_extension_decisions.recorded_by_user_id`; `project_extension_decisions.published_by_user_id`; `project_acceptance_requests.submitted_by_user_id`; `project_acceptance_requests.inspected_by_user_id`; `project_acceptance_requests.supervisor_reviewed_by_user_id` [BS]; `project_acceptance_documents.uploaded_by_user_id`; `project_acceptance_schedule_events.recorded_by_user_id`; `project_acceptance_results.recorded_by_user_id`; `project_acceptance_result_attachments.uploaded_by_user_id`; `project_acceptance_result_publications.published_by_user_id`; `project_lifecycle_events.changed_by_user_id`; `reference_templates.uploaded_by_user_id`; `reference_templates.published_by_user_id` [BS]; `reference_templates.retired_by_user_id` [BS].


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_users_role` | `role` |
| `ix_users_approved_by_user_id` | `approved_by_user_id` |



### 5.2. projects — Đề tài nghiên cứu

**Mô tả:** Thực thể trung tâm; một chủ nhiệm và một GVHD trong phạm vi đã chốt. status của hồ sơ ban đầu và lifecycle_stage toàn vòng đời phải có quy tắc đồng bộ; giữ hạn gốc, hạn hiện hành và thời điểm đóng.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `principal_student_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản sinh viên chủ nhiệm; chịu trách nhiệm nộp và quản lý hồ sơ. |
| 3 | `supervisor_lecturer_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản giảng viên hướng dẫn được gán cho đề tài. |
| 4 | `title` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên đề tài, mốc công việc, tài liệu hoặc sản phẩm tùy thực thể. |
| 5 | `status` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Trạng thái nghiệp vụ tiếp nhận/xét duyệt ban đầu; đối chiếu mã trạng thái đang dùng trong Laravel. |
| 6 | `submitted_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm gửi hồ sơ hoặc phiên bản nộp; do máy chủ ghi nhận. |
| 7 | `official_code` | `VARCHAR(100)` | NULL | — | — | V2 | Mã chính thức của đề tài theo văn bản nếu đã được cấp. |
| 8 | `lifecycle_stage` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Giai đoạn toàn vòng đời; phân biệt chờ hoàn thiện sau nghiệm thu, hoàn thành, đóng do không đạt hoặc hủy/dừng. Mã thực tế phải đồng bộ với code. |
| 9 | `execution_started_on` | `DATE` | NULL | — | — | V2 | Ngày bắt đầu thực hiện nghiên cứu đã được cán bộ xác nhận. |
| 10 | `original_due_on` | `DATE` | NULL | — | — | V2 | Hạn thực hiện ban đầu theo quyết định/hợp đồng; không ghi đè khi gia hạn. |
| 11 | `current_due_on` | `DATE` | NULL | — | — | V2 | Hạn thực hiện hiện hành sau các điều chỉnh đã được công nhận. |
| 12 | `closed_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm kết thúc chuyên môn hoặc đóng đề tài hợp lệ. |
| 13 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 14 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `principal_student_id` | `users.id` | 1 | 0..N | V2 | fk_projects_principal_student_id |
| `supervisor_lecturer_id` | `users.id` | 1 | 0..N | V2 | fk_projects_supervisor_lecturer_id |


**Tham chiếu đến bảng này:** `project_members.project_id`; `project_documents.project_id`; `project_revision_requests.project_id`; `project_status_histories.project_id`; `project_review_schedule_events.project_id`; `project_review_results.project_id`; `project_post_review_requests.project_id`; `project_decision_projects.project_id`; `project_contracts.project_id`; `project_milestones.project_id`; `progress_report_periods.project_id`; `project_extension_requests.project_id`; `project_acceptance_requests.project_id`; `project_lifecycle_events.project_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_projects_principal_student_id_lifecycle_stage` | `principal_student_id`, `lifecycle_stage` |
| `ix_projects_supervisor_lecturer_id_lifecycle_stage` | `supervisor_lecturer_id`, `lifecycle_stage` |
| `ix_projects_status_submitted_at` | `status`, `submitted_at` |
| `ix_projects_official_code` | `official_code` |
| `ix_projects_current_due_on` | `current_due_on` |



### 5.3. project_members — Thành viên đề tài

**Mô tả:** Bản ghi thành viên thuộc một đề tài, có thể chưa liên kết tài khoản; không lặp chủ nhiệm, email hoặc tài khoản trong cùng dự án. Chỉ thành viên đã xác minh liên kết được xem.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `user_id` | `BIGINT UNSIGNED` | NULL | — | UQ (ghép); FK → users.id | V2 | Tài khoản sinh viên thành viên đã được liên kết; NULL nếu chưa liên kết. |
| 4 | `name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Họ và tên người dùng hoặc thành viên được khai báo. |
| 5 | `email` | `VARCHAR(255)` | NOT NULL | — | UQ (ghép) | V2 | Địa chỉ email; dùng làm định danh đăng nhập hoặc email thành viên theo ngữ cảnh. |
| 6 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 7 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_members_project_id_user_id` | `project_id`, `user_id` | V2 |
| UNIQUE | `uq_project_members_project_id_email` | `project_id`, `email` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_members_project_id |
| `user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_members_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_members_user_id` | `user_id` |



### 5.4. project_documents — Phiên bản thuyết minh

**Mô tả:** Tệp thuyết minh theo phiên bản; lưu bản cũ, định danh phiên bản duy nhất theo đề tài; không sửa tệp đã nộp.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 4 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 5 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 6 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 7 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 8 | `uploaded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện tải tệp lên. |
| 9 | `uploaded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm hệ thống ghi nhận tệp tải lên. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_documents_project_id_version_number` | `project_id`, `version_number` | V2 |
| UNIQUE | `uq_project_documents_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_documents_project_id |
| `uploaded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_documents_uploaded_by_user_id |


**Tham chiếu đến bảng này:** `project_document_contents.project_document_id`; `project_revision_requests.resolved_document_id`; `project_review_results.project_document_id`; `project_post_review_requests.baseline_document_id`; `project_post_review_submissions.project_document_id`; `project_decision_projects.approved_document_id`; `project_milestones.baseline_document_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_documents_uploaded_by_user_id` | `uploaded_by_user_id` |



### 5.5. project_document_contents — Nội dung thuyết minh

**Mô tả:** Dữ liệu trích/khai báo nội dung từ đúng phiên bản thuyết minh; một nội dung cho tối đa một tệp; không tạo nội dung dùng chung cho các phiên bản.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_document_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (đơn); FK → project_documents.id | V2 | Mã phiên bản tài liệu thuyết minh cụ thể. |
| 3 | `declared_title` | `VARCHAR(255)` | NULL | — | — | V2 | Tên đề tài được khai báo trong phiên bản thuyết minh. |
| 4 | `research_field` | `VARCHAR(255)` | NULL | — | — | V2 | Lĩnh vực nghiên cứu. |
| 5 | `objectives` | `TEXT` | NULL | — | — | V2 | Mục tiêu nghiên cứu khai báo trong thuyết minh. |
| 6 | `research_methods` | `TEXT` | NULL | — | — | V2 | Cách tiếp cận và phương pháp nghiên cứu. |
| 7 | `expected_products` | `TEXT` | NULL | — | — | V2 | Nội dung sản phẩm dự kiến theo thuyết minh; không phải bảng kiểm kê sản phẩm riêng. |
| 8 | `research_contents` | `TEXT` | NULL | — | — | V2 | Các nội dung nghiên cứu chính. |
| 9 | `planned_duration_months` | `SMALLINT UNSIGNED` | NULL | — | — | V2 | Thời gian thực hiện dự kiến, tính theo tháng. |
| 10 | `host_unit` | `VARCHAR(255)` | NULL | — | — | V2 | Đơn vị chủ trì được khai báo trong phiên bản thuyết minh. |
| 11 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 12 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_document_contents_project_document_id` | `project_document_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_document_id` | `project_documents.id` | 1 | 0..1 | V2 | fk_project_document_contents_project_document_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:** không mô tả riêng trong PDM; PK/UQ và index FK của MySQL phải kiểm tra thực tế.



### 5.6. project_revision_requests — Yêu cầu bổ sung hồ sơ trước hội đồng

**Mô tả:** Dùng riêng cho tiếp nhận ban đầu, khi giải quyết liên kết bản tài liệu mới cùng đề tài. Không dùng để hoàn thiện sau hội đồng.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `requested_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ tạo yêu cầu nghiệp vụ. |
| 4 | `reason` | `TEXT` | NOT NULL | — | — | V2 | Lý do, nội dung giải trình hoặc căn cứ của hành động tương ứng. |
| 5 | `requested_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ tạo yêu cầu. |
| 6 | `resolved_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm yêu cầu bổ sung được giải quyết. |
| 7 | `resolved_document_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_documents.id | V2 | Phiên bản thuyết minh nộp lại để giải quyết yêu cầu. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_revision_requests_project_id |
| `requested_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_revision_requests_requested_by_user_id |
| `resolved_document_id` | `project_documents.id` | 0..1 | 0..N | V2 | fk_project_revision_requests_resolved_document_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_revision_requests_project_id_requested_at` | `project_id`, `requested_at` |
| `ix_project_revision_requests_requested_by_user_id` | `requested_by_user_id` |
| `ix_project_revision_requests_resolved_document_id` | `resolved_document_id` |



### 5.7. project_status_histories — Lịch sử trạng thái hồ sơ

**Mô tả:** Ghi chuyển trạng thái hồ sơ ban đầu, người và thời điểm; lưu nối tiếp, không sửa dòng lịch sử.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `from_status` | `VARCHAR(40)` | NULL | — | — | V2 | Trạng thái tiếp nhận trước thay đổi; NULL khi khởi tạo. |
| 4 | `to_status` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Trạng thái tiếp nhận mới sau thao tác. |
| 5 | `changed_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện sự kiện hoặc thay đổi trạng thái. |
| 6 | `note` | `TEXT` | NULL | — | — | V2 | Ghi chú hoặc giải trình liên quan đến bản ghi. |
| 7 | `created_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm tạo bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_status_histories_project_id |
| `changed_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_status_histories_changed_by_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_status_histories_project_id_created_at` | `project_id`, `created_at` |
| `ix_project_status_histories_changed_by_user_id` | `changed_by_user_id` |



### 5.8. project_review_schedule_events — Lịch xét duyệt/thẩm định

**Mô tả:** Ghi lịch, điều chỉnh, hủy theo phiên bản; lịch hiện hành xác định bằng sự kiện, không ghi đè lịch cũ; không suy ra thành viên hội đồng từ bảng này.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 4 | `event_type` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Loại sự kiện lịch xét duyệt (tạo, thay đổi, hủy); danh mục mã cần đối chiếu source. |
| 5 | `scheduled_at` | `DATETIME` | NULL | — | — | V2 | Ngày giờ họp hội đồng theo lịch được ghi nhận. |
| 6 | `location` | `VARCHAR(255)` | NULL | — | — | V2 | Địa điểm họp hoặc tổ chức hội đồng. |
| 7 | `reason` | `TEXT` | NULL | — | — | V2 | Lý do, nội dung giải trình hoặc căn cứ của hành động tương ứng. |
| 8 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 9 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_review_schedule_events_project_id_version_number` | `project_id`, `version_number` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_review_schedule_events_project_id |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_review_schedule_events_recorded_by_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_review_schedule_events_scheduled_at` | `scheduled_at` |
| `ix_project_review_schedule_events_recorded_by_user_id` | `recorded_by_user_id` |



### 5.9. project_review_results — Kết quả thẩm định

**Mô tả:** Ghi nhận kết quả từ hội đồng theo phiên bản và đúng tài liệu của đề tài; không tự tính điểm, hiệu chỉnh phải có lý do.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `project_document_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_documents.id | V2 | Mã phiên bản tài liệu thuyết minh cụ thể. |
| 4 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 5 | `result` | `VARCHAR(20)` | NOT NULL | — | — | V2 | Kết quả xét duyệt do Hội đồng xác lập; không suy diễn từ dữ liệu điểm/tệp. |
| 6 | `reviewed_on` | `DATE` | NOT NULL | — | — | V2 | Ngày hội đồng thẩm định. |
| 7 | `conclusion` | `TEXT` | NOT NULL | — | — | V2 | Kết luận của hội đồng hoặc cán bộ kiểm tra, theo ngữ cảnh. |
| 8 | `feedback` | `TEXT` | NULL | — | — | V2 | Nhận xét/phản hồi được phép hiển thị cho sinh viên hoặc chủ thể liên quan. |
| 9 | `source_reference` | `VARCHAR(255)` | NULL | — | — | V2 | Số/ký hiệu hoặc nội dung tham chiếu tài liệu làm căn cứ. |
| 10 | `correction_reason` | `TEXT` | NULL | — | — | V2 | Lý do hiệu chỉnh phiên bản kết quả; bắt buộc khi ghi bản hiệu chỉnh. |
| 11 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 12 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_review_results_project_id_version_number` | `project_id`, `version_number` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_review_results_project_id |
| `project_document_id` | `project_documents.id` | 1 | 0..N | V2 | fk_project_review_results_project_document_id |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_review_results_recorded_by_user_id |


**Tham chiếu đến bảng này:** `project_review_result_publications.project_review_result_id`; `project_review_result_attachments.project_review_result_id`; `project_review_minute_results.project_review_result_id`; `project_post_review_requests.basis_review_result_id`; `project_lifecycle_events.review_result_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_review_results_result_reviewed_on` | `result`, `reviewed_on` |
| `ix_project_review_results_project_document_id` | `project_document_id` |
| `ix_project_review_results_recorded_by_user_id` | `recorded_by_user_id` |



### 5.10. project_review_result_publications — Công bố kết quả thẩm định

**Mô tả:** Mỗi bản kết quả tối đa một lần công bố; chỉ bản hiện hành đã công bố được dùng làm căn cứ mới.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_review_result_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (đơn); FK → project_review_results.id | V2 | Mã phiên bản kết quả thẩm định liên quan. |
| 3 | `published_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản cán bộ thực hiện công bố. |
| 4 | `published_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_review_result_publications_project_review_result_id` | `project_review_result_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_review_result_id` | `project_review_results.id` | 1 | 0..1 | V2 | fk_project_review_result_publications_project_review_result_id |
| `published_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_review_result_publications_published_by_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_review_result_publications_published_at` | `published_at` |
| `ix_project_review_result_publications_published_by_user_id` | `published_by_user_id` |



### 5.11. project_review_result_attachments — Chứng cứ thẩm định

**Mô tả:** Tệp phiếu/biên bản/căn cứ; quản lý batch và trạng thái tải/xóa theo BE-04B. Lưu private, bảo vệ chứng cứ đã dùng.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_review_result_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_review_results.id | V2 | Mã phiên bản kết quả thẩm định liên quan. |
| 3 | `uploaded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện tải tệp lên. |
| 4 | `type` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Loại chứng cứ hoặc lớp thông báo, theo bảng tương ứng. |
| 5 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 6 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 7 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 8 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 9 | `upload_batch_id` | `VARCHAR(36)` | NOT NULL | — | — | V2 | Mã định danh nhóm tệp được tải trong cùng thao tác. |
| 10 | `status` | `VARCHAR(24)` | NOT NULL | — | — | V2 | Trạng thái quản lý tệp chứng cứ BE-04B; đối chiếu danh mục trạng thái và vòng đời tải/xóa trong source. |
| 11 | `deletion_requested_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm yêu cầu xóa tệp trong quy trình dọn tệp có kiểm soát. |
| 12 | `uploaded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm hệ thống ghi nhận tệp tải lên. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_review_result_attachments_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_review_result_id` | `project_review_results.id` | 1 | 0..N | V2 | fk_project_review_result_attachments_project_review_result_id |
| `uploaded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_review_result_attachments_uploaded_by_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_review_result_attachments_project_review__3c4644fc` | `project_review_result_id`, `type` |
| `ix_project_review_result_attachments_upload_batch_id_id` | `upload_batch_id`, `id` |
| `ix_project_review_result_attachments_status_id` | `status`, `id` |
| `ix_project_review_result_attachments_deletion_requested_at_id` | `deletion_requested_at`, `id` |
| `ix_project_review_result_attachments_uploaded_by_user_id` | `uploaded_by_user_id` |



### 5.12. project_review_minutes — Biên bản hội đồng xét duyệt

**Mô tả:** Lưu biên bản chính thức và metadata, có thể liên kết nhiều kết quả. Không mô hình hóa từng phiếu hoặc từng thành viên hội đồng.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `reference_code` | `VARCHAR(100)` | NULL | — | — | V2 | Số hoặc ký hiệu biên bản thẩm định. |
| 3 | `source_reference` | `VARCHAR(255)` | NULL | — | — | V2 | Số/ký hiệu hoặc nội dung tham chiếu tài liệu làm căn cứ. |
| 4 | `meeting_on` | `DATE` | NULL | — | — | V2 | Ngày tổ chức họp hội đồng theo biên bản. |
| 5 | `meeting_location` | `VARCHAR(255)` | NULL | — | — | V2 | Địa điểm họp ghi trên biên bản. |
| 6 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 7 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 8 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 9 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 10 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 11 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_review_minutes_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_review_minutes_recorded_by_user_id |


**Tham chiếu đến bảng này:** `project_review_minute_results.project_review_minute_id`; `project_post_review_requests.project_review_minute_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_review_minutes_meeting_on` | `meeting_on` |
| `ix_project_review_minutes_reference_code` | `reference_code` |
| `ix_project_review_minutes_recorded_by_user_id` | `recorded_by_user_id` |



### 5.13. project_review_minute_results — Liên kết biên bản – kết quả

**Mô tả:** Bảng kết hợp N:N, cặp biên bản/kết quả duy nhất, chỉ kết nối kết quả được biên bản thực sự ghi nhận.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_review_minute_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_review_minutes.id | V2 | Mã biên bản họp hội đồng thẩm định. |
| 3 | `project_review_result_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_review_results.id | V2 | Mã phiên bản kết quả thẩm định liên quan. |
| 4 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 5 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_review_minute_results_project_review_minu_4162df14` | `project_review_minute_id`, `project_review_result_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_review_minute_id` | `project_review_minutes.id` | 1 | 0..N | V2 | fk_project_review_minute_results_project_review_minute_id |
| `project_review_result_id` | `project_review_results.id` | 1 | 0..N | V2 | fk_project_review_minute_results_project_review_result_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_review_minute_results_project_review_result_id` | `project_review_result_id` |



### 5.14. project_post_review_requests — Yêu cầu hoàn thiện sau thẩm định

**Mô tả:** Căn cứ kết quả, biên bản, bản thuyết minh cùng đề tài; vòng/phiên bản, hạn, lượt tối đa; yêu cầu bị đình chỉ hoặc thay thế không còn dùng nộp/duyệt.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `basis_review_result_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_review_results.id | V2 | Phiên bản kết quả thẩm định làm căn cứ yêu cầu hoàn thiện. |
| 4 | `baseline_document_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_documents.id | V2 | Phiên bản thuyết minh làm căn cứ; phải thuộc đề tài và phù hợp giai đoạn. |
| 5 | `project_review_minute_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_review_minutes.id | V2 | Mã biên bản họp hội đồng thẩm định. |
| 6 | `round_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số vòng yêu cầu hoàn thiện hậu hội đồng. |
| 7 | `revision_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số phiên bản của yêu cầu trong cùng vòng; không ghi đè bản trước. |
| 8 | `instructions` | `TEXT` | NOT NULL | — | — | V2 | Nội dung yêu cầu hoặc hướng dẫn nghiệp vụ dành cho sinh viên. |
| 9 | `due_at` | `DATETIME` | NULL | — | — | V2 | Mốc thời gian hạn nộp theo quy định của từng yêu cầu/kỳ báo cáo. |
| 10 | `internal_note` | `TEXT` | NULL | — | — | V2 | Ghi chú nội bộ, chỉ hiển thị cho vai trò được phân quyền. |
| 11 | `requested_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ tạo yêu cầu nghiệp vụ. |
| 12 | `published_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |
| 13 | `published_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Tài khoản cán bộ thực hiện công bố. |
| 14 | `superseded_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm bản ghi bị thay thế hợp lệ. |
| 15 | `superseded_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Cán bộ xác lập hành động thay thế yêu cầu cũ. |
| 16 | `supersedes_request_id` | `BIGINT UNSIGNED` | NULL | — | UQ (đơn); FK → project_post_review_requests.id | V2 | Phiên bản yêu cầu trước đó được thay thế. |
| 17 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 18 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |
| 19 | `max_submission_attempts` | `INT UNSIGNED` | NULL | — | — | BS | Giới hạn lượt nộp hợp lệ trong toàn vòng hoàn thiện; bắt buộc > 0 trước công bố. NULL chỉ dùng cho nháp hoặc giai đoạn chuyển đổi dữ liệu. [BR-XN 03] |
| 20 | `suspended_at` | `TIMESTAMP` | NULL | — | — | BS | Thời điểm đình chỉ xử lý khi căn cứ thay đổi; NULL nếu chưa bị đình chỉ. [BR-XN 04] |
| 21 | `suspended_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | Cán bộ thực hiện đình chỉ; bắt buộc khi đình chỉ. [BR-XN 04] |
| 22 | `suspension_reason` | `TEXT` | NULL | — | — | BS | Lý do đình chỉ và diễn giải căn cứ; bắt buộc khi đình chỉ. [BR-XN 04] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_post_review_requests_project_id_round_num_6f6ac6fe` | `project_id`, `round_number`, `revision_number` | V2 |
| UNIQUE | `uq_project_post_review_requests_supersedes_request_id` | `supersedes_request_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_post_review_requests_project_id |
| `basis_review_result_id` | `project_review_results.id` | 1 | 0..N | V2 | fk_project_post_review_requests_basis_review_result_id |
| `baseline_document_id` | `project_documents.id` | 1 | 0..N | V2 | fk_project_post_review_requests_baseline_document_id |
| `project_review_minute_id` | `project_review_minutes.id` | 1 | 0..N | V2 | fk_project_post_review_requests_project_review_minute_id |
| `requested_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_post_review_requests_requested_by_user_id |
| `published_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_post_review_requests_published_by_user_id |
| `superseded_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_post_review_requests_superseded_by_user_id |
| `supersedes_request_id` | `project_post_review_requests.id` | 0..1 | 0..1 | V2 | fk_project_post_review_requests_supersedes_request_id |
| `suspended_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_post_review_requests.supersedes_request_id`; `project_post_review_submissions.project_post_review_request_id`; `project_lifecycle_events.post_review_request_id` [BS].


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_post_review_requests_project_id_published_at` | `project_id`, `published_at` |
| `ix_project_post_review_requests_due_at` | `due_at` |
| `ix_project_post_review_requests_basis_review_result_id` | `basis_review_result_id` |
| `ix_project_post_review_requests_baseline_document_id` | `baseline_document_id` |
| `ix_project_post_review_requests_project_review_minute_id` | `project_review_minute_id` |
| `ix_project_post_review_requests_requested_by_user_id` | `requested_by_user_id` |
| `ix_project_post_review_requests_published_by_user_id` | `published_by_user_id` |
| `ix_project_post_review_requests_superseded_by_user_id` | `superseded_by_user_id` |



### 5.15. project_post_review_submissions — Lượt nộp hoàn thiện

**Mô tả:** Mỗi lần nộp thành công tạo tài liệu/version mới, một tài liệu không dùng lại cho lượt khác. Kiểm tra hạn, số lượt toàn vòng, chủ nhiệm và căn cứ.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_post_review_request_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_post_review_requests.id | V2 | Mã phiên bản yêu cầu hoàn thiện hậu hội đồng. |
| 3 | `project_document_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (đơn); FK → project_documents.id | V2 | Mã phiên bản tài liệu thuyết minh cụ thể. |
| 4 | `attempt_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số lượt nộp trong một phiên bản yêu cầu; tổng số lượt toàn vòng dùng để kiểm soát giới hạn. |
| 5 | `student_explanation` | `TEXT` | NULL | — | — | V2 | Giải trình nội dung đã hoàn thiện; bắt buộc đối với lượt nộp mới theo quy tắc chốt. |
| 6 | `submitted_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản sinh viên chủ nhiệm thực hiện nộp. |
| 7 | `submitted_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm gửi hồ sơ hoặc phiên bản nộp; do máy chủ ghi nhận. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_post_review_submissions_project_post_revi_1698ad25` | `project_post_review_request_id`, `attempt_number` | V2 |
| UNIQUE | `uq_project_post_review_submissions_project_document_id` | `project_document_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_post_review_request_id` | `project_post_review_requests.id` | 1 | 0..N | V2 | fk_project_post_review_submissions_project_post_revi_2c13fd13 |
| `project_document_id` | `project_documents.id` | 1 | 0..1 | V2 | fk_project_post_review_submissions_project_document_id |
| `submitted_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_post_review_submissions_submitted_by_user_id |


**Tham chiếu đến bảng này:** `project_post_review_inspections.project_post_review_submission_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_post_review_submissions_submitted_by_user_id` | `submitted_by_user_id` |



### 5.16. project_post_review_inspections — Kiểm tra bản hoàn thiện

**Mô tả:** Một kết luận cho mỗi lượt; phản hồi và đối chiếu dữ liệu/tệp. Nếu phải nộp lại, tạo lượt mới; không ghi đè kết luận.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_post_review_submission_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (đơn); FK → project_post_review_submissions.id | V2 | Mã lượt nộp bản hoàn thiện được kiểm tra. |
| 3 | `inspected_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ thực hiện kiểm tra hồ sơ. |
| 4 | `content_matches_file` | `BOOLEAN` | NOT NULL | — | — | V2 | Cho biết nội dung khai báo có khớp tệp thuyết minh đã nộp hay không. |
| 5 | `discrepancy_note` | `TEXT` | NULL | — | — | V2 | Mô tả sai khác nếu nội dung không khớp tệp. |
| 6 | `conclusion` | `VARCHAR(30)` | NULL | — | — | V2 | Kết luận của hội đồng hoặc cán bộ kiểm tra, theo ngữ cảnh. |
| 7 | `student_feedback` | `TEXT` | NULL | — | — | V2 | Nội dung phản hồi dành cho sinh viên; khác với ghi chú nội bộ. |
| 8 | `internal_note` | `TEXT` | NULL | — | — | V2 | Ghi chú nội bộ, chỉ hiển thị cho vai trò được phân quyền. |
| 9 | `inspected_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ hoàn tất thao tác kiểm tra. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_post_review_inspections_project_post_revi_9692790f` | `project_post_review_submission_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_post_review_submission_id` | `project_post_review_submissions.id` | 1 | 0..1 | V2 | fk_project_post_review_inspections_project_post_revi_c1b40181 |
| `inspected_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_post_review_inspections_inspected_by_user_id |


**Tham chiếu đến bảng này:** `project_lifecycle_events.inspection_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_post_review_inspections_inspected_by_user_id` | `inspected_by_user_id` |



### 5.17. notifications — Thông báo

**Mô tả:** Thông báo theo Laravel, không thay thế bản ghi công bố. notifiable_type/id theo cơ chế polymorphic; FK tới users là biểu diễn trong PDM, phải đối chiếu migration thật trước khi áp đặt.

**Baseline triển khai:** Có bảng theo báo cáo Codex.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `CHAR(36)` | NOT NULL | — | PK | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `type` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên lớp/loại thông báo Laravel, không phải loại văn bản nghiệp vụ. |
| 3 | `notifiable_type` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Kiểu đối tượng nhận thông báo của Laravel; trong phạm vi này dự kiến User. |
| 4 | `notifiable_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Định danh người nhận theo notifiable_type; phải đúng tài khoản. |
| 5 | `data` | `TEXT` | NOT NULL | — | — | V2 | Payload thông báo (nội dung, loại sự kiện, tham chiếu hồ sơ); JSON logic trong cột TEXT theo PDM. |
| 6 | `read_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tài khoản đọc thông báo; NULL khi chưa đọc. |
| 7 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 8 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `notifiable_id` | `users.id` | 1 | 0..N | V2 | fk_notifications_notifiable_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_notifications_notifiable_type_notifiable_id` | `notifiable_type`, `notifiable_id` |
| `ix_notifications_notifiable_id_read_at` | `notifiable_id`, `read_at` |



### 5.18. project_decisions — Văn bản quyết định chính thức

**Mô tả:** Lưu số, loại, cơ quan, hiệu lực, file văn bản; không cấp hoặc ký quyết định trên hệ thống; phiên bản thay thế cùng phạm vi văn bản.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `decision_number` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Số/ký hiệu văn bản quyết định đã ban hành. |
| 3 | `decision_type` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Loại quyết định chính thức (giao nhiệm vụ, hội đồng, cho phép nghiệm thu lại, hủy/dừng…); danh mục mã cần đối chiếu/chốt. |
| 4 | `subject` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Trích yếu nội dung của văn bản. |
| 5 | `issuing_authority` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Đơn vị hoặc người có thẩm quyền ban hành văn bản. |
| 6 | `issued_on` | `DATE` | NOT NULL | — | — | V2 | Ngày ban hành quyết định. |
| 7 | `effective_on` | `DATE` | NULL | — | — | V2 | Ngày văn bản có hiệu lực nếu được xác định. |
| 8 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 9 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 10 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 11 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 12 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 13 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |
| 14 | `supersedes_decision_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_decisions.id | V2 | Văn bản quyết định trước đó bị thay thế hoặc hiệu chỉnh. |
| 15 | `internal_note` | `TEXT` | NULL | — | — | V2 | Ghi chú nội bộ, chỉ hiển thị cho vai trò được phân quyền. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_decisions_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_decisions_recorded_by_user_id |
| `supersedes_decision_id` | `project_decisions.id` | 0..1 | 0..N | V2 | fk_project_decisions_supersedes_decision_id |


**Tham chiếu đến bảng này:** `project_decisions.supersedes_decision_id`; `project_decision_projects.project_decision_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_decisions_decision_number` | `decision_number` |
| `ix_project_decisions_decision_type_issued_on` | `decision_type`, `issued_on` |
| `ix_project_decisions_recorded_by_user_id` | `recorded_by_user_id` |
| `ix_project_decisions_supersedes_decision_id` | `supersedes_decision_id` |



### 5.19. project_decision_projects — Quyết định áp dụng cho đề tài

**Mô tả:** N:N giữa văn bản và đề tài, không trùng cặp; bản hồ sơ được duyệt thuộc cùng đề tài. Phân biệt loại giao nhiệm vụ, lập hội đồng, cho phép nghiệm thu lại, hủy/dừng.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_decision_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_decisions.id | V2 | Mã văn bản quyết định được liên kết với đề tài. |
| 3 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 4 | `approved_document_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_documents.id | V2 | Phiên bản thuyết minh được phê duyệt làm căn cứ giao nhiệm vụ. |
| 5 | `assigned_start_on` | `DATE` | NULL | — | — | V2 | Ngày bắt đầu theo quyết định giao nhiệm vụ, nếu văn bản có nêu. |
| 6 | `assigned_due_on` | `DATE` | NULL | — | — | V2 | Hạn thực hiện theo quyết định, nếu văn bản có nêu. |
| 7 | `published_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |
| 8 | `published_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Tài khoản cán bộ thực hiện công bố. |
| 9 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 10 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_decision_projects_project_decision_id_project_id` | `project_decision_id`, `project_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_decision_id` | `project_decisions.id` | 1 | 0..N | V2 | fk_project_decision_projects_project_decision_id |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_decision_projects_project_id |
| `approved_document_id` | `project_documents.id` | 0..1 | 0..N | V2 | fk_project_decision_projects_approved_document_id |
| `published_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_decision_projects_published_by_user_id |


**Tham chiếu đến bảng này:** `project_contracts.assignment_link_id`; `project_acceptance_requests.authorization_decision_link_id` [BS]; `project_acceptance_schedule_events.council_decision_link_id`; `project_lifecycle_events.assignment_link_id`; `project_lifecycle_events.decision_link_id` [BS].


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_decision_projects_project_id_published_at` | `project_id`, `published_at` |
| `ix_project_decision_projects_approved_document_id` | `approved_document_id` |
| `ix_project_decision_projects_published_by_user_id` | `published_by_user_id` |



### 5.20. project_contracts — Hợp đồng triển khai

**Mô tả:** Lưu hợp đồng đã ký, mốc thời gian, đúng link giao nhiệm vụ; bảo toàn bản thay thế. Công bố riêng để chủ nhiệm và GVHD tải; không quản lý thanh toán.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `assignment_link_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_decision_projects.id | V2 | Liên kết giữa quyết định giao nhiệm vụ và đề tài; chỉ đúng loại quyết định. |
| 4 | `contract_number` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Số/ký hiệu hợp đồng đã ký bên ngoài hệ thống. |
| 5 | `contract_title` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên hợp đồng hoặc văn bản hợp đồng đã lưu. |
| 6 | `signed_on` | `DATE` | NOT NULL | — | — | V2 | Ngày ký hợp đồng theo văn bản. |
| 7 | `research_start_on` | `DATE` | NULL | — | — | V2 | Ngày bắt đầu nghiên cứu theo hợp đồng. |
| 8 | `research_due_on` | `DATE` | NULL | — | — | V2 | Hạn hoàn thành nghiên cứu theo hợp đồng; không nhầm thời hạn thanh lý. |
| 9 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 10 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 11 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 12 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 13 | `supersedes_contract_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_contracts.id | V2 | Hợp đồng trước bị thay thế; không tự coi mọi phụ lục là thay thế hợp đồng. |
| 14 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 15 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |
| 16 | `internal_note` | `TEXT` | NULL | — | — | V2 | Ghi chú nội bộ, chỉ hiển thị cho vai trò được phân quyền. |
| 17 | `published_at` | `TIMESTAMP` | NULL | — | — | BS | Thời điểm công bố bản hợp đồng đã ký cho chủ nhiệm và GVHD. [BR-XN 06] |
| 18 | `published_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | Cán bộ công bố hợp đồng; bắt buộc nếu published_at khác NULL. [BR-XN 06] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_contracts_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_contracts_project_id |
| `assignment_link_id` | `project_decision_projects.id` | 0..1 | 0..N | V2 | fk_project_contracts_assignment_link_id |
| `supersedes_contract_id` | `project_contracts.id` | 0..1 | 0..N | V2 | fk_project_contracts_supersedes_contract_id |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_contracts_recorded_by_user_id |
| `published_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_contracts.supersedes_contract_id`; `project_extension_requests.contract_id`; `project_acceptance_requests.contract_id`; `project_lifecycle_events.contract_id` [BS].


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_contracts_project_id_signed_on` | `project_id`, `signed_on` |
| `ix_project_contracts_contract_number` | `contract_number` |
| `ix_project_contracts_assignment_link_id` | `assignment_link_id` |
| `ix_project_contracts_supersedes_contract_id` | `supersedes_contract_id` |
| `ix_project_contracts_recorded_by_user_id` | `recorded_by_user_id` |



### 5.21. project_milestones — Mốc công việc của kế hoạch

**Mô tả:** Các mốc thuộc đợt kế hoạch, baseline tài liệu và đề tài nhất quán. Mỗi đợt có thứ tự mốc duy nhất; bản hiệu lực do GVHD xác nhận qua lifecycle event.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `baseline_document_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_documents.id | V2 | Phiên bản thuyết minh làm căn cứ; phải thuộc đề tài và phù hợp giai đoạn. |
| 4 | `sequence_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự mốc trong đợt kế hoạch (đề xuất UNIQUE với plan_submission_event_id). |
| 5 | `title` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên đề tài, mốc công việc, tài liệu hoặc sản phẩm tùy thực thể. |
| 6 | `description` | `TEXT` | NOT NULL | — | — | V2 | Mô tả nội dung nghiệp vụ hoặc hướng dẫn sử dụng tài liệu. |
| 7 | `expected_output` | `TEXT` | NULL | — | — | V2 | Kết quả hoặc sản phẩm dự kiến đạt được khi hoàn thành mốc. |
| 8 | `planned_start_on` | `DATE` | NOT NULL | — | — | V2 | Ngày dự kiến bắt đầu thực hiện mốc. |
| 9 | `planned_due_on` | `DATE` | NOT NULL | — | — | V2 | Ngày dự kiến hoàn thành mốc. |
| 10 | `created_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản lập bản ghi theo thẩm quyền của bảng. |
| 11 | `supersedes_milestone_id` | `BIGINT UNSIGNED` | NULL | — | UQ (đơn); FK → project_milestones.id | V2 | Mốc thuộc phiên bản kế hoạch trước được điều chỉnh hoặc thay thế. |
| 12 | `superseded_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm bản ghi bị thay thế hợp lệ. |
| 13 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 14 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |
| 15 | `plan_submission_event_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_lifecycle_events.id | BS | Đợt nộp kế hoạch chứa mốc này, FK tới event execution_plan_submitted; tạo trong cùng giao dịch với toàn bộ mốc. [BR-XN 07] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_milestones_supersedes_milestone_id` | `supersedes_milestone_id` | V2 |
| UNIQUE | `uq_pm_plan_sequence` | `plan_submission_event_id`, `sequence_number` | BS |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_milestones_project_id |
| `baseline_document_id` | `project_documents.id` | 1 | 0..N | V2 | fk_project_milestones_baseline_document_id |
| `created_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_milestones_created_by_user_id |
| `supersedes_milestone_id` | `project_milestones.id` | 0..1 | 0..1 | V2 | fk_project_milestones_supersedes_milestone_id |
| `plan_submission_event_id` | `project_lifecycle_events.id` | 1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_milestones.supersedes_milestone_id`; `project_milestone_updates.project_milestone_id`; `project_progress_report_items.project_milestone_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_milestones_project_id_sequence_number` | `project_id`, `sequence_number` |
| `ix_project_milestones_project_id_planned_due_on` | `project_id`, `planned_due_on` |
| `ix_project_milestones_baseline_document_id` | `baseline_document_id` |
| `ix_project_milestones_created_by_user_id` | `created_by_user_id` |



### 5.22. project_milestone_updates — Cập nhật thực hiện mốc

**Mô tả:** Báo cáo chi tiết kết quả, khó khăn, việc tiếp theo và chứng cứ tùy chọn; GVHD phản hồi, không thay đổi bản đã xem xét; nếu cần cập nhật tạo dòng mới.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_milestone_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_milestones.id | V2 | Mã mốc công việc được cập nhật hoặc báo cáo. |
| 3 | `reported_status` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Trạng thái do sinh viên báo cáo: not_started, in_progress, completed. |
| 4 | `achieved_results` | `TEXT` | NOT NULL | — | — | V2 | Nội dung kết quả thực tế đã thực hiện. |
| 5 | `difficulties` | `TEXT` | NULL | — | — | V2 | Khó khăn hoặc lý do công việc chưa hoàn thành. |
| 6 | `next_actions` | `TEXT` | NULL | — | — | V2 | Công việc dự kiến thực hiện tiếp theo. |
| 7 | `original_name` | `VARCHAR(255)` | NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 8 | `stored_path` | `VARCHAR(255)` | NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 9 | `mime_type` | `VARCHAR(100)` | NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 10 | `size_bytes` | `BIGINT UNSIGNED` | NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 11 | `updated_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản tạo lượt cập nhật tiến độ mốc. |
| 12 | `reported_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm sinh viên ghi nhận báo cáo tiến độ mốc. |
| 13 | `reviewed_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Tài khoản giảng viên có quyền xem xét/xác nhận. |
| 14 | `reviewed_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm người có thẩm quyền xem xét. |
| 15 | `review_outcome` | `VARCHAR(30)` | NULL | — | — | V2 | Kết luận về bản cập nhật tiến độ một mốc; khác xác nhận toàn bộ kế hoạch và kết luận báo cáo tháng. |
| 16 | `supervisor_feedback` | `TEXT` | NULL | — | — | V2 | Nhận xét chuyên môn của giảng viên hướng dẫn. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_milestone_updates_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_milestone_id` | `project_milestones.id` | 1 | 0..N | V2 | fk_project_milestone_updates_project_milestone_id |
| `updated_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_milestone_updates_updated_by_user_id |
| `reviewed_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_milestone_updates_reviewed_by_user_id |


**Tham chiếu đến bảng này:** `project_progress_report_items.milestone_update_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_milestone_updates_project_milestone_id_reported_at` | `project_milestone_id`, `reported_at` |
| `ix_project_milestone_updates_updated_by_user_id` | `updated_by_user_id` |
| `ix_project_milestone_updates_reviewed_by_user_id` | `reviewed_by_user_id` |



### 5.23. progress_report_periods — Kỳ báo cáo tiến độ tháng

**Mô tả:** Đề xuất hệ thống, cán bộ kiểm tra công bố; kỳ theo dự án, khoảng ngày hợp lệ, hạn nộp riêng; hủy không xóa báo cáo đã có.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `period_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự kỳ báo cáo trong đề tài. |
| 4 | `period_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên kỳ báo cáo phục vụ hiển thị. |
| 5 | `period_start_on` | `DATE` | NOT NULL | — | — | V2 | Ngày đầu khoảng thời gian báo cáo. |
| 6 | `period_end_on` | `DATE` | NOT NULL | — | — | V2 | Ngày cuối khoảng thời gian báo cáo. |
| 7 | `due_at` | `DATETIME` | NOT NULL | — | — | V2 | Mốc thời gian hạn nộp theo quy định của từng yêu cầu/kỳ báo cáo. |
| 8 | `instructions` | `TEXT` | NULL | — | — | V2 | Nội dung yêu cầu hoặc hướng dẫn nghiệp vụ dành cho sinh viên. |
| 9 | `created_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản lập bản ghi theo thẩm quyền của bảng. |
| 10 | `published_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |
| 11 | `cancelled_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm kỳ báo cáo được hủy hợp lệ; NULL nếu chưa hủy. |
| 12 | `cancellation_reason` | `TEXT` | NULL | — | — | V2 | Lý do hủy kỳ báo cáo; bắt buộc khi hủy. |
| 13 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 14 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |
| 15 | `published_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | Cán bộ công bố kỳ; bắt buộc khi published_at có giá trị. [BR-XN 08] |
| 16 | `cancelled_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | Cán bộ hủy kỳ; bắt buộc khi cancelled_at có giá trị. [BR-XN 08] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_progress_report_periods_project_id_period_number` | `project_id`, `period_number` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_progress_report_periods_project_id |
| `created_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_progress_report_periods_created_by_user_id |
| `published_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |
| `cancelled_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_progress_reports.progress_report_period_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_progress_report_periods_due_at_published_at` | `due_at`, `published_at` |
| `ix_progress_report_periods_created_by_user_id` | `created_by_user_id` |



### 5.24. project_progress_reports — Phiên bản báo cáo tiến độ

**Mô tả:** Mỗi kỳ nhiều lượt nộp; lưu tệp và kế hoạch đã xác nhận tại thời điểm nộp. Nội dung bất biến sau nộp, trả lại thì thêm lượt.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `progress_report_period_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → progress_report_periods.id | V2 | Mã kỳ báo cáo mà phiên bản nộp thuộc về. |
| 3 | `attempt_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số lần nộp báo cáo trong một kỳ báo cáo. |
| 4 | `summary` | `TEXT` | NOT NULL | — | — | V2 | Tóm tắt nội dung công việc đã thực hiện trong kỳ. |
| 5 | `uncompleted_explanation` | `TEXT` | NULL | — | — | V2 | Giải trình các nội dung chưa hoàn thành. |
| 6 | `proposals` | `TEXT` | NULL | — | — | V2 | Kiến nghị hoặc đề xuất trong báo cáo. |
| 7 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 8 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 9 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 10 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 11 | `submitted_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản sinh viên chủ nhiệm thực hiện nộp. |
| 12 | `submitted_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm gửi hồ sơ hoặc phiên bản nộp; do máy chủ ghi nhận. |
| 13 | `plan_submission_event_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_lifecycle_events.id | BS | Đợt kế hoạch đã được GVHD xác nhận và có hiệu lực khi nộp báo cáo; giữ để tái hiện lịch sử. [BR-XN 07, 09] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_progress_reports_progress_report_period_i_46bd1b0e` | `progress_report_period_id`, `attempt_number` | V2 |
| UNIQUE | `uq_project_progress_reports_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `progress_report_period_id` | `progress_report_periods.id` | 1 | 0..N | V2 | fk_project_progress_reports_progress_report_period_id |
| `submitted_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_progress_reports_submitted_by_user_id |
| `plan_submission_event_id` | `project_lifecycle_events.id` | 1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_progress_report_items.progress_report_id`; `project_progress_reviews.progress_report_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_progress_reports_submitted_at` | `submitted_at` |
| `ix_project_progress_reports_submitted_by_user_id` | `submitted_by_user_id` |



### 5.25. project_progress_report_items — Chi tiết báo cáo theo mốc

**Mô tả:** Mỗi mốc tối đa một dòng trong một báo cáo; lưu snapshot nội dung, mốc và bản cập nhật thuộc đúng dự án/đợt kế hoạch.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `progress_report_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_progress_reports.id | V2 | Mã phiên bản báo cáo tiến độ. |
| 3 | `project_milestone_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_milestones.id | V2 | Mã mốc công việc được cập nhật hoặc báo cáo. |
| 4 | `milestone_update_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_milestone_updates.id | V2 | Mã lượt cập nhật mốc được dùng làm căn cứ báo cáo, nếu có. |
| 5 | `planned_work_snapshot` | `TEXT` | NOT NULL | — | — | V2 | Nội dung kế hoạch được chốt tại thời điểm gửi báo cáo; bảo toàn lịch sử. |
| 6 | `execution_status` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Trạng thái thực hiện của nội dung tại thời điểm nộp báo cáo. |
| 7 | `achieved_output` | `TEXT` | NULL | — | — | V2 | Kết quả/sản phẩm đạt được của nội dung báo cáo. |
| 8 | `note` | `TEXT` | NULL | — | — | V2 | Ghi chú hoặc giải trình liên quan đến bản ghi. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_progress_report_items_progress_report_id__272ff580` | `progress_report_id`, `project_milestone_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `progress_report_id` | `project_progress_reports.id` | 1 | 0..N | V2 | fk_project_progress_report_items_progress_report_id |
| `project_milestone_id` | `project_milestones.id` | 1 | 0..N | V2 | fk_project_progress_report_items_project_milestone_id |
| `milestone_update_id` | `project_milestone_updates.id` | 0..1 | 0..N | V2 | fk_project_progress_report_items_milestone_update_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_progress_report_items_project_milestone_id` | `project_milestone_id` |
| `ix_project_progress_report_items_milestone_update_id` | `milestone_update_id` |



### 5.26. project_progress_reviews — Kết luận của GVHD/cán bộ

**Mô tả:** GVHD xác nhận trước cán bộ tiếp nhận; mỗi vai trò tối đa một kết luận chính thức một lần nộp, phản hồi giữ nguyên.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `progress_report_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_progress_reports.id | V2 | Mã phiên bản báo cáo tiến độ. |
| 3 | `reviewer_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản giảng viên hoặc cán bộ xem xét báo cáo. |
| 4 | `reviewer_role` | `VARCHAR(30)` | NOT NULL | — | UQ (ghép) | V2 | Vai trò khi kết luận: GVHD hoặc cán bộ được phân quyền; phải khớp người xem xét và trình tự. |
| 5 | `outcome` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Kết luận của GVHD/cán bộ theo vai trò: xác nhận/tiếp nhận hoặc trả lại; không tự đồng nhất hai vai trò. |
| 6 | `feedback` | `TEXT` | NULL | — | — | V2 | Nhận xét/phản hồi được phép hiển thị cho sinh viên hoặc chủ thể liên quan. |
| 7 | `internal_note` | `TEXT` | NULL | — | — | V2 | Ghi chú nội bộ, chỉ hiển thị cho vai trò được phân quyền. |
| 8 | `reviewed_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm người có thẩm quyền xem xét. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_ppr_report_role` | `progress_report_id`, `reviewer_role` | BS |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `progress_report_id` | `project_progress_reports.id` | 1 | 0..N | V2 | fk_project_progress_reviews_progress_report_id |
| `reviewer_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_progress_reviews_reviewer_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_progress_reviews_progress_report_id_revie_e0648f88` | `progress_report_id`, `reviewer_role`, `reviewed_at` |
| `ix_project_progress_reviews_reviewer_user_id` | `reviewer_user_id` |



### 5.27. project_extension_requests — Đơn đề nghị gia hạn

**Mô tả:** Đơn theo lần đề nghị, hợp đồng đúng đề tài, ngày hạn cũ/mới, lý do, GVHD xem xét trước cán bộ. Không sửa đơn đã xem xét.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `request_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự đơn xin gia hạn trong đề tài; không phải số lần gia hạn được duyệt. |
| 4 | `contract_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_contracts.id | V2 | Mã hợp đồng đã ký làm căn cứ nghiệp vụ. |
| 5 | `previous_due_on` | `DATE` | NOT NULL | — | — | V2 | Hạn thực hiện hiện hành trước khi sinh viên xin gia hạn. |
| 6 | `requested_due_on` | `DATE` | NOT NULL | — | — | V2 | Hạn mới do sinh viên đề nghị. |
| 7 | `completed_work` | `TEXT` | NOT NULL | — | — | V2 | Nội dung đã thực hiện trước thời điểm xin gia hạn. |
| 8 | `remaining_work` | `TEXT` | NOT NULL | — | — | V2 | Nội dung còn lại cần thêm thời gian để hoàn thiện. |
| 9 | `reason` | `TEXT` | NOT NULL | — | — | V2 | Lý do, nội dung giải trình hoặc căn cứ của hành động tương ứng. |
| 10 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 11 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 12 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 13 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 14 | `submitted_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản sinh viên chủ nhiệm thực hiện nộp. |
| 15 | `submitted_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm gửi hồ sơ hoặc phiên bản nộp; do máy chủ ghi nhận. |
| 16 | `supervisor_reviewed_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | GVHD đúng đề tài thực hiện xem xét hồ sơ. [BR-XN 11] |
| 17 | `supervisor_reviewed_at` | `TIMESTAMP` | NULL | — | — | BS | Thời điểm GVHD đưa ra kết luận xem xét; NULL khi đang chờ. [BR-XN 11] |
| 18 | `supervisor_review_outcome` | `VARCHAR(30)` | NULL | — | — | BS | Đề xuất mã kết quả: confirmed, commented (xác nhận hoặc nhận xét đề nghị); NULL khi đang chờ. [BR-XN 11] |
| 19 | `supervisor_feedback` | `TEXT` | NULL | — | — | BS | Nhận xét chuyên môn hoặc lý do trả lại; bắt buộc với kết quả nhận xét/trả lại. [BR-XN 11] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_extension_requests_project_id_request_number` | `project_id`, `request_number` | V2 |
| UNIQUE | `uq_project_extension_requests_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_extension_requests_project_id |
| `contract_id` | `project_contracts.id` | 0..1 | 0..N | V2 | fk_project_extension_requests_contract_id |
| `submitted_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_extension_requests_submitted_by_user_id |
| `supervisor_reviewed_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_extension_decisions.project_extension_request_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_extension_requests_submitted_at` | `submitted_at` |
| `ix_project_extension_requests_contract_id` | `contract_id` |
| `ix_project_extension_requests_submitted_by_user_id` | `submitted_by_user_id` |



### 5.28. project_extension_decisions — Quyết định xử lý gia hạn

**Mô tả:** Lưu phiên bản quyết định và căn cứ; chỉ áp dụng hạn mới hợp lệ, ngoại lệ phải có căn cứ, lịch sử sự kiện; không coi số đơn là số lần được gia hạn.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_extension_request_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_extension_requests.id | V2 | Mã đơn xin gia hạn được xử lý. |
| 3 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 4 | `outcome` | `VARCHAR(20)` | NOT NULL | — | — | V2 | Kết quả quyết định gia hạn có thẩm quyền: chấp thuận hoặc không chấp thuận theo văn bản; đối chiếu danh mục mã. |
| 5 | `approved_due_on` | `DATE` | NULL | — | — | V2 | Hạn mới được ghi nhận theo quyết định chấp thuận; NULL nếu không chấp thuận. |
| 6 | `decided_on` | `DATE` | NOT NULL | — | — | V2 | Ngày cấp có thẩm quyền xác lập kết quả xử lý đơn. |
| 7 | `source_reference` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Số/ký hiệu hoặc nội dung tham chiếu tài liệu làm căn cứ. |
| 8 | `original_name` | `VARCHAR(255)` | NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 9 | `stored_path` | `VARCHAR(255)` | NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 10 | `mime_type` | `VARCHAR(100)` | NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 11 | `size_bytes` | `BIGINT UNSIGNED` | NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 12 | `student_feedback` | `TEXT` | NULL | — | — | V2 | Nội dung phản hồi dành cho sinh viên; khác với ghi chú nội bộ. |
| 13 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 14 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |
| 15 | `published_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |
| 16 | `published_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Tài khoản cán bộ thực hiện công bố. |
| 17 | `exception_reason` | `TEXT` | NULL | — | — | BS | Giải trình trường hợp ngoại lệ; bắt buộc khi vượt giới hạn quy chế áp dụng, đồng thời phải có căn cứ thẩm quyền. [BR-XN 12] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_extension_decisions_project_extension_req_0ef4679d` | `project_extension_request_id`, `version_number` | V2 |
| UNIQUE | `uq_project_extension_decisions_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_extension_request_id` | `project_extension_requests.id` | 1 | 0..N | V2 | fk_project_extension_decisions_project_extension_request_id |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_extension_decisions_recorded_by_user_id |
| `published_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_extension_decisions_published_by_user_id |


**Tham chiếu đến bảng này:** `project_lifecycle_events.extension_decision_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_extension_decisions_published_at` | `published_at` |
| `ix_project_extension_decisions_recorded_by_user_id` | `recorded_by_user_id` |
| `ix_project_extension_decisions_published_by_user_id` | `published_by_user_id` |



### 5.29. project_acceptance_requests — Hồ sơ đề nghị nghiệm thu

**Mô tả:** Mỗi attempt là một phiên bản hồ sơ. GVHD xác nhận trước cán bộ kiểm tra. Nếu nghiệm thu lại sau kết quả không đạt, phải gắn kết quả và căn cứ có thẩm quyền.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `attempt_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Lượt nộp hồ sơ nghiệm thu, không phải số lần Hội đồng nghiệm thu chính thức. |
| 4 | `contract_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_contracts.id | V2 | Mã hợp đồng đã ký làm căn cứ nghiệp vụ. |
| 5 | `completion_summary` | `TEXT` | NOT NULL | — | — | V2 | Tóm tắt nội dung nghiên cứu đã hoàn thành phục vụ nghiệm thu. |
| 6 | `products_summary` | `TEXT` | NOT NULL | — | — | V2 | Tóm tắt các sản phẩm giao nộp theo thuyết minh/hợp đồng. |
| 7 | `submitted_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản sinh viên chủ nhiệm thực hiện nộp. |
| 8 | `submitted_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm gửi hồ sơ hoặc phiên bản nộp; do máy chủ ghi nhận. |
| 9 | `inspection_outcome` | `VARCHAR(30)` | NULL | — | — | V2 | Kết luận cán bộ kiểm tra điều kiện, thành phần hồ sơ nghiệm thu. |
| 10 | `inspection_feedback` | `TEXT` | NULL | — | — | V2 | Nội dung phản hồi hoặc yêu cầu bổ sung hồ sơ của cán bộ. |
| 11 | `inspected_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | V2 | Cán bộ thực hiện kiểm tra hồ sơ. |
| 12 | `inspected_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cán bộ hoàn tất thao tác kiểm tra. |
| 13 | `supervisor_reviewed_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | GVHD đúng đề tài thực hiện xem xét hồ sơ. [BR-XN 13] |
| 14 | `supervisor_reviewed_at` | `TIMESTAMP` | NULL | — | — | BS | Thời điểm GVHD đưa ra kết luận xem xét; NULL khi đang chờ. [BR-XN 13] |
| 15 | `supervisor_review_outcome` | `VARCHAR(30)` | NULL | — | — | BS | Đề xuất mã kết quả: confirmed, returned (xác nhận hoặc trả lại); NULL khi đang chờ. [BR-XN 13] |
| 16 | `supervisor_feedback` | `TEXT` | NULL | — | — | BS | Nhận xét chuyên môn hoặc lý do trả lại; bắt buộc với kết quả nhận xét/trả lại. [BR-XN 13] |
| 17 | `previous_acceptance_result_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_acceptance_results.id | BS | Kết quả nghiệm thu Không đạt hiện hành trước đợt nghiệm thu lại có thẩm quyền; NULL với hồ sơ nghiệm thu lần đầu. [BR-XN 15] |
| 18 | `authorization_decision_link_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_decision_projects.id | BS | Liên kết quyết định cho phép nghiệm thu lại cùng đề tài; bắt buộc cùng previous_acceptance_result_id. [BR-XN 15] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_acceptance_requests_project_id_attempt_number` | `project_id`, `attempt_number` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_acceptance_requests_project_id |
| `contract_id` | `project_contracts.id` | 0..1 | 0..N | V2 | fk_project_acceptance_requests_contract_id |
| `submitted_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_acceptance_requests_submitted_by_user_id |
| `inspected_by_user_id` | `users.id` | 0..1 | 0..N | V2 | fk_project_acceptance_requests_inspected_by_user_id |
| `supervisor_reviewed_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |
| `previous_acceptance_result_id` | `project_acceptance_results.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |
| `authorization_decision_link_id` | `project_decision_projects.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_acceptance_documents.project_acceptance_request_id`; `project_acceptance_schedule_events.project_acceptance_request_id`; `project_acceptance_results.project_acceptance_request_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_acceptance_requests_inspection_outcome_submitted_at` | `inspection_outcome`, `submitted_at` |
| `ix_project_acceptance_requests_contract_id` | `contract_id` |
| `ix_project_acceptance_requests_submitted_by_user_id` | `submitted_by_user_id` |
| `ix_project_acceptance_requests_inspected_by_user_id` | `inspected_by_user_id` |



### 5.30. project_acceptance_documents — Tài liệu hồ sơ nghiệm thu và hoàn thiện

**Mô tả:** Sử dụng loại hồ sơ trước/sau nghiệm thu riêng; hậu nghiệm thu thuộc event đợt nộp cùng kết quả hiện hành. Không ghi đè file đã nộp, giữ lịch sử đầy đủ.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_acceptance_request_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_acceptance_requests.id | V2 | Mã hồ sơ đề nghị nghiệm thu. |
| 3 | `document_type` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Loại tài liệu; phân biệt trước nghiệm thu và sau nghiệm thu. Mã mới đề xuất post_acceptance_report, post_acceptance_product; tệp chứng cứ cuối nếu cần cùng đợt. |
| 4 | `title` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên đề tài, mốc công việc, tài liệu hoặc sản phẩm tùy thực thể. |
| 5 | `description` | `TEXT` | NULL | — | — | V2 | Mô tả nội dung nghiệp vụ hoặc hướng dẫn sử dụng tài liệu. |
| 6 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 7 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 8 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 9 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 10 | `uploaded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện tải tệp lên. |
| 11 | `uploaded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm hệ thống ghi nhận tệp tải lên. |
| 12 | `finalization_submission_event_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_lifecycle_events.id | BS | Đợt nộp hoàn thiện sau nghiệm thu chứa tệp này, trỏ tới acceptance_finalization_submitted; NULL đối với tệp hồ sơ trước nghiệm thu. [BR-XN 14] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_acceptance_documents_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_acceptance_request_id` | `project_acceptance_requests.id` | 1 | 0..N | V2 | fk_project_acceptance_documents_project_acceptance_request_id |
| `uploaded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_acceptance_documents_uploaded_by_user_id |
| `finalization_submission_event_id` | `project_lifecycle_events.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_acceptance_documents_project_acceptance_r_663081d0` | `project_acceptance_request_id`, `document_type` |
| `ix_project_acceptance_documents_uploaded_by_user_id` | `uploaded_by_user_id` |



### 5.31. project_acceptance_schedule_events — Lịch nghiệm thu

**Mô tả:** Ghi lịch/điều chỉnh/hủy; đúng yêu cầu đủ điều kiện và quyết định thành lập hội đồng cùng đề tài. Thay lịch không phải thêm lần nghiệm thu chính thức.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_acceptance_request_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_acceptance_requests.id | V2 | Mã hồ sơ đề nghị nghiệm thu. |
| 3 | `council_decision_link_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_decision_projects.id | V2 | Liên kết văn bản quyết định thành lập hội đồng nghiệm thu với đề tài. |
| 4 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 5 | `event_type` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Loại sự kiện lịch nghiệm thu (tạo, thay đổi, hủy); không phải loại kết quả. |
| 6 | `scheduled_at` | `DATETIME` | NULL | — | — | V2 | Ngày giờ họp hội đồng theo lịch được ghi nhận. |
| 7 | `location` | `VARCHAR(255)` | NULL | — | — | V2 | Địa điểm họp hoặc tổ chức hội đồng. |
| 8 | `reason` | `TEXT` | NULL | — | — | V2 | Lý do, nội dung giải trình hoặc căn cứ của hành động tương ứng. |
| 9 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 10 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_acceptance_schedule_events_project_accept_9cb2fd81` | `project_acceptance_request_id`, `version_number` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_acceptance_request_id` | `project_acceptance_requests.id` | 1 | 0..N | V2 | fk_project_acceptance_schedule_events_project_accept_90c3dd43 |
| `council_decision_link_id` | `project_decision_projects.id` | 0..1 | 0..N | V2 | fk_project_acceptance_schedule_events_council_decision_link_id |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_acceptance_schedule_events_recorded_by_user_id |


**Tham chiếu đến bảng này:** `project_acceptance_results.acceptance_schedule_event_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_acceptance_schedule_events_scheduled_at` | `scheduled_at` |
| `ix_project_acceptance_schedule_events_council_decision_link_id` | `council_decision_link_id` |
| `ix_project_acceptance_schedule_events_recorded_by_user_id` | `recorded_by_user_id` |



### 5.32. project_acceptance_results — Kết quả nghiệm thu

**Mô tả:** Ghi kết luận/điểm/xếp loại từ hội đồng, theo phiên bản; chỉ kết quả hiện hành công bố mới kích hoạt bước hoàn thiện hoặc xử lý không đạt. Không tự tính hay đóng.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_acceptance_request_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → project_acceptance_requests.id | V2 | Mã hồ sơ đề nghị nghiệm thu. |
| 3 | `acceptance_schedule_event_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_acceptance_schedule_events.id | V2 | Mã sự kiện lịch nghiệm thu làm căn cứ kết quả; phải thuộc chính hồ sơ. |
| 4 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 5 | `evaluated_on` | `DATE` | NOT NULL | — | — | V2 | Ngày hội đồng tổ chức nghiệm thu. |
| 6 | `result` | `VARCHAR(20)` | NOT NULL | — | — | V2 | Kết quả nghiệm thu Đạt hoặc Không đạt do Hội đồng xác lập; không đồng nhất với kết thúc đề tài. |
| 7 | `classification` | `VARCHAR(30)` | NULL | — | — | V2 | Mức xếp loại do hội đồng xác lập; không tự tính điểm thay hội đồng. |
| 8 | `average_score` | `DECIMAL(5,2)` | NULL | — | — | V2 | Điểm trung bình Hội đồng theo nguồn chính thức; không tự chấm điểm, không tự suy ra xếp loại. |
| 9 | `vote_count` | `INT UNSIGNED` | NULL | — | — | V2 | Số phiếu theo nguồn chính thức; không tự suy ra số người hay kết quả. |
| 10 | `conclusion` | `TEXT` | NOT NULL | — | — | V2 | Kết luận của hội đồng hoặc cán bộ kiểm tra, theo ngữ cảnh. |
| 11 | `feedback` | `TEXT` | NULL | — | — | V2 | Nhận xét/phản hồi được phép hiển thị cho sinh viên hoặc chủ thể liên quan. |
| 12 | `source_reference` | `VARCHAR(255)` | NULL | — | — | V2 | Số/ký hiệu hoặc nội dung tham chiếu tài liệu làm căn cứ. |
| 13 | `correction_reason` | `TEXT` | NULL | — | — | V2 | Lý do hiệu chỉnh phiên bản kết quả; bắt buộc khi ghi bản hiệu chỉnh. |
| 14 | `recorded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Cán bộ ghi nhận thông tin hoặc văn bản đã có căn cứ. |
| 15 | `recorded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm cán bộ ghi nhận dữ liệu vào hệ thống. |
| 16 | `finalization_due_at` | `TIMESTAMP` | NULL | — | — | BS | Hạn hoàn thiện theo căn cứ áp dụng cho kết quả Đạt, NULL nếu chưa xác lập. Hạn cần được xác định trước khi kích hoạt nghĩa vụ có hạn, không tự đặt 03 tuần. [BR-XN 14] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_acceptance_results_project_acceptance_req_f194be3e` | `project_acceptance_request_id`, `version_number` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_acceptance_request_id` | `project_acceptance_requests.id` | 1 | 0..N | V2 | fk_project_acceptance_results_project_acceptance_request_id |
| `acceptance_schedule_event_id` | `project_acceptance_schedule_events.id` | 1 | 0..N | V2 | fk_project_acceptance_results_acceptance_schedule_event_id |
| `recorded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_acceptance_results_recorded_by_user_id |


**Tham chiếu đến bảng này:** `project_acceptance_requests.previous_acceptance_result_id` [BS]; `project_acceptance_result_attachments.project_acceptance_result_id`; `project_acceptance_result_publications.project_acceptance_result_id`; `project_lifecycle_events.acceptance_result_id`.


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_acceptance_results_result_evaluated_on` | `result`, `evaluated_on` |
| `ix_project_acceptance_results_acceptance_schedule_event_id` | `acceptance_schedule_event_id` |
| `ix_project_acceptance_results_recorded_by_user_id` | `recorded_by_user_id` |



### 5.33. project_acceptance_result_attachments — Chứng cứ nghiệm thu

**Mô tả:** Tệp nguồn, phiếu, biên bản; private, batch và trạng thái; giữ chứng cứ kết quả đã công bố.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_acceptance_result_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → project_acceptance_results.id | V2 | Mã phiên bản kết quả nghiệm thu. |
| 3 | `type` | `VARCHAR(30)` | NOT NULL | — | — | V2 | Loại chứng cứ hoặc lớp thông báo, theo bảng tương ứng. |
| 4 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 5 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 6 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 7 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 8 | `uploaded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện tải tệp lên. |
| 9 | `upload_batch_id` | `VARCHAR(36)` | NOT NULL | — | — | V2 | Mã định danh nhóm tệp được tải trong cùng thao tác. |
| 10 | `status` | `VARCHAR(24)` | NOT NULL | — | — | V2 | Trạng thái quản lý tệp chứng cứ nghiệm thu; áp dụng cơ chế đã kiểm chứng của chứng cứ thẩm định. |
| 11 | `deletion_requested_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm yêu cầu xóa tệp trong quy trình dọn tệp có kiểm soát. |
| 12 | `uploaded_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm hệ thống ghi nhận tệp tải lên. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_acceptance_result_attachments_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_acceptance_result_id` | `project_acceptance_results.id` | 1 | 0..N | V2 | fk_project_acceptance_result_attachments_project_acc_e904c2f3 |
| `uploaded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_acceptance_result_attachments_uploaded_by_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_acceptance_result_attachments_project_acc_900a0396` | `project_acceptance_result_id`, `type` |
| `ix_project_acceptance_result_attachments_upload_batch_id_id` | `upload_batch_id`, `id` |
| `ix_project_acceptance_result_attachments_status_id` | `status`, `id` |
| `ix_project_acceptance_result_attachments_deletion_re_390b9bb9` | `deletion_requested_at`, `id` |
| `ix_project_acceptance_result_attachments_uploaded_by_user_id` | `uploaded_by_user_id` |



### 5.34. project_acceptance_result_publications — Công bố kết quả nghiệm thu

**Mô tả:** Mỗi phiên bản tối đa một bản công bố; khi hiệu chỉnh phải vô hiệu hóa quy trình hậu nghiệm thu dựa trên bản cũ, giữ lịch sử.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_acceptance_result_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (đơn); FK → project_acceptance_results.id | V2 | Mã phiên bản kết quả nghiệm thu. |
| 3 | `published_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản cán bộ thực hiện công bố. |
| 4 | `published_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_project_acceptance_result_publications_project_ac_cec09997` | `project_acceptance_result_id` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_acceptance_result_id` | `project_acceptance_results.id` | 1 | 0..1 | V2 | fk_project_acceptance_result_publications_project_ac_1b646eef |
| `published_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_acceptance_result_publications_published_by_user_id |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_acceptance_result_publications_published_at` | `published_at` |
| `ix_project_acceptance_result_publications_published_by_user_id` | `published_by_user_id` |



### 5.35. project_lifecycle_events — Lịch sử và căn cứ vòng đời

**Mô tả:** Chỉ ghi nối tiếp, lưu căn cứ có kiểu rõ; thêm sự kiện nộp/xác nhận kế hoạch và nộp/kiểm tra hoàn thiện; sự kiện không chuyển stage có from_stage=to_stage. Không thay thành bảng JSON tổng hợp.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `project_id` | `BIGINT UNSIGNED` | NOT NULL | — | UQ (ghép); FK → projects.id | V2 | Mã đề tài sở hữu hoặc liên quan đến bản ghi. |
| 3 | `event_type` | `VARCHAR(40)` | NOT NULL | — | UQ (ghép) | V2 | Loại sự kiện vòng đời, bao gồm sự kiện nghiệp vụ không chuyển giai đoạn. Dùng danh mục có kiểm soát, xem mục 4. |
| 4 | `from_stage` | `VARCHAR(40)` | NULL | — | — | V2 | Giai đoạn trước sự kiện; NULL ở sự kiện khởi đầu. |
| 5 | `to_stage` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Giai đoạn sau sự kiện; có thể giống from_stage đối với sự kiện không chuyển giai đoạn. |
| 6 | `review_result_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_review_results.id | V2 | Phiên bản kết quả thẩm định làm căn cứ sự kiện. |
| 7 | `inspection_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_post_review_inspections.id | V2 | Kết luận kiểm tra bản hoàn thiện hậu hội đồng làm căn cứ. |
| 8 | `assignment_link_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_decision_projects.id | V2 | Liên kết giữa quyết định giao nhiệm vụ và đề tài; chỉ đúng loại quyết định. |
| 9 | `extension_decision_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_extension_decisions.id | V2 | Phiên bản quyết định gia hạn làm căn cứ sự kiện. |
| 10 | `acceptance_result_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_acceptance_results.id | V2 | Phiên bản kết quả nghiệm thu làm căn cứ sự kiện. |
| 11 | `changed_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện sự kiện hoặc thay đổi trạng thái. |
| 12 | `reason` | `TEXT` | NULL | — | — | V2 | Lý do, phản hồi nghiệp vụ hoặc căn cứ văn bản; bắt buộc cho miễn hoàn thiện, trả lại, hủy/dừng, xử lý ngoại lệ theo loại sự kiện. |
| 13 | `occurred_at` | `TIMESTAMP` | NOT NULL | — | — | V2 | Thời điểm hệ thống ghi nhận sự kiện; không thay thế ngày văn bản/hội đồng. |
| 14 | `sequence_number` | `INT UNSIGNED` | NULL | — | UQ (ghép) | BS | Số đợt nộp kế hoạch hoặc hậu nghiệm thu trong đề tài và loại sự kiện tương ứng; các loại sự kiện khác để NULL. [BR-XN 07, 14] |
| 15 | `related_event_id` | `BIGINT UNSIGNED` | NULL | — | UQ (đơn); FK → project_lifecycle_events.id | BS | Sự kiện nộp mà kết luận xác nhận/trả lại đang đánh giá; phải đúng loại và cùng đề tài. [BR-XN 07, 14] |
| 16 | `decision_link_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_decision_projects.id | BS | Liên kết văn bản thẩm quyền áp dụng cho đề tài khi xử lý không đạt, hủy/dừng hoặc căn cứ liên quan. [BR-XN 15, 16] |
| 17 | `contract_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_contracts.id | BS | Hợp đồng đã ký tương ứng khi ghi sự kiện bắt đầu thực hiện; không dùng thay assignment_link_id. [BR-XN 05] |
| 18 | `post_review_request_id` | `BIGINT UNSIGNED` | NULL | — | FK → project_post_review_requests.id | BS | Yêu cầu hậu hội đồng bị đình chỉ hoặc xác lập lại làm căn cứ sự kiện. [BR-XN 04] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_ple_project_event_sequence` | `project_id`, `event_type`, `sequence_number` | BS |
| UNIQUE | `uq_ple_related_event` | `related_event_id` | BS |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `project_id` | `projects.id` | 1 | 0..N | V2 | fk_project_lifecycle_events_project_id |
| `review_result_id` | `project_review_results.id` | 0..1 | 0..N | V2 | fk_project_lifecycle_events_review_result_id |
| `inspection_id` | `project_post_review_inspections.id` | 0..1 | 0..N | V2 | fk_project_lifecycle_events_inspection_id |
| `assignment_link_id` | `project_decision_projects.id` | 0..1 | 0..N | V2 | fk_project_lifecycle_events_assignment_link_id |
| `extension_decision_id` | `project_extension_decisions.id` | 0..1 | 0..N | V2 | fk_project_lifecycle_events_extension_decision_id |
| `acceptance_result_id` | `project_acceptance_results.id` | 0..1 | 0..N | V2 | fk_project_lifecycle_events_acceptance_result_id |
| `changed_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_project_lifecycle_events_changed_by_user_id |
| `related_event_id` | `project_lifecycle_events.id` | 0..1 | 0..1 | BS | (đặt tên khi viết migration) |
| `decision_link_id` | `project_decision_projects.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |
| `contract_id` | `project_contracts.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |
| `post_review_request_id` | `project_post_review_requests.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** `project_milestones.plan_submission_event_id` [BS]; `project_progress_reports.plan_submission_event_id` [BS]; `project_acceptance_documents.finalization_submission_event_id` [BS]; `project_lifecycle_events.related_event_id` [BS].


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_project_lifecycle_events_project_id_occurred_at` | `project_id`, `occurred_at` |
| `ix_project_lifecycle_events_project_id_to_stage` | `project_id`, `to_stage` |
| `ix_project_lifecycle_events_review_result_id` | `review_result_id` |
| `ix_project_lifecycle_events_inspection_id` | `inspection_id` |
| `ix_project_lifecycle_events_assignment_link_id` | `assignment_link_id` |
| `ix_project_lifecycle_events_extension_decision_id` | `extension_decision_id` |
| `ix_project_lifecycle_events_acceptance_result_id` | `acceptance_result_id` |
| `ix_project_lifecycle_events_changed_by_user_id` | `changed_by_user_id` |



### 5.36. reference_templates — Biểu mẫu tham khảo

**Mô tả:** Mã biểu mẫu theo version, tài liệu và thời điểm công bố/ngừng công bố; giữ phiên bản cũ. Mỗi mã tối đa một version đang công bố theo transaction.

**Baseline triển khai:** Dự kiến, chưa báo cáo triển khai.


| # | Thuộc tính | Kiểu dữ liệu | Cho phép NULL | Mặc định | Khóa | Nguồn | Diễn giải |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGINT UNSIGNED` | NOT NULL | — | PK; AI | V2 | Mã định danh duy nhất của bản ghi. |
| 2 | `template_code` | `VARCHAR(50)` | NOT NULL | — | UQ (ghép) | V2 | Mã biểu mẫu; kết hợp phiên bản để nhận diện tài liệu. |
| 3 | `template_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên biểu mẫu tham khảo. |
| 4 | `category` | `VARCHAR(40)` | NOT NULL | — | — | V2 | Nhóm nghiệp vụ của biểu mẫu. |
| 5 | `description` | `TEXT` | NULL | — | — | V2 | Mô tả nội dung nghiệp vụ hoặc hướng dẫn sử dụng tài liệu. |
| 6 | `version_number` | `INT UNSIGNED` | NOT NULL | — | UQ (ghép) | V2 | Số thứ tự phiên bản trong phạm vi khóa UNIQUE tương ứng; bắt đầu từ 1. |
| 7 | `original_name` | `VARCHAR(255)` | NOT NULL | — | — | V2 | Tên tệp gốc khi người dùng tải lên. |
| 8 | `stored_path` | `VARCHAR(255)` | NOT NULL | — | UQ (đơn) | V2 | Đường dẫn/mã lưu tệp trên private disk do máy chủ tạo; không công khai URL trực tiếp. |
| 9 | `mime_type` | `VARCHAR(100)` | NOT NULL | — | — | V2 | Kiểu MIME thực tế của tệp đã được kiểm tra. |
| 10 | `size_bytes` | `BIGINT UNSIGNED` | NOT NULL | — | — | V2 | Dung lượng tệp tính bằng byte. |
| 11 | `uploaded_by_user_id` | `BIGINT UNSIGNED` | NOT NULL | — | FK → users.id | V2 | Tài khoản thực hiện tải tệp lên. |
| 12 | `published_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm công bố cho đối tượng được phép; NULL khi chưa công bố. |
| 13 | `retired_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm ngừng công bố/sử dụng phiên bản biểu mẫu; giữ bản lịch sử. |
| 14 | `created_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm tạo bản ghi. |
| 15 | `updated_at` | `TIMESTAMP` | NULL | — | — | V2 | Thời điểm cập nhật bản ghi. |
| 16 | `published_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | Cán bộ công bố phiên bản; bắt buộc nếu đã công bố. [BR-XN 18] |
| 17 | `retired_by_user_id` | `BIGINT UNSIGNED` | NULL | — | FK → users.id | BS | Cán bộ ngừng công bố phiên bản; bắt buộc nếu đã ngừng. [BR-XN 18] |


**Khóa chính và khóa duy nhất:**


| Loại | Tên trong PDM/đề xuất | Cột | Nguồn |
| --- | --- | --- | --- |
| PK | `Key_1` | `id` | V2 |
| UNIQUE | `uq_reference_templates_template_code_version_number` | `template_code`, `version_number` | V2 |
| UNIQUE | `uq_reference_templates_stored_path` | `stored_path` | V2 |


**Quan hệ khóa ngoại (con → cha):**


| Cột con | Cột cha | Cha trên một con | Con trên một cha | Nguồn | Tên reference |
| --- | --- | --- | --- | --- | --- |
| `uploaded_by_user_id` | `users.id` | 1 | 0..N | V2 | fk_reference_templates_uploaded_by_user_id |
| `published_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |
| `retired_by_user_id` | `users.id` | 0..1 | 0..N | BS | (đặt tên khi viết migration) |


**Tham chiếu đến bảng này:** Không có FK từ bảng khác trong thiết kế..


**Index thường V2:**
| Tên | Cột theo thứ tự |
| --- | --- |
| `ix_reference_templates_category_published_at` | `category`, `published_at` |
| `ix_reference_templates_uploaded_by_user_id` | `uploaded_by_user_id` |




## 6. Toàn vẹn, phân quyền và các vấn đề phải kiểm tra trước lập trình

- PK/FK/UQ V2 không được xóa chỉ để Check Model của CDM hết lỗi. FK cần nhất quán kiểu, unsigned; các trường FK mới phải có index phù hợp, xem xét trùng prefix với index hiện có. Không áp dụng cascade xóa cho hồ sơ nghiệp vụ mà chưa đối chiếu quy tắc xóa và migration. Giữ lịch sử, dùng hạn chế xóa cho dữ liệu căn cứ. Những hành vi ON DELETE/ON UPDATE thực tế phải lấy từ migration/schema; từ điển không tự gán tất cả.
- SQL NULL với UNIQUE: MySQL cho phép nhiều giá trị NULL; không coi UQ là bảo đảm quan hệ nghiệp vụ bắt buộc. Dùng transaction, khóa dự án/đợt, kiểm tra cách phân bổ số thứ tự và điều kiện chỉ có một bản hiện hành. Kết hợp chống gửi lặp.
- Mọi quan hệ giữa các bảng theo đề tài phải kiểm tra đường dẫn về projects.id; giảng viên/nhân viên phải đúng quyền; dữ liệu supersedes cùng phạm vi, không tạo vòng lặp. Cặp thời điểm/người thao tác của việc công bố/kiểm tra/hủy phải có đồng thời. Các FK proposal dùng RESTRICT khi phù hợp với lịch sử và đã được xác nhận, không mặc nhiên xóa cascade.
- Lưu tệp private, tên ngẫu nhiên/duy nhất, đường dẫn do hệ thống sinh; kiểm tra MIME, dung lượng, quyền tải, rollback/cleanup phù hợp. Không xuất stored_path hoặc internal_note cho vai trò thiếu quyền.
- users: chỉ xét thêm ba thuộc tính ĐK sau khi rà soát mã nguồn. Mô hình đề xuất chỉ lưu lần thay đổi trạng thái tài khoản gần nhất, không hứa có lịch sử mọi lần khóa. Dùng cơ chế log hiện có nếu đã hỗ trợ; yêu cầu lịch sử riêng nếu phát sinh cần đánh giá lại.
- Không tự mặc định số lượt nộp hậu hội đồng, hạn nộp lại báo cáo, mốc 14 ngày hoặc 03 tuần, quy tắc ngoại lệ gia hạn, chính sách mở lại đề tài. Cần cán bộ/GVHD xác nhận căn cứ áp dụng; tạm thời dùng hạn/giới hạn xác lập cho từng hồ sơ và warning có nguồn. Mức gia hạn tham chiếu 1 lần tối đa 6 tháng trong quy chế đã cung cấp không phải xác minh hiệu lực hiện hành.
- Mọi giới hạn phụ thuộc thời điểm dùng timezone nhất quán, so sánh thời gian máy chủ và test ranh giới. Không đổi timezone MySQL hoặc dữ liệu cũ tùy tiện.
- Các thuộc tính NOT NULL mới trên hai bảng kế hoạch/báo cáo chỉ áp dụng trong thiết kế đích. Nếu đã có dữ liệu tại thời điểm triển khai, phải dùng lộ trình add nullable → đối chiếu/backfill thực tế → kiểm tra → đổi NOT NULL, không bịa event để lấp dữ liệu.
- Không coi các mã enum và mã quyết định ví dụ là mã hiện hành. Rà soát version, state machine, role, file policies, batch storage, notifications và dữ liệu mẫu trước khi sinh migration. Đặc biệt kiểm tra FK polymorphic notifications.notifiable_id trong PDM và schema Laravel thật; không ép FK mới chỉ nhằm sơ đồ liên kết đẹp.
- Không thêm định danh sinh viên, danh mục đơn vị, bảng tài chính, quản trị điểm hội đồng hoặc nhiều GVHD ngoài phạm vi đã chốt; các thông tin trong biểu mẫu được lưu tệp theo thiết kế hiện có. Nếu có yêu cầu mới, đối chiếu lại phạm vi trước.

## 7. Kế hoạch sử dụng bản từ điển

1. Giữ nguyên ba file PowerDesigner V2 hiện tại làm baseline và sao lưu. Đối chiếu cấu trúc, khóa, quan hệ với mô hình đã lưu; ghi chú BR-XN trên mô hình (không xóa quan hệ).
2. Đối chiếu source Laravel và schema MySQL đang chạy chỉ đọc, đặc biệt 17 bảng đã báo cáo có và cơ chế khóa tài khoản; lập danh sách chênh lệch V2/đề xuất/thực tế. Chưa thực thi DDL.
3. Chốt bổ sung BS và điều kiện ĐK; cập nhật SRS, Use Case, data dictionary và PDM/LDM/CDM có kiểm soát. Tên file vẫn do người dùng quyết định.
4. Lập kế hoạch migration theo phụ thuộc FK, ưu tiên phần hậu hội đồng và lifecycle; trường FK tạo sau khi cả hai bảng tồn tại, không vội chạy toàn bộ schema thiết kế vào database thật. Sao lưu, kiểm thử trước/sau trên database test, xác nhận riêng trước khi migrate dữ liệu thật.
5. Kiểm thử truy vết 19 BR-XN: trường hợp thành công, sai vai trò, sai đề tài, quá hạn, hết lượt, phiên bản cũ, nộp đồng thời, rollback, tài liệu private, giữ lịch sử và số bản ghi; chỉ kết luận nghiệp vụ hoàn thành khi có bằng chứng.

**Kết luận:** Giữ nguyên 36 bảng là quyết định phạm vi đã thống nhất. Từ điển cung cấp đầy đủ 398 cột gốc và phương án bổ sung có đánh dấu; không tự tăng số thực thể. Chưa có thay đổi hệ thống thực tế.
