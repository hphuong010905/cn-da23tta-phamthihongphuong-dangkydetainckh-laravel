# Cài đặt cơ sở dữ liệu NCKH

Chọn **một** trong hai cách khởi tạo trên MySQL 8. Cách A phù hợp khi cài từ mã nguồn và muốn Laravel tạo schema. Cách B phù hợp khi cần cài trực tiếp từ bản SQL bàn giao.

## Bản SQL bàn giao

[nckh_management_schema.sql](nckh_management_schema.sql) được xuất trực tiếp bằng `mysqldump` từ MySQL 8.0.30 sau nâng cấp ngày 28/12/2026. Bản xuất có 36 bảng nghiệp vụ và 8 bảng kỹ thuật, tổng cộng 472 cột, 44 khóa chính, 113 khóa ngoại, 43 ràng buộc UNIQUE ngoài khóa chính và 127 index không duy nhất. Các bảng dùng InnoDB, charset `utf8mb4` và collation `utf8mb4_unicode_ci`.

**Mốc bàn giao ngày 28/12/2026.** SQL cấu trúc, mã nguồn và MySQL vận hành đã đồng bộ tại **51 migration Ran, 0 Pending**. Bản xuất bao gồm hồ sơ cá nhân, chỉ mục duy nhất cho mã số sinh viên và trường JSON phân loại sản phẩm.

SHA-256 của bản SQL mốc 51 là `ffd156848f2cbc0ba3cfb3f08a8ac927f63d3bbac917c7a4f1a06b14a8680295`.

File chỉ chứa cấu trúc. Bảng `migrations` và các bảng ứng dụng đều rỗng sau khi nhập. Bộ đếm AUTO_INCREMENT ở thời điểm sao lưu đã được bỏ khỏi bản bàn giao. Các cột AUTO_INCREMENT vẫn giữ nguyên.

## Chuẩn bị chung

1. Trên instance MySQL dùng để cài đặt, tạo một database mới. Nếu tên đã có trên instance đó, chọn tên khác và thay tên tương ứng trong hướng dẫn.

   ```sql
   CREATE DATABASE nckh_management
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Từ `scr/nckh-web`, chạy `composer install`. Khi chưa có `.env`, tạo từ `.env.example` và chạy `php artisan key:generate` cho lần cài đặt mới. Điền thông tin kết nối MySQL trong `.env` cục bộ.

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nckh_management
   DB_USERNAME=
   DB_PASSWORD=
   ```

3. Từ `scr/nckh-web`, chạy `php artisan config:clear` để Laravel đọc cấu hình vừa điền. Khi cần chạy giao diện, dùng `npm ci` rồi `npm.cmd run build` trên Windows.

## Cách A — Tạo schema bằng Laravel migration

Từ `scr/nckh-web`, trỏ Laravel đến database rỗng vừa tạo rồi chạy:

```powershell
php artisan migrate --database=mysql
php artisan migrate:status --database=mysql
```

Với mã nguồn hiện tại, kết quả trên MySQL cài mới là **51 Ran, 0 Pending** và **44 bảng**. Laravel tạo đầy đủ schema từ các migration. Dùng Cách A ngay từ database rỗng.

## Cách B — Nhập SQL và ghi nhận lịch sử migration

1. Từ thư mục gốc repository, kết nối tới instance cài đặt bằng MySQL CLI. Thay `nckh_local` và cổng bằng thông tin của instance mới. MySQL sẽ hỏi mật khẩu.

   ```powershell
   mysql --host=127.0.0.1 --port=3306 --user=nckh_local --password --database=nckh_management
   ```

2. Trong MySQL CLI, xác nhận máy chủ, database đích và số bảng bằng các lệnh dưới đây. Chỉ tiếp tục khi đúng database cài đặt và `table_count` bằng 0.

   ```sql
   SELECT @@hostname, @@port, DATABASE();
   SELECT COUNT(*) AS table_count
   FROM information_schema.tables
   WHERE table_schema = DATABASE();
   ```

3. Trong cùng phiên MySQL CLI, nhập file. Nếu gặp lỗi, dừng ở bước nhập và kiểm tra schema trước khi đồng bộ lịch sử.

   ```text
   SOURCE setup/database/nckh_management_schema.sql
   ```

4. Khi nhập thành công, chạy `SELECT COUNT(*) FROM migrations;` và xác nhận kết quả bằng 0. Chạy khối SQL sau trong một phiên cài đặt duy nhất để ghi nhận đúng 51 migration đã có trong schema. Các dòng lịch sử dùng batch 1 và lệnh trả về `migrations_registered = 51`. Chạy lại trên lịch sử vừa ghi sẽ trả về 0.

```sql
INSERT INTO migrations (migration, batch)
SELECT baseline.migration, 1
FROM (
    SELECT '0001_01_01_000000_create_users_table' AS migration
    UNION ALL
    SELECT '0001_01_01_000001_create_cache_table'
    UNION ALL
    SELECT '0001_01_01_000002_create_jobs_table'
    UNION ALL
    SELECT '2026_10_24_000000_add_role_and_approval_to_users_table'
    UNION ALL
    SELECT '2026_10_24_000001_create_projects_table'
    UNION ALL
    SELECT '2026_10_24_000002_create_project_members_table'
    UNION ALL
    SELECT '2026_10_24_000003_create_project_documents_table'
    UNION ALL
    SELECT '2026_11_01_000001_create_project_revision_requests_table'
    UNION ALL
    SELECT '2026_11_01_000002_create_project_status_histories_table'
    UNION ALL
    SELECT '2026_11_02_000001_create_project_review_schedule_events_table'
    UNION ALL
    SELECT '2026_11_02_000002_create_notifications_table'
    UNION ALL
    SELECT '2026_11_02_000003_create_project_review_results_table'
    UNION ALL
    SELECT '2026_11_02_000004_create_project_review_result_publications_table'
    UNION ALL
    SELECT '2026_11_12_000001_create_project_review_minutes_table'
    UNION ALL
    SELECT '2026_11_12_000002_create_project_review_minute_results_table'
    UNION ALL
    SELECT '2026_11_12_000003_create_project_post_review_requests_table'
    UNION ALL
    SELECT '2026_11_12_000004_create_project_post_review_submissions_table'
    UNION ALL
    SELECT '2026_11_12_000005_create_project_post_review_inspections_table'
    UNION ALL
    SELECT '2026_11_12_000006_create_project_document_contents_table'
    UNION ALL
    SELECT '2026_11_12_000007_add_revisions_to_project_post_review_requests_table'
    UNION ALL
    SELECT '2026_11_28_000001_create_project_review_result_attachments_table'
    UNION ALL
    SELECT '2026_12_05_000001_complete_post_review_workflow'
    UNION ALL
    SELECT '2026_12_16_000001_add_lifecycle_fields_to_projects_table'
    UNION ALL
    SELECT '2026_12_16_000002_create_project_decisions_table'
    UNION ALL
    SELECT '2026_12_16_000003_create_project_decision_projects_table'
    UNION ALL
    SELECT '2026_12_16_000004_create_project_contracts_table'
    UNION ALL
    SELECT '2026_12_16_000005_create_project_milestones_table'
    UNION ALL
    SELECT '2026_12_16_000006_create_project_milestone_updates_table'
    UNION ALL
    SELECT '2026_12_16_000007_create_progress_report_periods_table'
    UNION ALL
    SELECT '2026_12_16_000008_create_project_progress_reports_table'
    UNION ALL
    SELECT '2026_12_16_000009_create_project_progress_report_items_table'
    UNION ALL
    SELECT '2026_12_16_000010_create_project_progress_reviews_table'
    UNION ALL
    SELECT '2026_12_16_000011_create_project_extension_requests_table'
    UNION ALL
    SELECT '2026_12_16_000012_create_project_extension_decisions_table'
    UNION ALL
    SELECT '2026_12_16_000013_create_project_acceptance_requests_table'
    UNION ALL
    SELECT '2026_12_16_000014_create_project_acceptance_documents_table'
    UNION ALL
    SELECT '2026_12_16_000015_create_project_acceptance_schedule_events_table'
    UNION ALL
    SELECT '2026_12_16_000016_create_project_acceptance_results_table'
    UNION ALL
    SELECT '2026_12_16_000017_create_project_acceptance_result_attachments_table'
    UNION ALL
    SELECT '2026_12_16_000018_create_project_acceptance_result_publications_table'
    UNION ALL
    SELECT '2026_12_16_000019_create_project_lifecycle_events_table'
    UNION ALL
    SELECT '2026_12_16_000020_create_reference_templates_table'
    UNION ALL
    SELECT '2026_12_16_000021_add_publication_and_contract_basis_for_be05'
    UNION ALL
    SELECT '2026_12_16_000022_add_progress_workflow_references'
    UNION ALL
    SELECT '2026_12_16_000023_add_extension_review_and_exception_fields'
    UNION ALL
    SELECT '2026_12_16_000024_add_acceptance_workflow_references'
    UNION ALL
    SELECT '2026_12_16_000025_add_reference_template_publication_actors'
    UNION ALL
    SELECT '2026_12_16_000026_add_account_status_to_users'
    UNION ALL
    SELECT '2026_12_21_000001_add_profile_and_password_version_to_users_table'
    UNION ALL
    SELECT '2026_12_24_000001_add_product_classifications_to_project_documents_table'
    UNION ALL
    SELECT '2026_12_28_000001_add_unique_student_code_to_users_table'
) AS baseline
WHERE (SELECT COUNT(*) FROM migrations) = 0
  AND (
    SELECT COUNT(*)
    FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'
  ) = 44
  AND (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
  ) = 472
  AND (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users'
      AND column_name IN ('student_code', 'class_name', 'password_version')
  ) = 3
  AND EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'project_documents'
      AND column_name = 'product_classifications' AND data_type = 'json' AND is_nullable = 'YES'
  )
  AND EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'users'
      AND index_name = 'users_student_code_unique' AND column_name = 'student_code' AND non_unique = 0
  );
SELECT ROW_COUNT() AS migrations_registered;
```

5. Thoát MySQL CLI. Từ `scr/nckh-web`, xác nhận Laravel đang trỏ đến cùng database rồi chạy:

   ```powershell
   php artisan migrate:status --database=mysql
   ```

   Kết quả phải là **51 Ran, 0 Pending**, **44 bảng**, **472 cột**. Schema đã hiện diện sau khi nhập SQL và ghi nhận đủ lịch sử, nên hoàn tất cài đặt tại đây. 51 dòng batch 1 là mốc khởi tạo từ SQL. Rollback batch này sẽ gọi `down()` của các migration tạo schema. Chỉ dùng bản sao lưu hoặc cơ sở dữ liệu thử khi kiểm tra khôi phục.

## Nâng cấp cơ sở dữ liệu đang vận hành

Các bước trên dành cho cơ sở dữ liệu cài mới. Với môi trường đã có dữ liệu, dùng `php artisan migrate:status --database=mysql` để xem mốc thực tế. Trước khi áp dụng migration đã duyệt, sao lưu SQL ra ngoài Git và kiểm tra SQL dự kiến bằng `migrate --pretend` cho đúng phạm vi. Chuyển sang bản SQL bàn giao mới sau khi các migration cần thiết đã áp dụng và schema thực tế đã được xác minh.

## Bản sao đầy đủ

Bản sao vận hành gồm SQL có dữ liệu, private storage và public storage, được giữ trong thư mục sao lưu ngoài Git. Dùng bản sao đó khi cần khôi phục dữ liệu hiện có. Giữ cấu hình và `APP_KEY` cần thiết để khôi phục qua kênh nội bộ riêng.
