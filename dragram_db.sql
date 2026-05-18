-- Database Diagram Export for dbdiagram.io
-- Generated on 2026-05-17 10:50:11
-- Database: myapp_1

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- Table structure for `academic_years`
-- -----------------------------------------------------
CREATE TABLE `academic_years` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឆ្នាំសិក្សា e.g., 2025-2026',
  `generations` int(11) NOT NULL COMMENT 'ជំនាន់ (ប្ដូរទៅជាលេខ)',
  `start_date` date DEFAULT NULL COMMENT 'ថ្ងៃ ខែ ឆ្នាំចាប់ផ្ដើម',
  `end_date` date DEFAULT NULL COMMENT 'ថ្ងៃ ខែ ឆ្នាំបញ្ចប់',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'ស្ថានភាព ',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `activity_log`
-- -----------------------------------------------------
CREATE TABLE `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `log_name` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `event` varchar(255) DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `causer_type` varchar(255) DEFAULT NULL,
  `causer_id` bigint(20) unsigned DEFAULT NULL,
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `batch_uuid` char(36) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject` (`subject_type`,`subject_id`),
  KEY `causer` (`causer_type`,`causer_id`),
  KEY `activity_log_log_name_index` (`log_name`)
) ENGINE=InnoDB AUTO_INCREMENT=1205 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `addresses`
-- -----------------------------------------------------
CREATE TABLE `addresses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះអាសយដ្ឋាន',
  `address_line1` varchar(255) DEFAULT NULL COMMENT 'លេខផ្ទះ ផ្លូវ',
  `village` varchar(255) DEFAULT NULL COMMENT 'ភូមិ',
  `commune` varchar(255) DEFAULT NULL COMMENT 'ឃុំ / សង្កាត់',
  `district` varchar(255) DEFAULT NULL COMMENT 'ស្រុក / ខណ្ឌ',
  `province` varchar(255) DEFAULT NULL COMMENT 'ខេត្ត / រាជធានី',
  `city` varchar(255) DEFAULT NULL COMMENT 'ទីក្រុង',
  `country` varchar(255) DEFAULT NULL COMMENT 'ប្រទេស',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `announcements`
-- -----------------------------------------------------
CREATE TABLE `announcements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'ចំណងជើងដំណឹង',
  `content` text NOT NULL COMMENT 'ខ្លឹមសារដំណឹង',
  `image` varchar(255) DEFAULT NULL COMMENT 'រូបភាពដំណឹង (path ឬ filename)',
  `type` enum('global','group') NOT NULL DEFAULT 'global' COMMENT 'global=សិស្សទាំងអស់, group=ក្រុមជាក់លាក់',
  `publish_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `applicant_details`
-- -----------------------------------------------------
CREATE TABLE `applicant_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `applicant_id` bigint(20) unsigned NOT NULL,
  `father_first_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះឪពុក',
  `father_last_name` varchar(255) DEFAULT NULL COMMENT 'នាមឪពុក',
  `father_phone` varchar(255) DEFAULT NULL COMMENT 'លេខទូរស័ព្ទឪពុក',
  `father_job` varchar(255) DEFAULT NULL COMMENT 'មុខរបរឪពុក',
  `mother_first_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះម្ដាយ',
  `mother_last_name` varchar(255) DEFAULT NULL COMMENT 'នាមម្ដាយ',
  `mother_phone` varchar(255) DEFAULT NULL COMMENT 'លេខទូរស័ព្ទម្ដាយ',
  `mother_job` varchar(255) DEFAULT NULL COMMENT 'មុខរបរម្ដាយ',
  `high_school_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះវិទ្យាល័យ',
  `high_school_year` year(4) DEFAULT NULL COMMENT 'ឆ្នាំបញ្ចប់បាក់ឌុប',
  `diploma_no` varchar(255) DEFAULT NULL COMMENT 'លេខសញ្ញាបត្រ',
  `diploma_grade` varchar(2) DEFAULT NULL COMMENT 'និទ្ទេស A, B, C...',
  `identity_card_no` varchar(255) DEFAULT NULL COMMENT 'លេខអត្តសញ្ញាណប័ណ្ណ',
  `identity_card_photo` varchar(255) DEFAULT NULL COMMENT 'រូបថតអត្តសញ្ញាណប័ណ្ណ',
  `high_school_diploma_image` varchar(255) DEFAULT NULL COMMENT 'រូបថតសញ្ញាបត្រមធ្យមសិក្សា',
  `pob_province` varchar(255) DEFAULT NULL COMMENT 'ខេត្តកំណើត',
  `pob_district` varchar(255) DEFAULT NULL COMMENT 'ស្រុកកំណើត',
  `pob_commune` varchar(255) DEFAULT NULL COMMENT 'ឃុំកំណើត',
  `pob_village` varchar(255) DEFAULT NULL COMMENT 'ភូមិកំណើត',
  `pob_address_detail` text DEFAULT NULL COMMENT 'លំនៅភូមិកំណើត',
  `current_province` varchar(255) DEFAULT NULL COMMENT 'ខេត្តបច្ចុប្បន្ន',
  `current_district` varchar(255) DEFAULT NULL COMMENT 'ស្រុកបច្ចុប្បន្ន',
  `current_commune` varchar(255) DEFAULT NULL COMMENT 'ឃុំបច្ចុប្បន្ន',
  `current_village` varchar(255) DEFAULT NULL COMMENT 'ភូមិបច្ចុប្បន្ន',
  `current_address_detail` text DEFAULT NULL COMMENT 'លំនៅភូមិបច្ចុប្បន្ន',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `applicant_details_applicant_id_foreign` (`applicant_id`),
  CONSTRAINT `applicant_details_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `applicant_payments`
-- -----------------------------------------------------
CREATE TABLE `applicant_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `applicant_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'ចំនួនទឹកប្រាក់',
  `payment_method` enum('aba','acleda','wing','cash') NOT NULL DEFAULT 'aba' COMMENT 'វិធីបង់ប្រាក់',
  `payment_method_id` bigint(20) unsigned DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL COMMENT 'លេខអត្តសញ្ញាណប័ណ្ណ',
  `receipt_image` varchar(255) DEFAULT NULL COMMENT 'រូបថតអត្តសញ្ញាណប័ណ្ណ',
  `payment_status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending' COMMENT 'ស្ថានភាព',
  `verified_at` datetime DEFAULT NULL COMMENT 'ថ្ងៃទីបង់ប្រាក់',
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `applicant_payments_applicant_id_foreign` (`applicant_id`),
  KEY `applicant_payments_payment_method_id_foreign` (`payment_method_id`),
  KEY `applicant_payments_verified_by_foreign` (`verified_by`),
  CONSTRAINT `applicant_payments_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `applicant_payments_payment_method_id_foreign` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applicant_payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `applicants`
-- -----------------------------------------------------
CREATE TABLE `applicants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `app_no` varchar(50) NOT NULL COMMENT 'លេខពាក្យ',
  `full_name_kh` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះពេញជាភាសាខ្មែរ',
  `full_name_en` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះពេញជាភាសាអង់គ្លេស',
  `first_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះ',
  `last_name` varchar(255) DEFAULT NULL COMMENT 'នាម',
  `latin_first_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះជាភាសាអង់គ្លេស',
  `latin_last_name` varchar(255) DEFAULT NULL COMMENT 'នាមជាភាសាអង់គ្លេស',
  `job` varchar(255) DEFAULT NULL COMMENT 'មុខរបរ',
  `gender` enum('male','female') DEFAULT NULL COMMENT 'ភេទ',
  `dob` date DEFAULT NULL COMMENT 'ថ្ងៃខែឆ្នាំកំណើត',
  `phone` varchar(20) DEFAULT NULL COMMENT 'លេខទូរស័ព្ទ',
  `photo` varchar(255) DEFAULT NULL COMMENT 'រូបថត',
  `major_degree_level_id` bigint(20) unsigned DEFAULT NULL,
  `shift_id` bigint(20) unsigned DEFAULT NULL,
  `year_level` int(11) NOT NULL DEFAULT 1,
  `note` text DEFAULT NULL COMMENT 'ហេតុផល',
  `status` enum('draft','pending','verified','admitted','rejected') NOT NULL DEFAULT 'pending' COMMENT 'ស្ថានភាព',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `applicants_app_no_unique` (`app_no`),
  KEY `applicants_user_id_foreign` (`user_id`),
  KEY `applicants_major_degree_level_id_foreign` (`major_degree_level_id`),
  KEY `applicants_shift_id_foreign` (`shift_id`),
  CONSTRAINT `applicants_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applicants_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `study_shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applicants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cache`
-- -----------------------------------------------------
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cache_locks`
-- -----------------------------------------------------
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cafes_pos_tables`
-- -----------------------------------------------------
CREATE TABLE `cafes_pos_tables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_number` varchar(20) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 2,
  `status` enum('available','occupied','reserved') NOT NULL DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_categories`
-- -----------------------------------------------------
CREATE TABLE `cms_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះប្រភេទ',
  `slug` varchar(255) NOT NULL COMMENT 'URL',
  `description` text DEFAULT NULL COMMENT 'ពិពណ៌នា',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_category_post`
-- -----------------------------------------------------
CREATE TABLE `cms_category_post` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_category_post_post_id_foreign` (`post_id`),
  KEY `cms_category_post_category_id_foreign` (`category_id`),
  CONSTRAINT `cms_category_post_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `cms_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cms_category_post_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `cms_posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_comments`
-- -----------------------------------------------------
CREATE TABLE `cms_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះអ្នកមតិយោបល់',
  `email` varchar(255) DEFAULT NULL COMMENT 'អ៊ីមែល',
  `message` text NOT NULL COMMENT 'ខ្លឹមសារមតិយោបល់',
  `is_approved` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'អនុម័តឬអត់',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_comments_post_id_foreign` (`post_id`),
  CONSTRAINT `cms_comments_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `cms_posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_post_images`
-- -----------------------------------------------------
CREATE TABLE `cms_post_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL COMMENT 'ទីតាំងរូបភាព',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT 'លំដាប់',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_post_images_post_id_foreign` (`post_id`),
  CONSTRAINT `cms_post_images_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `cms_posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_post_likes`
-- -----------------------------------------------------
CREATE TABLE `cms_post_likes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_post_likes_post_id_user_id_unique` (`post_id`,`user_id`),
  KEY `cms_post_likes_user_id_foreign` (`user_id`),
  CONSTRAINT `cms_post_likes_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `cms_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cms_post_likes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_post_tag`
-- -----------------------------------------------------
CREATE TABLE `cms_post_tag` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_post_tag_post_id_foreign` (`post_id`),
  KEY `cms_post_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `cms_post_tag_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `cms_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cms_post_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `cms_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_posts`
-- -----------------------------------------------------
CREATE TABLE `cms_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'ចំណងជើង',
  `slug` varchar(255) NOT NULL COMMENT 'URL',
  `content` longtext DEFAULT NULL COMMENT 'មាតិកា',
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft' COMMENT 'ស្ថានភាព',
  `featured_image` varchar(255) DEFAULT NULL COMMENT 'រូបភាពមេ',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'បង្ហាញពិសេស',
  `published_at` timestamp NULL DEFAULT NULL COMMENT 'ថ្ងៃបង្ហោះ',
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_posts_slug_unique` (`slug`),
  KEY `cms_posts_user_id_foreign` (`user_id`),
  KEY `cms_posts_category_id_foreign` (`category_id`),
  CONSTRAINT `cms_posts_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `cms_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cms_posts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `cms_tags`
-- -----------------------------------------------------
CREATE TABLE `cms_tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះស្លាក',
  `slug` varchar(255) NOT NULL COMMENT 'URL',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_tags_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `curriculum_leaders`
-- -----------------------------------------------------
CREATE TABLE `curriculum_leaders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `curriculum_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `role` enum('monitor','vice_monitor') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `curriculum_leaders_curriculum_id_foreign` (`curriculum_id`),
  KEY `curriculum_leaders_student_id_foreign` (`student_id`),
  CONSTRAINT `curriculum_leaders_curriculum_id_foreign` FOREIGN KEY (`curriculum_id`) REFERENCES `curriculums` (`id`) ON DELETE CASCADE,
  CONSTRAINT `curriculum_leaders_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `curriculum_subjects`
-- -----------------------------------------------------
CREATE TABLE `curriculum_subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `curriculum_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'ជាវិជ្ជាចាំបាច់ ឬជាជម្រើស ex: true, false',
  `order` int(11) DEFAULT NULL COMMENT 'លំដាប់រៀន ex: 1,2,3,4',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `teacher_id` bigint(20) unsigned DEFAULT NULL,
  `credit` int(11) NOT NULL DEFAULT 0,
  `hours` int(11) NOT NULL DEFAULT 0,
  `sessions` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `curriculum_subjects_curriculum_id_foreign` (`curriculum_id`),
  KEY `curriculum_subjects_subject_id_foreign` (`subject_id`),
  KEY `curriculum_subjects_teacher_id_foreign` (`teacher_id`),
  CONSTRAINT `curriculum_subjects_curriculum_id_foreign` FOREIGN KEY (`curriculum_id`) REFERENCES `curriculums` (`id`) ON DELETE CASCADE,
  CONSTRAINT `curriculum_subjects_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `curriculum_subjects_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `curriculums`
-- -----------------------------------------------------
CREATE TABLE `curriculums` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `major_degree_level_id` bigint(20) unsigned NOT NULL,
  `shift_id` bigint(20) unsigned DEFAULT NULL,
  `year_level` int(11) NOT NULL COMMENT 'ឆ្នាំសិក្សា (1,2,3,4)',
  `price` decimal(10,2) DEFAULT NULL COMMENT 'តម្លៃ',
  `max_students` int(11) DEFAULT NULL COMMENT 'ចំនួនសិស្សអតិបរមា',
  `group` varchar(255) DEFAULT NULL COMMENT 'ក្រុម',
  `generation_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះ Curriculum ឧ. CS Year 1 Semester 1',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'សកម្មភាព ex: true, false',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `curriculums_academic_year_id_foreign` (`academic_year_id`),
  KEY `curriculums_semester_id_foreign` (`semester_id`),
  KEY `curriculums_major_degree_level_id_foreign` (`major_degree_level_id`),
  KEY `curriculums_shift_id_foreign` (`shift_id`),
  KEY `curriculums_generation_id_foreign` (`generation_id`),
  CONSTRAINT `curriculums_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `curriculums_generation_id_foreign` FOREIGN KEY (`generation_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `curriculums_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `curriculums_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `curriculums_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `study_shifts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `degree_levels`
-- -----------------------------------------------------
CREATE TABLE `degree_levels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះសញ្ញាបត្រ ឧ. Associate, Bachelor, Master, PhD',
  `code` varchar(255) DEFAULT NULL COMMENT 'កូដសញ្ញាបត្រ ឧ. ASC, BSC, MSC, PHD',
  `duration_years` int(11) NOT NULL DEFAULT 4 COMMENT 'រយៈពេលសិក្សា (4ឆ្នាំ)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `departments`
-- -----------------------------------------------------
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះនាយកដ្ឋាន',
  `faculty_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`),
  KEY `departments_faculty_id_foreign` (`faculty_id`),
  CONSTRAINT `departments_faculty_id_foreign` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_categories`
-- -----------------------------------------------------
CREATE TABLE `evaluation_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_criteria`
-- -----------------------------------------------------
CREATE TABLE `evaluation_criteria` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `code` varchar(255) NOT NULL,
  `question` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_criteria_code_unique` (`code`),
  KEY `evaluation_criteria_category_id_foreign` (`category_id`),
  CONSTRAINT `evaluation_criteria_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `evaluation_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_form_criteria`
-- -----------------------------------------------------
CREATE TABLE `evaluation_form_criteria` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` bigint(20) unsigned NOT NULL,
  `criteria_id` bigint(20) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `evaluation_form_criteria_form_id_foreign` (`form_id`),
  KEY `evaluation_form_criteria_criteria_id_foreign` (`criteria_id`),
  CONSTRAINT `evaluation_form_criteria_criteria_id_foreign` FOREIGN KEY (`criteria_id`) REFERENCES `evaluation_criteria` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_form_criteria_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `evaluation_forms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=138 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_form_teachers`
-- -----------------------------------------------------
CREATE TABLE `evaluation_form_teachers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `evaluation_form_teachers_form_id_foreign` (`form_id`),
  KEY `evaluation_form_teachers_teacher_id_foreign` (`teacher_id`),
  KEY `evaluation_form_teachers_subject_id_foreign` (`subject_id`),
  CONSTRAINT `evaluation_form_teachers_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `evaluation_forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_form_teachers_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_form_teachers_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_forms`
-- -----------------------------------------------------
CREATE TABLE `evaluation_forms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `generations_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `major_degree_level_id` bigint(20) unsigned DEFAULT NULL,
  `study_shift_id` bigint(20) unsigned DEFAULT NULL,
  `year_level` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `requires_login` tinyint(1) NOT NULL DEFAULT 0,
  `response_limit` int(11) DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_forms_slug_unique` (`slug`),
  KEY `evaluation_forms_academic_year_id_foreign` (`academic_year_id`),
  KEY `evaluation_forms_semester_id_foreign` (`semester_id`),
  KEY `evaluation_forms_major_degree_level_id_foreign` (`major_degree_level_id`),
  KEY `evaluation_forms_study_shift_id_foreign` (`study_shift_id`),
  KEY `evaluation_forms_category_id_foreign` (`category_id`),
  KEY `evaluation_forms_subject_id_foreign` (`subject_id`),
  CONSTRAINT `evaluation_forms_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_forms_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `evaluation_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_forms_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_forms_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_forms_study_shift_id_foreign` FOREIGN KEY (`study_shift_id`) REFERENCES `study_shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_forms_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_reports`
-- -----------------------------------------------------
CREATE TABLE `evaluation_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `hashed_user_token` varchar(255) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'general',
  `priority` varchar(255) NOT NULL DEFAULT 'medium',
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `is_encrypted` tinyint(1) NOT NULL DEFAULT 0,
  `resolution_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `evaluation_reports_user_id_foreign` (`user_id`),
  KEY `evaluation_reports_hashed_user_token_index` (`hashed_user_token`),
  CONSTRAINT `evaluation_reports_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluation_scores`
-- -----------------------------------------------------
CREATE TABLE `evaluation_scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evaluation_id` bigint(20) unsigned NOT NULL,
  `criteria_id` bigint(20) unsigned NOT NULL,
  `score` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `evaluation_scores_evaluation_id_foreign` (`evaluation_id`),
  KEY `evaluation_scores_criteria_id_foreign` (`criteria_id`),
  CONSTRAINT `evaluation_scores_criteria_id_foreign` FOREIGN KEY (`criteria_id`) REFERENCES `evaluation_criteria` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_scores_evaluation_id_foreign` FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=213 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `evaluations`
-- -----------------------------------------------------
CREATE TABLE `evaluations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` bigint(20) unsigned DEFAULT NULL,
  `hashed_student_token` varchar(255) DEFAULT NULL,
  `participant_token` varchar(255) DEFAULT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `good_points` text DEFAULT NULL,
  `improvements` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluations_hashed_student_token_unique` (`hashed_student_token`),
  KEY `evaluations_teacher_id_foreign` (`teacher_id`),
  KEY `evaluations_form_id_foreign` (`form_id`),
  KEY `evaluations_participant_token_index` (`participant_token`),
  CONSTRAINT `evaluations_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `evaluation_forms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluations_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `faculties`
-- -----------------------------------------------------
CREATE TABLE `faculties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះមហាវិទ្យាល័យ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `faculties_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `failed_jobs`
-- -----------------------------------------------------
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `jobs`
-- -----------------------------------------------------
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=561 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `major_degree_levels`
-- -----------------------------------------------------
CREATE TABLE `major_degree_levels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `major_id` bigint(20) unsigned NOT NULL,
  `degree_level_id` bigint(20) unsigned NOT NULL,
  `tuition_fee` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'តម្លៃសិក្សា សម្រាប់សញ្ញាបត្រនេះ',
  `duration_years` int(11) DEFAULT NULL COMMENT 'រយៈពេលសិក្សា (ប្តូរបានតាមសញ្ញាបត្រ)',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'សកម្ម ឬមិនប្រើទៀត',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `major_degree_levels_major_id_foreign` (`major_id`),
  KEY `major_degree_levels_degree_level_id_foreign` (`degree_level_id`),
  CONSTRAINT `major_degree_levels_degree_level_id_foreign` FOREIGN KEY (`degree_level_id`) REFERENCES `degree_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `major_degree_levels_major_id_foreign` FOREIGN KEY (`major_id`) REFERENCES `majors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `majors`
-- -----------------------------------------------------
CREATE TABLE `majors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះជំនាញ ឧ. Computer Science, Accounting, English Literature',
  `code` varchar(255) DEFAULT NULL COMMENT 'កូដជំនាញ ឧ. CS, ACC, ENG',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `majors_department_id_foreign` (`department_id`),
  CONSTRAINT `majors_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `model_has_permissions`
-- -----------------------------------------------------
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `model_has_roles`
-- -----------------------------------------------------
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `notifications`
-- -----------------------------------------------------
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'ចំណងជើង ex: ស្សិកសាចុះឈ្មោះ',
  `message` text DEFAULT NULL COMMENT 'សារ',
  `icon` varchar(255) DEFAULT NULL COMMENT 'រូបតំណាង',
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ស្លាក' CHECK (json_valid(`tags`)),
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ទិន្នន័យបន្ថែម' CHECK (json_valid(`meta`)),
  `category` varchar(255) DEFAULT NULL COMMENT 'ប្រភេទ',
  `priority` int(11) NOT NULL DEFAULT 1 COMMENT 'លំដាប់',
  `expires_at` timestamp NULL DEFAULT NULL,
  `actions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ទិន្នន័យបន្ថែម' CHECK (json_valid(`actions`)),
  `type` enum('system','warning','telegram','email') NOT NULL DEFAULT 'system' COMMENT 'ប្រភេទ',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_created_by_foreign` (`created_by`),
  CONSTRAINT `notifications_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `password_reset_tokens`
-- -----------------------------------------------------
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `payment_methods`
-- -----------------------------------------------------
CREATE TABLE `payment_methods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះ',
  `icon` varchar(255) DEFAULT NULL COMMENT 'រូបតំណាង',
  `slug` varchar(255) NOT NULL COMMENT 'ស្លាក',
  `description` text DEFAULT NULL COMMENT 'សារ',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_methods_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `permissions`
-- -----------------------------------------------------
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `module` varchar(255) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=669 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `personal_access_tokens`
-- -----------------------------------------------------
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `push_subscriptions`
-- -----------------------------------------------------
CREATE TABLE `push_subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subscribable_type` varchar(255) NOT NULL,
  `subscribable_id` bigint(20) unsigned NOT NULL,
  `endpoint` varchar(500) NOT NULL,
  `public_key` varchar(255) DEFAULT NULL,
  `auth_token` varchar(255) DEFAULT NULL,
  `content_encoding` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `push_subscriptions_endpoint_unique` (`endpoint`),
  KEY `push_subscriptions_subscribable_morph_idx` (`subscribable_type`,`subscribable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `role_has_permissions`
-- -----------------------------------------------------
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `roles`
-- -----------------------------------------------------
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `level` int(11) NOT NULL DEFAULT 0,
  `guard_name` varchar(255) NOT NULL,
  `default_route` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `rooms`
-- -----------------------------------------------------
CREATE TABLE `rooms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះបន្ទប់',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `scholarship_candidates`
-- -----------------------------------------------------
CREATE TABLE `scholarship_candidates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `latin_first_name` varchar(255) NOT NULL,
  `latin_last_name` varchar(255) NOT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `dob` date DEFAULT NULL,
  `id_number` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `scholarship_id` bigint(20) unsigned NOT NULL,
  `major_degree_level_id` bigint(20) unsigned DEFAULT NULL,
  `is_claimed` tinyint(1) NOT NULL DEFAULT 0,
  `claimed_at` timestamp NULL DEFAULT NULL,
  `claimed_by_student_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scholarship_candidates_id_number_unique` (`id_number`),
  KEY `scholarship_candidates_scholarship_id_foreign` (`scholarship_id`),
  KEY `scholarship_candidates_major_degree_level_id_foreign` (`major_degree_level_id`),
  KEY `scholarship_candidates_claimed_by_student_id_foreign` (`claimed_by_student_id`),
  CONSTRAINT `scholarship_candidates_claimed_by_student_id_foreign` FOREIGN KEY (`claimed_by_student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_candidates_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scholarship_candidates_scholarship_id_foreign` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `scholarships`
-- -----------------------------------------------------
CREATE TABLE `scholarships` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `admin_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valid_semesters` int(11) NOT NULL DEFAULT 8,
  `min_gpa_required` decimal(3,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `score_grade_settings`
-- -----------------------------------------------------
CREATE TABLE `score_grade_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `grade` varchar(255) NOT NULL COMMENT 'និទ្ទេស: A, B, C, D, E, F',
  `min_score` decimal(5,2) NOT NULL COMMENT 'ពិន្ទុទាបបំផុត ឧ. 90',
  `max_score` decimal(5,2) NOT NULL COMMENT 'ពិន្ទុខ្ពស់បំផុត ឧ. 100',
  `grade_point` decimal(3,2) NOT NULL DEFAULT 0.00 COMMENT 'ទម្ងន់ពិន្ទុ ឧ. A=4.0, B=3.5',
  `description` varchar(255) DEFAULT NULL COMMENT 'ការពិពណ៌នា: ល្អណាស់, ល្អបង្គួរ...',
  `is_passing` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'បញ្ជាក់ថាជាប់ ឬធ្លាក់',
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_year_grade` (`academic_year_id`,`grade`),
  CONSTRAINT `score_grade_settings_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `score_summaries`
-- -----------------------------------------------------
CREATE TABLE `score_summaries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_enrollment_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `total_score` decimal(8,2) NOT NULL,
  `average` decimal(5,2) DEFAULT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `rank` int(11) DEFAULT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `teacher_comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `score_summaries_student_enrollment_id_foreign` (`student_enrollment_id`),
  KEY `score_summaries_subject_id_foreign` (`subject_id`),
  KEY `score_summaries_semester_id_foreign` (`semester_id`),
  CONSTRAINT `score_summaries_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `score_summaries_student_enrollment_id_foreign` FOREIGN KEY (`student_enrollment_id`) REFERENCES `student_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `score_summaries_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `score_types`
-- -----------------------------------------------------
CREATE TABLE `score_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT ' ឧទាហរណ៍: Midterm, Final, Quiz (15)Attendance',
  `max_score` decimal(5,2) NOT NULL DEFAULT 100.00 COMMENT 'ពិន្ទុអតិបរមា សម្រាប់ប្រភេទនេះ',
  `weight` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'ភាគរយ %',
  `min_score` decimal(8,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `scores`
-- -----------------------------------------------------
CREATE TABLE `scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_enrollment_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `score_type_id` bigint(20) unsigned NOT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `is_retake` tinyint(1) NOT NULL DEFAULT 0,
  `retake_attempt` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `replaced_score_id` bigint(20) unsigned DEFAULT NULL,
  `teacher_id` bigint(20) unsigned DEFAULT NULL,
  `created_by_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_score_record` (`student_enrollment_id`,`subject_id`,`score_type_id`,`semester_id`),
  KEY `scores_subject_id_foreign` (`subject_id`),
  KEY `scores_score_type_id_foreign` (`score_type_id`),
  KEY `scores_replaced_score_id_foreign` (`replaced_score_id`),
  KEY `scores_teacher_id_foreign` (`teacher_id`),
  KEY `scores_created_by_id_foreign` (`created_by_id`),
  CONSTRAINT `scores_created_by_id_foreign` FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scores_replaced_score_id_foreign` FOREIGN KEY (`replaced_score_id`) REFERENCES `scores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scores_score_type_id_foreign` FOREIGN KEY (`score_type_id`) REFERENCES `score_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scores_student_enrollment_id_foreign` FOREIGN KEY (`student_enrollment_id`) REFERENCES `student_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scores_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scores_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `semesters`
-- -----------------------------------------------------
CREATE TABLE `semesters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` int(11) NOT NULL COMMENT 'ឈ្មោះឆមាស (ប្ដូរទៅជាលេខ)',
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `start_date` date DEFAULT NULL COMMENT 'ថ្ងៃ ខែ ឆ្នាំចាប់ផ្ដើម',
  `end_date` date DEFAULT NULL COMMENT 'ថ្ងៃ ខែ ឆ្នាំបញ្ចប់',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'ស្ថានភាព',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `semesters_academic_year_id_foreign` (`academic_year_id`),
  CONSTRAINT `semesters_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `seo`
-- -----------------------------------------------------
CREATE TABLE `seo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  `description` longtext DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `author` varchar(255) DEFAULT NULL,
  `robots` varchar(255) DEFAULT NULL,
  `canonical_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `seo_model_type_model_id_index` (`model_type`,`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `sessions`
-- -----------------------------------------------------
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `slideshows`
-- -----------------------------------------------------
CREATE TABLE `slideshows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `image` varchar(255) NOT NULL COMMENT 'រូបភាព Banner ឬ Slide',
  `link` varchar(255) DEFAULT NULL COMMENT 'Link ទៅ Product/Category/Promotion',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT 'លំដាប់ Slide',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_attendances`
-- -----------------------------------------------------
CREATE TABLE `student_attendances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `student_enrollment_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `time_slots_id` bigint(20) unsigned DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `session` int(11) NOT NULL DEFAULT 1 COMMENT '1, 2, 3...',
  `status` enum('present','absent','late','excused','permission','teacher_absent') DEFAULT 'present',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_attendance_master_unique` (`student_id`,`student_enrollment_id`,`subject_id`,`attendance_date`,`session`),
  KEY `student_attendances_student_enrollment_id_foreign` (`student_enrollment_id`),
  KEY `student_attendances_subject_id_foreign` (`subject_id`),
  KEY `student_attendances_time_slots_id_foreign` (`time_slots_id`),
  CONSTRAINT `student_attendances_student_enrollment_id_foreign` FOREIGN KEY (`student_enrollment_id`) REFERENCES `student_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_attendances_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_attendances_time_slots_id_foreign` FOREIGN KEY (`time_slots_id`) REFERENCES `time_slots` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_documents`
-- -----------------------------------------------------
CREATE TABLE `student_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `identity_card_no` varchar(255) DEFAULT NULL COMMENT 'លេខអត្តសញ្ញាណប័ណ្ណ',
  `identity_card_photo` varchar(255) DEFAULT NULL COMMENT 'រូបភាពអត្តសញ្ញាណប័ណ្ណ',
  `high_school_diploma_image` varchar(255) DEFAULT NULL COMMENT 'រូបភាពសញ្ញាបត្រ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_documents_student_id_unique` (`student_id`),
  CONSTRAINT `student_documents_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_educations`
-- -----------------------------------------------------
CREATE TABLE `student_educations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `high_school_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះវិទ្យាល័យ',
  `high_school_year` year(4) DEFAULT NULL COMMENT 'ឆ្នាំសិក្សា',
  `diploma_no` varchar(255) DEFAULT NULL COMMENT 'លេខសញ្ញាបត្រ',
  `diploma_grade` varchar(2) DEFAULT NULL COMMENT 'ចំណាត់ថ្នាក់សញ្ញាបត្រ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_educations_student_id_unique` (`student_id`),
  CONSTRAINT `student_educations_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_enrollments`
-- -----------------------------------------------------
CREATE TABLE `student_enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `status` enum('pending','registered','active','graduated','dropped','transferred','suspended') NOT NULL DEFAULT 'pending' COMMENT ' ស្ថានភាពសិស្ស៖  pending=រង់ចាំចុះឈ្មោះ,  registered=បានចុះឈ្មោះ, active=សិក្សា,   graduated=បញ្ចប់, dropped=បោះបង់,  transferred=ផ្ទេរ,suspended=ព្យួរ',
  `curriculum_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `total_fee_to_pay` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'តម្លៃសរុប',
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'បញ្ចុះតម្លៃ',
  `final_fee` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'តម្លៃចុងក្រោយដែលត្រូវបង់',
  `student_registration_id` bigint(20) unsigned DEFAULT NULL,
  `remarks` text DEFAULT NULL COMMENT 'សម្គាល់',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_enrollments_student_id_foreign` (`student_id`),
  KEY `student_enrollments_curriculum_id_foreign` (`curriculum_id`),
  KEY `student_enrollments_semester_id_foreign` (`semester_id`),
  KEY `student_enrollments_academic_year_id_foreign` (`academic_year_id`),
  KEY `student_enrollments_student_registration_id_foreign` (`student_registration_id`),
  CONSTRAINT `student_enrollments_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_enrollments_curriculum_id_foreign` FOREIGN KEY (`curriculum_id`) REFERENCES `curriculums` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_enrollments_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_enrollments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_enrollments_student_registration_id_foreign` FOREIGN KEY (`student_registration_id`) REFERENCES `student_registrations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_payments`
-- -----------------------------------------------------
CREATE TABLE `student_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_ref` varchar(255) DEFAULT NULL COMMENT 'លេខបង់ប្រាក់ ឬលេខវិក្កយបត្រ',
  `student_id` bigint(20) unsigned NOT NULL,
  `student_enrollment_id` bigint(20) unsigned DEFAULT NULL,
  `amount_due` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'តម្លៃត្រូវបង់សរុប',
  `amount_paid` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'ប្រាក់បានបង់',
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'ប្រាក់នៅសល់',
  `payment_status` enum('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid' COMMENT 'ស្ថានភាពបង់ប្រាក់៖ unpaid = មិនទាន់បង់, partial = បង់ខ្លះ, paid = បង់អស់រួច',
  `payment_method_id` bigint(20) unsigned DEFAULT NULL,
  `date_due` date DEFAULT NULL COMMENT 'ថ្ងៃផុតកំណត់ក្នុងការបង់ប្រាក់ (Due Date)',
  `payment_date` date DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `receipt_image` varchar(255) DEFAULT NULL COMMENT 'ផ្លូវទៅឯកសាររូបថតវិក្កយបត្រ',
  `verify_status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending' COMMENT 'ស្ថានភាពការពិនិត្យបង់ប្រាក់',
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL COMMENT 'ថ្ងៃពិនិត្យមើល',
  `remarks` text DEFAULT NULL,
  `student_registration_id` bigint(20) unsigned DEFAULT NULL,
  `dms_student_room_assignment_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_payments_student_id_foreign` (`student_id`),
  KEY `student_payments_student_enrollment_id_foreign` (`student_enrollment_id`),
  KEY `student_payments_payment_method_id_foreign` (`payment_method_id`),
  KEY `student_payments_created_by_foreign` (`created_by`),
  KEY `student_payments_verified_by_foreign` (`verified_by`),
  KEY `student_payments_student_registration_id_foreign` (`student_registration_id`),
  KEY `student_payments_dms_student_room_assignment_id_foreign` (`dms_student_room_assignment_id`),
  CONSTRAINT `student_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_dms_student_room_assignment_id_foreign` FOREIGN KEY (`dms_student_room_assignment_id`) REFERENCES `dms_student_room_assignments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_payment_method_id_foreign` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_student_enrollment_id_foreign` FOREIGN KEY (`student_enrollment_id`) REFERENCES `student_enrollments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_payments_student_registration_id_foreign` FOREIGN KEY (`student_registration_id`) REFERENCES `student_registrations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_registrations`
-- -----------------------------------------------------
CREATE TABLE `student_registrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `major_degree_level_id` bigint(20) unsigned DEFAULT NULL,
  `year_level` int(11) NOT NULL DEFAULT 1,
  `total_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `scholarship_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `final_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_term` enum('year','semester','month','manual') NOT NULL DEFAULT 'semester',
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_registrations_student_id_foreign` (`student_id`),
  KEY `student_registrations_academic_year_id_foreign` (`academic_year_id`),
  KEY `student_registrations_major_degree_level_id_foreign` (`major_degree_level_id`),
  CONSTRAINT `student_registrations_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_registrations_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_registrations_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `student_scholarships`
-- -----------------------------------------------------
CREATE TABLE `student_scholarships` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `scholarship_id` bigint(20) unsigned NOT NULL,
  `major_degree_level_id` bigint(20) unsigned DEFAULT NULL,
  `claim_document_url` varchar(255) DEFAULT NULL,
  `status` enum('pending','active','revoked','expired') NOT NULL DEFAULT 'pending',
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `remark` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_scholarships_student_id_foreign` (`student_id`),
  KEY `student_scholarships_scholarship_id_foreign` (`scholarship_id`),
  KEY `student_scholarships_verified_by_foreign` (`verified_by`),
  KEY `student_scholarships_major_degree_level_id_foreign` (`major_degree_level_id`),
  CONSTRAINT `student_scholarships_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_scholarships_scholarship_id_foreign` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_scholarships_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_scholarships_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `students`
-- -----------------------------------------------------
CREATE TABLE `students` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) DEFAULT NULL COMMENT 'លេខសម្គាល់សិស្ស',
  `user_information_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `verification_status` enum('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified' COMMENT 'ស្ថានភាពផ្ទៀងផ្ទាត់',
  `status` enum('active','graduated','dropped','transferred','suspended') NOT NULL DEFAULT 'active' COMMENT 'ស្ថានភាពសិក្សា',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `students_user_information_id_unique` (`user_information_id`),
  UNIQUE KEY `students_code_unique` (`code`),
  KEY `students_academic_year_id_foreign` (`academic_year_id`),
  CONSTRAINT `students_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `students_user_information_id_foreign` FOREIGN KEY (`user_information_id`) REFERENCES `user_information` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `study_shifts`
-- -----------------------------------------------------
CREATE TABLE `study_shifts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'ឈ្មោះវេនជាភាសាខ្មែរ ឧ. ចន្ទ-សុក្រ / សៅ-អាទិត្យ',
  `start_time` time DEFAULT NULL COMMENT 'ម៉ោងចាប់ផ្ដើម',
  `end_time` time DEFAULT NULL COMMENT 'ម៉ោងបញ្ចប់',
  `is_weekend` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'ថ្ងៃចុងសប្ដាហ៍',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `subject_teacher`
-- -----------------------------------------------------
CREATE TABLE `subject_teacher` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subject_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject_teacher_subject_id_foreign` (`subject_id`),
  KEY `subject_teacher_teacher_id_foreign` (`teacher_id`),
  CONSTRAINT `subject_teacher_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_teacher_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `subjects`
-- -----------------------------------------------------
CREATE TABLE `subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) DEFAULT NULL,
  `name` varchar(255) NOT NULL COMMENT '"Math", "Physics"',
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  `credit` int(11) NOT NULL DEFAULT 3 COMMENT 'ចំនួនគ្រឿងវិស្ស័យ (credits)',
  `tuition_per_credit` decimal(8,2) NOT NULL DEFAULT 0.00 COMMENT 'តម្លៃសិក្សា ក្នុងមួយគ្រឿងវិស្ស័យ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subjects_faculty_id_foreign` (`faculty_id`),
  CONSTRAINT `subjects_faculty_id_foreign` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=221 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `tb_commune`
-- -----------------------------------------------------
CREATE TABLE `tb_commune` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `district_code` varchar(4) DEFAULT NULL,
  `code` varchar(6) DEFAULT NULL,
  `type` varchar(7) DEFAULT NULL COMMENT 'COMMUNE / SANGKAT',
  `khmer` varchar(255) DEFAULT NULL,
  `english` varchar(255) DEFAULT NULL,
  `village` int(11) DEFAULT 0,
  `reference` varchar(1000) DEFAULT NULL,
  `official_note` varchar(1000) DEFAULT NULL,
  `note_by_checker` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `unique_code_commune` (`code`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1653 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------
-- Table structure for `tb_district`
-- -----------------------------------------------------
CREATE TABLE `tb_district` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `province_code` varchar(2) DEFAULT NULL,
  `code` varchar(4) DEFAULT NULL,
  `type` varchar(5) DEFAULT NULL COMMENT 'KRONG / SROK / KHAN',
  `khmer` varchar(255) DEFAULT NULL,
  `english` varchar(255) DEFAULT NULL,
  `commune` int(11) DEFAULT 0,
  `sangkat` int(11) DEFAULT 0,
  `village` int(11) DEFAULT 0,
  `reference` varchar(1000) DEFAULT NULL,
  `official_note` varchar(1000) DEFAULT NULL,
  `note_by_checker` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `unique_code_district` (`code`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=211 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------
-- Table structure for `tb_province`
-- -----------------------------------------------------
CREATE TABLE `tb_province` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(2) DEFAULT NULL,
  `khmer` varchar(255) DEFAULT NULL,
  `english` varchar(255) DEFAULT NULL,
  `krong` int(11) DEFAULT 0,
  `srok` int(11) DEFAULT 0,
  `khan` int(11) DEFAULT 0,
  `commune` int(11) DEFAULT 0,
  `sangkat` int(11) DEFAULT 0,
  `village` int(11) DEFAULT 0,
  `reference` varchar(1000) DEFAULT NULL,
  `latitude` varchar(20) DEFAULT NULL,
  `longitudes` varchar(20) DEFAULT NULL,
  `abbreviation` varchar(3) DEFAULT NULL,
  `east_en` varchar(255) DEFAULT NULL,
  `east_kh` varchar(255) DEFAULT NULL,
  `west_en` varchar(255) DEFAULT NULL,
  `west_kh` varchar(255) DEFAULT NULL,
  `south_en` varchar(255) DEFAULT NULL,
  `south_kh` varchar(255) DEFAULT NULL,
  `north_en` varchar(255) DEFAULT NULL,
  `north_kh` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `unique_code_province` (`code`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for `tb_village`
-- -----------------------------------------------------
CREATE TABLE `tb_village` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `commune_code` varchar(6) DEFAULT NULL,
  `code` varchar(8) DEFAULT NULL,
  `khmer` varchar(255) DEFAULT NULL,
  `english` varchar(255) DEFAULT NULL,
  `reference` varchar(1000) DEFAULT NULL,
  `official_note` varchar(1000) DEFAULT NULL,
  `note_by_checker` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `unique_code_village` (`code`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=14579 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

-- -----------------------------------------------------
-- Table structure for `teacher_attendances`
-- -----------------------------------------------------
CREATE TABLE `teacher_attendances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `session` int(11) DEFAULT NULL,
  `major_degree_level_id` bigint(20) unsigned DEFAULT NULL,
  `shift_id` bigint(20) unsigned DEFAULT NULL,
  `major_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `year_level` int(11) DEFAULT NULL,
  `generation_id` int(11) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `duration_minutes` int(11) NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `lesson_content` text DEFAULT NULL,
  `teaching_type` varchar(255) NOT NULL DEFAULT 'in-class',
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teacher_attendances_teacher_id_foreign` (`teacher_id`),
  KEY `teacher_attendances_subject_id_foreign` (`subject_id`),
  KEY `teacher_attendances_major_degree_level_id_foreign` (`major_degree_level_id`),
  KEY `teacher_attendances_shift_id_foreign` (`shift_id`),
  KEY `teacher_attendances_major_id_foreign` (`major_id`),
  KEY `teacher_attendances_semester_id_foreign` (`semester_id`),
  KEY `teacher_attendances_academic_year_id_foreign` (`academic_year_id`),
  CONSTRAINT `teacher_attendances_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_attendances_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_attendances_major_id_foreign` FOREIGN KEY (`major_id`) REFERENCES `majors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_attendances_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_attendances_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `study_shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_attendances_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_attendances_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `teacher_teaching_time`
-- -----------------------------------------------------
CREATE TABLE `teacher_teaching_time` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `time_slot_id` bigint(20) unsigned NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teacher_teaching_time_teacher_id_foreign` (`teacher_id`),
  KEY `teacher_teaching_time_time_slot_id_foreign` (`time_slot_id`),
  CONSTRAINT `teacher_teaching_time_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_teaching_time_time_slot_id_foreign` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `teachers`
-- -----------------------------------------------------
CREATE TABLE `teachers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) DEFAULT NULL COMMENT 'លេខសម្គាល់គ្រូ',
  `user_information_id` bigint(20) unsigned NOT NULL,
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  `position` enum('teacher','principal','head_of_department','vice_principal') NOT NULL DEFAULT 'teacher' COMMENT 'តួនាទី',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teachers_user_information_id_unique` (`user_information_id`),
  UNIQUE KEY `teachers_code_unique` (`code`),
  CONSTRAINT `teachers_user_information_id_foreign` FOREIGN KEY (`user_information_id`) REFERENCES `user_information` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `telegram_users`
-- -----------------------------------------------------
CREATE TABLE `telegram_users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `telegram_id` bigint(20) NOT NULL,
  `user_information_id` bigint(20) unsigned DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `photo_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `telegram_users_telegram_id_unique` (`telegram_id`),
  KEY `telegram_users_user_id_foreign` (`user_id`),
  KEY `telegram_users_user_information_id_foreign` (`user_information_id`),
  CONSTRAINT `telegram_users_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `telegram_users_user_information_id_foreign` FOREIGN KEY (`user_information_id`) REFERENCES `user_information` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `time_slots`
-- -----------------------------------------------------
CREATE TABLE `time_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'លេខសម្គាល់ម៉ោងសិក្សា (Primary Key)',
  `shift_id` bigint(20) unsigned DEFAULT NULL,
  `slot_type` enum('official','short_course','mixed') NOT NULL DEFAULT 'mixed' COMMENT 'ប្រភេទម៉ោងសិក្សា: official=វគ្គផ្លូវការ, short_course=វគ្គខ្លី, mixed=ប្រើសម្រាប់ទាំងពីរ',
  `label` varchar(255) NOT NULL COMMENT 'ឧ. Session 1, Period 1, Slot A',
  `session_time_start` time NOT NULL COMMENT 'ម៉ោងចាប់ផ្តើម ឧ. 07:30',
  `session_time_end` time NOT NULL COMMENT 'ម៉ោងបញ្ចប់ ឧ. 09:00',
  `session_day` enum('Mon','Tue','Wed','Thu','Fri','Sat','Sun') NOT NULL COMMENT 'ថ្ងៃសិក្សា ឧ. ចន្ទ, អង្គារ, ពុធ...',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'សកម្ម ឬមិនប្រើទៀត',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `time_slots_shift_id_foreign` (`shift_id`),
  CONSTRAINT `time_slots_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `study_shifts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `timetables`
-- -----------------------------------------------------
CREATE TABLE `timetables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'លេខសម្គាល់តារាងម៉ោងសិក្សា (Primary Key)',
  `major_id` bigint(20) unsigned DEFAULT NULL,
  `major_degree_level_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `time_slots_id` bigint(20) unsigned DEFAULT NULL,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `shift_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `teacher_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `batch` bigint(20) unsigned DEFAULT NULL COMMENT 'Batch number 1,2,3',
  `year_level` enum('1','2','3','4') DEFAULT NULL COMMENT 'ឆ្នាំសិក្សា (ឆ្នាំទី១,២,៣...)',
  `generation_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetables_major_id_foreign` (`major_id`),
  KEY `timetables_major_degree_level_id_foreign` (`major_degree_level_id`),
  KEY `timetables_academic_year_id_foreign` (`academic_year_id`),
  KEY `timetables_time_slots_id_foreign` (`time_slots_id`),
  KEY `timetables_room_id_foreign` (`room_id`),
  KEY `timetables_shift_id_foreign` (`shift_id`),
  KEY `timetables_subject_id_foreign` (`subject_id`),
  KEY `timetables_teacher_id_foreign` (`teacher_id`),
  KEY `timetables_semester_id_foreign` (`semester_id`),
  KEY `timetables_generation_id_foreign` (`generation_id`),
  CONSTRAINT `timetables_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_generation_id_foreign` FOREIGN KEY (`generation_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetables_major_id_foreign` FOREIGN KEY (`major_id`) REFERENCES `majors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `study_shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetables_time_slots_id_foreign` FOREIGN KEY (`time_slots_id`) REFERENCES `time_slots` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `tuition_fees`
-- -----------------------------------------------------
CREATE TABLE `tuition_fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `major_degree_level_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `year_level` int(11) NOT NULL COMMENT 'ឆ្នាំទី (1, 2, 3, 4, ...)',
  `fee_amount` decimal(12,2) NOT NULL COMMENT 'តម្លៃសិក្សាគោល',
  `description` text DEFAULT NULL COMMENT 'ការពិពណ៌នាបន្ថែម',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'ស្ថានភាព',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tuition_fees_unique_constraint` (`major_degree_level_id`,`academic_year_id`,`year_level`),
  KEY `tuition_fees_academic_year_id_foreign` (`academic_year_id`),
  CONSTRAINT `tuition_fees_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tuition_fees_major_degree_level_id_foreign` FOREIGN KEY (`major_degree_level_id`) REFERENCES `major_degree_levels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `user_information`
-- -----------------------------------------------------
CREATE TABLE `user_information` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះ ដើមខ្មែរ',
  `last_name` varchar(255) DEFAULT NULL COMMENT 'នាម ខ្មែរ',
  `latin_first_name` varchar(255) DEFAULT NULL COMMENT 'ឈ្មោះ ដើមឡាតាំង',
  `latin_last_name` varchar(255) DEFAULT NULL COMMENT 'នាម ឡាតាំង',
  `gender` enum('male','female','other') DEFAULT NULL COMMENT 'ភេទ',
  `dob` date DEFAULT NULL COMMENT 'ថ្ងៃ ខែ ឆ្នាំកំណើត',
  `profession` varchar(255) DEFAULT NULL COMMENT 'មុខរបរ',
  `phone` varchar(255) DEFAULT NULL COMMENT 'ទូរស័ព្ទ',
  `avatar` varchar(255) DEFAULT NULL COMMENT 'ប្រវត្តិរូប',
  `cover` varchar(255) DEFAULT NULL COMMENT 'រូបភាពគម្រប',
  `mom_user_information_id` bigint(20) unsigned DEFAULT NULL,
  `dad_user_information_id` bigint(20) unsigned DEFAULT NULL,
  `birth_address_id` bigint(20) unsigned DEFAULT NULL,
  `current_address_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_information_user_id_unique` (`user_id`),
  KEY `user_information_mom_user_information_id_foreign` (`mom_user_information_id`),
  KEY `user_information_dad_user_information_id_foreign` (`dad_user_information_id`),
  KEY `user_information_birth_address_id_foreign` (`birth_address_id`),
  KEY `user_information_current_address_id_foreign` (`current_address_id`),
  CONSTRAINT `user_information_birth_address_id_foreign` FOREIGN KEY (`birth_address_id`) REFERENCES `addresses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `user_information_current_address_id_foreign` FOREIGN KEY (`current_address_id`) REFERENCES `addresses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `user_information_dad_user_information_id_foreign` FOREIGN KEY (`dad_user_information_id`) REFERENCES `user_information` (`id`) ON DELETE SET NULL,
  CONSTRAINT `user_information_mom_user_information_id_foreign` FOREIGN KEY (`mom_user_information_id`) REFERENCES `user_information` (`id`) ON DELETE SET NULL,
  CONSTRAINT `user_information_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `user_notifications`
-- -----------------------------------------------------
CREATE TABLE `user_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `notification_id` bigint(20) unsigned NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'អាន ឬមិនទាន់អាន',
  `send_status` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'ផ្ញើ ឬមិនទាន់ផ្ញើ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_notifications_user_id_foreign` (`user_id`),
  KEY `user_notifications_notification_id_foreign` (`notification_id`),
  CONSTRAINT `user_notifications_notification_id_foreign` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `users`
-- -----------------------------------------------------
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `notify_telegram` tinyint(1) NOT NULL DEFAULT 1,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_system` tinyint(1) NOT NULL DEFAULT 1,
  `notify_login_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_login_telegram` tinyint(1) NOT NULL DEFAULT 1,
  `notify_login_system` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `two_factor_code` varchar(255) DEFAULT NULL,
  `two_factor_expires_at` datetime DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table structure for `wallets`
-- -----------------------------------------------------
CREATE TABLE `wallets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wallets_user_id_unique` (`user_id`),
  CONSTRAINT `wallets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
