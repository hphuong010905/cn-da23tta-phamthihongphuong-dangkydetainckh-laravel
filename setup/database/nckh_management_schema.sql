-- NCKH MySQL 8.0.30 schema, 2026-12-28. Baseline: 51 Laravel migrations.
-- Structure only. Import into a new, empty database.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_recipient_created_index` (`notifiable_type`,`notifiable_id`,`created_at`),
  KEY `notifications_recipient_read_index` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `progress_report_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `period_number` int unsigned NOT NULL,
  `period_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period_start_on` date NOT NULL,
  `period_end_on` date NOT NULL,
  `due_at` datetime NOT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `cancelled_by_user_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_progress_report_periods_project_id_period_number` (`project_id`,`period_number`),
  KEY `ix_progress_report_periods_due_at_published_at` (`due_at`,`published_at`),
  KEY `ix_progress_report_periods_created_by_user_id` (`created_by_user_id`),
  KEY `prp_publisher_fk` (`published_by_user_id`),
  KEY `prp_canceller_fk` (`cancelled_by_user_id`),
  CONSTRAINT `fk_progress_report_periods_created_by_user_id` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_progress_report_periods_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `prp_canceller_fk` FOREIGN KEY (`cancelled_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `prp_publisher_fk` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_acceptance_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_acceptance_request_id` bigint unsigned NOT NULL,
  `document_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL,
  `uploaded_at` timestamp NOT NULL,
  `finalization_submission_event_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_documents_stored_path` (`stored_path`),
  KEY `ix_project_acceptance_documents_project_acceptance_r_663081d0` (`project_acceptance_request_id`,`document_type`),
  KEY `ix_project_acceptance_documents_uploaded_by_user_id` (`uploaded_by_user_id`),
  KEY `acceptance_finalization_fk` (`finalization_submission_event_id`),
  CONSTRAINT `acceptance_finalization_fk` FOREIGN KEY (`finalization_submission_event_id`) REFERENCES `project_lifecycle_events` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_documents_project_acceptance_request_id` FOREIGN KEY (`project_acceptance_request_id`) REFERENCES `project_acceptance_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_documents_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_acceptance_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `attempt_number` int unsigned NOT NULL,
  `contract_id` bigint unsigned DEFAULT NULL,
  `completion_summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `products_summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `submitted_by_user_id` bigint unsigned NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `inspection_outcome` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inspection_feedback` text COLLATE utf8mb4_unicode_ci,
  `inspected_by_user_id` bigint unsigned DEFAULT NULL,
  `inspected_at` timestamp NULL DEFAULT NULL,
  `supervisor_reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `supervisor_reviewed_at` timestamp NULL DEFAULT NULL,
  `supervisor_review_outcome` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supervisor_feedback` text COLLATE utf8mb4_unicode_ci,
  `previous_acceptance_result_id` bigint unsigned DEFAULT NULL,
  `authorization_decision_link_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_requests_project_id_attempt_number` (`project_id`,`attempt_number`),
  KEY `ix_project_acceptance_requests_inspection_outcome_submitted_at` (`inspection_outcome`,`submitted_at`),
  KEY `ix_project_acceptance_requests_contract_id` (`contract_id`),
  KEY `ix_project_acceptance_requests_submitted_by_user_id` (`submitted_by_user_id`),
  KEY `ix_project_acceptance_requests_inspected_by_user_id` (`inspected_by_user_id`),
  KEY `acceptance_supervisor_fk` (`supervisor_reviewed_by_user_id`),
  KEY `acceptance_previous_result_fk` (`previous_acceptance_result_id`),
  KEY `acceptance_authorization_fk` (`authorization_decision_link_id`),
  CONSTRAINT `acceptance_authorization_fk` FOREIGN KEY (`authorization_decision_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `acceptance_previous_result_fk` FOREIGN KEY (`previous_acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `acceptance_supervisor_fk` FOREIGN KEY (`supervisor_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_contract_id` FOREIGN KEY (`contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_inspected_by_user_id` FOREIGN KEY (`inspected_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_requests_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_acceptance_result_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_acceptance_result_id` bigint unsigned NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL,
  `upload_batch_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deletion_requested_at` timestamp NULL DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_result_attachments_stored_path` (`stored_path`),
  KEY `ix_project_acceptance_result_attachments_project_acc_900a0396` (`project_acceptance_result_id`,`type`),
  KEY `ix_project_acceptance_result_attachments_upload_batch_id_id` (`upload_batch_id`,`id`),
  KEY `ix_project_acceptance_result_attachments_status_id` (`status`,`id`),
  KEY `ix_project_acceptance_result_attachments_deletion_re_390b9bb9` (`deletion_requested_at`,`id`),
  KEY `ix_project_acceptance_result_attachments_uploaded_by_user_id` (`uploaded_by_user_id`),
  CONSTRAINT `fk_project_acceptance_result_attachments_project_acc_e904c2f3` FOREIGN KEY (`project_acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_result_attachments_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_acceptance_result_publications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_acceptance_result_id` bigint unsigned NOT NULL,
  `published_by_user_id` bigint unsigned NOT NULL,
  `published_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_result_publications_project_ac_cec09997` (`project_acceptance_result_id`),
  KEY `ix_project_acceptance_result_publications_published_at` (`published_at`),
  KEY `ix_project_acceptance_result_publications_published_by_user_id` (`published_by_user_id`),
  CONSTRAINT `fk_project_acceptance_result_publications_project_ac_1b646eef` FOREIGN KEY (`project_acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_result_publications_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_acceptance_results` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_acceptance_request_id` bigint unsigned NOT NULL,
  `acceptance_schedule_event_id` bigint unsigned NOT NULL,
  `version_number` int unsigned NOT NULL,
  `evaluated_on` date NOT NULL,
  `result` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `classification` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `average_score` decimal(5,2) DEFAULT NULL,
  `vote_count` int unsigned DEFAULT NULL,
  `conclusion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `source_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correction_reason` text COLLATE utf8mb4_unicode_ci,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `finalization_due_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_results_project_acceptance_req_f194be3e` (`project_acceptance_request_id`,`version_number`),
  KEY `ix_project_acceptance_results_result_evaluated_on` (`result`,`evaluated_on`),
  KEY `ix_project_acceptance_results_acceptance_schedule_event_id` (`acceptance_schedule_event_id`),
  KEY `ix_project_acceptance_results_recorded_by_user_id` (`recorded_by_user_id`),
  CONSTRAINT `fk_project_acceptance_results_acceptance_schedule_event_id` FOREIGN KEY (`acceptance_schedule_event_id`) REFERENCES `project_acceptance_schedule_events` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_results_project_acceptance_request_id` FOREIGN KEY (`project_acceptance_request_id`) REFERENCES `project_acceptance_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_results_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_acceptance_schedule_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_acceptance_request_id` bigint unsigned NOT NULL,
  `council_decision_link_id` bigint unsigned DEFAULT NULL,
  `version_number` int unsigned NOT NULL,
  `event_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_acceptance_schedule_events_project_accept_9cb2fd81` (`project_acceptance_request_id`,`version_number`),
  KEY `ix_project_acceptance_schedule_events_scheduled_at` (`scheduled_at`),
  KEY `ix_project_acceptance_schedule_events_council_decision_link_id` (`council_decision_link_id`),
  KEY `ix_project_acceptance_schedule_events_recorded_by_user_id` (`recorded_by_user_id`),
  CONSTRAINT `fk_project_acceptance_schedule_events_council_decision_link_id` FOREIGN KEY (`council_decision_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_schedule_events_project_accept_90c3dd43` FOREIGN KEY (`project_acceptance_request_id`) REFERENCES `project_acceptance_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_acceptance_schedule_events_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_contracts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `assignment_link_id` bigint unsigned DEFAULT NULL,
  `contract_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contract_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `signed_on` date NOT NULL,
  `research_start_on` date DEFAULT NULL,
  `research_due_on` date DEFAULT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `supersedes_contract_id` bigint unsigned DEFAULT NULL,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_contracts_stored_path` (`stored_path`),
  KEY `ix_project_contracts_project_id_signed_on` (`project_id`,`signed_on`),
  KEY `ix_project_contracts_contract_number` (`contract_number`),
  KEY `ix_project_contracts_assignment_link_id` (`assignment_link_id`),
  KEY `ix_project_contracts_supersedes_contract_id` (`supersedes_contract_id`),
  KEY `ix_project_contracts_recorded_by_user_id` (`recorded_by_user_id`),
  KEY `contracts_publication_staff_fk` (`published_by_user_id`),
  CONSTRAINT `contracts_publication_staff_fk` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_project_contracts_assignment_link_id` FOREIGN KEY (`assignment_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_contracts_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_contracts_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_contracts_supersedes_contract_id` FOREIGN KEY (`supersedes_contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_decision_projects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_decision_id` bigint unsigned NOT NULL,
  `project_id` bigint unsigned NOT NULL,
  `approved_document_id` bigint unsigned DEFAULT NULL,
  `assigned_start_on` date DEFAULT NULL,
  `assigned_due_on` date DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_decision_projects_project_decision_id_project_id` (`project_decision_id`,`project_id`),
  KEY `ix_project_decision_projects_project_id_published_at` (`project_id`,`published_at`),
  KEY `ix_project_decision_projects_approved_document_id` (`approved_document_id`),
  KEY `ix_project_decision_projects_published_by_user_id` (`published_by_user_id`),
  CONSTRAINT `fk_project_decision_projects_approved_document_id` FOREIGN KEY (`approved_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decision_projects_project_decision_id` FOREIGN KEY (`project_decision_id`) REFERENCES `project_decisions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decision_projects_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decision_projects_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_decisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `decision_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `decision_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issuing_authority` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_on` date NOT NULL,
  `effective_on` date DEFAULT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `supersedes_decision_id` bigint unsigned DEFAULT NULL,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_decisions_stored_path` (`stored_path`),
  KEY `ix_project_decisions_decision_number` (`decision_number`),
  KEY `ix_project_decisions_decision_type_issued_on` (`decision_type`,`issued_on`),
  KEY `ix_project_decisions_recorded_by_user_id` (`recorded_by_user_id`),
  KEY `ix_project_decisions_supersedes_decision_id` (`supersedes_decision_id`),
  CONSTRAINT `fk_project_decisions_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_decisions_supersedes_decision_id` FOREIGN KEY (`supersedes_decision_id`) REFERENCES `project_decisions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_document_contents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_document_id` bigint unsigned NOT NULL,
  `declared_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `research_field` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `objectives` text COLLATE utf8mb4_unicode_ci,
  `research_methods` text COLLATE utf8mb4_unicode_ci,
  `expected_products` text COLLATE utf8mb4_unicode_ci,
  `entered_by_user_id` bigint unsigned NOT NULL,
  `captured_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pdc_document_unique` (`project_document_id`),
  KEY `pdc_entered_by_fk` (`entered_by_user_id`),
  CONSTRAINT `pdc_document_fk` FOREIGN KEY (`project_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pdc_entered_by_fk` FOREIGN KEY (`entered_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(127) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `version_number` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `product_classifications` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_documents_project_id_version_number_unique` (`project_id`,`version_number`),
  UNIQUE KEY `project_documents_stored_path_unique` (`stored_path`),
  KEY `project_documents_uploaded_by_user_id_foreign` (`uploaded_by_user_id`),
  CONSTRAINT `project_documents_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_documents_uploaded_by_user_id_foreign` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_extension_decisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_extension_request_id` bigint unsigned NOT NULL,
  `version_number` int unsigned NOT NULL,
  `outcome` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `approved_due_on` date DEFAULT NULL,
  `decided_on` date NOT NULL,
  `source_reference` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size_bytes` bigint unsigned DEFAULT NULL,
  `student_feedback` text COLLATE utf8mb4_unicode_ci,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `exception_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_extension_decisions_project_extension_req_0ef4679d` (`project_extension_request_id`,`version_number`),
  UNIQUE KEY `uq_project_extension_decisions_stored_path` (`stored_path`),
  KEY `ix_project_extension_decisions_published_at` (`published_at`),
  KEY `ix_project_extension_decisions_recorded_by_user_id` (`recorded_by_user_id`),
  KEY `ix_project_extension_decisions_published_by_user_id` (`published_by_user_id`),
  CONSTRAINT `fk_project_extension_decisions_project_extension_request_id` FOREIGN KEY (`project_extension_request_id`) REFERENCES `project_extension_requests` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_decisions_published_by_user_id` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_decisions_recorded_by_user_id` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_extension_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `request_number` int unsigned NOT NULL,
  `contract_id` bigint unsigned DEFAULT NULL,
  `previous_due_on` date NOT NULL,
  `requested_due_on` date NOT NULL,
  `completed_work` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `remaining_work` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `submitted_by_user_id` bigint unsigned NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `supervisor_reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `supervisor_reviewed_at` timestamp NULL DEFAULT NULL,
  `supervisor_review_outcome` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supervisor_feedback` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_extension_requests_project_id_request_number` (`project_id`,`request_number`),
  UNIQUE KEY `uq_project_extension_requests_stored_path` (`stored_path`),
  KEY `ix_project_extension_requests_submitted_at` (`submitted_at`),
  KEY `ix_project_extension_requests_contract_id` (`contract_id`),
  KEY `ix_project_extension_requests_submitted_by_user_id` (`submitted_by_user_id`),
  KEY `extension_request_reviewer_fk` (`supervisor_reviewed_by_user_id`),
  CONSTRAINT `extension_request_reviewer_fk` FOREIGN KEY (`supervisor_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_requests_contract_id` FOREIGN KEY (`contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_requests_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_extension_requests_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_lifecycle_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `event_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_stage` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_stage` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_result_id` bigint unsigned DEFAULT NULL,
  `inspection_id` bigint unsigned DEFAULT NULL,
  `assignment_link_id` bigint unsigned DEFAULT NULL,
  `extension_decision_id` bigint unsigned DEFAULT NULL,
  `acceptance_result_id` bigint unsigned DEFAULT NULL,
  `changed_by_user_id` bigint unsigned NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `occurred_at` timestamp NOT NULL,
  `contract_id` bigint unsigned DEFAULT NULL,
  `sequence_number` int unsigned DEFAULT NULL,
  `related_event_id` bigint unsigned DEFAULT NULL,
  `decision_link_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ple_project_type_sequence` (`project_id`,`event_type`,`sequence_number`),
  UNIQUE KEY `uq_ple_related_event` (`related_event_id`),
  KEY `ix_project_lifecycle_events_project_id_occurred_at` (`project_id`,`occurred_at`),
  KEY `ix_project_lifecycle_events_project_id_to_stage` (`project_id`,`to_stage`),
  KEY `ix_project_lifecycle_events_review_result_id` (`review_result_id`),
  KEY `ix_project_lifecycle_events_inspection_id` (`inspection_id`),
  KEY `ix_project_lifecycle_events_assignment_link_id` (`assignment_link_id`),
  KEY `ix_project_lifecycle_events_extension_decision_id` (`extension_decision_id`),
  KEY `ix_project_lifecycle_events_acceptance_result_id` (`acceptance_result_id`),
  KEY `ix_project_lifecycle_events_changed_by_user_id` (`changed_by_user_id`),
  KEY `lifecycle_execution_contract_fk` (`contract_id`),
  KEY `lifecycle_authority_fk` (`decision_link_id`),
  CONSTRAINT `fk_project_lifecycle_events_acceptance_result_id` FOREIGN KEY (`acceptance_result_id`) REFERENCES `project_acceptance_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_assignment_link_id` FOREIGN KEY (`assignment_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_changed_by_user_id` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_extension_decision_id` FOREIGN KEY (`extension_decision_id`) REFERENCES `project_extension_decisions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_inspection_id` FOREIGN KEY (`inspection_id`) REFERENCES `project_post_review_inspections` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_lifecycle_events_review_result_id` FOREIGN KEY (`review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `lifecycle_authority_fk` FOREIGN KEY (`decision_link_id`) REFERENCES `project_decision_projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `lifecycle_execution_contract_fk` FOREIGN KEY (`contract_id`) REFERENCES `project_contracts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ple_related_event_fk` FOREIGN KEY (`related_event_id`) REFERENCES `project_lifecycle_events` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_members_project_id_email_unique` (`project_id`,`email`),
  KEY `project_members_user_id_foreign` (`user_id`),
  CONSTRAINT `project_members_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_milestone_updates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_milestone_id` bigint unsigned NOT NULL,
  `reported_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `achieved_results` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `difficulties` text COLLATE utf8mb4_unicode_ci,
  `next_actions` text COLLATE utf8mb4_unicode_ci,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size_bytes` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned NOT NULL,
  `reported_at` timestamp NOT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_outcome` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supervisor_feedback` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_milestone_updates_stored_path` (`stored_path`),
  KEY `ix_project_milestone_updates_project_milestone_id_reported_at` (`project_milestone_id`,`reported_at`),
  KEY `ix_project_milestone_updates_updated_by_user_id` (`updated_by_user_id`),
  KEY `ix_project_milestone_updates_reviewed_by_user_id` (`reviewed_by_user_id`),
  CONSTRAINT `fk_project_milestone_updates_project_milestone_id` FOREIGN KEY (`project_milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestone_updates_reviewed_by_user_id` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestone_updates_updated_by_user_id` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_milestones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `baseline_document_id` bigint unsigned NOT NULL,
  `sequence_number` int unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `expected_output` text COLLATE utf8mb4_unicode_ci,
  `planned_start_on` date NOT NULL,
  `planned_due_on` date NOT NULL,
  `created_by_user_id` bigint unsigned NOT NULL,
  `supersedes_milestone_id` bigint unsigned DEFAULT NULL,
  `superseded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `plan_submission_event_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pm_plan_sequence` (`plan_submission_event_id`,`sequence_number`),
  UNIQUE KEY `uq_project_milestones_supersedes_milestone_id` (`supersedes_milestone_id`),
  KEY `ix_project_milestones_project_id_sequence_number` (`project_id`,`sequence_number`),
  KEY `ix_project_milestones_project_id_planned_due_on` (`project_id`,`planned_due_on`),
  KEY `ix_project_milestones_baseline_document_id` (`baseline_document_id`),
  KEY `ix_project_milestones_created_by_user_id` (`created_by_user_id`),
  CONSTRAINT `fk_project_milestones_baseline_document_id` FOREIGN KEY (`baseline_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestones_created_by_user_id` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestones_project_id` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_milestones_supersedes_milestone_id` FOREIGN KEY (`supersedes_milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `pm_plan_event_fk` FOREIGN KEY (`plan_submission_event_id`) REFERENCES `project_lifecycle_events` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_post_review_inspections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_post_review_submission_id` bigint unsigned NOT NULL,
  `checked_by_user_id` bigint unsigned NOT NULL,
  `checked_at` timestamp NOT NULL,
  `content_matches_file` tinyint(1) DEFAULT NULL,
  `discrepancy_note` text COLLATE utf8mb4_unicode_ci,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `outcome` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ppri_submission_unique` (`project_post_review_submission_id`),
  KEY `ppri_checked_by_fk` (`checked_by_user_id`),
  KEY `ppri_checked_at_idx` (`checked_at`),
  CONSTRAINT `ppri_checked_by_fk` FOREIGN KEY (`checked_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppri_submission_fk` FOREIGN KEY (`project_post_review_submission_id`) REFERENCES `project_post_review_submissions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_post_review_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `basis_review_result_id` bigint unsigned NOT NULL,
  `baseline_document_id` bigint unsigned NOT NULL,
  `project_review_minute_id` bigint unsigned DEFAULT NULL,
  `round_number` int unsigned NOT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `due_at` timestamp NULL DEFAULT NULL,
  `created_by_user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL,
  `updated_at` timestamp NOT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `revision_number` int unsigned NOT NULL DEFAULT '1',
  `superseded_at` timestamp NULL DEFAULT NULL,
  `superseded_by_user_id` bigint unsigned DEFAULT NULL,
  `supersedes_request_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ppr_project_round_revision_unique` (`project_id`,`round_number`,`revision_number`),
  UNIQUE KEY `ppr_supersedes_unique` (`supersedes_request_id`),
  KEY `ppr_result_fk` (`basis_review_result_id`),
  KEY `ppr_document_fk` (`baseline_document_id`),
  KEY `ppr_minute_fk` (`project_review_minute_id`),
  KEY `ppr_created_by_fk` (`created_by_user_id`),
  KEY `ppr_published_by_fk` (`published_by_user_id`),
  KEY `ppr_project_published_idx` (`project_id`,`published_at`),
  KEY `ppr_due_at_idx` (`due_at`),
  KEY `ppr_superseded_by_fk` (`superseded_by_user_id`),
  CONSTRAINT `ppr_created_by_fk` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_document_fk` FOREIGN KEY (`baseline_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_minute_fk` FOREIGN KEY (`project_review_minute_id`) REFERENCES `project_review_minutes` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_project_fk` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_published_by_fk` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_result_fk` FOREIGN KEY (`basis_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_superseded_by_fk` FOREIGN KEY (`superseded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ppr_supersedes_fk` FOREIGN KEY (`supersedes_request_id`) REFERENCES `project_post_review_requests` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_post_review_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_post_review_request_id` bigint unsigned NOT NULL,
  `project_document_id` bigint unsigned NOT NULL,
  `submitted_by_user_id` bigint unsigned NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `attempt_number` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `pprs_document_unique` (`project_document_id`),
  UNIQUE KEY `pprs_request_attempt_unique` (`project_post_review_request_id`,`attempt_number`),
  KEY `pprs_submitted_by_fk` (`submitted_by_user_id`),
  KEY `pprs_submitted_at_idx` (`submitted_at`),
  CONSTRAINT `pprs_document_fk` FOREIGN KEY (`project_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pprs_request_fk` FOREIGN KEY (`project_post_review_request_id`) REFERENCES `project_post_review_requests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pprs_submitted_by_fk` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_progress_report_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `progress_report_id` bigint unsigned NOT NULL,
  `project_milestone_id` bigint unsigned NOT NULL,
  `milestone_update_id` bigint unsigned DEFAULT NULL,
  `planned_work_snapshot` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `execution_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `achieved_output` text COLLATE utf8mb4_unicode_ci,
  `note` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_progress_report_items_progress_report_id__272ff580` (`progress_report_id`,`project_milestone_id`),
  KEY `ix_project_progress_report_items_project_milestone_id` (`project_milestone_id`),
  KEY `ix_project_progress_report_items_milestone_update_id` (`milestone_update_id`),
  CONSTRAINT `fk_project_progress_report_items_milestone_update_id` FOREIGN KEY (`milestone_update_id`) REFERENCES `project_milestone_updates` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_report_items_progress_report_id` FOREIGN KEY (`progress_report_id`) REFERENCES `project_progress_reports` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_report_items_project_milestone_id` FOREIGN KEY (`project_milestone_id`) REFERENCES `project_milestones` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_progress_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `progress_report_period_id` bigint unsigned NOT NULL,
  `attempt_number` int unsigned NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `uncompleted_explanation` text COLLATE utf8mb4_unicode_ci,
  `proposals` text COLLATE utf8mb4_unicode_ci,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `submitted_by_user_id` bigint unsigned NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `plan_submission_event_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_progress_reports_progress_report_period_i_46bd1b0e` (`progress_report_period_id`,`attempt_number`),
  UNIQUE KEY `uq_project_progress_reports_stored_path` (`stored_path`),
  KEY `ix_project_progress_reports_submitted_at` (`submitted_at`),
  KEY `ix_project_progress_reports_submitted_by_user_id` (`submitted_by_user_id`),
  KEY `ppr_plan_event_fk` (`plan_submission_event_id`),
  CONSTRAINT `fk_project_progress_reports_progress_report_period_id` FOREIGN KEY (`progress_report_period_id`) REFERENCES `progress_report_periods` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_reports_submitted_by_user_id` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ppr_plan_event_fk` FOREIGN KEY (`plan_submission_event_id`) REFERENCES `project_lifecycle_events` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_progress_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `progress_report_id` bigint unsigned NOT NULL,
  `reviewer_user_id` bigint unsigned NOT NULL,
  `reviewer_role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `outcome` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `internal_note` text COLLATE utf8mb4_unicode_ci,
  `reviewed_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ppr_report_role` (`progress_report_id`,`reviewer_role`),
  KEY `ix_project_progress_reviews_progress_report_id_revie_e0648f88` (`progress_report_id`,`reviewer_role`,`reviewed_at`),
  KEY `ix_project_progress_reviews_reviewer_user_id` (`reviewer_user_id`),
  CONSTRAINT `fk_project_progress_reviews_progress_report_id` FOREIGN KEY (`progress_report_id`) REFERENCES `project_progress_reports` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_project_progress_reviews_reviewer_user_id` FOREIGN KEY (`reviewer_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_review_minute_results` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_review_minute_id` bigint unsigned NOT NULL,
  `project_review_result_id` bigint unsigned NOT NULL,
  `linked_by_user_id` bigint unsigned NOT NULL,
  `linked_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prmr_minute_result_unique` (`project_review_minute_id`,`project_review_result_id`),
  KEY `prmr_linked_by_fk` (`linked_by_user_id`),
  KEY `prmr_result_idx` (`project_review_result_id`),
  CONSTRAINT `prmr_linked_by_fk` FOREIGN KEY (`linked_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `prmr_minute_fk` FOREIGN KEY (`project_review_minute_id`) REFERENCES `project_review_minutes` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `prmr_result_fk` FOREIGN KEY (`project_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_review_minutes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_reference` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meeting_on` date DEFAULT NULL,
  `meeting_location` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(127) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prm_stored_path_unique` (`stored_path`),
  KEY `prm_recorded_by_fk` (`recorded_by_user_id`),
  KEY `prm_recorded_at_idx` (`recorded_at`),
  CONSTRAINT `prm_recorded_by_fk` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_review_result_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_review_result_id` bigint unsigned NOT NULL,
  `upload_batch_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL,
  `uploaded_at` timestamp NOT NULL,
  `deletion_requested_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_review_result_attachments_stored_path_unique` (`stored_path`),
  KEY `prra_uploader_fk` (`uploaded_by_user_id`),
  KEY `prra_result_type_idx` (`project_review_result_id`,`type`),
  KEY `prra_batch_idx` (`upload_batch_id`,`id`),
  KEY `prra_status_idx` (`status`,`id`),
  KEY `prra_pending_delete_idx` (`deletion_requested_at`,`id`),
  CONSTRAINT `prra_result_fk` FOREIGN KEY (`project_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `prra_uploader_fk` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_review_result_publications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_review_result_id` bigint unsigned NOT NULL,
  `published_by_user_id` bigint unsigned NOT NULL,
  `published_at` timestamp NOT NULL,
  `completion_not_required_at` timestamp NULL DEFAULT NULL,
  `completion_not_required_by_user_id` bigint unsigned DEFAULT NULL,
  `completion_not_required_basis` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prr_publications_result_unique` (`project_review_result_id`),
  KEY `project_review_result_publications_published_by_user_id_foreign` (`published_by_user_id`),
  KEY `prrp_completion_staff_fk` (`completion_not_required_by_user_id`),
  CONSTRAINT `project_review_result_publications_published_by_user_id_foreign` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `prr_publications_result_fk` FOREIGN KEY (`project_review_result_id`) REFERENCES `project_review_results` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `prrp_completion_staff_fk` FOREIGN KEY (`completion_not_required_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_review_results` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `version_number` int unsigned NOT NULL,
  `reviewed_on` date NOT NULL,
  `outcome` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `conclusion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `recommendation_note` text COLLATE utf8mb4_unicode_ci,
  `source_reference` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewed_document_id` bigint unsigned DEFAULT NULL,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `correction_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_review_results_project_id_version_number_unique` (`project_id`,`version_number`),
  KEY `project_review_results_reviewed_document_id_foreign` (`reviewed_document_id`),
  KEY `project_review_results_recorded_by_user_id_foreign` (`recorded_by_user_id`),
  CONSTRAINT `project_review_results_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_review_results_recorded_by_user_id_foreign` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_review_results_reviewed_document_id_foreign` FOREIGN KEY (`reviewed_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_review_schedule_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `version_number` int unsigned NOT NULL,
  `event_type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `recorded_by_user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_review_schedule_events_project_id_version_number_unique` (`project_id`,`version_number`),
  KEY `project_review_schedule_events_recorded_by_user_id_foreign` (`recorded_by_user_id`),
  KEY `project_review_schedule_events_project_id_created_at_id_index` (`project_id`,`created_at`,`id`),
  CONSTRAINT `project_review_schedule_events_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_review_schedule_events_recorded_by_user_id_foreign` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_revision_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `requested_by_user_id` bigint unsigned NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `requested_at` timestamp NOT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_document_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_revision_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
  KEY `project_revision_requests_resolved_document_id_foreign` (`resolved_document_id`),
  KEY `project_revision_requests_project_id_resolved_at_index` (`project_id`,`resolved_at`),
  CONSTRAINT `project_revision_requests_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_revision_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_revision_requests_resolved_document_id_foreign` FOREIGN KEY (`resolved_document_id`) REFERENCES `project_documents` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `from_status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by_user_id` bigint unsigned NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `project_status_histories_changed_by_user_id_foreign` (`changed_by_user_id`),
  KEY `project_status_histories_project_id_created_at_id_index` (`project_id`,`created_at`,`id`),
  CONSTRAINT `project_status_histories_changed_by_user_id_foreign` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `project_status_histories_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `principal_student_id` bigint unsigned NOT NULL,
  `supervisor_lecturer_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `official_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lifecycle_stage` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `execution_started_on` date DEFAULT NULL,
  `original_due_on` date DEFAULT NULL,
  `current_due_on` date DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `projects_principal_student_id_submitted_at_index` (`principal_student_id`,`submitted_at`),
  KEY `projects_supervisor_lecturer_id_index` (`supervisor_lecturer_id`),
  KEY `ix_projects_principal_student_id_lifecycle_stage` (`principal_student_id`,`lifecycle_stage`),
  KEY `ix_projects_supervisor_lecturer_id_lifecycle_stage` (`supervisor_lecturer_id`,`lifecycle_stage`),
  KEY `ix_projects_status_submitted_at` (`status`,`submitted_at`),
  KEY `ix_projects_official_code` (`official_code`),
  KEY `ix_projects_current_due_on` (`current_due_on`),
  CONSTRAINT `projects_principal_student_id_foreign` FOREIGN KEY (`principal_student_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `projects_supervisor_lecturer_id_foreign` FOREIGN KEY (`supervisor_lecturer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reference_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `template_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `version_number` int unsigned NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `retired_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `retired_by_user_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reference_templates_template_code_version_number` (`template_code`,`version_number`),
  UNIQUE KEY `uq_reference_templates_stored_path` (`stored_path`),
  KEY `ix_reference_templates_category_published_at` (`category`,`published_at`),
  KEY `ix_reference_templates_uploaded_by_user_id` (`uploaded_by_user_id`),
  KEY `reference_templates_published_by_user_id_foreign` (`published_by_user_id`),
  KEY `reference_templates_retired_by_user_id_foreign` (`retired_by_user_id`),
  CONSTRAINT `fk_reference_templates_uploaded_by_user_id` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `reference_templates_published_by_user_id_foreign` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `reference_templates_retired_by_user_id_foreign` FOREIGN KEY (`retired_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `account_status_changed_at` timestamp(6) NULL DEFAULT NULL,
  `account_status_changed_by_user_id` bigint unsigned DEFAULT NULL,
  `student_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_version` bigint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_student_code_unique` (`student_code`),
  KEY `users_approved_by_user_id_foreign` (`approved_by_user_id`),
  KEY `users_account_status_actor_fk` (`account_status_changed_by_user_id`),
  CONSTRAINT `users_account_status_actor_fk` FOREIGN KEY (`account_status_changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `users_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

