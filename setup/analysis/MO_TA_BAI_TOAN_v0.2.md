# Mô tả bài toán v0.2 — Đăng ký đề tài NCKH sinh viên

**Ngày:** 10/11/2026 · **Tình trạng:** Bản hợp nhất định hướng, phần nghiệp vụ sau xét duyệt cần xác minh.

## Bối cảnh và mục tiêu

Hệ thống có tên **HỆ THỐNG ĐĂNG KÝ ĐỀ TÀI NGHIÊN CỨU KHOA HỌC CỦA SINH VIÊN**. Đồ án dùng Laravel MVC, Blade, TailwindCSS và MySQL để số hóa việc đăng ký và theo dõi hồ sơ NCKH sinh viên. Mô tả ban đầu dựa trên khảo sát sinh viên và nội dung Điều 29 Quy chế hoạt động KH&CN của Trường Đại học Trà Vinh ban hành cùng Quyết định 5692/QĐ-ĐHTV ngày 29/6/2023. Hiệu lực và các văn bản sửa đổi cần đối chiếu trước khi dùng làm quy tắc bắt buộc.

Khảo sát sơ bộ cho thấy sinh viên cần một nơi gửi, tra cứu hồ sơ và nhận thông tin xử lý. Người dùng đã xác nhận cán bộ NCKH của Trường Kỹ thuật và Công nghệ tiếp nhận hồ sơ và chuyển lên Phòng KHCN; **thời điểm và cách thức chuyển chưa rõ**. Đây là thông tin khảo sát, không phải căn cứ để tự tạo trạng thái chuyển hồ sơ.

## Phạm vi chuyên môn

| Giai đoạn | Hỗ trợ dự kiến | Tình trạng tại 10/11/2026 |
|---|---|---|
| Tài khoản và đăng ký | Đăng ký/đăng nhập theo bốn vai trò; sinh viên gửi hồ sơ trực tiếp, nhóm, giảng viên hướng dẫn đã xác minh/được duyệt, tệp thuyết minh private. | BE-01/BE-02 có source; không có lưu nháp. |
| Tiếp nhận, bổ sung và xét duyệt đầu kỳ | Cán bộ tiếp nhận hoặc yêu cầu bổ sung; sinh viên gửi lại phiên bản tệp; lập/đổi/hủy lịch; cán bộ ghi nhận kết quả hội đồng và công bố riêng. | BE-03B, BE-04A/B, NT-01 có source; kết quả hội đồng không tự đổi `projects.status`. |
| Hoàn thiện sau hội đồng | Yêu cầu hoàn thiện và nộp bản thuyết minh đã chỉnh sửa, có dấu vết. | BE-04C dự kiến; tách khỏi yêu cầu bổ sung trước tiếp nhận. |
| Văn bản hành chính | Lưu metadata, tệp private và liên kết đề tài của **quyết định đã ban hành** và **hợp đồng đã ký**; tra cứu, tải/công bố theo quyền, giữ lịch sử phù hợp. | BE-05 dự kiến; hợp đồng mặc định nội bộ, quyền sinh viên xem/tải chưa được duyệt. |
| Theo dõi thực hiện | Báo cáo tiến độ theo đợt; yêu cầu gia hạn và ghi nhận xử lý khi có căn cứ. | BE-06/BE-07 dự kiến; kỳ báo cáo, hạn và ngoại lệ chưa chốt. |
| Nghiệm thu | Nộp sản phẩm/báo cáo tổng kết, đề nghị nghiệm thu; cán bộ ghi nhận lịch, biên bản và kết quả từ nguồn có thẩm quyền. | BE-08 dự kiến; không tự chấm điểm hoặc ra quyết định thay hội đồng. |

Tác nhân Web hiện dự kiến là `student`, `lecturer`, `school_staff`, `admin`. `school_staff` hợp lệ dùng chung tập hồ sơ hiện có, không chia theo khoa. Chủ nhiệm sinh viên thấy hồ sơ mình; giảng viên chỉ nên thấy đề tài mình hướng dẫn khi chức năng này được triển khai và kiểm thử. Quản trị viên quản lý tài khoản, không mặc nhiên có quyền phê duyệt nghiệp vụ.

## Ranh giới và điều chưa xác minh

- **Không triển khai** phần mềm quản lý kinh phí, tạm ứng, giải ngân, thanh toán, quyết toán hoặc thanh lý tài chính; không coi các trường chi phí trong biểu mẫu tham khảo là yêu cầu cho hệ thống.
- Không soạn/ký hợp đồng trực tuyến, không tự động ban hành quyết định, không lập tài khoản hội đồng hoặc Hiệu trưởng, không tự động chuyển hồ sơ sang Phòng KHCN, không tích hợp SSO hay gửi email/SMS nghiệp vụ.
- `received` là tiếp nhận hồ sơ; `passed` là kết quả hội đồng đã ghi nhận/công bố; quyết định chính thức là văn bản riêng đã có. Ba mốc này không được đồng nhất.
- Mẫu thuyết minh, biên bản, quyết định, hợp đồng, tiến độ, gia hạn và nghiệm thu chưa được xác minh đầy đủ về phiên bản/hiệu lực. Điều kiện, thời hạn, thẩm quyền, quyền xem tệp và các trạng thái mới phải chốt theo từng module trước khi mã hóa.
- Việc lưu văn bản BE-05 ở mức tối giản có đủ đáp ứng đề cương hay không vẫn cần giảng viên hướng dẫn xác nhận; bản mô tả này không thay cho sự xác nhận đó.

Xem [SRS v0.3](AN-02_DAC_TA_YEU_CAU_HE_THONG_SRS_v0.3.md) và [danh sách quyết định chưa chốt](05_QUYET_DINH_DU_LIEU_CHUA_CHOT_v0.2.md) để phân biệt yêu cầu đã có source với phần đang lập kế hoạch.
