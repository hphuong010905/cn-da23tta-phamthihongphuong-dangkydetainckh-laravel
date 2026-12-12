# Kế hoạch triển khai theo giai đoạn

**Cập nhật ngày 09/12/2026.** Theo dõi tiến độ dự án từ [chỉ mục yêu cầu](../setup/analysis/README.md), [checkpoint BE-04B/BE-04C](2026-12-05-be-04c.md) và [checklist nghiệm thu BE-04C](2026-12-05-be-04c-uat.md). Giữ kế hoạch đề xuất ngày 10/11 làm bản tham chiếu theo thời điểm lập.

DFD nằm ngoài phạm vi thiết kế chính thức. Các mục DFD trong kế hoạch đề xuất ngày 10/11 chỉ dùng để tham khảo lịch sử. Kế hoạch sáu giai đoạn áp dụng các điều kiện trong bảng dưới đây và không yêu cầu DFD để nghiệm thu hoặc chuyển giai đoạn.

| Giai đoạn | Phạm vi | Tiến độ và điều kiện sang bước sau |
|---|---|---|
| 1 | Đăng ký, tiếp nhận, xét duyệt và hoàn thiện hồ sơ | BE-04B đã commit `f3bf9e7`. Migration chứng cứ đã chạy ở batch 9, nhóm chứng cứ đạt test tự động và HTTP tạm, chưa kiểm thử trình duyệt. BE-04C đã commit `175931d`, đạt PHPUnit và HTTP biệt lập, migration hoàn thiện còn Pending trên MySQL thật. Sau phê duyệt migration, chạy checklist nghiệm thu theo vai trò. |
| 2 | Quyết định giao nhiệm vụ và hợp đồng | Chuẩn bị BE-05 cho văn bản đã ban hành hoặc đã ký, metadata, tệp private, liên kết đề tài và lịch sử. Đã tích hợp V2 và ghi nhận quyền tải theo công bố. Cần xác minh mẫu và chốt chi tiết hiệu lực, công bố và căn cứ chuyển giai đoạn. Cán bộ chỉ xác nhận cho phép thực hiện khi có cả quyết định giao nhiệm vụ và hợp đồng đã ký. Xem [đối chiếu và chuẩn bị BE-05](../setup/design/DOI_CHIEU_SCHEMA_NCKH_V2_2026-12-09.md#chuẩn-bị-be-05). |
| 3 | Kế hoạch, mốc công việc và báo cáo tiến độ | Định phạm vi BE-06 sau giai đoạn 2. Chốt cấu trúc kế hoạch, mốc, đợt báo cáo, quyền nộp/xem và mẫu với nguồn nghiệp vụ. |
| 4 | Gia hạn | Chuẩn bị BE-07. Chốt điều kiện, thẩm quyền, văn bản căn cứ, ngoại lệ và cách ghi nhận hạn mới trước khi code. |
| 5 | Nghiệm thu, bàn giao sản phẩm và kết thúc đề tài | Chuẩn bị BE-08. Đối chiếu báo cáo, sản phẩm bàn giao, lịch, biên bản, kết quả và điều kiện kết thúc với quy trình được xác nhận. |
| 6 | Quản trị, biểu mẫu, kiểm thử tổng thể và hoàn thiện sản phẩm | Hoàn thiện phần còn thiếu của quản trị và biểu mẫu theo quyền. Chạy kiểm thử hồi quy, trình duyệt theo vai trò, responsive và kịch bản demo. Hoàn thiện tài liệu sử dụng, sao lưu và báo cáo. |

Mỗi giai đoạn phân biệt thiết kế đã xác nhận, source đã commit, migration đã áp dụng và kết quả nghiệm thu. Khi áp dụng migration thật, dùng sao lưu mới ngoài Git, xem SQL dự kiến và xin phê duyệt riêng.
