# Quyết định dữ liệu và nghiệp vụ chưa chốt v0.2

**Ngày lập:** 10/11/2026 · **Cập nhật BE-04C:** 05/12/2026. Tài liệu phân biệt quyết định dự án đã xác nhận, phạm vi dự kiến và câu hỏi còn mở.

## D-01–D-05 — Đã có căn cứ trong quyết định dự án và source

| Mã | Nội dung đã xác định | Căn cứ/phạm vi |
|---|---|---|
| D-01 | Bốn role `student`, `lecturer`, `school_staff`, `admin`; student/lecturer đăng ký Web theo domain, verify email; lecturer cần admin duyệt. | Quyết định BE-01 và source `UserRole`, User, auth/admin routes. |
| D-02 | Chủ nhiệm là authenticated student; nhóm tối đa bốn thành viên bổ sung, thành viên có thể không có tài khoản; lecturer hướng dẫn phải verified+approved. | Quyết định BE-02, Form Request/Action hiện có. |
| D-03 | Gửi hồ sơ trực tiếp, không `DRAFT`; tệp thuyết minh private, có version và route tải có quyền. | Quyết định BE-02 và source. |
| D-04 | BE-03B tiếp nhận/bổ sung trước tiếp nhận; lịch BE-04A và kết quả BE-04B lưu riêng. Công bố kết quả tách khỏi ghi nhận; `passed` không đổi `projects.status`. | Source Action/Enum/Model. |
| D-05 | `school_staff` hợp lệ xử lý tập hồ sơ chung; source hiện không chia theo khoa. Admin không có quyền phê duyệt đề tài. | ProjectPolicy/routes hiện có và phạm vi người dùng xác nhận. |

## D-06–D-07 — Quyết định BE-05 đã xác nhận

Các mục sau áp dụng cho BE-05 theo xác nhận của chủ dự án và BR-XN-05–06. Mức đáp ứng đề cương vẫn cần GVHD xác nhận. [Nhật ký V2](../design/NCKH_DESIGN_V2/V2_CHANGELOG_AND_RULES.md)

| Mã | Định hướng | Căn cứ/phần còn mở |
|---|---|---|
| D-06 | Cán bộ ghi nhận quyết định giao nhiệm vụ đã ban hành và hợp đồng đã ký. Cán bộ xác nhận cho phép thực hiện bằng thao tác riêng khi có đủ hai văn bản và căn cứ xét duyệt, hoàn thiện hợp lệ. | Phạm vi xử lý văn bản, hiệu lực và lịch sử. Hoạt động tài chính và ký kết nằm ngoài BE-05. |
| D-07 | Chủ nhiệm và GVHD đúng đề tài được xem và tải văn bản đã công bố. Cán bộ xác nhận tệp được phép cung cấp trước khi công bố quyết định cho từng đề tài hoặc công bố hợp đồng tương ứng. | Thực hiện qua tải có kiểm tra quyền và phạm vi hồ sơ, trên storage private. |

### Quy tắc BE-05 đã chốt

- Một quyết định có thể gắn nhiều đề tài. Quyết định và hợp đồng mới được ghi nhận với bộ liên kết hợp lệ ngay từ đầu. Chỉnh sửa metadata và ngày theo từng đề tài khi văn bản còn nội bộ. Tệp đã lưu và danh sách đề tài đã liên kết được giữ nguyên.
- **Điều chỉnh ngày 17/12/2026.** Công bố yêu cầu xác nhận. Lần công bố đầu tiên khóa quyết định và mọi liên kết của quyết định, còn công bố từng đề tài vẫn độc lập. Công bố hợp đồng khóa hợp đồng tương ứng. Văn bản đã dùng làm căn cứ xác nhận thực hiện cũng bị khóa nội dung.
- Thay thế, thu hồi và đính chính văn bản đã công bố nằm ngoài phạm vi đồ án. Quy tắc trước đây cho phép thay thế theo đề tài và giữ liên kết phiên bản được lưu dưới dạng lịch sử trong [báo cáo BE-05 ngày 16/12](../../progress-report/2026-12-16-be-05.md). Bản ghi, tệp và căn cứ lịch sử tiếp tục được truy vết.
- Chỉ dùng kết quả xét duyệt Đạt mới nhất đã công bố. Căn cứ thuyết minh là bản hoàn thiện mới nhất đã được chấp nhận trong yêu cầu còn hiệu lực, hoặc bản hội đồng đánh giá khi có xác nhận miễn hoàn thiện hợp lệ.
- Khi ngày bắt đầu hoặc hạn thực hiện khác nhau, cán bộ chọn giá trị theo một văn bản hợp lệ và ghi lý do. Khi cả hai văn bản thiếu một mốc ngày, cán bộ nhập mốc và ghi rõ căn cứ.
- Xác nhận cho phép thực hiện ghi sự kiện với đề tài, kết quả hội đồng, lần kiểm tra hoàn thiện nếu có, liên kết quyết định, hợp đồng, cán bộ, thời điểm và lý do. Giai đoạn chuyển thành `in_progress` trong cùng giao dịch. Ghi nhận và công bố văn bản là các thao tác độc lập.
- Ba thuộc tính BS được phê duyệt gồm `project_contracts.published_at`, `project_contracts.published_by_user_id` và `project_lifecycle_events.contract_id`. Hồ sơ thiếu căn cứ giữ `lifecycle_stage` nullable. [Báo cáo triển khai và kiểm thử](../../progress-report/2026-12-16-be-05.md)

### Quy tắc BE-06 đã chốt

- Chủ nhiệm lập kế hoạch theo bản thuyết minh được lưu làm căn cứ tại BE-05. Các mốc nằm trong ngày bắt đầu và hạn hiện hành của đề tài. Mỗi lượt là một đợt kế hoạch hoàn chỉnh và chỉ có một đợt chờ xem xét. GVHD có một kết luận cho mỗi đợt. Đợt được GVHD xác nhận mới nhất là đợt hiệu lực.
- Chủ nhiệm cập nhật từng mốc của kế hoạch đang hiệu lực. GVHD phản hồi theo lượt, giữ nội dung và tệp chứng cứ cũ. Thành viên xem kế hoạch hiệu lực, các cập nhật mốc đã xác nhận và báo cáo đã tiếp nhận trong phạm vi đề tài. Quyền gửi, duyệt và tải tệp nội bộ tuân theo vai trò tương ứng.
- Các kỳ theo tháng dương lịch, cắt theo ngày bắt đầu và hạn đề tài. Cán bộ tạo nội bộ, đặt hạn, công bố hoặc hủy kèm lý do. Các kỳ đã hủy vẫn giữ lịch sử và định danh.
- Chủ nhiệm nộp phiên bản báo cáo gắn đợt kế hoạch đang hiệu lực, kèm bản chụp các mốc và cập nhật tại lúc gửi. GVHD xử lý trước cán bộ. Chỉ nộp lại khi lượt hiện tại bị trả và kỳ đã công bố, còn hạn, chưa hủy. Giữ các lượt cũ và mỗi vai trò chỉ kết luận một lần mỗi lượt.
- Phê duyệt hai cột sự kiện `sequence_number`, `related_event_id`, hai FK `plan_submission_event_id`, hai FK người xử lý kỳ và bốn UNIQUE theo BR-XN-07–10. [Báo cáo BE-06](../../progress-report/2026-12-16-be-06.md)

### Quy tắc BE-07 đã chốt

- Chỉ chủ nhiệm đề tài đang thực hiện được gửi đơn, với hợp đồng BE-05 đang hiệu lực và hạn hiện hành tại lúc gửi. Mỗi đề tài có một đơn đang chờ xử lý. Nội dung đơn và tệp minh chứng được giữ theo lần gửi.
- GVHD được phân công xác nhận hoặc nhận xét một lần trên đơn. Kết quả nhận xét bắt buộc có phản hồi. Cán bộ ghi nhận văn bản của cấp có thẩm quyền sau khi GVHD xem xét. Ghi nhận và công bố là hai thao tác riêng.
- Cảnh báo mốc tham chiếu một lần, tối đa sáu tháng theo tài liệu dự án về Điều 29, Quyết định 5692/QĐ-ĐHTV. Khi chấp thuận ngoài mốc tham chiếu, cán bộ lưu lý do ngoại lệ cùng số hoặc căn cứ văn bản và thẩm quyền. Trường có công bố quyết định sửa đổi năm 2025. Phạm vi áp dụng cụ thể cần đối chiếu. [Danh mục văn bản của Ban Pháp chế](https://laiid.tvu.edu.vn/van-ban-quan-ly-noi-bo-dai-hoc-tra-vinh.html)
- Khi công bố chấp thuận, cập nhật hạn hiện hành và ghi sự kiện vòng đời trong cùng giao dịch. Hạn gốc giữ nguyên. Quyết định không chấp thuận giữ hạn hiện hành. Hiệu chỉnh là phiên bản mới, kiểm tra thứ tự và căn cứ. Nếu thay hạn đã áp dụng, cán bộ xác nhận riêng lúc công bố.
- Hạn gia hạn được dùng để kiểm tra kế hoạch mới và đề xuất các khoảng chưa có kỳ báo cáo. Kỳ, báo cáo và kế hoạch đã ghi nhận giữ nguyên dữ liệu. [Báo cáo BE-07](../../progress-report/2026-12-16-be-07.md)

### Quy tắc BE-08 đã chốt

- Chủ nhiệm gửi hồ sơ gồm báo cáo, sản phẩm và tóm tắt thực hiện theo thuyết minh, hợp đồng và hạn hiện hành. GVHD xác nhận chuyên môn trước khi cán bộ kiểm tra và tiếp nhận. Hồ sơ bị trả lại được gửi lượt mới. Biên bản, lịch, kết quả và tài liệu của lượt cũ được giữ.
- Cán bộ ghi nhận văn bản thành lập hội đồng cho đúng đề tài và lượt hồ sơ. Lịch điều chỉnh hoặc hủy có lý do. Chỉ ghi chính thức khi đến lịch hợp lệ. Điểm, xếp loại và kết luận lấy từ nguồn hội đồng. Cán bộ chỉnh sửa trên cùng bản ghi khi chưa công bố. Công bố có xác nhận riêng và khóa kết quả của lượt.
- Kết quả Đạt hiện hành chuyển sang chờ hoàn thiện. Hạn hoàn thiện lấy từ căn cứ và có thể NULL. Mỗi nhóm nộp cuối có một kết luận. Chỉ xác nhận đủ báo cáo và sản phẩm của đúng kết quả hiện hành mới chuyển `completed` và ghi `closed_at`.
- Kết quả Không đạt chuyển sang chờ xử lý. Đề nghị nghiệm thu lại cần đúng phiên bản kết quả Không đạt và quyết định cho phép. Đóng do Không đạt cần văn bản tương ứng. Hủy/dừng cần lý do và văn bản hoặc căn cứ có thẩm quyền. Các hình thức đóng có mã riêng và giữ lịch sử.
- Thành viên có tài khoản liên kết xem thông tin và kết quả đã công bố theo BR-XN-17. Tệp nghiệm thu lưu private và chịu kiểm tra quyền theo loại tệp, vai trò và đề tài. [Báo cáo BE-08](../../progress-report/2026-12-16-be-08.md)

## Điều chỉnh phạm vi ngày 17/12/2026

- BR-XN-04 áp dụng cho kết quả xét duyệt và nghiệm thu. Cán bộ ghi từ nguồn Hội đồng, được kiểm tra và chỉnh sửa bản chưa công bố. Công bố yêu cầu xác nhận và khóa bản ghi.
- Sửa, xóa hoặc ghi kết quả thay thế cho cùng lần xét duyệt hay lượt nghiệm thu sau công bố nằm ngoài phạm vi. Sai sót sau công bố được xử lý ngoài hệ thống.
- Giữ cột, bản ghi, tệp và quyền tra cứu lịch sử theo vai trò. Bản kết quả cũ chưa công bố chỉ để lưu và tra cứu nội bộ.
- Việc thay thế yêu cầu hoàn thiện theo BR-04C-08, quyết định giao nhiệm vụ, hoàn thiện sau nghiệm thu và mở lượt nghiệm thu lại có căn cứ vẫn là các nghiệp vụ riêng.

## Quy tắc BE-04C đã chốt

Chủ dự án xác nhận các quy tắc dưới đây. FR-17–19 và UC-13 dùng các mã này làm căn cứ. Mức triển khai trên MySQL và kết quả test được theo dõi riêng ở [checklist nghiệm thu](../../progress-report/2026-12-05-be-04c-uat.md).

| Mã | Quy tắc |
|---|---|
| BR-04C-01 | Chủ nhiệm được nộp tối đa ba lần trong cùng một vòng hoàn thiện của đề tài, gồm lần đầu và tối đa hai lần nộp lại. |
| BR-04C-02 | Yêu cầu thay thế trong cùng vòng kế thừa số lượt đã dùng. |
| BR-04C-03 | Chỉ tính lượt đã lưu thành công. Dữ liệu bị từ chối hoặc giao dịch thất bại không mất lượt. Mỗi lượt thành công giữ riêng phiên bản thuyết minh và bản khai. |
| BR-04C-04 | Khi quá hạn đã ghi hoặc hết lượt, server chặn nộp thêm. |
| BR-04C-05 | Nếu hồ sơ chưa đáp ứng, cán bộ ghi lý do. Trả hồ sơ để nộp lại khi còn hạn và còn lượt. |
| BR-04C-06 | Cán bộ chỉ xác nhận hoàn thiện khi hồ sơ đáp ứng yêu cầu và nội dung khai báo khớp tệp. |
| BR-04C-07 | Khi hết hạn hoặc hết lượt, giữ các lượt nộp và kết quả kiểm tra cho cán bộ xem xét. Đề tài không tự bị kết luận Không đạt, hủy hoặc kết thúc. |
| BR-04C-08 | Kết quả đã công bố là căn cứ tiếp tục xử lý. Với hồ sơ lịch sử có căn cứ Đạt đã công bố mới hơn và hợp lệ, có thể thay yêu cầu trong cùng vòng, giữ yêu cầu cũ, bản nộp và số lượt đã dùng. Bản lưu chưa công bố không đổi căn cứ. |
| BR-04C-09 | Với kết quả Đạt hiện hành đã công bố và không yêu cầu chỉnh sửa, cán bộ xác nhận không cần hoàn thiện và lưu căn cứ, người xác nhận, thời điểm trên bản công bố. |
| BR-04C-10 | Chỉ chuyển đề tài sang thực hiện khi có cả quyết định giao nhiệm vụ và hợp đồng đã ký. Việc ghi kết quả Đạt, hoàn thiện hồ sơ hoặc xác nhận không cần hoàn thiện không kích hoạt transition này. |

## BR-XN-18 — Quản lý biểu mẫu tham khảo ngày 17/12/2026

- Cán bộ có quyền cập nhật tên, mã, danh mục và mô tả cả khi biểu mẫu đang công bố. Đổi mã chuyển toàn bộ phiên bản sang mã mới và giữ định danh từng bản ghi. Mã trùng với nhóm khác bị từ chối.
- Tệp mới luôn tạo một phiên bản chờ công bố. Phiên bản công khai trước đó giữ hiệu lực đến khi cán bộ công bố bản mới hoặc chủ động ngừng công bố. Mỗi nhóm có tối đa một phiên bản đang công bố.
- Xóa logic đánh dấu lưu trữ toàn nhóm. Ngừng công bố chỉ áp dụng cho phiên bản đang công khai. Cả hai thao tác chặn đường tải công khai và giữ lịch sử, bản ghi, tệp. Cán bộ có thể đưa nội dung trở lại bằng cách tải tệp thành phiên bản mới và công bố theo quyền.
- Quy tắc chỉnh sửa này chỉ áp dụng cho biểu mẫu tham khảo. Văn bản và kết quả đã khóa của các nghiệp vụ khác giữ quy tắc tương ứng.

## Phân loại sản phẩm, thống kê và kết xuất ngày 24/12/2026

- Bổ sung `project_documents.product_classifications` JSON nullable. Tám mã ổn định thuộc nhóm khoa học và ứng dụng. Bản đăng ký mới khai báo ít nhất một loại khi schema sẵn sàng. Số lượng là dự kiến và có thể bỏ trống. Dữ liệu cũ giữ nguyên NULL.
- Ưu tiên thuyết minh gắn với căn cứ giao nhiệm vụ, sau đó căn cứ hoàn thiện được chấp nhận hoặc miễn hoàn thiện, rồi bản được xét duyệt hoặc bản hiện hành. GVHD chỉ xem loại sản phẩm nằm trong phạm vi phiên bản được phép chia sẻ.
- Đếm đề tài duy nhất. Kết quả hiện hành phải đã công bố, hoàn thành được xác định bằng giai đoạn. Quá hạn chỉ áp dụng với kỳ đã công bố, chưa hủy và chưa có lượt nộp khi qua hạn. Số lượng dự kiến không dùng làm số liệu nghiệm thu thực tế.
- Quản trị viên thống kê tài khoản, GVHD thống kê đề tài hướng dẫn, cán bộ thống kê tập hồ sơ chung và sinh viên có tổng quan cá nhân. Báo cáo XLSX phục vụ tra cứu. Chi tiết kỹ thuật và đối chiếu mẫu tại [checkpoint triển khai](../../progress-report/2026-12-24-phan-loai-thong-ke-xlsx.md).

## Đăng ký và thông tin cá nhân ngày 28/12/2026

- Sinh viên đăng ký mới phải khai mã số sinh viên và lớp. Mã số được chuẩn hóa và có ràng buộc `UNIQUE` trên `users.student_code`. Tài khoản cũ được giữ dữ liệu hiện có, gồm giá trị NULL.
- Hai trường hiển thị dưới dạng chỉ đọc ở trang thông tin cá nhân. Xác minh email và thông tin tự khai là hai loại căn cứ riêng.
- Người dùng đổi mật khẩu cho chính tài khoản. Hệ thống xác nhận mật khẩu hiện tại, áp dụng giới hạn thử và vô hiệu phiên cũ khi đổi thành công.

## Cần xác minh trước khi thiết kế/code từng module

| Mã | Câu hỏi/đầu vào cần có | Tác động nếu chưa chốt | Người/nguồn xác nhận |
|---|---|---|---|
| Q-01 | Quy chế hiện hành có sửa đổi Quyết định 5692/QĐ-ĐHTV không; phiên bản biểu mẫu, biên bản, quyết định, hợp đồng, tiến độ, gia hạn, nghiệm thu nào đang có hiệu lực? | Validation, nhãn và trích dẫn quy định có thể sai. | Cán bộ NCKH, văn bản chính thức. |
| Q-02 | GVHD xác nhận BE-05 chỉ lưu văn bản quyết định/hợp đồng đã có, không quản lý tài chính/quy trình ký, có đáp ứng đề cương chi tiết? | Ranh giới đồ án và cách viết báo cáo. | GVHD; chưa có bằng chứng chấp thuận trong workspace. |
| Q-03 | Văn bản hiện hành quy định mẫu, nguồn và phạm vi chia sẻ biên bản cho sinh viên/giảng viên như thế nào? Có thời hạn chung hoặc cách xác định hạn theo từng hồ sơ không? | Quyền xem/tải biên bản và cách điền hạn. Các quy tắc xử lý BE-04C đã chốt ở trên. | Cán bộ NCKH, mẫu/biên bản thực tế. |
| Q-04 | Mẫu quyết định chính thức ghi loại văn bản, số/ký hiệu, ngày hiệu lực và căn cứ cho phép công bố như thế nào? | Đối chiếu thông tin đầu vào và quyền công bố với mẫu thực tế. | Mẫu quyết định và cán bộ NCKH. |
| Q-05 | Nhà trường cho phép công bố loại bản nào đối với mỗi văn bản thực tế, và có yêu cầu trích lục hoặc che dữ liệu cá nhân trước khi công bố không? | Cán bộ chịu trách nhiệm xác nhận đúng tệp được phép cung cấp. Quyền tải sau công bố của chủ nhiệm và GVHD đã chốt. | Mẫu hợp đồng, cán bộ và người có thẩm quyền về công bố. |
| Q-06 | Thời điểm và điều kiện chuyển hồ sơ lên Phòng KHCN, ai thao tác và có cần ghi nhận trong ứng dụng? | Không được tự mã hóa bước chuyển hoặc thông báo chính thức. | Cán bộ NCKH, quy trình hiện hành. |
| Q-07 | Báo cáo tiến độ có kỳ/hạn/mẫu nào, ai nhận, giảng viên có xem hay xác nhận không? | BE-06 dữ liệu, quyền, thông báo. | Cán bộ NCKH, mẫu chính thức. |
| Q-08 | Điều kiện, số lần, ngoại lệ, hạn mới và thẩm quyền quyết định gia hạn; văn bản nào là căn cứ? | BE-07 không thể hard-code giới hạn hay tự phê duyệt. | Quy chế/mẫu và cán bộ NCKH. |
| Q-09 | Điều kiện đề nghị nghiệm thu, loại sản phẩm/báo cáo, lịch/biên bản/xếp loại, ai xác lập và công bố kết quả? | BE-08 schema, workflow và quyền; tránh nhầm xét duyệt đầu kỳ với nghiệm thu. | Quy chế/mẫu và cán bộ NCKH. |
| Q-10 | Những sự kiện mới nào được thông báo, ai nhận, dữ liệu nào được công bố và lúc nào? | NT-01 mở rộng; không lộ nội dung nội bộ hoặc gửi thông báo trước khi công bố. | Chủ dự án và cán bộ theo từng module. |
| Q-11 | Thống kê cần kỳ, trạng thái, cách tính nào; biểu mẫu thực tế nào được phép cung cấp công khai? | Tránh số liệu hoặc biểu mẫu mang nhãn chính thức sai. Quyền quản lý và công bố của cán bộ đã chốt ở BR-XN-18. | Cán bộ NCKH, chủ dự án. |

## Nguyên tắc xử lý khi câu hỏi còn mở

- Chỉ lập thiết kế tối thiểu cho **module được giao**, trình duyệt schema, quyền, điều kiện và test trước khi tạo migration. Không dùng ERD dự thảo cũ như thiết kế bắt buộc.
- Không tự thêm trạng thái `projects.status` hoặc chuyển `passed` thành quyết định. Không giả định lịch/biên bản/đơn là bằng chứng đã được cấp có thẩm quyền duyệt.
- Không đưa trường kinh phí của mẫu tham khảo vào chức năng quản lý tiền; không mở quyền hợp đồng cho student mặc định.
- DFD v0.1 chỉ dùng để tham khảo lịch sử. Sơ đồ ERD cần cập nhật **sau** khi phạm vi/quan hệ mới được xác minh và triển khai.

Tham chiếu [SRS v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md), [Use Case v0.2](AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md) và kế hoạch nội bộ `KE_HOACH_HOAN_THIEN_2026-11-10.md` (hiện chưa được Git theo dõi).
