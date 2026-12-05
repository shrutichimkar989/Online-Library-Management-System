-- =======================================================================
-- Online Library Management System
-- The New English Primary and Secondary School, Hupari, Maharashtra, India
-- Academic Project developed by SY IT Students
-- Database Schema and Sample Data
-- =======================================================================

CREATE DATABASE IF NOT EXISTS `school_library` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `school_library`;

-- Drop tables if existing (in reverse order of foreign keys)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `book_issues`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `admins`;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------
-- Table structure for `admins`
-- -----------------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Table structure for `students`
-- -----------------------------------------------------------------------
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(50) NOT NULL UNIQUE COMMENT 'School Roll or Registration Number',
  `full_name` VARCHAR(100) NOT NULL,
  `class_name` VARCHAR(50) NOT NULL COMMENT 'e.g. Class 9th A, Class 10th B',
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Table structure for `books`
-- -----------------------------------------------------------------------
CREATE TABLE `books` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `book_code` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Unique Library accession / shelf code',
  `title` VARCHAR(200) NOT NULL,
  `author` VARCHAR(150) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `publisher` VARCHAR(150) DEFAULT NULL,
  `total_copies` INT NOT NULL DEFAULT 1,
  `available_copies` INT NOT NULL DEFAULT 1,
  `description` TEXT DEFAULT NULL,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `chk_copies` CHECK (`available_copies` >= 0 AND `available_copies` <= `total_copies`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Table structure for `book_issues`
-- -----------------------------------------------------------------------
CREATE TABLE `book_issues` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `book_id` INT NOT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE DEFAULT NULL,
  `status` ENUM('issued', 'returned') NOT NULL DEFAULT 'issued',
  `fine_amount` DECIMAL(8,2) DEFAULT 0.00 COMMENT 'Proposed rule: Rs 2 per day overdue',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_issues_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_issues_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_issues_status` (`status`),
  INDEX `idx_issues_due` (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =======================================================================
-- Sample Seed Data
-- Passwords below are encrypted with PHP password_hash(..., PASSWORD_BCRYPT):
-- Admin default:    admin / admin123
-- Student defaults: aarav / student123, sakshi / student123, rohit / student123
-- =======================================================================

-- Admins
INSERT INTO `admins` (`id`, `username`, `password`, `full_name`, `email`) VALUES
(1, 'admin', '$2y$10$CLS12v3oJMxAm5iEyl4wh.NfXXa7vjTmJ0aK3BnEqPnd.TLivhMiC', 'School Head Librarian', 'librarian@newenglishschool.edu.in');

-- Students
INSERT INTO `students` (`id`, `student_id`, `full_name`, `class_name`, `username`, `password`, `phone`) VALUES
(1, 'STU-1001', 'Aarav Patil', 'Class 9th A', 'aarav', '$2y$10$kWHzum0db3y5SB67SiX3/upKEP2Ox/B6uyB15GQBUYfSAW8kiSZaG', '9876543210'),
(2, 'STU-1002', 'Sakshi Kadam', 'Class 10th B', 'sakshi', '$2y$10$kWHzum0db3y5SB67SiX3/upKEP2Ox/B6uyB15GQBUYfSAW8kiSZaG', '9876543211'),
(3, 'STU-1003', 'Rohit Shinde', 'Class 8th C', 'rohit', '$2y$10$kWHzum0db3y5SB67SiX3/upKEP2Ox/B6uyB15GQBUYfSAW8kiSZaG', '9876543212');

-- Sample Books across 9 required school curriculum categories
INSERT INTO `books` (`id`, `book_code`, `title`, `author`, `category`, `publisher`, `total_copies`, `available_copies`, `description`, `cover_image`) VALUES
-- 1. English
(1, 'BK-ENG-001', 'Wings of Fire (Student Edition)', 'Dr. A.P.J. Abdul Kalam', 'English', 'Universities Press', 5, 4, 'Inspiring autobiography of India\'s Missile Man and former President, specially adapted for young school scholars.', 'images/book_wings_of_fire.jpg'),
(2, 'BK-ENG-002', 'Treasure Island', 'Robert Louis Stevenson', 'English', 'Penguin Classics', 4, 4, 'Classic adventure novel narrating tales of buccaneers, buried gold, and the memorable Long John Silver.', 'images/book_treasure_island.jpg'),
(3, 'BK-ENG-003', 'High School English Grammar & Composition', 'Wren & Martin', 'English', 'S. Chand Publishing', 6, 5, 'The trusted standard textbook for mastering fundamental English grammar, syntax, and essay writing.', 'images/book_grammar.jpg'),

-- 2. Marathi
(4, 'BK-MAR-001', 'श्यामची आई (Shyamchi Aai)', 'साने गुरुजी (Sane Guruji)', 'Marathi', 'Continental Prakashan', 8, 8, 'महाराष्ट्रातील घराघरात पोहोचलेली आणि मातृप्रेमाचा आदर्श देणारी अजरामर कादंबरी.', 'images/book_shyamchi_aai.jpg'),
(5, 'BK-MAR-002', 'छावा (Chhava)', 'शिवाजी सावंत (Shivaji Sawant)', 'Marathi', 'Continental Prakashan', 5, 5, 'छत्रपती संभाजी महाराजांच्या देदीप्यमान आणि पराक्रमी जीवनावरील श्रेष्ठ ऐतिहासिक कादंबरी.', 'images/book_chhava.jpg'),
(6, 'BK-MAR-003', 'अग्निपंख (Agnipankh - Marathi Edition)', 'डॉ. ए. पी. जे. अब्दुल कलाम', 'Marathi', 'Manovikas Prakashan', 4, 4, 'डॉ. कलामांच्या जीवनाचा प्रेरणादायी प्रवास मराठी विद्यार्थ्यांसाठी सहज सोप्या भाषेत.', 'images/book_agnipankh.jpg'),

-- 3. Hindi
(7, 'BK-HIN-001', 'गोदान (Godan)', 'मुंशी प्रेमचंद (Munshi Premchand)', 'Hindi', 'Rajkamal Prakashan', 5, 5, 'भारतीय ग्रामीण जीवन, शेती आणि सामाजिक संघर्षाचे यथार्थ दर्शन घडवणारी महान हिंदी कादंबरी.', 'images/book_godan.jpg'),
(8, 'BK-HIN-002', 'मधुशाला (Madhushala)', 'हरिवंशराय बच्चन (Harivansh Rai Bachchan)', 'Hindi', 'Rajpal & Sons', 4, 4, 'हिंदी साहित्यातील एक प्रसिद्ध आणि तत्वज्ञानी काव्यात्मक कृती.', 'images/book_madhushala.jpg'),
(9, 'BK-HIN-003', 'पंचतंत्र की प्रसिद्ध कहानियाँ', 'विष्णु शर्मा (Vishnu Sharma)', 'Hindi', 'Manoj Publications', 6, 6, 'जीवनातील मूल्यांची शिकवण देणाऱ्या आणि बुद्धिमत्तेला चालना देणाऱ्या नीतिकथा.', 'images/book_panchatantra.jpg'),

-- 4. Mathematics
(10, 'BK-MAT-001', 'Secondary School Mathematics for Class 9', 'R.S. Aggarwal', 'Mathematics', 'Bharati Bhawan', 6, 6, 'Complete solved examples, geometry exercises, and practical problem sets for 9th grade students.', 'images/book_math9.jpg'),
(11, 'BK-MAT-002', 'Mathematics for Class 10', 'R.D. Sharma', 'Mathematics', 'Dhanpat Rai Publications', 7, 7, 'Comprehensive reference with step-by-step solutions for board exam preparation and algebra concepts.', 'images/book_math10.jpg'),

-- 5. Science
(12, 'BK-SCI-001', 'General Science & Laboratory Experiments', 'Maharashtra State Board', 'Science', 'Balbharati', 8, 7, 'School curriculum textbook covering physics, chemistry, biology, and hands-on lab experiments.', 'images/book_science.jpg'),
(13, 'BK-SCI-002', 'The Boy Who Harnessed the Wind', 'William Kamkwamba', 'Science', 'Dial Books', 3, 3, 'Remarkable true story of how a young student built a windmill to power his village using scrap parts.', 'images/book_wind.jpg'),

-- 6. History
(14, 'BK-HIS-001', 'छत्रपती शिवाजी महाराज: जीवन आणि कार्य', 'वि. का. राजवाडे (V.K. Rajwade)', 'History', 'Shivaji University Press', 5, 5, 'स्वराज्य संकल्पनेचा इतिहास आणि शिवकालीन प्रशासनाची सखोल माहिती देणारा संदर्भ ग्रंथ.', 'images/book_shivaji.jpg'),
(15, 'BK-HIS-002', 'India\'s Struggle for Independence', 'Bipan Chandra', 'History', 'Penguin India', 4, 4, 'Essential history of the Indian freedom movement, national leaders, and modern political awakening.', 'images/book_history.jpg'),

-- 7. Geography
(16, 'BK-GEO-001', 'Our Earth & Maharashtra Geography', 'Maharashtra State Board', 'Geography', 'Balbharati', 6, 6, 'Physical features, climate, soil types, agriculture, and river systems of Maharashtra and India.', 'images/book_geography.jpg'),
(17, 'BK-GEO-002', 'Oxford Student Atlas for India', 'Oxford University Press', 'Geography', 'Oxford University Press', 5, 5, 'Detailed thematic maps, topographic contours, and economic data maps for school students.', 'images/book_atlas.jpg'),

-- 8. Computer Studies
(18, 'BK-COM-001', 'Computer Fundamentals & IT Applications', 'P.K. Sinha', 'Computer Studies', 'BPB Publications', 5, 4, 'Introduction to hardware, operating systems, networking fundamentals, and digital literacy.', 'images/book_computer.jpg'),
(19, 'BK-COM-002', 'Introduction to Coding & Web Technologies for Schools', 'K.S. Mehta', 'Computer Studies', 'TechIndia Press', 5, 5, 'Beginner tutorial introducing HTML, CSS, logical thinking, and foundational programming for young minds.', 'images/book_coding.jpg'),

-- 9. Storybooks
(20, 'BK-STO-001', 'Malgudi Days', 'R.K. Narayan', 'Storybooks', 'Indian Thought Publications', 6, 6, 'Heartwarming and humorous short stories centered around the fictional South Indian town of Malgudi.', 'images/book_malgudi.jpg'),
(21, 'BK-STO-002', 'The Adventures of Tom Sawyer', 'Mark Twain', 'Storybooks', 'Penguin Classics', 4, 4, 'Entertaining classic tale of youth adventures along the Mississippi River.', 'images/book_tomsawyer.jpg');

-- Sample Issue Records:
-- Record 1: Active loan on time (Book 1 to Student 1, Aarav Patil)
INSERT INTO `book_issues` (`id`, `student_id`, `book_id`, `issue_date`, `due_date`, `return_date`, `status`, `fine_amount`, `notes`) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), NULL, 'issued', 0.00, 'Issued for reading project');

-- Record 2: Active loan OVERDUE (Book 3 to Student 2, Sakshi Kadam - due 5 days ago to demonstrate overdue tracking)
INSERT INTO `book_issues` (`id`, `student_id`, `book_id`, `issue_date`, `due_date`, `return_date`, `status`, `fine_amount`, `notes`) VALUES
(2, 2, 3, DATE_SUB(CURDATE(), INTERVAL 19 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL, 'issued', 0.00, 'Reminder sent for grammar test preparation');

-- Record 3: Active loan on time (Book 12 to Student 3, Rohit Shinde)
INSERT INTO `book_issues` (`id`, `student_id`, `book_id`, `issue_date`, `due_date`, `return_date`, `status`, `fine_amount`, `notes`) VALUES
(3, 3, 12, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL, 'issued', 0.00, 'Science practical study');

-- Record 4: Active loan on time (Book 18 to Student 2, Sakshi Kadam)
INSERT INTO `book_issues` (`id`, `student_id`, `book_id`, `issue_date`, `due_date`, `return_date`, `status`, `fine_amount`, `notes`) VALUES
(4, 2, 18, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), NULL, 'issued', 0.00, 'Computer lab reference');

-- Record 5: Returned loan (Book 4 to Student 1, Aarav Patil - returned on time)
INSERT INTO `book_issues` (`id`, `student_id`, `book_id`, `issue_date`, `due_date`, `return_date`, `status`, `fine_amount`, `notes`) VALUES
(5, 1, 4, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'returned', 0.00, 'Returned in good condition');
