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

## D-06–D-07 — Định hướng BE-05, chưa có source

Các mục sau là phạm vi dự kiến do chủ dự án nêu, **không** khẳng định BE-05 đã triển khai hoặc đã được GVHD duyệt đầy đủ.

| Mã | Định hướng | Căn cứ/phần còn mở |
|---|---|---|
| D-06 | BE-05 được **đề xuất** chỉ lưu thông tin/tệp của quyết định đã ban hành, hợp đồng đã ký; không có quản lý tài chính hay ký kết trực tuyến. | Phạm vi người dùng nêu ngày 10/11; **mức này có đủ đáp ứng đề cương cần GVHD xác nhận**. |
| D-07 | Khi thiết kế BE-05, hợp đồng mặc định là tài liệu nội bộ; không tự mở quyền tải bản nguyên gốc cho sinh viên. | Định hướng bảo vệ dữ liệu trong phụ lục và yêu cầu hợp nhất; quyền mở sau này chưa chốt, source BE-05 chưa có. |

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
| BR-04C-08 | Khi kết quả hội đồng được hiệu chỉnh, dừng nộp và kiểm tra theo yêu cầu cũ. Giữ yêu cầu, bản nộp và lịch sử. Bản thay thế dựa trên kết quả Đạt mới đủ điều kiện và thuộc cùng vòng. |
| BR-04C-09 | Với kết quả Đạt hiện hành đã công bố và không yêu cầu chỉnh sửa, cán bộ xác nhận không cần hoàn thiện và lưu căn cứ, người xác nhận, thời điểm trên bản công bố. |
| BR-04C-10 | Chỉ chuyển đề tài sang thực hiện khi có cả quyết định giao nhiệm vụ và hợp đồng đã ký. Việc ghi kết quả Đạt, hoàn thiện hồ sơ hoặc xác nhận không cần hoàn thiện không kích hoạt transition này. |

## Cần xác minh trước khi thiết kế/code từng module

| Mã | Câu hỏi/đầu vào cần có | Tác động nếu chưa chốt | Người/nguồn xác nhận |
|---|---|---|---|
| Q-01 | Quy chế hiện hành có sửa đổi Quyết định 5692/QĐ-ĐHTV không; phiên bản biểu mẫu, biên bản, quyết định, hợp đồng, tiến độ, gia hạn, nghiệm thu nào đang có hiệu lực? | Validation, nhãn và trích dẫn quy định có thể sai. | Cán bộ NCKH, văn bản chính thức. |
| Q-02 | GVHD xác nhận BE-05 chỉ lưu văn bản quyết định/hợp đồng đã có, không quản lý tài chính/quy trình ký, có đáp ứng đề cương chi tiết? | Ranh giới đồ án và cách viết báo cáo. | GVHD; chưa có bằng chứng chấp thuận trong workspace. |
| Q-03 | Văn bản hiện hành quy định mẫu, nguồn và phạm vi chia sẻ biên bản cho sinh viên/giảng viên như thế nào? Có thời hạn chung hoặc cách xác định hạn theo từng hồ sơ không? | Quyền xem/tải biên bản và cách điền hạn. Các quy tắc xử lý BE-04C đã chốt ở trên. | Cán bộ NCKH, mẫu/biên bản thực tế. |
| Q-04 | Một quyết định chính thức liên quan một hay nhiều đề tài; loại, số/ký hiệu, ngày hiệu lực, văn bản thay thế/sửa đổi và người có quyền nhập/công bố? | Quan hệ 1:1 hay N:N, ràng buộc unique, lịch sử, quyền tải. | Mẫu quyết định và cán bộ NCKH. |
| Q-05 | Hợp đồng đã ký có mấy bản/đợt, quan hệ với đề tài/quyết định, ai được xem bản nguyên gốc; có cần bản trích lục/che dữ liệu nhạy cảm cho sinh viên? | Schema BE-05, phân quyền file private, nguy cơ lộ CCCD/số tài khoản. | Mẫu hợp đồng, cán bộ, người có thẩm quyền về công bố. |
| Q-06 | Thời điểm và điều kiện chuyển hồ sơ lên Phòng KHCN, ai thao tác và có cần ghi nhận trong ứng dụng? | Không được tự mã hóa bước chuyển hoặc thông báo chính thức. | Cán bộ NCKH, quy trình hiện hành. |
| Q-07 | Báo cáo tiến độ có kỳ/hạn/mẫu nào, ai nhận, giảng viên có xem hay xác nhận không? | BE-06 dữ liệu, quyền, thông báo. | Cán bộ NCKH, mẫu chính thức. |
| Q-08 | Điều kiện, số lần, ngoại lệ, hạn mới và thẩm quyền quyết định gia hạn; văn bản nào là căn cứ? | BE-07 không thể hard-code giới hạn hay tự phê duyệt. | Quy chế/mẫu và cán bộ NCKH. |
| Q-09 | Điều kiện đề nghị nghiệm thu, loại sản phẩm/báo cáo, lịch/biên bản/xếp loại, ai xác lập và công bố kết quả? | BE-08 schema, workflow và quyền; tránh nhầm xét duyệt đầu kỳ với nghiệm thu. | Quy chế/mẫu và cán bộ NCKH. |
| Q-10 | Những sự kiện mới nào được thông báo, ai nhận, dữ liệu nào được công bố và lúc nào? | NT-01 mở rộng; không lộ nội dung nội bộ hoặc gửi thông báo trước khi công bố. | Chủ dự án và cán bộ theo từng module. |
| Q-11 | Thống kê cần kỳ, trạng thái, cách tính nào; biểu mẫu tham khảo do ai duyệt công bố? | FR-13/16 vẫn chưa có source; tránh số liệu/mẫu mang nhãn chính thức sai. | Cán bộ NCKH, chủ dự án. |

## Nguyên tắc xử lý khi câu hỏi còn mở

- Chỉ lập thiết kế tối thiểu cho **module được giao**, trình duyệt schema, quyền, điều kiện và test trước khi tạo migration. Không dùng ERD dự thảo cũ như thiết kế bắt buộc.
- Không tự thêm trạng thái `projects.status` hoặc chuyển `passed` thành quyết định. Không giả định lịch/biên bản/đơn là bằng chứng đã được cấp có thẩm quyền duyệt.
- Không đưa trường kinh phí của mẫu tham khảo vào chức năng quản lý tiền; không mở quyền hợp đồng cho student mặc định.
- DFD v0.1 và sơ đồ ERD cần cập nhật **sau** khi phạm vi/quan hệ mới được xác minh và triển khai; không sửa trong lượt hợp nhất tài liệu này.

Tham chiếu [SRS v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md), [Use Case v0.2](AN-03_USE_CASE_TONG_QUAN_VA_DAC_TA_v0.2.md) và kế hoạch nội bộ `KE_HOACH_HOAN_THIEN_2026-11-10.md` (hiện chưa được Git theo dõi).
