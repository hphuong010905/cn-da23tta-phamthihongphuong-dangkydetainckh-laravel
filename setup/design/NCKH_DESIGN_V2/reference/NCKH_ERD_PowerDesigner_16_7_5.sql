-- BAN SQL CHUYEN DUNG CHO POWERDESIGNER 16.7.5
-- Reverse engineer vao PDM moi voi DBMS MySQL 5.0 (profile cua PowerDesigner).
-- Schema du kien MySQL 8.x, KHONG PHAI SQL trien khai tren database that.
-- 36 bang, 398 cot, 36 PK, 38 UNIQUE KEY, 95 FOREIGN KEY, 104 INDEX thuong.
-- Chi muc thuong duoc tach khoi CREATE TABLE va khai bao CREATE INDEX rieng
-- o cuoi tep de tranh bi PowerDesigner nhan dang thanh Key/Identifier.
-- Chu thich tieng Viet duoc chuyen thanh khong dau de tranh loi ma hoa khi import.
-- Giu nguyen bang, cot, kieu du lieu, NULL, default, PK, unique va FK.
-- KHONG chay tep nay tren nckh_management. Khong phai migration Laravel.
-- Sau import, kiem tra Key/Index, reference, cardinality va symbol layout.
--
-- NCKH MANAGEMENT SYSTEM - ERD VAT LY DU KIEN (TO-BE)
-- Phien ban thiet ke 01/12/2026 | MySQL 8.x | UTF-8
-- 36 bang nghiep vu: 17 bang da co + 19 bang de xuat.
-- Muc dich: reverse engineer script vao PowerDesigner de tao PDM/ERD.
-- KHONG CHAY tep nay tren nckh_management dang su dung. Day khong phai migration,
-- khong phai ban sao schema MySQL hien hanh. Ten/kieu cot 17 bang cu phai doi chieu
-- migration/source va SHOW CREATE TABLE truoc khi trien khai that.
-- Khong co CREATE DATABASE, USE, DROP, ALTER, INSERT, UPDATE hay DELETE.
-- Khong bao gom 8 bang ky thuat Laravel; khong du lieu mau/thong tin ca nhan.
-- Cot, rang buoc va cac quan he moi la phuong an du kien, chua duoc phe duyet.
-- notifications su dung CHAR(36) va notifiable_id -> users.id cho mo hinh chi co User;
-- FK nay la de xuat PDM, khong mac dinh migration vao schema Laravel polymorphic cu.
-- Rang buoc nghiep vu can thuc thi tai Action/Policy/transaction:
-- * Mot sinh vien chi co mot de tai chua ket thuc lam chu nhiem; thanh vien khong bi chan.
-- * FK don le khong tu bao dam cac tai lieu, ket qua, bien ban cung project_id.
-- * Kiem tra quyen role, chu nhiem/GVHD, latest version, cong bo, bat dau va dong de tai.
-- * Khong tu xem passed la quyet dinh giao nhiem vu; chot dieu kien van ban chinh thuc.
-- * Khong cho nap lai khi dang cho kiem tra/da chap nhan; giu lich su phien ban.
-- * Tep private; chua quyet dinh chinh sach cong bo hop dong; BM11/BM15 la ket xuat.
-- * Cac nhom cot metadata tep nullable phai cung null hoac cung co gia tri.
-- * Kiem tra status/date/role/score va quy tac ngoai le truoc khi lap trinh; khong hard-code quy che chua chot.
-- * Id FK nguoi thao tac chi toi users, quyen thuc thi tai he thong ung dung.
-- * ON DELETE RESTRICT giu lich su; khong xoa day chuyen.
-- De tai du kien: 36 bang nghiep vu + 8 bang ky thuat = 44 bang neu giu toan bo.


-- 01. users | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `name` VARCHAR(255) NOT NULL COMMENT 'Ho va ten',
  `email` VARCHAR(255) NOT NULL COMMENT 'Email dang nhap duy nhat',
  `email_verified_at` TIMESTAMP NULL COMMENT 'Thoi diem xac minh email',
  `password` VARCHAR(255) NOT NULL COMMENT 'Mat khau da bam',
  `role` VARCHAR(30) NOT NULL COMMENT 'student, lecturer, school_staff, admin',
  `approved_at` TIMESTAMP NULL COMMENT 'Thoi diem duyet giang vien',
  `approved_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Quan tri vien phe duyet',
  `remember_token` VARCHAR(100) NULL COMMENT 'Token ghi nho dang nhap',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  CONSTRAINT `fk_users_approved_by_user_id` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tai khoan sinh vien, giang vien, can bo NCKH, quan tri vien.';


-- 02. projects | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `projects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `principal_student_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sinh vien chu nhiem',
  `supervisor_lecturer_id` BIGINT UNSIGNED NOT NULL COMMENT 'Giang vien huong dan',
  `title` VARCHAR(255) NOT NULL COMMENT 'Ten de tai dang ky',
  `status` VARCHAR(40) NOT NULL COMMENT 'submitted, supplementation_requested, received theo hien trang',
  `submitted_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem gui ho so',
  `official_code` VARCHAR(100) NULL COMMENT 'Ma de tai chinh thuc neu co',
  `lifecycle_stage` VARCHAR(40) NOT NULL COMMENT 'Giai doan vong doi; de xuat registration, post_review_completion, ready_for_execution, in_progress, acceptance, completed, closed',
  `execution_started_on` DATE NULL COMMENT 'Ngay bat dau nghien cuu duoc ghi nhan',
  `original_due_on` DATE NULL COMMENT 'Han thuc hien ban dau theo can cu',
  `current_due_on` DATE NULL COMMENT 'Han thuc hien sau dieu chinh',
  `closed_at` TIMESTAMP NULL COMMENT 'Thoi diem dong de tai hop le',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_projects_principal_student_id` FOREIGN KEY (`principal_student_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_projects_supervisor_lecturer_id` FOREIGN KEY (`supervisor_lecturer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='De tai trung tam; status quan ly tiep nhan, lifecycle_stage la giai doan tong the du kien.';


-- 03. project_members | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai tham gia',
  `user_id` BIGINT UNSIGNED NULL COMMENT 'Tai khoan sinh vien da lien ket',
  `name` VARCHAR(255) NOT NULL COMMENT 'Ho ten khai bao',
  `email` VARCHAR(255) NOT NULL COMMENT 'Email khai bao',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_members_project_id_user_id` (`project_id`, `user_id`),
  UNIQUE KEY `uq_project_members_project_id_email` (`project_id`, `email`),
  CONSTRAINT `fk_project_members_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_members_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Thanh vien khac chu nhiem; lien ket tai khoan bang user_id, khong tu cap quyen theo email.';


-- 04. project_documents | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai so huu tai lieu',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Thu tu phien ban theo de tai',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi nop tai lieu',
  `uploaded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem nop',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_documents_project_id_version_number` (`project_id`, `version_number`),
  UNIQUE KEY `uq_project_documents_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_documents_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_documents_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tep thuyet minh theo phien ban, khong ghi de tep cu.';


-- 05. project_document_contents | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_document_contents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_document_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban thuyet minh',
  `declared_title` VARCHAR(255) NULL COMMENT 'Ten de tai khai bao',
  `research_field` VARCHAR(255) NULL COMMENT 'Linh vuc nghien cuu',
  `objectives` TEXT NULL COMMENT 'Muc tieu nghien cuu',
  `research_methods` TEXT NULL COMMENT 'Phuong phap nghien cuu',
  `expected_products` TEXT NULL COMMENT 'San pham du kien',
  `research_contents` TEXT NULL COMMENT 'Noi dung nghien cuu chinh',
  `planned_duration_months` SMALLINT UNSIGNED NULL COMMENT 'Thoi gian thuc hien du kien theo thang',
  `host_unit` VARCHAR(255) NULL COMMENT 'Don vi chu tri',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_document_contents_project_document_id` (`project_document_id`),
  CONSTRAINT `fk_project_document_contents_project_document_id` FOREIGN KEY (`project_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Snapshot noi dung khai bao theo mot phien ban thuyet minh; khong tu trich xuat hay bia du lieu lich su.';


-- 06. project_revision_requests | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_revision_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai can bo sung',
  `requested_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo yeu cau',
  `reason` TEXT NOT NULL COMMENT 'Noi dung yeu cau bo sung',
  `requested_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem yeu cau',
  `resolved_at` TIMESTAMP NULL COMMENT 'Thoi diem giai quyet',
  `resolved_document_id` BIGINT UNSIGNED NULL COMMENT 'Phien ban tai lieu nop lai',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_project_revision_requests_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_revision_requests_requested_by_user_id` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_revision_requests_resolved_document_id` FOREIGN KEY (`resolved_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Yeu cau bo sung truoc tiep nhan; doc lap voi yeu cau hau hoi dong.';


-- 07. project_status_histories | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_status_histories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai lien quan',
  `from_status` VARCHAR(40) NULL COMMENT 'Trang thai truoc',
  `to_status` VARCHAR(40) NOT NULL COMMENT 'Trang thai sau',
  `changed_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi thao tac',
  `note` TEXT NULL COMMENT 'Giai thich thay doi',
  `created_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem phat sinh',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_project_status_histories_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_status_histories_changed_by_user_id` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Lich su trang thai xu ly ho so dang ky, chi ghi them.';


-- 08. project_review_schedule_events | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_review_schedule_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai duoc tham dinh',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban lich',
  `event_type` VARCHAR(30) NOT NULL COMMENT 'scheduled, rescheduled, cancelled',
  `scheduled_at` DATETIME NULL COMMENT 'Ngay gio tham dinh',
  `location` VARCHAR(255) NULL COMMENT 'Dia diem tham dinh',
  `reason` TEXT NULL COMMENT 'Ly do thay doi hoac huy',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo ghi nhan',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_review_schedule_events_project_id_version_number` (`project_id`, `version_number`),
  CONSTRAINT `fk_project_review_schedule_events_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_review_schedule_events_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Su kien lap, doi hoac huy lich tham dinh; giu tung phien ban.';


-- 09. project_review_results | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_review_results` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai duoc danh gia',
  `project_document_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban thuyet minh duoc danh gia',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua',
  `result` VARCHAR(20) NOT NULL COMMENT 'passed hoac failed',
  `reviewed_on` DATE NOT NULL COMMENT 'Ngay hoi dong danh gia',
  `conclusion` TEXT NOT NULL COMMENT 'Ket luan gui sinh vien',
  `feedback` TEXT NULL COMMENT 'Nhan xet hoac de nghi',
  `source_reference` VARCHAR(255) NULL COMMENT 'Tham chieu can cu ket qua',
  `correction_reason` TEXT NULL COMMENT 'Ly do hieu chinh',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo nhap ket qua',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_review_results_project_id_version_number` (`project_id`, `version_number`),
  CONSTRAINT `fk_project_review_results_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_review_results_project_document_id` FOREIGN KEY (`project_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_review_results_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ket qua xet duyet thuyet minh theo phien ban, khong phai quyet dinh giao nhiem vu.';


-- 10. project_review_result_publications | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_review_result_publications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_review_result_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua cong bo',
  `published_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo cong bo',
  `published_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem cong bo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_review_result_publications_project_review_result_id` (`project_review_result_id`),
  CONSTRAINT `fk_project_review_result_publications_project_review_result_id` FOREIGN KEY (`project_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_review_result_publications_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Cong bo mot phien ban ket qua xet duyet cho nguoi co quyen.';


-- 11. project_review_result_attachments | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_review_result_attachments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_review_result_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua',
  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo tai len',
  `type` VARCHAR(30) NOT NULL COMMENT 'bm8, bm9 hoac other',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `upload_batch_id` VARCHAR(36) NOT NULL COMMENT 'Ma luot tai nhieu tep',
  `status` VARCHAR(24) NOT NULL COMMENT 'pending_upload, active, pending_deletion',
  `deletion_requested_at` TIMESTAMP NULL COMMENT 'Thoi diem yeu cau xoa',
  `uploaded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan tep',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_review_result_attachments_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_review_result_attachments_project_review_result_id` FOREIGN KEY (`project_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_review_result_attachments_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Chung cu BM8, BM9 hoac khac; luu private theo dung phien ban ket qua.';


-- 12. project_review_minutes | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_review_minutes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `reference_code` VARCHAR(100) NULL COMMENT 'So hoac ky hieu bien ban',
  `source_reference` VARCHAR(255) NULL COMMENT 'Nguon van ban can cu',
  `meeting_on` DATE NULL COMMENT 'Ngay hop',
  `meeting_location` VARCHAR(255) NULL COMMENT 'Dia diem hop',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo luu bien ban',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_review_minutes_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_review_minutes_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Bien ban xet duyet BM10 co the lien quan nhieu de tai.';


-- 13. project_review_minute_results | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_review_minute_results` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_review_minute_id` BIGINT UNSIGNED NOT NULL COMMENT 'Bien ban xet duyet',
  `project_review_result_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_review_minute_results_project_review_minu_4162df14` (`project_review_minute_id`, `project_review_result_id`),
  CONSTRAINT `fk_project_review_minute_results_project_review_minute_id` FOREIGN KEY (`project_review_minute_id`) REFERENCES `project_review_minutes` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_review_minute_results_project_review_result_id` FOREIGN KEY (`project_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Bang trung gian bien ban BM10 va phien ban ket qua xet duyet.';


-- 14. project_post_review_requests | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_post_review_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai can hoan thien',
  `basis_review_result_id` BIGINT UNSIGNED NOT NULL COMMENT 'Ket qua hoi dong lam can cu',
  `baseline_document_id` BIGINT UNSIGNED NOT NULL COMMENT 'Tai lieu duoc danh gia',
  `project_review_minute_id` BIGINT UNSIGNED NOT NULL COMMENT 'Bien ban lam can cu',
  `round_number` INT UNSIGNED NOT NULL COMMENT 'So vong yeu cau',
  `revision_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban yeu cau trong cung vong',
  `instructions` TEXT NOT NULL COMMENT 'Noi dung can hoan thien',
  `due_at` DATETIME NULL COMMENT 'Han nop',
  `internal_note` TEXT NULL COMMENT 'Ghi chu noi bo',
  `requested_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo lap yeu cau',
  `published_at` TIMESTAMP NULL COMMENT 'Thoi diem cong bo',
  `published_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Can bo cong bo',
  `superseded_at` TIMESTAMP NULL COMMENT 'Thoi diem bi thay the',
  `superseded_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Can bo thay the',
  `supersedes_request_id` BIGINT UNSIGNED NULL COMMENT 'Phien ban yeu cau truoc do',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_post_review_requests_project_id_round_num_6f6ac6fe` (`project_id`, `round_number`, `revision_number`),
  UNIQUE KEY `uq_project_post_review_requests_supersedes_request_id` (`supersedes_request_id`),
  CONSTRAINT `fk_project_post_review_requests_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_basis_review_result_id` FOREIGN KEY (`basis_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_baseline_document_id` FOREIGN KEY (`baseline_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_project_review_minute_id` FOREIGN KEY (`project_review_minute_id`) REFERENCES `project_review_minutes` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_requested_by_user_id` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_superseded_by_user_id` FOREIGN KEY (`superseded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_requests_supersedes_request_id` FOREIGN KEY (`supersedes_request_id`) REFERENCES `project_post_review_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Yeu cau hoan thien sau hoi dong, phan biet vong va phien ban thay the yeu cau noi bo.';


-- 15. project_post_review_submissions | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_post_review_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_post_review_request_id` BIGINT UNSIGNED NOT NULL COMMENT 'Yeu cau can dap ung',
  `project_document_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban tai lieu duoc nop',
  `attempt_number` INT UNSIGNED NOT NULL COMMENT 'So lan nop trong yeu cau',
  `student_explanation` TEXT NULL COMMENT 'Giai trinh; bat buoc voi ban nop moi, nullable cho lich su',
  `submitted_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sinh vien chu nhiem',
  `submitted_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem nop',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_post_review_submissions_project_post_revi_1698ad25` (`project_post_review_request_id`, `attempt_number`),
  UNIQUE KEY `uq_project_post_review_submissions_project_document_id` (`project_document_id`),
  CONSTRAINT `fk_project_post_review_submissions_project_post_revi_2c13fd13` FOREIGN KEY (`project_post_review_request_id`) REFERENCES `project_post_review_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_submissions_project_document_id` FOREIGN KEY (`project_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_submissions_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ban nop hoan thien; thiet ke dich cho phep nhieu lan nop cung yeu cau.';


-- 16. project_post_review_inspections | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `project_post_review_inspections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_post_review_submission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Ban nop duoc kiem tra',
  `inspected_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo kiem tra',
  `content_matches_file` BOOLEAN NOT NULL COMMENT 'Noi dung co khop voi tep khong',
  `discrepancy_note` TEXT NULL COMMENT 'Ghi chu sai khac',
  `conclusion` VARCHAR(30) NULL COMMENT 'accepted hoac rework_requested; nullable voi lich su',
  `student_feedback` TEXT NULL COMMENT 'Phan hoi danh cho sinh vien',
  `internal_note` TEXT NULL COMMENT 'Ghi chu noi bo',
  `inspected_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem kiem tra',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_post_review_inspections_project_post_revi_9692790f` (`project_post_review_submission_id`),
  CONSTRAINT `fk_project_post_review_inspections_project_post_revi_c1b40181` FOREIGN KEY (`project_post_review_submission_id`) REFERENCES `project_post_review_submissions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_post_review_inspections_inspected_by_user_id` FOREIGN KEY (`inspected_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Kiem tra ban nop, tach doi chieu noi dung voi ket luan dap ung yeu cau.';


-- 17. notifications | HIEN CO - DOI CHIEU SCHEMA THAT
CREATE TABLE `notifications` (
  `id` CHAR(36) NOT NULL COMMENT 'Ma dinh danh ban ghi',
  `type` VARCHAR(255) NOT NULL COMMENT 'Loai thong bao',
  `notifiable_type` VARCHAR(255) NOT NULL COMMENT 'Kieu doi tuong nhan, du kien User',
  `notifiable_id` BIGINT UNSIGNED NOT NULL COMMENT 'Tai khoan nhan thong bao',
  `data` TEXT NOT NULL COMMENT 'Payload JSON gom noi dung va tham chieu ho so',
  `read_at` TIMESTAMP NULL COMMENT 'Thoi diem da doc',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_notifications_notifiable_id` FOREIGN KEY (`notifiable_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Thong bao per-user; dung cau truc Laravel Database Notifications. FK notifiable_id toi users la de xuat mo hinh khi chi nhan boi User.';


-- 18. project_decisions | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_decisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `decision_number` VARCHAR(100) NOT NULL COMMENT 'So ky hieu quyet dinh',
  `decision_type` VARCHAR(40) NOT NULL COMMENT 'Loai van ban quyet dinh',
  `subject` VARCHAR(255) NOT NULL COMMENT 'Trich yeu',
  `issuing_authority` VARCHAR(255) NOT NULL COMMENT 'Cap hoac don vi ban hanh',
  `issued_on` DATE NOT NULL COMMENT 'Ngay ban hanh',
  `effective_on` DATE NULL COMMENT 'Ngay hieu luc',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo ghi nhan',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  `supersedes_decision_id` BIGINT UNSIGNED NULL COMMENT 'Van ban duoc thay the hoac dinh chinh',
  `internal_note` TEXT NULL COMMENT 'Ghi chu noi bo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_decisions_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_decisions_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decisions_supersedes_decision_id` FOREIGN KEY (`supersedes_decision_id`) REFERENCES `project_decisions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Van ban quyet dinh da ban hanh ngoai he thong; khong phat hanh hay ky so trong ung dung.';


-- 19. project_decision_projects | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_decision_projects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_decision_id` BIGINT UNSIGNED NOT NULL COMMENT 'Van ban quyet dinh',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai thuoc quyet dinh',
  `approved_document_id` BIGINT UNSIGNED NULL COMMENT 'Thuyet minh duoc phe duyet lam can cu',
  `assigned_start_on` DATE NULL COMMENT 'Ngay bat dau theo van ban',
  `assigned_due_on` DATE NULL COMMENT 'Han thuc hien theo van ban',
  `published_at` TIMESTAMP NULL COMMENT 'Thoi diem cong bo thong tin',
  `published_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Can bo cong bo',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_decision_projects_project_decision_id_project_id` (`project_decision_id`, `project_id`),
  CONSTRAINT `fk_project_decision_projects_project_decision_id` FOREIGN KEY (`project_decision_id`) REFERENCES `project_decisions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decision_projects_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decision_projects_approved_document_id` FOREIGN KEY (`approved_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decision_projects_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Lien ket quyet dinh voi mot hoac nhieu de tai; cong bo thong tin theo tung lien ket.';


-- 20. project_contracts | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_contracts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai tuong ung',
  `assignment_link_id` BIGINT UNSIGNED NULL COMMENT 'Lien ket quyet dinh giao nhiem vu',
  `contract_number` VARCHAR(100) NOT NULL COMMENT 'So hop dong',
  `contract_title` VARCHAR(255) NOT NULL COMMENT 'Ten van ban',
  `signed_on` DATE NOT NULL COMMENT 'Ngay ky',
  `research_start_on` DATE NULL COMMENT 'Ngay bat dau nghien cuu',
  `research_due_on` DATE NULL COMMENT 'Han hoan thanh nghien cuu',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `supersedes_contract_id` BIGINT UNSIGNED NULL COMMENT 'Hop dong truoc do neu thay the',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo luu ho so',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem luu',
  `internal_note` TEXT NULL COMMENT 'Ghi chu noi bo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_contracts_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_contracts_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_contracts_assignment_link_id` FOREIGN KEY (`assignment_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_contracts_supersedes_contract_id` FOREIGN KEY (`supersedes_contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_contracts_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Van ban hop dong da ky; chi luu metadata va tep private, khong quan ly tai chinh.';


-- 21. project_milestones | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_milestones` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai',
  `baseline_document_id` BIGINT UNSIGNED NOT NULL COMMENT 'Thuyet minh lam can cu lap ke hoach',
  `sequence_number` INT UNSIGNED NOT NULL COMMENT 'Thu tu cong viec',
  `title` VARCHAR(255) NOT NULL COMMENT 'Ten moc',
  `description` TEXT NOT NULL COMMENT 'Noi dung cong viec',
  `expected_output` TEXT NULL COMMENT 'Ket qua hoac san pham du kien',
  `planned_start_on` DATE NOT NULL COMMENT 'Ngay du kien bat dau',
  `planned_due_on` DATE NOT NULL COMMENT 'Ngay du kien hoan thanh',
  `created_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi lap moc',
  `supersedes_milestone_id` BIGINT UNSIGNED NULL COMMENT 'Moc truoc bi dieu chinh',
  `superseded_at` TIMESTAMP NULL COMMENT 'Thoi diem bi thay the',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_milestones_supersedes_milestone_id` (`supersedes_milestone_id`),
  CONSTRAINT `fk_project_milestones_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestones_baseline_document_id` FOREIGN KEY (`baseline_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestones_created_by_user_id` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestones_supersedes_milestone_id` FOREIGN KEY (`supersedes_milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Moc cong viec theo thuyet minh xac dinh, giu lich su khi dieu chinh.';


-- 22. project_milestone_updates | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_milestone_updates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_milestone_id` BIGINT UNSIGNED NOT NULL COMMENT 'Moc cong viec',
  `reported_status` VARCHAR(30) NOT NULL COMMENT 'not_started, in_progress, completed do sinh vien bao cao',
  `achieved_results` TEXT NOT NULL COMMENT 'Ket qua da thuc hien',
  `difficulties` TEXT NULL COMMENT 'Kho khan hoac ly do chua hoan thanh',
  `next_actions` TEXT NULL COMMENT 'Cong viec tiep theo',
  `original_name` VARCHAR(255) NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NULL COMMENT 'Dung luong tep tinh theo byte',
  `updated_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi cap nhat',
  `reported_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem bao cao',
  `reviewed_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Giang vien kiem tra',
  `reviewed_at` TIMESTAMP NULL COMMENT 'Thoi diem kiem tra',
  `review_outcome` VARCHAR(30) NULL COMMENT 'Xac nhan hoac yeu cau dieu chinh',
  `supervisor_feedback` TEXT NULL COMMENT 'Nhan xet chuyen mon',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_milestone_updates_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_milestone_updates_project_milestone_id` FOREIGN KEY (`project_milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestone_updates_updated_by_user_id` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestone_updates_reviewed_by_user_id` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Cac lan cap nhat moc cong viec va mot lan xac nhan chuyen mon cho tung ban cap nhat.';


-- 23. progress_report_periods | DE XUAT - CHUA MIGRATE
CREATE TABLE `progress_report_periods` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai can bao cao',
  `period_number` INT UNSIGNED NOT NULL COMMENT 'So ky bao cao',
  `period_name` VARCHAR(255) NOT NULL COMMENT 'Ten ky bao cao',
  `period_start_on` DATE NOT NULL COMMENT 'Ngay bat dau khoang bao cao',
  `period_end_on` DATE NOT NULL COMMENT 'Ngay ket thuc khoang bao cao',
  `due_at` DATETIME NOT NULL COMMENT 'Han nop bao cao',
  `instructions` TEXT NULL COMMENT 'Huong dan noi dung',
  `created_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo thiet lap',
  `published_at` TIMESTAMP NULL COMMENT 'Thoi diem mo ky',
  `cancelled_at` TIMESTAMP NULL COMMENT 'Thoi diem huy ky',
  `cancellation_reason` TEXT NULL COMMENT 'Ly do huy',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_progress_report_periods_project_id_period_number` (`project_id`, `period_number`),
  CONSTRAINT `fk_progress_report_periods_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_progress_report_periods_created_by_user_id` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ky bao cao tien do rieng cho tung de tai, do can bo thiet lap.';


-- 24. project_progress_reports | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_progress_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `progress_report_period_id` BIGINT UNSIGNED NOT NULL COMMENT 'Ky bao cao',
  `attempt_number` INT UNSIGNED NOT NULL COMMENT 'Lan nop trong ky',
  `summary` TEXT NOT NULL COMMENT 'Tom tat cong viec',
  `uncompleted_explanation` TEXT NULL COMMENT 'Giai trinh noi dung chua hoan thanh',
  `proposals` TEXT NULL COMMENT 'Kien nghi hoac de xuat',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `submitted_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sinh vien chu nhiem',
  `submitted_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem nop',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_progress_reports_progress_report_period_i_46bd1b0e` (`progress_report_period_id`, `attempt_number`),
  UNIQUE KEY `uq_project_progress_reports_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_progress_reports_progress_report_period_id` FOREIGN KEY (`progress_report_period_id`) REFERENCES `progress_report_periods` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_reports_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Bao cao dinh ky BM14 theo tung lan nop; khong ghi de lich su.';


-- 25. project_progress_report_items | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_progress_report_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `progress_report_id` BIGINT UNSIGNED NOT NULL COMMENT 'Bao cao chua noi dung',
  `project_milestone_id` BIGINT UNSIGNED NOT NULL COMMENT 'Moc duoc bao cao',
  `milestone_update_id` BIGINT UNSIGNED NULL COMMENT 'Lan cap nhat lam can cu',
  `planned_work_snapshot` TEXT NOT NULL COMMENT 'Noi dung theo ke hoach tai thoi diem nop',
  `execution_status` VARCHAR(30) NOT NULL COMMENT 'Tinh trang tai thoi diem nop',
  `achieved_output` TEXT NULL COMMENT 'Ket qua dat duoc',
  `note` TEXT NULL COMMENT 'Ghi chu hoac giai trinh',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_progress_report_items_progress_report_id__272ff580` (`progress_report_id`, `project_milestone_id`),
  CONSTRAINT `fk_project_progress_report_items_progress_report_id` FOREIGN KEY (`progress_report_id`) REFERENCES `project_progress_reports` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_report_items_project_milestone_id` FOREIGN KEY (`project_milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_report_items_milestone_update_id` FOREIGN KEY (`milestone_update_id`) REFERENCES `project_milestone_updates` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Snapshot chi tiet tung moc tai thoi diem bao cao BM14; lich su khong thay doi khi cap nhat moc.';


-- 26. project_progress_reviews | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_progress_reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `progress_report_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban bao cao',
  `reviewer_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi xem xet',
  `reviewer_role` VARCHAR(30) NOT NULL COMMENT 'Vai tro tai thoi diem xem xet',
  `outcome` VARCHAR(30) NOT NULL COMMENT 'Ket luan theo tham quyen tuong ung',
  `feedback` TEXT NULL COMMENT 'Phan hoi cho sinh vien',
  `internal_note` TEXT NULL COMMENT 'Ghi chu noi bo',
  `reviewed_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem xem xet',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_project_progress_reviews_progress_report_id` FOREIGN KEY (`progress_report_id`) REFERENCES `project_progress_reports` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_reviews_reviewer_user_id` FOREIGN KEY (`reviewer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Nhan xet phien ban bao cao; phan biet chuyen mon giang vien va tiep nhan can bo.';


-- 27. project_extension_requests | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_extension_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai xin gia han',
  `request_number` INT UNSIGNED NOT NULL COMMENT 'So thu tu don',
  `contract_id` BIGINT UNSIGNED NULL COMMENT 'Hop dong lam can cu',
  `previous_due_on` DATE NOT NULL COMMENT 'Han truoc khi yeu cau',
  `requested_due_on` DATE NOT NULL COMMENT 'Han moi de nghi',
  `completed_work` TEXT NOT NULL COMMENT 'Noi dung da thuc hien',
  `remaining_work` TEXT NOT NULL COMMENT 'Noi dung can them thoi gian',
  `reason` TEXT NOT NULL COMMENT 'Ly do xin gia han',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `submitted_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sinh vien chu nhiem',
  `submitted_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem nop',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_extension_requests_project_id_request_number` (`project_id`, `request_number`),
  UNIQUE KEY `uq_project_extension_requests_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_extension_requests_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_requests_contract_id` FOREIGN KEY (`contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_requests_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Don de nghi gia han theo mau; so thu tu don khong phai so lan duoc gia han.';


-- 28. project_extension_decisions | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_extension_decisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_extension_request_id` BIGINT UNSIGNED NOT NULL COMMENT 'Don duoc xu ly',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua',
  `outcome` VARCHAR(20) NOT NULL COMMENT 'approved hoac rejected',
  `approved_due_on` DATE NULL COMMENT 'Han duoc chap thuan',
  `decided_on` DATE NOT NULL COMMENT 'Ngay co ket qua',
  `source_reference` VARCHAR(255) NOT NULL COMMENT 'So van ban hoac can cu',
  `original_name` VARCHAR(255) NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NULL COMMENT 'Dung luong tep tinh theo byte',
  `student_feedback` TEXT NULL COMMENT 'Noi dung thong bao',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo ghi nhan',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  `published_at` TIMESTAMP NULL COMMENT 'Thoi diem cong bo',
  `published_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Can bo cong bo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_extension_decisions_project_extension_req_0ef4679d` (`project_extension_request_id`, `version_number`),
  UNIQUE KEY `uq_project_extension_decisions_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_extension_decisions_project_extension_request_id` FOREIGN KEY (`project_extension_request_id`) REFERENCES `project_extension_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_decisions_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_decisions_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ghi nhan ket qua xu ly gia han co can cu tu cap co tham quyen.';


-- 29. project_acceptance_requests | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_acceptance_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai can nghiem thu',
  `attempt_number` INT UNSIGNED NOT NULL COMMENT 'Lan nop ho so',
  `contract_id` BIGINT UNSIGNED NULL COMMENT 'Hop dong lam can cu',
  `completion_summary` TEXT NOT NULL COMMENT 'Tom tat cac noi dung hoan thanh',
  `products_summary` TEXT NOT NULL COMMENT 'Tom tat san pham giao nop',
  `submitted_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sinh vien nop ho so',
  `submitted_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem nop',
  `inspection_outcome` VARCHAR(30) NULL COMMENT 'Ket luan kiem tra ho so',
  `inspection_feedback` TEXT NULL COMMENT 'Yeu cau bo sung neu co',
  `inspected_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Can bo kiem tra',
  `inspected_at` TIMESTAMP NULL COMMENT 'Thoi diem kiem tra',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_requests_project_id_attempt_number` (`project_id`, `attempt_number`),
  CONSTRAINT `fk_project_acceptance_requests_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_contract_id` FOREIGN KEY (`contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_inspected_by_user_id` FOREIGN KEY (`inspected_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ho so de nghi nghiem thu; moi lan nop chua mot tap tai lieu xac dinh.';


-- 30. project_acceptance_documents | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_acceptance_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_acceptance_request_id` BIGINT UNSIGNED NOT NULL COMMENT 'Ho so nghiem thu',
  `document_type` VARCHAR(40) NOT NULL COMMENT 'acceptance_request, final_report, research_product, other_evidence',
  `title` VARCHAR(255) NOT NULL COMMENT 'Ten tai lieu hoac san pham',
  `description` TEXT NULL COMMENT 'Mo ta noi dung',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi tai len',
  `uploaded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_documents_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_acceptance_documents_project_acceptance_request_id` FOREIGN KEY (`project_acceptance_request_id`) REFERENCES `project_acceptance_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_documents_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tap tai lieu BM16, BM17, san pham nghien cuu va minh chung cua tung lan nop.';


-- 31. project_acceptance_schedule_events | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_acceptance_schedule_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_acceptance_request_id` BIGINT UNSIGNED NOT NULL COMMENT 'Ho so du dieu kien',
  `council_decision_link_id` BIGINT UNSIGNED NULL COMMENT 'Lien ket quyet dinh thanh lap hoi dong',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban lich',
  `event_type` VARCHAR(30) NOT NULL COMMENT 'scheduled, rescheduled, cancelled',
  `scheduled_at` DATETIME NULL COMMENT 'Ngay gio nghiem thu',
  `location` VARCHAR(255) NULL COMMENT 'Dia diem nghiem thu',
  `reason` TEXT NULL COMMENT 'Ly do dieu chinh',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo ghi nhan',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_schedule_events_project_accept_9cb2fd81` (`project_acceptance_request_id`, `version_number`),
  CONSTRAINT `fk_project_acceptance_schedule_events_project_accept_90c3dd43` FOREIGN KEY (`project_acceptance_request_id`) REFERENCES `project_acceptance_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_schedule_events_council_decision_link_id` FOREIGN KEY (`council_decision_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_schedule_events_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Lich nghiem thu theo phien ban, doc lap voi lich tham dinh.';


-- 32. project_acceptance_results | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_acceptance_results` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_acceptance_request_id` BIGINT UNSIGNED NOT NULL COMMENT 'Ho so duoc danh gia',
  `acceptance_schedule_event_id` BIGINT UNSIGNED NOT NULL COMMENT 'Su kien lich lam can cu',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua',
  `evaluated_on` DATE NOT NULL COMMENT 'Ngay nghiem thu',
  `result` VARCHAR(20) NOT NULL COMMENT 'passed hoac failed',
  `classification` VARCHAR(30) NULL COMMENT 'Muc xep loai theo can cu hoi dong',
  `average_score` DECIMAL(5,2) NULL COMMENT 'Diem trung binh hoi dong xac lap',
  `vote_count` INT UNSIGNED NULL COMMENT 'So phieu trong bien ban',
  `conclusion` TEXT NOT NULL COMMENT 'Ket luan nghiem thu',
  `feedback` TEXT NULL COMMENT 'Nhan xet hoac kien nghi',
  `source_reference` VARCHAR(255) NULL COMMENT 'So bien ban hoac can cu',
  `correction_reason` TEXT NULL COMMENT 'Ly do hieu chinh',
  `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo ghi nhan',
  `recorded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_results_project_acceptance_req_f194be3e` (`project_acceptance_request_id`, `version_number`),
  CONSTRAINT `fk_project_acceptance_results_project_acceptance_request_id` FOREIGN KEY (`project_acceptance_request_id`) REFERENCES `project_acceptance_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_results_acceptance_schedule_event_id` FOREIGN KEY (`acceptance_schedule_event_id`) REFERENCES `project_acceptance_schedule_events` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_results_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ket qua nghiem thu do hoi dong xac lap; phien ban, khong tu cham diem.';


-- 33. project_acceptance_result_attachments | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_acceptance_result_attachments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_acceptance_result_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua nghiem thu',
  `type` VARCHAR(30) NOT NULL COMMENT 'bm18, bm19, bm20, other',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo tai len',
  `upload_batch_id` VARCHAR(36) NOT NULL COMMENT 'Ma luot tai',
  `status` VARCHAR(24) NOT NULL COMMENT 'pending_upload, active, pending_deletion',
  `deletion_requested_at` TIMESTAMP NULL COMMENT 'Thoi diem yeu cau xoa',
  `uploaded_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem ghi nhan tep',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_result_attachments_stored_path` (`stored_path`),
  CONSTRAINT `fk_project_acceptance_result_attachments_project_acc_e904c2f3` FOREIGN KEY (`project_acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_result_attachments_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Chung cu BM18, BM19, BM20 hoac khac; tep private, bao toan sau cong bo.';


-- 34. project_acceptance_result_publications | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_acceptance_result_publications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_acceptance_result_id` BIGINT UNSIGNED NOT NULL COMMENT 'Phien ban ket qua',
  `published_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo cong bo',
  `published_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem cong bo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_result_publications_project_ac_cec09997` (`project_acceptance_result_id`),
  CONSTRAINT `fk_project_acceptance_result_publications_project_ac_1b646eef` FOREIGN KEY (`project_acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_result_publications_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Cong bo ket qua nghiem thu theo dung phien ban.';


-- 35. project_lifecycle_events | DE XUAT - CHUA MIGRATE
CREATE TABLE `project_lifecycle_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `project_id` BIGINT UNSIGNED NOT NULL COMMENT 'De tai',
  `event_type` VARCHAR(40) NOT NULL COMMENT 'Loai su kien vong doi',
  `from_stage` VARCHAR(40) NULL COMMENT 'Giai doan truoc',
  `to_stage` VARCHAR(40) NOT NULL COMMENT 'Giai doan sau',
  `review_result_id` BIGINT UNSIGNED NULL COMMENT 'Ket qua xet duyet lam can cu',
  `inspection_id` BIGINT UNSIGNED NULL COMMENT 'Ket luan kiem tra hoan thien',
  `assignment_link_id` BIGINT UNSIGNED NULL COMMENT 'Quyet dinh giao nhiem vu lien quan',
  `extension_decision_id` BIGINT UNSIGNED NULL COMMENT 'Ket qua gia han lien quan',
  `acceptance_result_id` BIGINT UNSIGNED NULL COMMENT 'Ket qua nghiem thu lien quan',
  `changed_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Nguoi thuc hien',
  `reason` TEXT NULL COMMENT 'Ly do hoac can cu chuyen giai doan',
  `occurred_at` TIMESTAMP NOT NULL COMMENT 'Thoi diem su kien',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_project_lifecycle_events_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_review_result_id` FOREIGN KEY (`review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_inspection_id` FOREIGN KEY (`inspection_id`) REFERENCES `project_post_review_inspections` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_assignment_link_id` FOREIGN KEY (`assignment_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_extension_decision_id` FOREIGN KEY (`extension_decision_id`) REFERENCES `project_extension_decisions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_acceptance_result_id` FOREIGN KEY (`acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_changed_by_user_id` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Lich su chuyen giai doan vong doi va can cu; chi ghi them. Dat sau cac bang can cu de tranh FK toi bang chua tao.';


-- 36. reference_templates | DE XUAT - CHUA MIGRATE
CREATE TABLE `reference_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ma dinh danh ban ghi',
  `template_code` VARCHAR(50) NOT NULL COMMENT 'Ma bieu mau',
  `template_name` VARCHAR(255) NOT NULL COMMENT 'Ten bieu mau',
  `category` VARCHAR(40) NOT NULL COMMENT 'Nhom nghiep vu',
  `description` TEXT NULL COMMENT 'Huong dan su dung',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Phien ban mau',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Ten tep goc',
  `stored_path` VARCHAR(255) NOT NULL COMMENT 'Duong dan tep rieng tu do server tao',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'Kieu MIME cua tep',
  `size_bytes` BIGINT UNSIGNED NOT NULL COMMENT 'Dung luong tep tinh theo byte',
  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Can bo tai len',
  `published_at` TIMESTAMP NULL COMMENT 'Thoi diem cong bo',
  `retired_at` TIMESTAMP NULL COMMENT 'Thoi diem ngung su dung',
  `created_at` TIMESTAMP NULL COMMENT 'Thoi diem tao ban ghi',
  `updated_at` TIMESTAMP NULL COMMENT 'Thoi diem cap nhat ban ghi',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reference_templates_template_code_version_number` (`template_code`, `version_number`),
  UNIQUE KEY `uq_reference_templates_stored_path` (`stored_path`),
  CONSTRAINT `fk_reference_templates_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Bieu mau trong da duoc phep pho bien; danh muc va phien ban tham khao.';

-- ===== CHI MUC THUONG (NON-UNIQUE INDEXES) =====
CREATE INDEX `ix_users_role` ON `users` (`role`);
CREATE INDEX `ix_users_approved_by_user_id` ON `users` (`approved_by_user_id`);
CREATE INDEX `ix_projects_principal_student_id_lifecycle_stage` ON `projects` (`principal_student_id`, `lifecycle_stage`);
CREATE INDEX `ix_projects_supervisor_lecturer_id_lifecycle_stage` ON `projects` (`supervisor_lecturer_id`, `lifecycle_stage`);
CREATE INDEX `ix_projects_status_submitted_at` ON `projects` (`status`, `submitted_at`);
CREATE INDEX `ix_projects_official_code` ON `projects` (`official_code`);
CREATE INDEX `ix_projects_current_due_on` ON `projects` (`current_due_on`);
CREATE INDEX `ix_project_members_user_id` ON `project_members` (`user_id`);
CREATE INDEX `ix_project_documents_uploaded_by_user_id` ON `project_documents` (`uploaded_by_user_id`);
CREATE INDEX `ix_project_revision_requests_project_id_requested_at` ON `project_revision_requests` (`project_id`, `requested_at`);
CREATE INDEX `ix_project_revision_requests_requested_by_user_id` ON `project_revision_requests` (`requested_by_user_id`);
CREATE INDEX `ix_project_revision_requests_resolved_document_id` ON `project_revision_requests` (`resolved_document_id`);
CREATE INDEX `ix_project_status_histories_project_id_created_at` ON `project_status_histories` (`project_id`, `created_at`);
CREATE INDEX `ix_project_status_histories_changed_by_user_id` ON `project_status_histories` (`changed_by_user_id`);
CREATE INDEX `ix_project_review_schedule_events_scheduled_at` ON `project_review_schedule_events` (`scheduled_at`);
CREATE INDEX `ix_project_review_schedule_events_recorded_by_user_id` ON `project_review_schedule_events` (`recorded_by_user_id`);
CREATE INDEX `ix_project_review_results_result_reviewed_on` ON `project_review_results` (`result`, `reviewed_on`);
CREATE INDEX `ix_project_review_results_project_document_id` ON `project_review_results` (`project_document_id`);
CREATE INDEX `ix_project_review_results_recorded_by_user_id` ON `project_review_results` (`recorded_by_user_id`);
CREATE INDEX `ix_project_review_result_publications_published_at` ON `project_review_result_publications` (`published_at`);
CREATE INDEX `ix_project_review_result_publications_published_by_user_id` ON `project_review_result_publications` (`published_by_user_id`);
CREATE INDEX `ix_project_review_result_attachments_project_review__3c4644fc` ON `project_review_result_attachments` (`project_review_result_id`, `type`);
CREATE INDEX `ix_project_review_result_attachments_upload_batch_id_id` ON `project_review_result_attachments` (`upload_batch_id`, `id`);
CREATE INDEX `ix_project_review_result_attachments_status_id` ON `project_review_result_attachments` (`status`, `id`);
CREATE INDEX `ix_project_review_result_attachments_deletion_requested_at_id` ON `project_review_result_attachments` (`deletion_requested_at`, `id`);
CREATE INDEX `ix_project_review_result_attachments_uploaded_by_user_id` ON `project_review_result_attachments` (`uploaded_by_user_id`);
CREATE INDEX `ix_project_review_minutes_meeting_on` ON `project_review_minutes` (`meeting_on`);
CREATE INDEX `ix_project_review_minutes_reference_code` ON `project_review_minutes` (`reference_code`);
CREATE INDEX `ix_project_review_minutes_recorded_by_user_id` ON `project_review_minutes` (`recorded_by_user_id`);
CREATE INDEX `ix_project_review_minute_results_project_review_result_id` ON `project_review_minute_results` (`project_review_result_id`);
CREATE INDEX `ix_project_post_review_requests_project_id_published_at` ON `project_post_review_requests` (`project_id`, `published_at`);
CREATE INDEX `ix_project_post_review_requests_due_at` ON `project_post_review_requests` (`due_at`);
CREATE INDEX `ix_project_post_review_requests_basis_review_result_id` ON `project_post_review_requests` (`basis_review_result_id`);
CREATE INDEX `ix_project_post_review_requests_baseline_document_id` ON `project_post_review_requests` (`baseline_document_id`);
CREATE INDEX `ix_project_post_review_requests_project_review_minute_id` ON `project_post_review_requests` (`project_review_minute_id`);
CREATE INDEX `ix_project_post_review_requests_requested_by_user_id` ON `project_post_review_requests` (`requested_by_user_id`);
CREATE INDEX `ix_project_post_review_requests_published_by_user_id` ON `project_post_review_requests` (`published_by_user_id`);
CREATE INDEX `ix_project_post_review_requests_superseded_by_user_id` ON `project_post_review_requests` (`superseded_by_user_id`);
CREATE INDEX `ix_project_post_review_submissions_submitted_by_user_id` ON `project_post_review_submissions` (`submitted_by_user_id`);
CREATE INDEX `ix_project_post_review_inspections_inspected_by_user_id` ON `project_post_review_inspections` (`inspected_by_user_id`);
CREATE INDEX `ix_notifications_notifiable_type_notifiable_id` ON `notifications` (`notifiable_type`, `notifiable_id`);
CREATE INDEX `ix_notifications_notifiable_id_read_at` ON `notifications` (`notifiable_id`, `read_at`);
CREATE INDEX `ix_project_decisions_decision_number` ON `project_decisions` (`decision_number`);
CREATE INDEX `ix_project_decisions_decision_type_issued_on` ON `project_decisions` (`decision_type`, `issued_on`);
CREATE INDEX `ix_project_decisions_recorded_by_user_id` ON `project_decisions` (`recorded_by_user_id`);
CREATE INDEX `ix_project_decisions_supersedes_decision_id` ON `project_decisions` (`supersedes_decision_id`);
CREATE INDEX `ix_project_decision_projects_project_id_published_at` ON `project_decision_projects` (`project_id`, `published_at`);
CREATE INDEX `ix_project_decision_projects_approved_document_id` ON `project_decision_projects` (`approved_document_id`);
CREATE INDEX `ix_project_decision_projects_published_by_user_id` ON `project_decision_projects` (`published_by_user_id`);
CREATE INDEX `ix_project_contracts_project_id_signed_on` ON `project_contracts` (`project_id`, `signed_on`);
CREATE INDEX `ix_project_contracts_contract_number` ON `project_contracts` (`contract_number`);
CREATE INDEX `ix_project_contracts_assignment_link_id` ON `project_contracts` (`assignment_link_id`);
CREATE INDEX `ix_project_contracts_supersedes_contract_id` ON `project_contracts` (`supersedes_contract_id`);
CREATE INDEX `ix_project_contracts_recorded_by_user_id` ON `project_contracts` (`recorded_by_user_id`);
CREATE INDEX `ix_project_milestones_project_id_sequence_number` ON `project_milestones` (`project_id`, `sequence_number`);
CREATE INDEX `ix_project_milestones_project_id_planned_due_on` ON `project_milestones` (`project_id`, `planned_due_on`);
CREATE INDEX `ix_project_milestones_baseline_document_id` ON `project_milestones` (`baseline_document_id`);
CREATE INDEX `ix_project_milestones_created_by_user_id` ON `project_milestones` (`created_by_user_id`);
CREATE INDEX `ix_project_milestone_updates_project_milestone_id_reported_at` ON `project_milestone_updates` (`project_milestone_id`, `reported_at`);
CREATE INDEX `ix_project_milestone_updates_updated_by_user_id` ON `project_milestone_updates` (`updated_by_user_id`);
CREATE INDEX `ix_project_milestone_updates_reviewed_by_user_id` ON `project_milestone_updates` (`reviewed_by_user_id`);
CREATE INDEX `ix_progress_report_periods_due_at_published_at` ON `progress_report_periods` (`due_at`, `published_at`);
CREATE INDEX `ix_progress_report_periods_created_by_user_id` ON `progress_report_periods` (`created_by_user_id`);
CREATE INDEX `ix_project_progress_reports_submitted_at` ON `project_progress_reports` (`submitted_at`);
CREATE INDEX `ix_project_progress_reports_submitted_by_user_id` ON `project_progress_reports` (`submitted_by_user_id`);
CREATE INDEX `ix_project_progress_report_items_project_milestone_id` ON `project_progress_report_items` (`project_milestone_id`);
CREATE INDEX `ix_project_progress_report_items_milestone_update_id` ON `project_progress_report_items` (`milestone_update_id`);
CREATE INDEX `ix_project_progress_reviews_progress_report_id_revie_e0648f88` ON `project_progress_reviews` (`progress_report_id`, `reviewer_role`, `reviewed_at`);
CREATE INDEX `ix_project_progress_reviews_reviewer_user_id` ON `project_progress_reviews` (`reviewer_user_id`);
CREATE INDEX `ix_project_extension_requests_submitted_at` ON `project_extension_requests` (`submitted_at`);
CREATE INDEX `ix_project_extension_requests_contract_id` ON `project_extension_requests` (`contract_id`);
CREATE INDEX `ix_project_extension_requests_submitted_by_user_id` ON `project_extension_requests` (`submitted_by_user_id`);
CREATE INDEX `ix_project_extension_decisions_published_at` ON `project_extension_decisions` (`published_at`);
CREATE INDEX `ix_project_extension_decisions_recorded_by_user_id` ON `project_extension_decisions` (`recorded_by_user_id`);
CREATE INDEX `ix_project_extension_decisions_published_by_user_id` ON `project_extension_decisions` (`published_by_user_id`);
CREATE INDEX `ix_project_acceptance_requests_inspection_outcome_submitted_at` ON `project_acceptance_requests` (`inspection_outcome`, `submitted_at`);
CREATE INDEX `ix_project_acceptance_requests_contract_id` ON `project_acceptance_requests` (`contract_id`);
CREATE INDEX `ix_project_acceptance_requests_submitted_by_user_id` ON `project_acceptance_requests` (`submitted_by_user_id`);
CREATE INDEX `ix_project_acceptance_requests_inspected_by_user_id` ON `project_acceptance_requests` (`inspected_by_user_id`);
CREATE INDEX `ix_project_acceptance_documents_project_acceptance_r_663081d0` ON `project_acceptance_documents` (`project_acceptance_request_id`, `document_type`);
CREATE INDEX `ix_project_acceptance_documents_uploaded_by_user_id` ON `project_acceptance_documents` (`uploaded_by_user_id`);
CREATE INDEX `ix_project_acceptance_schedule_events_scheduled_at` ON `project_acceptance_schedule_events` (`scheduled_at`);
CREATE INDEX `ix_project_acceptance_schedule_events_council_decision_link_id` ON `project_acceptance_schedule_events` (`council_decision_link_id`);
CREATE INDEX `ix_project_acceptance_schedule_events_recorded_by_user_id` ON `project_acceptance_schedule_events` (`recorded_by_user_id`);
CREATE INDEX `ix_project_acceptance_results_result_evaluated_on` ON `project_acceptance_results` (`result`, `evaluated_on`);
CREATE INDEX `ix_project_acceptance_results_acceptance_schedule_event_id` ON `project_acceptance_results` (`acceptance_schedule_event_id`);
CREATE INDEX `ix_project_acceptance_results_recorded_by_user_id` ON `project_acceptance_results` (`recorded_by_user_id`);
CREATE INDEX `ix_project_acceptance_result_attachments_project_acc_900a0396` ON `project_acceptance_result_attachments` (`project_acceptance_result_id`, `type`);
CREATE INDEX `ix_project_acceptance_result_attachments_upload_batch_id_id` ON `project_acceptance_result_attachments` (`upload_batch_id`, `id`);
CREATE INDEX `ix_project_acceptance_result_attachments_status_id` ON `project_acceptance_result_attachments` (`status`, `id`);
CREATE INDEX `ix_project_acceptance_result_attachments_deletion_re_390b9bb9` ON `project_acceptance_result_attachments` (`deletion_requested_at`, `id`);
CREATE INDEX `ix_project_acceptance_result_attachments_uploaded_by_user_id` ON `project_acceptance_result_attachments` (`uploaded_by_user_id`);
CREATE INDEX `ix_project_acceptance_result_publications_published_at` ON `project_acceptance_result_publications` (`published_at`);
CREATE INDEX `ix_project_acceptance_result_publications_published_by_user_id` ON `project_acceptance_result_publications` (`published_by_user_id`);
CREATE INDEX `ix_project_lifecycle_events_project_id_occurred_at` ON `project_lifecycle_events` (`project_id`, `occurred_at`);
CREATE INDEX `ix_project_lifecycle_events_project_id_to_stage` ON `project_lifecycle_events` (`project_id`, `to_stage`);
CREATE INDEX `ix_project_lifecycle_events_review_result_id` ON `project_lifecycle_events` (`review_result_id`);
CREATE INDEX `ix_project_lifecycle_events_inspection_id` ON `project_lifecycle_events` (`inspection_id`);
CREATE INDEX `ix_project_lifecycle_events_assignment_link_id` ON `project_lifecycle_events` (`assignment_link_id`);
CREATE INDEX `ix_project_lifecycle_events_extension_decision_id` ON `project_lifecycle_events` (`extension_decision_id`);
CREATE INDEX `ix_project_lifecycle_events_acceptance_result_id` ON `project_lifecycle_events` (`acceptance_result_id`);
CREATE INDEX `ix_project_lifecycle_events_changed_by_user_id` ON `project_lifecycle_events` (`changed_by_user_id`);
CREATE INDEX `ix_reference_templates_category_published_at` ON `reference_templates` (`category`, `published_at`);
CREATE INDEX `ix_reference_templates_uploaded_by_user_id` ON `reference_templates` (`uploaded_by_user_id`);
