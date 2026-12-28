# Ma trận phân quyền v0.2

**Ngày lập:** 10/11/2026 · **Cập nhật phạm vi kết quả:** 17/12/2026. `C` là có source cho luồng nêu, `D` là dự kiến, `—` là không cấp trong phạm vi và `?` là cần xác minh. Mọi thao tác vẫn phải kiểm tra `auth`, `verified`, role và quyền trên bản ghi tại server.

| Tài nguyên/thao tác | student | lecturer | school_staff | admin | Điều kiện, trạng thái |
|---|---|---|---|---|---|
| Đăng ký Web | C: student | C: lecturer | — | — | Role do server quyết định; lecturer chờ admin xác nhận sau verify. |
| Đăng nhập/khu vực role | C | C khi approved | C | C | Email đã xác minh; staff/admin cấp nội bộ. |
| Xem thông tin cá nhân và đổi mật khẩu | C: tài khoản của mình | C: tài khoản của mình | C: tài khoản của mình | C: tài khoản của mình | Thông tin cá nhân chỉ đọc. Mã số sinh viên và lớp nhập ở lần đăng ký sinh viên mới. |
| Xem danh sách/chi tiết hồ sơ | C: chủ nhiệm | C: tra cứu giới hạn theo đề tài mình hướng dẫn | C: tập hồ sơ chung | — | Source `ProjectPolicy` cho student chủ nhiệm và staff; giảng viên có danh sách đề tài hướng dẫn và chỉ mở các phân hệ được phép. Cán bộ xử lý tập hồ sơ chung. |
| Tạo/gửi hồ sơ, nhóm, tệp đầu | C: chủ nhiệm | — | — | — | Không lưu nháp; lecturer hướng dẫn phải verified+approved. |
| Tải thuyết minh | C: chủ nhiệm | ?: nếu UC-10 được duyệt | C: phục vụ xử lý | — | Private disk; controller/policy phải kiểm tra hồ sơ và tệp thuộc hồ sơ. |
| Tiếp nhận/yêu cầu bổ sung trước tiếp nhận | — | — | C | — | BE-03B, có trạng thái/điều kiện riêng. |
| Gửi bản bổ sung trước tiếp nhận | C: chủ nhiệm khi có yêu cầu | — | — | — | Không ghi đè phiên bản cũ. |
| Lập/đổi/hủy lịch thẩm định | — | — | C | — | BE-04A; version chống thao tác đồng thời, lịch sử giữ nguyên. |
| Xem lịch thẩm định được phép | C: chủ nhiệm | — | C | — | Lịch đang hiệu lực/lịch hủy được trình bày theo dữ liệu hiện có. |
| Ghi nhận và chỉnh sửa kết quả xét duyệt chưa công bố | — | — | C | — | BE-04B, cùng bản ghi và có tham chiếu nguồn. Sau công bố chỉ còn quyền xem theo vai trò. |
| Công bố kết quả hội đồng | — | — | C | — | BE-04B, xác nhận trước khi khóa kết quả. Việc công bố không đổi `projects.status` hay tạo quyết định. |
| Xem kết quả hội đồng | C: chủ nhiệm sau công bố | — | C | — | Kết quả chưa công bố không lộ cho sinh viên. |
| Xem/đánh dấu thông báo | C: của mình | C: của mình | C: của mình | C: của mình | NT-01; không mở thông báo hoặc đích của tài khoản khác. |
| Duyệt tài khoản giảng viên | — | — | — | C | Chỉ lecturer đã verify đang chờ, lưu admin thực hiện. |
| Lọc, khóa/mở khóa tài khoản | — | — | — | C | Hệ thống bảo vệ thao tác tự khóa và tài khoản quản trị viên cuối còn hoạt động. |
| Cấp tài khoản cán bộ nội bộ | — | — | — | C | BE-03A; không đồng nghĩa admin có quyền duyệt nghiệp vụ. |
| Lưu/xem biên bản xét duyệt | ?: xem/tải chưa chốt | ? | C: lưu/tra cứu | — | Source hiện cấp đường tải biên bản cho cán bộ. |
| Lập, thay thế và công bố yêu cầu hoàn thiện | C: chủ nhiệm xem yêu cầu đã công bố | — | C: quản lý | — | Bản thay thế đủ căn cứ giữ cùng vòng và số lượt; căn cứ công bố có trước được đối chiếu theo lịch sử. Thành viên nhóm không có quyền nộp thay chủ nhiệm. |
| Nộp và kiểm tra thuyết minh hoàn thiện | C: chủ nhiệm nộp, xem lịch sử và phản hồi của mình | — | C: xem bản khai, tải tệp, ghi kết quả | — | Kiểm tra hạn, lượt và căn cứ ở server. Ghi chú nội bộ chỉ hiện cho cán bộ. Migration hoàn thiện đã chạy trên MySQL vận hành. |
| Xác nhận không cần hoàn thiện | C: chủ nhiệm xem xác nhận | — | C: ghi căn cứ trên bản công bố | — | Chỉ với kết quả Đạt hiện hành. Xác nhận không kích hoạt chuyển giai đoạn thực hiện. |
| Ghi nhận quyết định đã ban hành và chỉnh sửa thông tin nội bộ | — | — | C | — | Một quyết định gắn nhiều đề tài. Khóa văn bản và các liên kết khi công bố lần đầu hoặc dùng làm căn cứ thực hiện. |
| Công bố quyết định cho từng đề tài đã liên kết | — | — | C | — | Cán bộ xác nhận trước khi công bố. Lần công bố đầu khóa nội dung chung; các đề tài còn lại đủ điều kiện vẫn công bố riêng. |
| Ghi nhận hợp đồng đã ký và chỉnh sửa thông tin nội bộ | — | — | C | — | Hợp đồng gắn với quyết định hợp lệ. Có xác nhận trước công bố, sau đó khóa văn bản. |
| Công bố hợp đồng | — | — | C | — | Công bố riêng cho đề tài tương ứng. |
| Xem/tải quyết định và hợp đồng | C: chủ nhiệm sau công bố | C: GVHD đúng đề tài sau công bố | C: theo quyền xử lý | — | Tệp private. Thay thế, thu hồi và đính chính văn bản đã công bố nằm ngoài phạm vi từ 17/12/2026. |
| Nộp/xem báo cáo tiến độ | C: chủ nhiệm nộp, thành viên có phạm vi đọc theo quyền | C: GVHD nhận xét kết quả của đề tài mình hướng dẫn | C: nhận và tra cứu theo kỳ | — | BE-06, kiểm tra kỳ, hạn và phạm vi ở máy chủ. |
| Gửi/xử lý đề nghị gia hạn | C: chủ nhiệm gửi | C: GVHD xem xét | C: ghi nhận kết quả có căn cứ | — | Quyết định thuộc thẩm quyền bên ngoài ứng dụng. |
| Nộp báo cáo tổng kết/sản phẩm | C: chủ nhiệm | C: GVHD xem xét hồ sơ đúng đề tài | C: kiểm tra, tiếp nhận hoặc trả lại | — | BE-08, kiểm tra giai đoạn và căn cứ nộp. |
| Ghi nhận lịch, căn cứ và kết quả nghiệm thu; chỉnh sửa kết quả chưa công bố | — | — | C | — | BE-08; kết quả từ Hội đồng, chỉnh sửa cùng bản ghi. |
| Công bố kết quả nghiệm thu | — | — | C | — | Xác nhận công bố một lần cho mỗi lượt. Kết quả bị khóa sau công bố. |
| Xem kết quả nghiệm thu đã công bố | C: chủ nhiệm hoặc thành viên đúng đề tài | C: GVHD đúng đề tài | C | — | Quyền xem kết quả không bao gồm quyền tải chứng cứ nội bộ. |
| Quản lý biểu mẫu và tải tệp lịch sử | — | — | C | — | BR-XN-18. Cán bộ đã xác minh email thêm, sửa metadata, tải phiên bản mới, công bố, ngừng công bố và xóa logic. |
| Xem/tải biểu mẫu đang công bố | C | C | C | C | Trang `/bieu-mau` cũng mở cho khách. Tệp lịch sử và bản chưa công bố chỉ dành cho cán bộ NCKH. |
| Khai báo phân loại sản phẩm dự kiến | C: chủ nhiệm tại lần đăng ký hoặc nộp phiên bản mới hợp lệ | — | — | — | Phân loại thuộc phiên bản thuyết minh. |
| Xem và lọc loại sản phẩm | C: xem trong hồ sơ mình chủ nhiệm | C: đề tài hướng dẫn, theo quyền thấy phiên bản | C: tập hồ sơ chung | — | Hồ sơ cũ chưa phân loại hiển thị riêng. |
| Tổng quan đề tài | C: tập đề tài chủ nhiệm hoặc thành viên liên kết | C: đề tài hướng dẫn | C: tập hồ sơ chung | — | Công việc nộp chỉ giao cho chủ nhiệm. |
| Kết xuất danh sách, thống kê đề tài XLSX | — | C: đề tài hướng dẫn | C: năm báo cáo nghiệp vụ | — | Chỉ lấy kết quả đã công bố và toàn bộ dữ liệu thuộc bộ lọc. |
| Thống kê và kết xuất tài khoản XLSX | — | — | — | C: quản lý tài khoản | Chỉ xuất trường tài khoản được phép, loại trừ thông tin bảo mật. |

## Quy tắc bất biến

1. Quan hệ **chủ nhiệm** quyết định quyền sinh viên đối với hồ sơ hiện có; quan hệ **giảng viên hướng dẫn** chỉ mở quyền xem khi UC-10 được triển khai, không cho sửa/duyệt. `school_staff` hợp lệ truy cập tập hồ sơ chung; không thêm giới hạn khoa nếu chưa có thiết kế/duyệt mới.
2. Quyền **xem**, **ghi nhận**, **sửa**, **công bố** và **tải tệp** là các quyền khác nhau. File private không có URL public; route tải phải xác thực quyền và quan hệ tài nguyên, bao gồm document thuộc project.
3. Admin quản lý tài khoản. `passed` là kết quả hội đồng, **không** là quyết định chính thức. Admin hoặc staff không tự nhận quyền của hội đồng/Hiệu trưởng.
4. Chủ nhiệm và GVHD đúng đề tài chỉ được xem, tải những văn bản cán bộ đã xác nhận công bố cho đề tài. Các ô `D`/`?` chỉ dùng để theo dõi các quyền chưa được chốt.

Đối chiếu [SRS v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md) và [quyết định chưa chốt](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md).
