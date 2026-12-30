-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 01:27 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `postify_db`
--
CREATE DATABASE IF NOT EXISTS `postify_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `postify_db`;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`) VALUES
(5, 'Education'),
(1, 'Gaming'),
(6, 'Lifestyle'),
(4, 'Movies'),
(3, 'Music'),
(2, 'Technology');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE IF NOT EXISTS `comments` (
  `comment_id` int(11) NOT NULL AUTO_INCREMENT,
  `content_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `comment_text` text NOT NULL,
  `comment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`comment_id`),
  KEY `content_id` (`content_id`),
  KEY `user_id` (`user_id`),
  KEY `parent_id` (`parent_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`comment_id`, `content_id`, `user_id`, `parent_id`, `comment_text`, `comment_date`) VALUES
(1, 1, 1, NULL, 'This Edit is Fire 🔥', '2025-11-11 06:24:53'),
(2, 2, 1, NULL, 'It\'s Here 🥳🥳', '2025-11-14 08:53:07'),
(3, 5, 1, NULL, '🥳🥳🥳🥳', '2025-11-18 08:40:06'),
(4, 8, 2, NULL, '🥳🥳🥳', '2026-01-11 10:11:17'),
(5, 11, 1, NULL, '👏🏾👏🏾', '2026-01-18 07:56:31'),
(6, 14, 2, NULL, '🔥🔥🔥🔥🔥', '2026-12-29 21:41:17');

-- --------------------------------------------------------

--
-- Table structure for table `comment_likes`
--

CREATE TABLE IF NOT EXISTS `comment_likes` (
  `like_id` int(11) NOT NULL AUTO_INCREMENT,
  `comment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`like_id`),
  UNIQUE KEY `comment_user_like` (`comment_id`,`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `content`
--

CREATE TABLE IF NOT EXISTS `content` (
  `content_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `type` enum('Video','Image','Post') NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT 'default-thumbnail.jpg',
  `views` int(11) NOT NULL DEFAULT 0,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`content_id`),
  KEY `user_id` (`user_id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `content`
--

INSERT INTO `content` (`content_id`, `user_id`, `category_id`, `title`, `description`, `type`, `file_path`, `thumbnail`, `views`, `upload_date`) VALUES
(1, 1, 4, 'The Big 3 x Kendrick Edit', 'This is a Test', 'Video', 'media_1_6912d663ef7a0.mp4', 'thumb_1_6912d663efb1b.jpg', 58, '2025-11-11 06:23:31'),
(2, 1, 1, 'Genshin Impact Anime Trailer #1', 'The first teaser trailer for the Genshin Impact anime #anime #viral #video_game', 'Video', 'media_1_6916ed9c8964d.mp4', 'thumb_1_6916ed9c8a67c.png', 24, '2025-11-14 08:51:40'),
(4, 1, 3, 'Hatsune Miku Edit', '#miku #vocaloid #utaite', 'Video', 'media_1_6916f51fafd39.mp4', 'thumb_1_6916f51fb059b.jpg', 49, '2025-11-14 09:23:43'),
(5, 1, 6, 'New Post from Bali', 'New Post from Bali 🌴🌴🌄\r\nStay tuned for the vlog on Thursday 🥳🍹📷', 'Image', 'media_1_691c30510098e.jpg', 'thumb_1_691c30cc31db2.jpg', 12, '2025-11-18 08:37:37'),
(6, 1, 6, 'Postify Vlogging Marathon', 'Upcoming vlog marathon don\'t miss out on the best vlogs this platform has to offer. With guest vloggers like:\r\nDorisxchi \r\nCoureezy\r\nMissMangoButt \r\nand many more', 'Post', NULL, 'thumb_1_691c3283887ca.jpg', 4, '2025-11-18 08:46:59'),
(8, 1, 4, 'Fire Force Season 3 Part 2 | Official Trailer 2', 'Fire Force Season 3 Part 2 is coming to Crunchyroll this January! Watch Fire Force on Crunchyroll! https://got.cr/cc-ffpv\r\n\r\nABOUT FIRE FORCE\r\nTokyo is burning, and citizens are mysteriously suffering from spontaneous human combustion all throughout the city! Responsible for snuffing out this inferno is the Fire Force, and Shinra is ready to join their fight. Now, as part of Company 8, he’ll use his devil’s footprints to help keep the city from turning to ash! But his past and a burning secret behind the scenes could set everything ablaze.', 'Video', 'media_1_69636fdd176d2.mp4', 'thumb_1_69636fdd1895c.jpg', 8, '2026-01-11 09:39:41'),
(9, 3, 5, 'Inside the IPMC Experience From Inquiry to Career Guidance', 'Take a full walk through of what happens when you step into the IPMC reception for the first time. Follow the journey of a prospective student as she walks in, meets our friendly reception team, fills out her inquiry form, and is guided step by step through the registration process.\r\n\r\nThe video then takes you inside the counselling session, where our counsellor helps her choose the right tech course that aligns with her goals, strengths, and future aspirations.\r\n\r\nThis is how we treat YOU from the moment you walk in. Support, clarity, guidance, and a smooth start to your tech journey. Whether you are new to IT or ready to advance your skills, IPMC is committed to helping you find the perfect path.\r\n\r\nWatch the full experience and see how your own journey could begin.\r\n\r\n\r\nIPMC registration process \r\nIPMC Ghana \r\nIT training\r\nIPMC counselling student journey IPMC\r\n tech career guidance Ghana \r\nIT education Ghana \r\nIPMC admission guide\r\n\r\nYT: IPMC Ghana Insight', 'Video', 'media_3_6964ca679db05.mp4', 'thumb_3_6964ca679e4cb.png', 7, '2026-01-12 10:18:15'),
(10, 3, 5, 'IPMC Offers Groundbreaking Opportunity for Ghanaian Students to Earn UK-Accredited BSc in Computing', 'Breaking News: IPMC Offers Groundbreaking Opportunity for Ghanaian Students to Earn UK-Accredited BSc in Computing Without Leaving Ghana in 3 Years\r\nIPMC has announced a revolutionary educational opportunity for Ghanaian students.\r\nStudents in Ghana can earn a UK-accredited Bachelor of Science (BSc) degree in Computing without leaving the country. This groundbreaking program is designed to be completed in just three years and offers a world-class education right at home.\r\nKey Features of the Initiative:\r\n1. UK-Accredited Computing Degree: Students will earn a BSc degree in Computing accredited by prestigious UK institutions, ensuring international recognition and credibility.\r\n2. Scholarship Opportunities: IPMC is providing a range of scholarships  to make this education accessible. These include full and partial scholarships based on academic merit .\r\n3. State-of-the-Art Facilities: The program will be conducted at IPMC\'s modern facilities equipped with cutting-edge technology, providing an optimal learning environment.\r\n4. Expert Faculty: Courses will be taught by experienced educators and industry professionals, ensuring a high-quality and diverse learning experience.\r\n5. Flexible Learning Options: The curriculum is designed to accommodate the needs of students, with options for both full-time and part-time study, allowing for flexibility in balancing education with other commitments.\r\n6. Career Development Support: IPMC will offer robust career services, including internships, job placement assistance, and networking opportunities with top companies and professionals in the tech industry.\r\n7. Comprehensive Curriculum: The program covers a wide range of subjects in computing, ensuring a well-rounded education that equips students with the skills needed to succeed in the global job market.\r\nBenefits for Students:\r\n• World-Class Education: Gain a top-tier computing education without the cost and hassle of studying abroad.\r\n• Career-Ready Skills: Develop the technical and professional skills required to excel in the fast-growing field of computing.\r\n• Networking Opportunities: Connect with industry leaders and peers, opening doors to future career opportunities.\r\n\r\n#softwareengineering  #DeveloperInterview #CodingJourney #TechInsights #ProgrammingChallenges #CodeCraftsmanship #TeamCollaboration #ProfessionalDevelopment #TechTalk #InspirationInProgress #FutureofTech #SoftwareDevelopment #ProblemSolving #TeamworkInTech #ContinuousLearning #CareerInTech #CodingCommunity #SoftwareDeveloper #TechEnthusiast', 'Video', 'media_3_6964cf6a862ba.mp4', 'thumb_3_6964cf6a868d7.png', 1, '2026-01-12 10:39:38'),
(11, 3, 5, 'My IT Journey Challenges, Projects & Future Goals  Student Interview', '#TechJourney #ITStudent #FutureInTech\r\nIn this video, I share my journey into the world of IT—how I got started, the challenges I’ve faced, and my biggest achievements so far. From my academic experience to my future goals in tech, I’ll give you insights into what it’s like to be an IT student. If you’re thinking about a career in IT or just curious about the field, this video is for you!\r\n\r\n🔹 What inspired me to pursue IT\r\n🔹 My favorite courses and projects\r\n🔹 Challenges and how I overcame them\r\n🔹 My future goals in tech\r\n🔹 Advice for aspiring IT professionals\r\n\r\nDon’t forget to like, comment, and subscribe for more content on tech and student life!  #ITStudent #TechJourney #FutureInTech', 'Video', 'media_3_6964d000034ad.mp4', 'thumb_3_6964d0000391e.png', 6, '2026-01-12 10:42:08'),
(12, 3, 5, 'Degree in Computing and Business Management', '#ITCareer #BusinessManagement #DegreeProgram\r\nAdvance Your Career with a Degree in Computing and Business Management! \r\nAre you ready to step into the fast-growing world of IT and business? Our 3-year degree program in Computing with Business Management is tailored for aspiring professionals like you!\r\n\r\n📚 What We Offer:\r\n✅ Levels 3 to 6: From foundational courses to advanced degrees.\r\n✅ Eligibility: WASSCE Credit Passes or NCC Foundation Certification.\r\n✅ Certifications from NCC and IPMC University College, culminating in a BSc in Computing from Greenwich University, London.\r\n\r\n🎯 Why Choose Us?\r\n✔ Build essential IT and business management skills.\r\n✔ Start even without the usual entry criteria through our Level 3 foundation program.\r\n\r\n✔ Open doors to exciting career opportunities or upskill for career growth.\r\n📞 Enroll Now: Call 0243585802 today to secure your spot!\r\n\r\nVisit our website : https://www.ipmctraining.com\r\n\r\n💻 Your Journey Starts Here\r\nDon’t wait to achieve your dreams—take the first step now. Join us and shape your future in IT and business management!\r\n#ITCareer #BusinessManagement #DegreeProgram #StudyComputing #UpskillNow', 'Video', 'media_3_6964d0dc07057.mp4', 'thumb_3_6964d0dc074e8.png', 11, '2026-01-12 10:45:48'),
(14, 2, 5, 'How I Wish I was Taught', 'Data Structures Explained for Beginners', 'Video', 'media_2_6b3423cca14a6.mp4', 'thumb_2_6b3423cca22a7.png', 5, '2026-12-29 21:19:08');

-- --------------------------------------------------------

--
-- Table structure for table `followers`
--

CREATE TABLE IF NOT EXISTS `followers` (
  `follow_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'The user who is following',
  `creator_id` int(11) NOT NULL COMMENT 'The creator being followed',
  `followed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`follow_id`),
  UNIQUE KEY `user_creator_follow` (`user_id`,`creator_id`),
  KEY `creator_id` (`creator_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `followers`
--

INSERT INTO `followers` (`follow_id`, `user_id`, `creator_id`, `followed_at`) VALUES
(9, 2, 1, '2026-01-10 21:55:17'),
(10, 2, 3, '2026-01-18 06:01:05'),
(11, 1, 3, '2026-01-18 10:38:06');

-- --------------------------------------------------------

--
-- Table structure for table `likes`
--

CREATE TABLE IF NOT EXISTS `likes` (
  `like_id` int(11) NOT NULL AUTO_INCREMENT,
  `content_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `like_type` enum('like','dislike') NOT NULL,
  PRIMARY KEY (`like_id`),
  UNIQUE KEY `content_user_like` (`content_id`,`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `likes`
--

INSERT INTO `likes` (`like_id`, `content_id`, `user_id`, `like_type`) VALUES
(1, 1, 1, 'like'),
(2, 5, 1, 'like'),
(3, 4, 1, 'like'),
(5, 4, 2, 'like'),
(7, 5, 2, 'like'),
(8, 14, 2, 'like');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE IF NOT EXISTS `messages` (
  `message_id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`message_id`),
  KEY `sender_id` (`sender_id`),
  KEY `recipient_id` (`recipient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`message_id`, `sender_id`, `recipient_id`, `message_text`, `is_read`, `sent_at`) VALUES
(1, 2, 3, 'Hi', 1, '2026-01-18 06:11:31'),
(2, 3, 2, 'Hi', 1, '2026-01-18 07:00:15'),
(3, 2, 1, 'Hi', 1, '2026-01-18 07:52:36'),
(4, 1, 2, 'Hey', 0, '2026-01-18 07:53:48');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `content_id` int(11) DEFAULT NULL,
  `type` enum('like','comment','view','new_upload','follow','message') NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `recipient_id` (`recipient_id`),
  KEY `sender_id` (`sender_id`),
  KEY `content_id` (`content_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `recipient_id`, `sender_id`, `content_id`, `type`, `is_read`, `created_at`) VALUES
(1, 1, 2, 4, 'like', 1, '2026-01-10 09:48:02'),
(2, 1, 2, 4, 'like', 1, '2026-01-10 10:05:08'),
(3, 1, 2, 5, 'like', 1, '2026-01-10 10:05:27'),
(4, 1, 2, NULL, 'follow', 1, '2026-01-10 21:40:18'),
(5, 1, 2, NULL, 'follow', 1, '2026-01-10 21:55:17'),
(6, 1, 2, 5, 'like', 1, '2026-01-11 00:17:42'),
(8, 2, 1, 8, 'new_upload', 1, '2026-01-11 09:39:41'),
(9, 1, 2, 8, 'comment', 1, '2026-01-11 10:11:17'),
(10, 3, 2, NULL, 'follow', 1, '2026-01-18 06:01:05'),
(11, 2, 3, NULL, 'message', 1, '2026-01-18 07:00:15'),
(12, 1, 2, NULL, 'message', 1, '2026-01-18 07:52:36'),
(13, 2, 1, NULL, 'message', 1, '2026-01-18 07:53:48'),
(14, 3, 1, 11, 'comment', 1, '2026-01-18 07:56:31'),
(15, 3, 1, NULL, 'follow', 1, '2026-01-18 10:38:06');

-- --------------------------------------------------------

--
-- Table structure for table `playlists`
--

CREATE TABLE IF NOT EXISTS `playlists` (
  `playlist_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('Playlist','Collection') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`playlist_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `playlists`
--

INSERT INTO `playlists` (`playlist_id`, `user_id`, `title`, `description`, `type`, `created_at`) VALUES
(1, 1, 'Anime Edits', 'A Playlist dedicated to Anime edits', 'Playlist', '2026-01-10 18:48:02'),
(2, 3, 'IPMC Education Playlist', 'IPMC Education Playlist', 'Playlist', '2026-01-12 10:46:48');

-- --------------------------------------------------------

--
-- Table structure for table `playlist_items`
--

CREATE TABLE IF NOT EXISTS `playlist_items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `playlist_id` int(11) NOT NULL,
  `content_id` int(11) NOT NULL,
  `order_index` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `playlist_content` (`playlist_id`,`content_id`),
  KEY `content_id` (`content_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `playlist_items`
--

INSERT INTO `playlist_items` (`item_id`, `playlist_id`, `content_id`, `order_index`) VALUES
(1, 1, 1, 0),
(2, 1, 2, 0),
(3, 1, 4, 0),
(4, 2, 9, 0),
(5, 2, 10, 0),
(6, 2, 11, 0),
(7, 2, 12, 0);

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE IF NOT EXISTS `reports` (
  `report_id` int(11) NOT NULL AUTO_INCREMENT,
  `content_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `report_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','resolved') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`report_id`),
  KEY `content_id` (`content_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `fName` varchar(50) NOT NULL,
  `lName` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hashed` varchar(255) NOT NULL,
  `role` enum('Viewer','Creator','Administrator') NOT NULL DEFAULT 'Viewer',
  `profile_image` varchar(255) DEFAULT 'default-avatar.png',
  `bio` text DEFAULT NULL,
  `banner_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `fName`, `lName`, `email`, `password_hashed`, `role`, `profile_image`, `bio`, `banner_image`, `created_at`) VALUES
(1, 'Justin', 'Boakye-Yiadom', 'justinboakye1@gmail.com', '$2y$10$fn2hfICDs2fmMV8Hd/1OBOfdzulMmrf/6TqKK17gORXRsDldZw0RC', 'Administrator', 'avatar_1_6912d5add1bc5.png', 'Hello I am Justin and I will be the king of the pirates!', 'banner_1_696cc2fbd02d3.jpg', '2025-11-11 06:18:50'),
(2, 'Justin', 'Boakye-Yiadom', 'justinboakye3@gmail.com', '$2y$10$39NOWAK6EZjgrD4PQi.Xsu0fKDZ5PwByDKJssJqrn.cyGpH4HnOvG', 'Administrator', 'avatar_2_695d51cde4a0c.jpg', '強く働きかけて!', 'banner_2_696cc34e8cca4.jpg', '2025-11-11 06:25:57'),
(3, 'IPMC', 'NCC', 'TRAINING@IPMCGHANA.COM', '$2y$10$xJ/cA8jrotLrTn.Qo7KVQ.9ioOWbDJBPMFS13v1znj0CcmxndtDki', 'Creator', 'avatar_3_6964c8f1a5bba.png', 'IPMC Training Ghana', 'banner_3_696cbfcb7bb19.png', '2026-01-12 10:09:23'),
(4, 'Justin', 'Boakye-Yiadom', 'justinboakye4@gmail.com', '$2y$10$gtv8qFr9qUgnn8IEnBjgxucz/gz/EBORdP3NmbttPyzd6Rip6ydAO', 'Viewer', 'avatar_4_696cc2ab1c75c.jpg', '', 'banner_4_696cc27ca93a1.jpg', '2026-01-18 11:22:36');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`comment_id`) ON DELETE CASCADE;

--
-- Constraints for table `comment_likes`
--
ALTER TABLE `comment_likes`
  ADD CONSTRAINT `comment_likes_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`comment_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comment_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `content`
--
ALTER TABLE `content`
  ADD CONSTRAINT `content_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `content_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `followers`
--
ALTER TABLE `followers`
  ADD CONSTRAINT `followers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `followers_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `likes`
--
ALTER TABLE `likes`
  ADD CONSTRAINT `likes_ibfk_1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_3` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`) ON DELETE CASCADE;

--
-- Constraints for table `playlists`
--
ALTER TABLE `playlists`
  ADD CONSTRAINT `playlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `playlist_items`
--
ALTER TABLE `playlist_items`
  ADD CONSTRAINT `playlist_items_ibfk_1` FOREIGN KEY (`playlist_id`) REFERENCES `playlists` (`playlist_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `playlist_items_ibfk_2` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
