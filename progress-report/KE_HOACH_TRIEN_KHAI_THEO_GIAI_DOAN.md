# Kế hoạch triển khai theo giai đoạn

**Cập nhật ngày 28/12/2026.** Theo dõi tiến độ dự án từ [chỉ mục yêu cầu](../setup/analysis/README.md), [checkpoint kiểm thử BE-04B/C](2026-12-16-be-04bc-qa.md) và [checklist nghiệm thu BE-04C](2026-12-05-be-04c-uat.md). Giữ kế hoạch đề xuất ngày 10/11 làm bản tham chiếu theo thời điểm lập.

DFD nằm ngoài phạm vi thiết kế chính thức. Các mục DFD trong kế hoạch đề xuất ngày 10/11 chỉ dùng để tham khảo lịch sử. Kế hoạch sáu giai đoạn áp dụng các điều kiện trong bảng dưới đây và không yêu cầu DFD để nghiệm thu hoặc chuyển giai đoạn.

**Checkpoint cấu trúc CSDL V2 ngày 16/12/2026.** MySQL thật `nckh_management` đã áp dụng BE-04C ở batch 10 và 20 migration V2 ở batch 11. Kiểm tra đạt 42 migration Ran, 0 Pending, 36 bảng nghiệp vụ và 8 bảng kỹ thuật. Đối chiếu dữ liệu, storage và kiểm tra ứng dụng đều đạt. Bộ kiểm thử trước triển khai đạt 243 test, 3.277 assertion. Cần duyệt riêng quy tắc khởi tạo trước khi yêu cầu mọi đề tài phải có `lifecycle_stage`. [Danh sách migration, kết quả và khác biệt](2026-12-16-schema-v2.md)

| Giai đoạn | Phạm vi | Tiến độ và điều kiện sang bước sau |
|---|---|---|
| 1 | Đăng ký, tiếp nhận, xét duyệt và hoàn thiện hồ sơ | Migration chứng cứ BE-04B đã chạy ở batch 9 và BE-04C đã chạy ở batch 10 trên MySQL thật. Chrome đạt 15/15 ca BE-04B/C trên dữ liệu tổng hợp. Kiểm tra đọc các trang hiện có sau nâng cấp đã đạt. [Kiểm thử trình duyệt biệt lập](2026-12-16-be-04bc-qa.md) |
| 2 | Quyết định giao nhiệm vụ và hợp đồng | BE-05 đã triển khai và kiểm thử. Migration ba cột đã áp dụng trên MySQL thật ở batch 12. Cần đối chiếu tệp được phép cung cấp theo mẫu thực tế khi nghiệm thu. Ngày 17/12/2026 chốt phạm vi chỉnh sửa nội bộ và khóa sau công bố. [Báo cáo BE-05](2026-12-16-be-05.md#điều-chỉnh-be-05-ngày-17122026) |
| 3 | Kế hoạch, mốc công việc và báo cáo tiến độ | BE-06 đã triển khai, kiểm thử và áp dụng migration ở batch 13. BE-07 bổ sung đề xuất kỳ cho phần thời gian gia hạn chưa có kỳ. [Báo cáo BE-06](2026-12-16-be-06.md) |
| 4 | Gia hạn | BE-07 đã triển khai, kiểm thử và áp dụng migration ở batch 14. MySQL thật có 45 Ran và 0 Pending. PHPUnit đạt 262 test và Chrome đạt 9/9 ca BE-07 trên dữ liệu tổng hợp. Cần xác minh phạm vi quy chế hiện hành và thẩm quyền thu hồi quyết định đã áp dụng. [Báo cáo và checkpoint MySQL](2026-12-16-be-07.md#checkpoint-mysql-thật) |
| 5 | Nghiệm thu, bàn giao sản phẩm và kết thúc đề tài | BE-08 đã triển khai, kiểm thử và áp dụng migration ở batch 15. MySQL thật có 46 Ran và 0 Pending. PHPUnit đạt 270 test, Chrome đạt 9/9 ca BE-08 trên dữ liệu tổng hợp. Cần đối chiếu mẫu, quy cách sản phẩm và căn cứ nghiệm thu lại khi nghiệm thu nghiệp vụ. [Báo cáo và checkpoint MySQL](2026-12-16-be-08.md#checkpoint-mysql-thật) |
| 6 | Quản trị, biểu mẫu, kiểm thử tổng thể và hoàn thiện sản phẩm | Đã triển khai [BR-XN-18 về phiên bản biểu mẫu](2026-12-16-br-xn-18.md) và [BR-XN-19 về khóa tài khoản](2026-12-16-br-xn-19.md). Hai migration đã áp dụng ở batch 16. Tại checkpoint BR-XN-19, MySQL có 48 Ran, 0 Pending, 36 bảng nghiệp vụ và 8 bảng kỹ thuật. [Checkpoint nâng cấp](2026-12-16-br-xn-19.md#checkpoint-mysql-thật) Rà soát toàn bộ SRS, kiểm thử tích hợp toàn hệ thống và hoàn thiện tài liệu sử dụng được thực hiện ở lượt sau. |

**Điều chỉnh ngày 17/12/2026.** Giai đoạn 1 và 5 dùng kết quả được khóa sau công bố. Chỉnh sửa chỉ diễn ra trên bản đang chuẩn bị. [Quyết định và kiểm thử hồi quy](2026-12-17-lock-published-results.md)

**Bổ sung giai đoạn 6 ngày 24/12/2026.** Source có phân loại sản phẩm theo phiên bản thuyết minh, tổng quan sinh viên, thống kê và kết xuất XLSX cho các vai trò được cấp quyền. Theo dõi kiểm thử và kết quả nâng cấp tại [checkpoint thống kê](2026-12-24-phan-loai-thong-ke-xlsx.md). Bộ thiết kế V2 vẫn được giữ tại mốc thiết kế.

**Checkpoint bàn giao ngày 28/12/2026.** Source đã bổ sung hồ sơ cá nhân, đổi mật khẩu, mã số sinh viên và lớp khi đăng ký, thống kê và XLSX theo vai trò. MySQL vận hành có 51 migration đã chạy, gồm hồ sơ cá nhân ở batch 17, chỉ mục mã số sinh viên ở batch 18 và phân loại sản phẩm ở batch 19. SQL bàn giao được xuất lại từ schema MySQL đã xác minh, gồm 44 bảng và 472 cột. [Xem cách cài mới và đối chiếu các mốc](../setup/database/README.md).

Mỗi giai đoạn phân biệt thiết kế đã xác nhận, source đã commit, migration đã áp dụng và kết quả nghiệm thu. Khi áp dụng migration thật, dùng sao lưu mới ngoài Git, xem SQL dự kiến và xin phê duyệt riêng.
