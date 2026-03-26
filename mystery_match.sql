-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 26, 2026 at 04:00 PM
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
-- Database: `mystery_match`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('super_admin','admin','moderator') DEFAULT 'admin',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password`, `email`, `full_name`, `role`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'admin@mysterymatch.com', 'Super Admin', 'super_admin', 1, '2026-03-26 14:45:56', '2026-03-26 14:39:02');

-- --------------------------------------------------------

--
-- Table structure for table `ai_bots`
--

CREATE TABLE `ai_bots` (
  `id` int(11) NOT NULL,
  `bot_name` varchar(50) NOT NULL,
  `bot_gender` enum('male','female') NOT NULL,
  `personality` text DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `interests` text DEFAULT NULL,
  `greeting` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ai_bots`
--

INSERT INTO `ai_bots` (`id`, `bot_name`, `bot_gender`, `personality`, `age`, `interests`, `greeting`, `created_at`) VALUES
(1, 'Alex', 'male', 'Funny and charming', 25, 'music,games,travel', 'Hey! Ready to chat? 😊', '2026-03-26 07:19:31'),
(2, 'James', 'male', 'Serious and intellectual', 28, 'books,philosophy', 'Hello. What interests you?', '2026-03-26 07:19:31'),
(3, 'Sophia', 'female', 'Sweet and caring', 23, 'art,music,animals', 'Hi! How are you today? 💕', '2026-03-26 07:19:31'),
(4, 'Emma', 'female', 'Smart and witty', 26, 'books,writing', 'Ready for a good conversation? 📚', '2026-03-26 07:19:31');

-- --------------------------------------------------------

--
-- Table structure for table `ai_chat_sessions`
--

CREATE TABLE `ai_chat_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bot_id` int(11) NOT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ended_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ai_chat_sessions`
--

INSERT INTO `ai_chat_sessions` (`id`, `user_id`, `bot_id`, `started_at`, `ended_at`) VALUES
(1, 2, 3, '2026-03-26 07:43:50', NULL),
(2, 3, 3, '2026-03-26 07:44:07', NULL),
(3, 3, 1, '2026-03-26 09:49:55', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ai_messages`
--

CREATE TABLE `ai_messages` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `sender` enum('user','bot') NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ai_messages`
--

INSERT INTO `ai_messages` (`id`, `session_id`, `sender`, `message`, `created_at`) VALUES
(1, 1, 'bot', 'Hi! How are you today? 💕', '2026-03-26 07:43:50'),
(2, 2, 'bot', 'Hi! How are you today? 💕', '2026-03-26 07:44:07'),
(3, 2, 'user', 'im all good what about you', '2026-03-26 07:44:19'),
(4, 2, 'bot', 'I\'m Sophia! I\'m 23 years old and I love art. What about you?', '2026-03-26 07:44:19'),
(5, 2, 'user', 'im wazz i love travelling and i love you', '2026-03-26 07:44:43'),
(6, 2, 'bot', 'I really enjoy music! What about you? What are you passionate about? 🎨', '2026-03-26 07:44:43'),
(7, 2, 'user', 'even i do like', '2026-03-26 07:44:55'),
(8, 2, 'bot', 'I\'m curious to know more! What else is on your mind?', '2026-03-26 07:44:55'),
(9, 2, 'user', 'im lonely right now', '2026-03-26 07:45:06'),
(10, 2, 'bot', 'Sending you virtual hugs! 🤗 Let\'s talk about something positive. What\'s something good that happened recently?', '2026-03-26 07:45:06'),
(11, 2, 'user', 'im sad', '2026-03-26 07:45:16'),
(12, 2, 'bot', 'I\'m here to cheer you up! Want to talk about something that makes you happy?', '2026-03-26 07:45:16'),
(13, 2, 'user', 'yes', '2026-03-26 07:45:23'),
(14, 2, 'bot', 'Cool! I\'d love to hear more about your thoughts on that!', '2026-03-26 07:45:23'),
(15, 2, 'user', 'my girlfriend won\'t give me enough time', '2026-03-26 07:45:48'),
(16, 2, 'bot', 'I see! What makes you feel that way?', '2026-03-26 07:45:48'),
(17, 2, 'user', 'like not replying to my text on time', '2026-03-26 07:46:12'),
(18, 2, 'bot', 'I\'m curious to know more! What else is on your mind?', '2026-03-26 07:46:12'),
(19, 2, 'user', 'hello', '2026-03-26 09:50:13'),
(20, 2, 'bot', 'Aww, I love talking with you! You seem like such a genuine person. What\'s something that made you smile today? 💗', '2026-03-26 09:50:15'),
(21, 2, 'user', 'whats your name', '2026-03-26 09:50:27'),
(22, 2, 'bot', 'Aww, I love talking with you! You seem like such a genuine person. What\'s something that made you smile today? 💗', '2026-03-26 09:50:29'),
(23, 2, 'user', 'ji', '2026-03-26 09:50:36'),
(24, 2, 'bot', 'Aww, I love talking with you! You seem like such a genuine person. What\'s something that made you smile today? 💗', '2026-03-26 09:50:38'),
(25, 3, 'user', 'hey', '2026-03-26 09:50:44'),
(26, 3, 'bot', 'Why don\'t scientists trust atoms? Because they make up everything! 😂', '2026-03-26 09:50:46'),
(27, 3, 'user', 'im sad', '2026-03-26 09:50:58'),
(28, 3, 'bot', 'I\'m really sorry you\'re feeling that way. I\'m here for you. Want to talk about what\'s bothering you? 🤗', '2026-03-26 09:51:00'),
(29, 3, 'user', 'my girlfriend didnt pays attention towards me', '2026-03-26 09:51:22'),
(30, 3, 'bot', 'I told my computer I needed a break, now it won\'t stop sending me vacation ads! 💻', '2026-03-26 09:51:24');

-- --------------------------------------------------------

--
-- Table structure for table `anonymous_matches`
--

CREATE TABLE `anonymous_matches` (
  `id` int(11) NOT NULL,
  `user1_id` int(11) NOT NULL,
  `user2_id` int(11) NOT NULL,
  `match_score` int(11) DEFAULT 0,
  `status` enum('pending','accepted','rejected','expired') DEFAULT 'pending',
  `is_revealed` tinyint(1) DEFAULT 0,
  `revealed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `anonymous_matches`
--

INSERT INTO `anonymous_matches` (`id`, `user1_id`, `user2_id`, `match_score`, `status`, `is_revealed`, `revealed_at`, `created_at`) VALUES
(1, 2, 1, 70, 'accepted', 0, NULL, '2026-03-26 07:36:10'),
(2, 2, 3, 50, 'accepted', 0, NULL, '2026-03-26 07:36:10'),
(3, 3, 1, 40, 'accepted', 0, NULL, '2026-03-26 07:37:05'),
(4, 4, 3, 55, 'accepted', 0, NULL, '2026-03-26 07:53:25'),
(5, 4, 2, 50, 'accepted', 0, NULL, '2026-03-26 07:53:25'),
(6, 4, 1, 40, 'accepted', 0, NULL, '2026-03-26 07:53:25'),
(7, 5, 3, 55, 'accepted', 0, NULL, '2026-03-26 08:10:54'),
(8, 5, 4, 55, 'accepted', 0, NULL, '2026-03-26 08:10:54'),
(9, 5, 2, 50, 'accepted', 0, NULL, '2026-03-26 08:10:54'),
(10, 5, 1, 40, 'accepted', 0, NULL, '2026-03-26 08:10:54'),
(11, 3, 6, 100, 'accepted', 0, NULL, '2026-03-26 09:31:26'),
(12, 7, 1, 100, 'accepted', 0, NULL, '2026-03-26 11:46:19');

-- --------------------------------------------------------

--
-- Table structure for table `blocked_users`
--

CREATE TABLE `blocked_users` (
  `id` int(11) NOT NULL,
  `blocker_id` int(11) NOT NULL,
  `blocked_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_swipes`
--

CREATE TABLE `daily_swipes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `swipe_date` date NOT NULL,
  `swipe_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `icebreaker_questions`
--

CREATE TABLE `icebreaker_questions` (
  `id` int(11) NOT NULL,
  `question` text NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `delivered_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `match_id`, `sender_id`, `message`, `is_read`, `created_at`, `delivered_at`, `read_at`) VALUES
(1, 2, 3, 'hey', 1, '2026-03-26 07:50:43', NULL, NULL),
(2, 3, 3, 'hello', 1, '2026-03-26 07:52:04', NULL, NULL),
(3, 5, 4, 'hi', 1, '2026-03-26 07:53:35', NULL, NULL),
(4, 5, 4, 'hello', 1, '2026-03-26 07:54:18', NULL, NULL),
(5, 5, 4, 'how are you', 1, '2026-03-26 07:54:33', NULL, NULL),
(6, 6, 4, 'hello', 1, '2026-03-26 07:56:47', NULL, NULL),
(7, 4, 3, 'hey', 0, '2026-03-26 07:57:58', NULL, NULL),
(8, 3, 3, 'hi', 1, '2026-03-26 07:58:18', NULL, NULL),
(9, 4, 3, 'hello', 0, '2026-03-26 08:00:40', NULL, NULL),
(10, 4, 3, 'oyee', 0, '2026-03-26 08:01:17', NULL, NULL),
(11, 4, 3, 'who are you', 0, '2026-03-26 08:01:43', NULL, NULL),
(12, 4, 3, 'me', 0, '2026-03-26 08:08:02', NULL, NULL),
(13, 7, 5, 'hi', 1, '2026-03-26 08:11:08', NULL, NULL),
(14, 9, 5, 'hello', 1, '2026-03-26 08:25:38', NULL, NULL),
(15, 9, 2, 'Yes', 1, '2026-03-26 08:26:42', NULL, NULL),
(16, 9, 2, 'How are you', 1, '2026-03-26 08:27:11', NULL, NULL),
(17, 9, 5, 'yeah, all good', 1, '2026-03-26 08:27:24', NULL, NULL),
(18, 9, 2, 'Good to hear that', 1, '2026-03-26 08:27:37', NULL, NULL),
(19, 5, 2, 'Hey', 0, '2026-03-26 08:33:58', NULL, NULL),
(20, 2, 2, 'Yes babe', 1, '2026-03-26 08:35:33', NULL, NULL),
(21, 11, 3, 'hey how r u ?', 1, '2026-03-26 09:31:54', NULL, NULL),
(22, 11, 6, 'Hello , im all good', 1, '2026-03-26 09:32:12', NULL, NULL),
(23, 11, 6, 'Hello where r u?', 1, '2026-03-26 09:40:14', NULL, NULL),
(24, 3, 1, 'Hey', 1, '2026-03-26 10:46:32', '2026-03-26 10:46:32', '2026-03-26 10:58:00'),
(25, 12, 7, 'hello', 1, '2026-03-26 11:46:34', '2026-03-26 11:46:34', '2026-03-26 11:46:43'),
(26, 12, 1, 'Yes', 1, '2026-03-26 11:46:57', '2026-03-26 11:46:57', '2026-03-26 11:47:43');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('match','message','reveal_request','reveal_accepted') NOT NULL,
  `content` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `content`, `link`, `is_read`, `created_at`) VALUES
(1, 3, 'match', '✨ It\'s a match! You and MysticWanderer135 both liked each other! Start chatting anonymously!', 'chat.php?user=6&name=MysticWanderer135', 1, '2026-03-26 09:31:26'),
(2, 6, 'match', '✨ It\'s a match! You and MysticStar374 both liked each other! Start chatting anonymously!', 'chat.php?user=3&name=MysticStar374', 0, '2026-03-26 09:31:26'),
(3, 6, 'message', '💬 New message from MysticStar374', 'chat.php?user=3&name=MysticStar374', 0, '2026-03-26 09:31:54'),
(4, 3, 'message', '💬 New message from MysticWanderer135', 'chat.php?user=6&name=MysticWanderer135', 1, '2026-03-26 09:32:12'),
(5, 3, 'message', '💬 New message from MysticWanderer135', 'chat.php?user=6&name=MysticWanderer135', 1, '2026-03-26 09:40:14'),
(6, 3, 'message', '💬 New message from MysticMountain142', 'chat.php?user=1&name=MysticMountain142', 0, '2026-03-26 10:46:32'),
(7, 7, 'match', '✨ It\'s a match! You and MysticMountain142 both liked each other! Start chatting anonymously!', 'chat.php?user=1&name=MysticMountain142', 0, '2026-03-26 11:46:19'),
(8, 1, 'match', '✨ It\'s a match! You and WildWanderer939 both liked each other! Start chatting anonymously!', 'chat.php?user=7&name=WildWanderer939', 0, '2026-03-26 11:46:19'),
(9, 1, 'message', '💬 New message from WildWanderer939', 'chat.php?user=7&name=WildWanderer939', 0, '2026-03-26 11:46:34'),
(10, 7, 'message', '💬 New message from MysticMountain142', 'chat.php?user=1&name=MysticMountain142', 0, '2026-03-26 11:46:57');

-- --------------------------------------------------------

--
-- Table structure for table `preferences`
--

CREATE TABLE `preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `age_min` int(11) DEFAULT 18,
  `age_max` int(11) DEFAULT 30,
  `preferred_gender` enum('male','female','any') DEFAULT 'any',
  `preferred_religion` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `max_distance` int(11) DEFAULT 50 COMMENT 'Maximum distance in kilometers'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `preferences`
--

INSERT INTO `preferences` (`id`, `user_id`, `age_min`, `age_max`, `preferred_gender`, `preferred_religion`, `created_at`, `max_distance`) VALUES
(1, 1, 18, 30, 'any', NULL, '2026-03-26 07:22:11', 50),
(2, 2, 18, 30, 'male', 'Muslim', '2026-03-26 07:28:47', 50),
(3, 3, 18, 20, 'male', 'muslim', '2026-03-26 07:33:14', 50),
(4, 4, 18, 30, 'any', NULL, '2026-03-26 07:53:23', 50),
(5, 5, 18, 30, 'any', NULL, '2026-03-26 08:10:50', 50),
(6, 6, 18, 30, 'any', NULL, '2026-03-26 09:30:12', 50),
(7, 7, 18, 30, 'any', NULL, '2026-03-26 11:18:54', 50),
(8, 8, 18, 30, 'any', '', '2026-03-26 14:27:06', 10);

-- --------------------------------------------------------

--
-- Table structure for table `profiles`
--

CREATE TABLE `profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `anonymous_name` varchar(50) NOT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` enum('male','female','non-binary') DEFAULT 'male',
  `religion` varchar(50) DEFAULT NULL,
  `interests` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `looking_for` enum('male','female','any') DEFAULT 'any',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_visible` tinyint(1) DEFAULT 1,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `location_updated_at` timestamp NULL DEFAULT NULL,
  `is_location_public` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `profiles`
--

INSERT INTO `profiles` (`id`, `user_id`, `anonymous_name`, `age`, `gender`, `religion`, `interests`, `bio`, `looking_for`, `created_at`, `is_visible`, `latitude`, `longitude`, `location_updated_at`, `is_location_public`) VALUES
(1, 1, 'MysticMountain142', 21, 'male', 'Muslim', 'Travel,food', 'I\'m someone who is crazy to talk with strangers ', 'female', '2026-03-26 07:22:11', 1, NULL, NULL, NULL, 1),
(2, 2, 'CalmStar843', 20, 'female', 'Muslim', 'Music, travel ', 'Im I don\'t know ..', 'male', '2026-03-26 07:28:47', 1, NULL, NULL, NULL, 1),
(3, 3, 'MysticStar374', 20, 'male', 'muslim', 'travel', 'im who you dont know ', 'female', '2026-03-26 07:33:14', 1, 13.05111100, 74.96527900, '2026-03-26 10:27:36', 1),
(4, 4, 'GentleWanderer658', 20, 'male', 'muslim', 'travel', 'im u', 'female', '2026-03-26 07:53:23', 1, NULL, NULL, NULL, 1),
(5, 5, 'BraveWolf323', 20, 'female', 'muslim', 'travel', 'queen', 'female', '2026-03-26 08:10:50', 1, NULL, NULL, NULL, 1),
(6, 6, 'MysticWanderer135', 19, 'male', 'Hindu', 'Sprots', 'Im any', 'female', '2026-03-26 09:30:12', 1, NULL, NULL, NULL, 1),
(7, 7, 'WildWanderer939', 20, 'male', 'muslim', 'reading', 'idc', 'female', '2026-03-26 11:18:54', 1, 13.05242500, 74.96926900, '2026-03-26 11:19:03', 1),
(8, 8, 'BoldWanderer257', 21, 'male', 'hindu', 'sports', 'im dick', 'female', '2026-03-26 14:27:06', 1, 13.04182700, 74.96991700, '2026-03-26 14:27:19', 1);

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `reporter_id` int(11) NOT NULL,
  `reported_user_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','reviewed','resolved') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reveal_requests`
--

CREATE TABLE `reveal_requests` (
  `id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reveal_requests`
--

INSERT INTO `reveal_requests` (`id`, `match_id`, `requester_id`, `status`, `requested_at`, `responded_at`) VALUES
(1, 2, 2, 'pending', '2026-03-26 07:36:50', NULL),
(2, 2, 3, 'pending', '2026-03-26 07:37:28', NULL),
(3, 5, 4, 'pending', '2026-03-26 07:56:24', NULL),
(4, 9, 5, 'pending', '2026-03-26 08:28:11', NULL),
(5, 5, 2, 'pending', '2026-03-26 08:28:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `super_likes`
--

CREATE TABLE `super_likes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `used_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `swipes`
--

CREATE TABLE `swipes` (
  `id` int(11) NOT NULL,
  `swiper_id` int(11) NOT NULL,
  `swiped_id` int(11) NOT NULL,
  `swipe_type` enum('like','pass','super_like') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `swipes`
--

INSERT INTO `swipes` (`id`, `swiper_id`, `swiped_id`, `swipe_type`, `created_at`) VALUES
(1, 1, 4, 'pass', '2026-03-26 09:21:26'),
(2, 1, 2, 'like', '2026-03-26 09:21:29'),
(3, 1, 5, 'pass', '2026-03-26 09:21:31'),
(4, 1, 3, 'like', '2026-03-26 09:21:33'),
(5, 3, 5, 'pass', '2026-03-26 09:23:55'),
(6, 3, 1, 'pass', '2026-03-26 09:23:58'),
(7, 3, 2, 'like', '2026-03-26 09:24:02'),
(8, 3, 4, 'pass', '2026-03-26 09:24:04'),
(9, 6, 3, 'like', '2026-03-26 09:30:36'),
(10, 6, 1, 'pass', '2026-03-26 09:30:39'),
(11, 6, 4, 'pass', '2026-03-26 09:30:42'),
(12, 6, 5, 'like', '2026-03-26 09:30:44'),
(13, 6, 2, 'like', '2026-03-26 09:30:46'),
(14, 3, 6, 'like', '2026-03-26 09:31:26'),
(15, 1, 7, 'like', '2026-03-26 11:43:34'),
(16, 1, 6, 'pass', '2026-03-26 11:43:36'),
(17, 7, 3, 'pass', '2026-03-26 11:44:03'),
(18, 7, 6, 'like', '2026-03-26 11:46:17'),
(19, 7, 1, 'like', '2026-03-26 11:46:19'),
(20, 8, 3, 'pass', '2026-03-26 14:27:38'),
(21, 8, 7, 'like', '2026-03-26 14:27:44');

-- --------------------------------------------------------

--
-- Table structure for table `typing_status`
--

CREATE TABLE `typing_status` (
  `id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_typing` tinyint(1) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `typing_status`
--

INSERT INTO `typing_status` (`id`, `match_id`, `user_id`, `is_typing`, `updated_at`) VALUES
(1, 3, 1, 0, '2026-03-26 10:46:37'),
(7, 12, 7, 0, '2026-03-26 11:47:20'),
(9, 12, 1, 1, '2026-03-26 11:46:57');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen` timestamp NULL DEFAULT NULL,
  `is_online` tinyint(1) DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_photo` varchar(255) DEFAULT NULL,
  `verification_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `verification_requested_at` timestamp NULL DEFAULT NULL,
  `verification_approved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `created_at`, `last_seen`, `is_online`, `is_verified`, `verification_photo`, `verification_status`, `verification_requested_at`, `verification_approved_at`) VALUES
(1, 'mohammed@gmail.com', '2b619329e8d2f6f249e5fd2adb0cc5b4', '2026-03-26 07:21:23', '2026-03-26 11:46:57', 1, 1, 'verification_1_1774525485.jpg', 'approved', '2026-03-26 11:44:45', '2026-03-26 14:31:10'),
(2, 'aysha23@gmail.com', '4f8773ec19762a02bd3547d24a3ace78', '2026-03-26 07:28:14', NULL, 0, 0, NULL, NULL, NULL, NULL),
(3, 'mw65412@gmail.com', '23b5579143ed936c31e37f8ce0e7ab37', '2026-03-26 07:32:40', '2026-03-26 11:12:25', 1, 0, NULL, NULL, NULL, NULL),
(4, 'basha2@gmail.com', 'f6606b92d6e970621b19cddbde4de987', '2026-03-26 07:53:09', NULL, 0, 0, NULL, NULL, NULL, NULL),
(5, 'saman@gmail.com', 'e10adc3949ba59abbe56e057f20f883e', '2026-03-26 08:10:32', NULL, 0, 0, NULL, NULL, NULL, NULL),
(6, 'myman@gmail.com', '01cfcd4f6b8770febfb40cb906715822', '2026-03-26 09:29:34', '2026-03-26 10:43:58', 1, 0, NULL, NULL, NULL, NULL),
(7, 'wazz@gmail.com', 'e10adc3949ba59abbe56e057f20f883e', '2026-03-26 11:18:35', '2026-03-26 14:25:55', 1, 1, 'verification_7_1774525357.jpg', 'approved', '2026-03-26 11:42:37', '2026-03-26 11:44:52'),
(8, 'balaji@gmail.com', 'dfc3be9ec93ee1aaac492925ef4e8924', '2026-03-26 14:26:28', '2026-03-26 14:32:32', 1, 1, 'verification_8_1774535316.jpg', 'approved', '2026-03-26 14:28:36', '2026-03-26 14:31:20');

-- --------------------------------------------------------

--
-- Table structure for table `verification_requests`
--

CREATE TABLE `verification_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `photo_path` varchar(255) NOT NULL,
  `pose_type` varchar(50) DEFAULT 'selfie',
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `verification_requests`
--

INSERT INTO `verification_requests` (`id`, `user_id`, `photo_path`, `pose_type`, `status`, `admin_notes`, `requested_at`, `reviewed_at`) VALUES
(2, 7, 'verification_7_1774525357.jpg', 'Thumbs Up', 'approved', 'good boi', '2026-03-26 11:42:37', '2026-03-26 11:44:52'),
(3, 1, 'verification_1_1774525485.jpg', 'Heart Hands', 'approved', '', '2026-03-26 11:44:45', '2026-03-26 14:31:10'),
(4, 8, 'verification_8_1774535316.jpg', 'Heart Hands', 'approved', '', '2026-03-26 14:28:36', '2026-03-26 14:31:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `ai_bots`
--
ALTER TABLE `ai_bots`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_chat_sessions`
--
ALTER TABLE `ai_chat_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `bot_id` (`bot_id`);

--
-- Indexes for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indexes for table `anonymous_matches`
--
ALTER TABLE `anonymous_matches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_match` (`user1_id`,`user2_id`),
  ADD KEY `user2_id` (`user2_id`);

--
-- Indexes for table `blocked_users`
--
ALTER TABLE `blocked_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_block` (`blocker_id`,`blocked_id`),
  ADD KEY `blocked_id` (`blocked_id`);

--
-- Indexes for table `daily_swipes`
--
ALTER TABLE `daily_swipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_daily_swipe` (`user_id`,`swipe_date`);

--
-- Indexes for table `icebreaker_questions`
--
ALTER TABLE `icebreaker_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `match_id` (`match_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `preferences`
--
ALTER TABLE `preferences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `profiles`
--
ALTER TABLE `profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `anonymous_name` (`anonymous_name`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reporter_id` (`reporter_id`),
  ADD KEY `reported_user_id` (`reported_user_id`);

--
-- Indexes for table `reveal_requests`
--
ALTER TABLE `reveal_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `match_id` (`match_id`),
  ADD KEY `requester_id` (`requester_id`);

--
-- Indexes for table `super_likes`
--
ALTER TABLE `super_likes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `swipes`
--
ALTER TABLE `swipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_swipe` (`swiper_id`,`swiped_id`),
  ADD KEY `swiped_id` (`swiped_id`);

--
-- Indexes for table `typing_status`
--
ALTER TABLE `typing_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_typing` (`match_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `verification_requests`
--
ALTER TABLE `verification_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_bots`
--
ALTER TABLE `ai_bots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ai_chat_sessions`
--
ALTER TABLE `ai_chat_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ai_messages`
--
ALTER TABLE `ai_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `anonymous_matches`
--
ALTER TABLE `anonymous_matches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `blocked_users`
--
ALTER TABLE `blocked_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_swipes`
--
ALTER TABLE `daily_swipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `icebreaker_questions`
--
ALTER TABLE `icebreaker_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `preferences`
--
ALTER TABLE `preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `profiles`
--
ALTER TABLE `profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reveal_requests`
--
ALTER TABLE `reveal_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `super_likes`
--
ALTER TABLE `super_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `swipes`
--
ALTER TABLE `swipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `typing_status`
--
ALTER TABLE `typing_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `verification_requests`
--
ALTER TABLE `verification_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_chat_sessions`
--
ALTER TABLE `ai_chat_sessions`
  ADD CONSTRAINT `ai_chat_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_chat_sessions_ibfk_2` FOREIGN KEY (`bot_id`) REFERENCES `ai_bots` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD CONSTRAINT `ai_messages_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `ai_chat_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `anonymous_matches`
--
ALTER TABLE `anonymous_matches`
  ADD CONSTRAINT `anonymous_matches_ibfk_1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `anonymous_matches_ibfk_2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blocked_users`
--
ALTER TABLE `blocked_users`
  ADD CONSTRAINT `blocked_users_ibfk_1` FOREIGN KEY (`blocker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blocked_users_ibfk_2` FOREIGN KEY (`blocked_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_swipes`
--
ALTER TABLE `daily_swipes`
  ADD CONSTRAINT `daily_swipes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `anonymous_matches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `preferences`
--
ALTER TABLE `preferences`
  ADD CONSTRAINT `preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `profiles`
--
ALTER TABLE `profiles`
  ADD CONSTRAINT `profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reveal_requests`
--
ALTER TABLE `reveal_requests`
  ADD CONSTRAINT `reveal_requests_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `anonymous_matches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reveal_requests_ibfk_2` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `super_likes`
--
ALTER TABLE `super_likes`
  ADD CONSTRAINT `super_likes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `swipes`
--
ALTER TABLE `swipes`
  ADD CONSTRAINT `swipes_ibfk_1` FOREIGN KEY (`swiper_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `swipes_ibfk_2` FOREIGN KEY (`swiped_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `typing_status`
--
ALTER TABLE `typing_status`
  ADD CONSTRAINT `typing_status_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `anonymous_matches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `typing_status_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `verification_requests`
--
ALTER TABLE `verification_requests`
  ADD CONSTRAINT `verification_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
