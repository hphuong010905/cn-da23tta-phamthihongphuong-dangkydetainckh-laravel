# HỆ THỐNG ĐĂNG KÝ ĐỀ TÀI NGHIÊN CỨU KHOA HỌC CỦA SINH VIÊN

Đồ án xây dựng cổng đăng ký và quản lý đề tài nghiên cứu khoa học của sinh viên Trường Đại học Trà Vinh. Hệ thống hỗ trợ gửi hồ sơ, tiếp nhận, xét duyệt, theo dõi tiến độ, gia hạn và nghiệm thu theo quyền của sinh viên, giảng viên hướng dẫn, cán bộ NCKH và quản trị viên.

## Công nghệ

Ứng dụng chạy với Laravel 13, PHP 8.4, MySQL 8, Blade, TailwindCSS 4 và Vite. Môi trường phát triển cục bộ dùng Apache và Laragon.

## Cấu trúc repository

| Thư mục | Nội dung |
|---|---|
| [scr/nckh-web](scr/nckh-web/README.md) | Mã nguồn Laravel, giao diện, migration và kiểm thử. |
| [setup/analysis](setup/analysis/README.md) | Đặc tả, Use Case, ma trận quyền và quyết định nghiệp vụ. |
| [setup/design](setup/design/NCKH_DESIGN_V2/README.md) | Hồ sơ thiết kế V2 và tài liệu đối chiếu với schema triển khai. |
| [setup/database](setup/database/README.md) | SQL cấu trúc và hai cách cài đặt MySQL. |
| [progress-report](progress-report/KE_HOACH_TRIEN_KHAI_THEO_GIAI_DOAN.md) | Kế hoạch, checkpoint và lịch sử kiểm thử. |

## Cài đặt

Làm theo [hướng dẫn cài đặt cơ sở dữ liệu](setup/database/README.md). Cách trực tiếp cho lần cài mới là tạo MySQL rỗng và chạy migration từ `scr/nckh-web`. Khi chọn SQL bàn giao, nhập bản cấu trúc vào MySQL rỗng và ghi nhận đúng 51 migration đã có trong bản SQL theo hướng dẫn.

Bản SQL trong repository chỉ chứa cấu trúc. MySQL vận hành và SQL bàn giao đã đồng bộ tại 51 migration, 44 bảng và 472 cột. Xem [mô tả chức năng và kết quả kiểm thử](progress-report/TINH_NANG_HE_THONG_NCKH_PHUC_VU_VIET_BAO_CAO.md) để đối chiếu phạm vi triển khai.

## Tác giả

- Sinh viên thực hiện: Phạm Thị Hồng Phương.
- Giảng viên hướng dẫn: Th.S Nguyễn Khắc Quốc.
