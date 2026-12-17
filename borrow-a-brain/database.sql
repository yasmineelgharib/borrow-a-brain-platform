-- ============================================================================
-- Borrow a Brain – Ask a Senior! (New Mansoura University - CS&E)
-- Normalised 3NF MySQL / MariaDB Schema with Foreign Keys & Seed Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `borrow_a_brain`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `borrow_a_brain`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `mentorship_requests`;
DROP TABLE IF EXISTS `answer_votes`;
DROP TABLE IF EXISTS `answers`;
DROP TABLE IF EXISTS `questions`;
DROP TABLE IF EXISTS `expertise`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS TABLE
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('junior', 'senior', 'admin') NOT NULL DEFAULT 'junior',
  `academic_year` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `bio` TEXT NULL,
  `avatar_path` VARCHAR(255) NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. SUBJECTS TABLE
CREATE TABLE `subjects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `academic_year` TINYINT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subjects_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. EXPERTISE TABLE (Many-to-Many: Seniors <-> Subjects)
CREATE TABLE `expertise` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `grade_or_level` VARCHAR(60) NOT NULL,
  `note` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_expertise_user_subject` (`user_id`, `subject_id`),
  CONSTRAINT `fk_expertise_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_expertise_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. QUESTIONS TABLE
CREATE TABLE `questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `body` TEXT NOT NULL,
  `status` ENUM('open', 'answered') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_questions_subject` (`subject_id`),
  KEY `idx_questions_status` (`status`),
  CONSTRAINT `fk_questions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_questions_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ANSWERS TABLE
CREATE TABLE `answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `helpful_votes` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_accepted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_answers_question` (`question_id`),
  CONSTRAINT `fk_answers_question`
    FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_answers_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. ANSWER VOTES TABLE (1 vote per user per answer)
CREATE TABLE `answer_votes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `answer_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vote_answer_user` (`answer_id`, `user_id`),
  CONSTRAINT `fk_votes_answer`
    FOREIGN KEY (`answer_id`) REFERENCES `answers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_votes_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. MENTORSHIP REQUESTS TABLE
CREATE TABLE `mentorship_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `junior_id` INT UNSIGNED NOT NULL,
  `senior_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('pending', 'accepted', 'rejected', 'completed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mentorship_junior` (`junior_id`),
  KEY `idx_mentorship_senior` (`senior_id`),
  CONSTRAINT `fk_mentorship_junior`
    FOREIGN KEY (`junior_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mentorship_senior`
    FOREIGN KEY (`senior_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mentorship_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. REVIEWS TABLE
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mentorship_request_id` INT UNSIGNED NOT NULL,
  `junior_id` INT UNSIGNED NOT NULL,
  `senior_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviews_mentorship` (`mentorship_request_id`),
  CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_reviews_mentorship`
    FOREIGN KEY (`mentorship_request_id`) REFERENCES `mentorship_requests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_junior`
    FOREIGN KEY (`junior_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_senior`
    FOREIGN KEY (`senior_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Admin: Admin@123 | Seniors: Senior@123 | Juniors: Junior@123)
-- ============================================================================

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `academic_year`, `bio`, `avatar_path`, `is_verified`) VALUES
(1, 'Dr. Karim El-Masry', 'admin@nmu.edu.eg', '$2b$12$6oCyDlBMKZORxYU.7buniOShXpgza8a162Rnx9tkSa6vWmRNDtMZW', 'admin', 4, 'Platform Coordinator at the Faculty of Computer Science & Engineering, New Mansoura University.', NULL, 1),
(2, 'Youssef El-Sayed', 'youssef.senior@nmu.edu.eg', '$2b$12$RhPSkKpGQkwtOe8IxrLHLuPA1.ddQhljwgO1zGamZyYCvF02etwkS', 'senior', 4, '4th-year AI & Software Engineering track student. ICPC regionalist and former Data Structures lab mentor. Happy to help freshmen survive pointers and trees!', NULL, 1),
(3, 'Nourhan Tarek', 'nourhan.senior@nmu.edu.eg', '$2b$12$RhPSkKpGQkwtOe8IxrLHLuPA1.ddQhljwgO1zGamZyYCvF02etwkS', 'senior', 3, '3rd-year CS&E student passionate about clean C++ code, Databases, and Calculus problem-solving sessions.', NULL, 1),
(4, 'Omar Abdelrahman', 'omar.senior@nmu.edu.eg', '$2b$12$RhPSkKpGQkwtOe8IxrLHLuPA1.ddQhljwgO1zGamZyYCvF02etwkS', 'senior', 4, 'Senior student specializing in Full-Stack Systems & Operating Systems. Ask me about project teamwork, Git, and track selection.', NULL, 1),
(5, 'Mariam Khaled', 'mariam.senior@nmu.edu.eg', '$2b$12$RhPSkKpGQkwtOe8IxrLHLuPA1.ddQhljwgO1zGamZyYCvF02etwkS', 'senior', 3, '3rd-year Computer Engineering enthusiast focusing on Logic Design, Embedded Systems, and OOP design patterns.', NULL, 0),
(6, 'Salma Hassan', 'salma.junior@nmu.edu.eg', '$2b$12$sktRWAxjhFBP4SW1EbTuue9j4eRN3bG39SHS3ciVpfbbqpCN8TmX2', 'junior', 1, '1st-year CS&E student at NMU learning C++ fundamentals and Logic Design.', NULL, 0),
(7, 'Ahmed Mostafa', 'ahmed.junior@nmu.edu.eg', '$2b$12$sktRWAxjhFBP4SW1EbTuue9j4eRN3bG39SHS3ciVpfbbqpCN8TmX2', 'junior', 2, '2nd-year student exploring Data Structures, OOP, and preparing to choose a 3rd-year track.', NULL, 0),
(8, 'Ziad Mahmoud', 'ziad.junior@nmu.edu.eg', '$2b$12$sktRWAxjhFBP4SW1EbTuue9j4eRN3bG39SHS3ciVpfbbqpCN8TmX2', 'junior', 1, 'Freshman interested in competitive programming and building strong math foundations.', NULL, 0);

INSERT INTO `subjects` (`id`, `name`, `code`, `academic_year`, `semester`) VALUES
(1, 'Programming 1 (Structured C/C++)', 'CSE101', 1, 1),
(2, 'Calculus & Analytic Geometry', 'MTH102', 1, 1),
(3, 'Logic Design & Digital Circuits', 'CSE104', 1, 2),
(4, 'Data Structures & Algorithms', 'CSE201', 2, 1),
(5, 'Object-Oriented Programming', 'CSE204', 2, 1),
(6, 'Database Management Systems', 'CSE208', 2, 2),
(7, 'Operating Systems', 'CSE301', 3, 1),
(8, 'Artificial Intelligence & Track Guide', 'CSE305', 3, 2);

INSERT INTO `expertise` (`user_id`, `subject_id`, `grade_or_level`, `note`) VALUES
(2, 4, 'A+ (98%)', 'Trees, graphs, DP, and lab debugging walkthroughs.'),
(2, 1, 'A+ (97%)', 'Pointers, recursion, and memory tracing from scratch.'),
(2, 8, 'A (94%)', 'Honest advice on AI vs Cybersecurity vs SWE tracks at NMU.'),
(3, 4, 'A (95%)', 'Linked lists, stacks, queues, and big-O analysis.'),
(3, 2, 'A+ (96%)', 'Limits, integration tricks, and past midterm practice.'),
(3, 6, 'A+ (97%)', 'ER diagrams, 3NF normalization, and complex SQL joins.'),
(4, 6, 'A (93%)', 'Schema design and backend PHP/PDO project integration.'),
(4, 7, 'A+ (95%)', 'CPU scheduling, deadlocks, and POSIX threads.'),
(4, 5, 'A (92%)', 'SOLID principles and clean class architecture.'),
(5, 3, 'A+ (96%)', 'K-Maps, flip-flops, and sequential circuit timing.'),
(5, 5, 'A (91%)', 'Polymorphism and Java/C++ OOP projects.');

INSERT INTO `questions` (`id`, `user_id`, `subject_id`, `title`, `body`, `status`) VALUES
(1, 7, 4, 'When should I choose a Linked List over a Dynamic Array (std::vector)?', 'In CSE201 lab this week we implemented both singly linked lists and dynamic arrays. In real projects and exams, how do I decide which one is actually better beyond just O(1) vs O(n)?', 'answered'),
(2, 6, 1, 'Why does my C++ pointer crash with segmentation fault inside a function?', 'I passed an uninitialized pointer to a swap function in Programming 1 and the program exits with code -1073741819. What is happening in memory?', 'answered'),
(3, 8, 3, 'Tips for simplifying 4-variable Karnaugh Maps without missing prime implicants?', 'I keep missing wrap-around groups of 4 on the edges of the K-Map in Logic Design sheets. Is there a reliable checklist seniors use?', 'answered'),
(4, 7, 8, 'AI Track vs Software Engineering Track at NMU — how to decide?', 'I am finishing my 2nd year soon and enjoy both math/ML concepts and building full-stack web apps. Which track gives better internship readiness in Egypt?', 'open'),
(5, 6, 2, 'Best strategy to master Integration by Parts before Calculus midterms?', 'I confuse which part should be u and which should be dv when trigonometric and exponential functions appear together.', 'open');

INSERT INTO `answers` (`id`, `question_id`, `user_id`, `body`, `helpful_votes`, `is_accepted`) VALUES
(1, 1, 2, 'Great question! Even though a linked list has O(1) insertion at the head, modern CPUs favor std::vector because elements sit contiguously in RAM (cache locality). Use vector by default for random access and iteration. Choose a linked list only when you frequently splice/delete nodes in the middle while already holding an iterator or pointer to that node (like an LRU cache).', 4, 1),
(2, 1, 3, 'Also remember memory overhead: every linked list node stores an extra 8-byte pointer on 64-bit systems. For exam questions, always state both time complexity AND cache/memory trade-offs.', 2, 0),
(3, 2, 2, 'An uninitialized pointer holds a random garbage address. Dereferencing it (*ptr) tries to touch memory your OS did not assign to your program, causing a Segmentation Fault. Always initialize pointers with nullptr, or better yet in C++, pass arguments by reference (int& a, int& b) when swapping!', 3, 1),
(4, 3, 5, 'Use the "1s first, largest powers of 2" rule: 1) Always draw the K-map on grid paper and circle isolated 1s first (essential prime implicants). 2) Check corners! The four corners form a single group of 4. 3) Verify every group size is 1, 2, 4, 8, or 16.', 2, 1),
(5, 4, 4, 'If you love shipping products and internships during 3rd year, Software Engineering skills (databases, APIs, testing) open doors very fast in the Egyptian market. You can still take AI electives and do an ML graduation project later!', 1, 0);

INSERT INTO `answer_votes` (`answer_id`, `user_id`) VALUES
(1, 6), (1, 7), (1, 8), (1, 3),
(2, 7), (2, 8),
(3, 6), (3, 7), (3, 8),
(4, 8), (4, 6),
(5, 7);

INSERT INTO `mentorship_requests` (`id`, `junior_id`, `senior_id`, `subject_id`, `message`, `status`) VALUES
(1, 7, 2, 4, 'Hi Youssef! Could we do a 30-minute walkthrough on Binary Search Trees and recursion before next week''s CSE201 quiz?', 'completed'),
(2, 6, 3, 2, 'Hello Nourhan, I need help solving past Calculus midterm integration sheets and checking my steps.', 'completed'),
(3, 8, 5, 3, 'Hi Mariam! Would you review my 4-bit adder simulation in Logisim and check my K-Map simplifications?', 'accepted'),
(4, 7, 4, 6, 'Hi Omar, I want advice on normalizing our Database Systems project schema to 3NF.', 'pending');

INSERT INTO `reviews` (`mentorship_request_id`, `junior_id`, `senior_id`, `rating`, `comment`) VALUES
(1, 7, 2, 5, 'Youssef drew every pointer step on paper and made BST deletion click in 20 minutes. Super patient and clear!'),
(2, 6, 3, 5, 'Nourhan explained the LIATE rule with 6 solved examples and shared her summary sheet. Saved my midterm!');
