-- Script d'installation pour EduConnect
-- Base de données MySQL

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS `educonnect` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `educonnect`;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_type` enum('student','teacher') NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) UNIQUE NOT NULL,
  `password` varchar(255) NOT NULL,
  `student_number` varchar(50) UNIQUE NOT NULL,
  `filiere` varchar(100) NOT NULL,
  `payment_receipt` varchar(255) DEFAULT NULL,
  `is_verified` boolean DEFAULT FALSE,
  `is_admin` boolean DEFAULT FALSE,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_student_number` (`student_number`),
  KEY `idx_filiere` (`filiere`),
  KEY `idx_user_type` (`user_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des cours
CREATE TABLE IF NOT EXISTS `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `filiere` varchar(100) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `subject_type` enum('cours_magistral','td','tp') NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `teacher_id` int(11) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teacher` (`teacher_id`),
  KEY `idx_filiere_year_semester` (`filiere`, `year`, `semester`),
  KEY `idx_subject_type` (`subject_type`),
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des notes
CREATE TABLE IF NOT EXISTS `grades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `session_type` enum('controle_continu','session_normale','session_rattrapage') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_course` (`course_id`),
  KEY `idx_teacher` (`teacher_id`),
  KEY `idx_year_semester_session` (`year`, `semester`, `session_type`),
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des emplois du temps
CREATE TABLE IF NOT EXISTS `schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday') NOT NULL,
  `filiere` varchar(100) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teacher` (`teacher_id`),
  KEY `idx_filiere_year_semester` (`filiere`, `year`, `semester`),
  KEY `idx_day_time` (`day_of_week`, `start_time`),
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des messages du forum
CREATE TABLE IF NOT EXISTS `forum_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `filiere` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_filiere` (`filiere`),
  KEY `idx_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('course','grade','schedule','general') NOT NULL,
  `is_read` boolean DEFAULT FALSE,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des fichiers partagés
CREATE TABLE IF NOT EXISTS `shared_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `filiere` varchar(100) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_filiere` (`filiere`),
  KEY `idx_created_at` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des matières
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `code` varchar(20) NOT NULL,
  `filiere` varchar(100) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_filiere_year_semester` (`filiere`, `year`, `semester`),
  KEY `idx_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insérer des données de test

-- Utilisateur administrateur
INSERT INTO `users` (`user_type`, `first_name`, `last_name`, `email`, `password`, `student_number`, `filiere`, `is_verified`, `is_admin`) VALUES
('teacher', 'Admin', 'System', 'admin@educonnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN001', 'informatique', TRUE, TRUE);

-- Utilisateur enseignant de test
INSERT INTO `users` (`user_type`, `first_name`, `last_name`, `email`, `password`, `student_number`, `filiere`, `is_verified`) VALUES
('teacher', 'Jean', 'Dupont', 'jean.dupont@educonnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'TEACH001', 'informatique', TRUE);

-- Utilisateur étudiant de test
INSERT INTO `users` (`user_type`, `first_name`, `last_name`, `email`, `password`, `student_number`, `filiere`, `is_verified`) VALUES
('student', 'Marie', 'Martin', 'marie.martin@educonnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'STUD001', 'informatique', TRUE);

-- Matières de test pour informatique
INSERT INTO `subjects` (`name`, `code`, `filiere`, `year`, `semester`) VALUES
('Programmation Web', 'WEB101', 'informatique', 2024, 1),
('Base de Données', 'DB101', 'informatique', 2024, 1),
('Algorithmique', 'ALG101', 'informatique', 2024, 1),
('Systèmes d\'Information', 'SI101', 'informatique', 2024, 1),
('Réseaux Informatiques', 'RES101', 'informatique', 2024, 1),
('Intelligence Artificielle', 'IA101', 'informatique', 2024, 2),
('Sécurité Informatique', 'SEC101', 'informatique', 2024, 2),
('Développement Mobile', 'MOB101', 'informatique', 2024, 2);

-- Matières de test pour mathématiques
INSERT INTO `subjects` (`name`, `code`, `filiere`, `year`, `semester`) VALUES
('Analyse Mathématique', 'ANAL101', 'mathematiques', 2024, 1),
('Algèbre Linéaire', 'ALG101', 'mathematiques', 2024, 1),
('Probabilités', 'PROB101', 'mathematiques', 2024, 1),
('Statistiques', 'STAT101', 'mathematiques', 2024, 2),
('Calcul Différentiel', 'CALC101', 'mathematiques', 2024, 2);

-- Matières de test pour physique
INSERT INTO `subjects` (`name`, `code`, `filiere`, `year`, `semester`) VALUES
('Mécanique', 'MEC101', 'physique', 2024, 1),
('Électricité', 'ELEC101', 'physique', 2024, 1),
('Thermodynamique', 'THERM101', 'physique', 2024, 1),
('Optique', 'OPT101', 'physique', 2024, 2),
('Physique Quantique', 'QUANT101', 'physique', 2024, 2);

-- Message de bienvenue sur le forum
INSERT INTO `forum_messages` (`user_id`, `filiere`, `subject`, `message`) VALUES
(1, 'informatique', 'Bienvenue sur EduConnect !', 'Bienvenue sur la plateforme EduConnect ! Ce forum est dédié aux discussions entre étudiants et enseignants de la filière informatique. N\'hésitez pas à poser vos questions et partager vos connaissances.');

-- Notification de bienvenue
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`) VALUES
(3, 'Bienvenue sur EduConnect', 'Votre compte a été créé avec succès. Explorez toutes les fonctionnalités de la plateforme !', 'general');

-- Afficher un message de confirmation
SELECT 'Installation terminée avec succès !' as message;
SELECT 'Comptes de test créés :' as info;
SELECT 'Admin: admin@educonnect.com / password' as admin_account;
SELECT 'Enseignant: jean.dupont@educonnect.com / password' as teacher_account;
SELECT 'Étudiant: marie.martin@educonnect.com / password' as student_account;