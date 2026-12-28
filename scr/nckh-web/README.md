# Mã nguồn cổng đăng ký NCKH sinh viên

Thư mục này chứa ứng dụng Laravel 13 của đồ án. Tổng quan dự án và các tài liệu bàn giao nằm ở [README chính](../../README.md).

## Cài đặt và vận hành cục bộ

- Cài PHP 8.4, Composer, MySQL 8 và Node.js. Bật các extension PHP do Composer yêu cầu. Kết xuất XLSX dùng thêm `zip` và `xmlwriter`.
- Thực hiện [hướng dẫn tạo cơ sở dữ liệu và cấu hình môi trường](../../setup/database/README.md). Trong Laragon, cấu hình document root trỏ tới thư mục `scr/nckh-web/public`.
- Chạy `npm ci`, rồi `npm.cmd run build` trên Windows để tạo tài nguyên giao diện.

## Kiểm tra mã nguồn

Chạy từ `scr/nckh-web`. Kiểm thử PHPUnit mặc định dùng SQLite in-memory theo `phpunit.xml`. Kiểm tra cấu hình để bảo đảm dùng cơ sở dữ liệu và storage thử nghiệm trước khi chạy. Trên Windows với PHP CLI chưa nạp SQLite, dùng các lệnh sau.

```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-progress
php artisan route:list
php artisan view:cache
npm.cmd run build
```

Bản đồ tính năng và quyền xem tại [mô tả chức năng hệ thống](../../progress-report/TINH_NANG_HE_THONG_NCKH_PHUC_VU_VIET_BAO_CAO.md).
