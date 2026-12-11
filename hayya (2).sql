-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 17, 2026 at 02:56 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hayya`
--

-- --------------------------------------------------------

--
-- Table structure for table `ads`
--

CREATE TABLE `ads` (
  `id` int(11) NOT NULL,
  `placement` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ads`
--

INSERT INTO `ads` (`id`, `placement`, `name`, `code`, `status`, `updated_at`) VALUES
(1, 'footer', 'إعلان فوتر (عائم)', NULL, 0, '2026-03-19 03:03:25'),
(2, 'sidebar', 'إعلان الجانب', '', 1, '2026-02-18 07:46:38'),
(3, 'article', 'إعلان المقال', NULL, 0, '2026-03-19 03:03:27'),
(4, 'popup', 'إعلان منبثق (عند العودة)', '', 0, '2026-03-19 03:03:27'),
(5, 'head_script', 'كود الربط (Head Script)', '', 0, '2026-03-19 03:03:28');

-- --------------------------------------------------------

--
-- Table structure for table `api_settings`
--

CREATE TABLE `api_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) DEFAULT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `api_settings`
--

INSERT INTO `api_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(3, 'api_url', 'http://192.168.11.103/sport/api/get.php', '2026-04-12 00:28:13'),
(4, 'api_key', 'c562f735692f5ccbd11a04ee9233e95014b31db8aa27942bbfaca7adaa3bbed8', '2026-04-11 02:49:51'),
(5, 'site_logo', 'logo-1771153777.png', '2026-02-15 11:09:37'),
(6, 'app_name_ar', 'هيا شوت', '2026-02-15 11:09:37'),
(7, 'app_name_en', 'Hayya Shout', '2026-02-08 05:11:24'),
(13, 'maintenance_mode', 'off', '2026-03-19 03:04:29'),
(14, 'social_facebook', 'hgfds', '2026-02-15 10:28:38'),
(15, 'social_instagram', 'dfghjk', '2026-02-15 10:28:38'),
(16, 'social_tiktok', 'dtyuio88', '2026-02-28 21:42:43'),
(17, 'social_whatsapp', '+212689454314', '2026-02-08 06:35:38'),
(18, 'social_twitter', '', '2026-02-08 06:28:09'),
(34, 'social_gmail', 'opsirmiz@gmail.com', '2026-02-10 08:15:17'),
(41, 'site_version', '1.8.8', '2026-03-01 23:17:25'),
(51, 'site_favicon', 'favicon-1772406448.png', '2026-03-01 23:07:28');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `user_id`, `username`, `message`, `created_at`) VALUES
(27, 2, 'Hayya', 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', '2026-02-13 03:35:45'),
(29, 1, 'MK7', 'heyyy', '2026-02-13 03:38:18'),
(30, 1, 'MK7', 'heyyy', '2026-02-13 03:38:24'),
(31, 1, 'MK7', 'gggggggg', '2026-02-13 03:38:38'),
(35, 1, 'MK7', 'ukjghf', '2026-02-13 04:06:14'),
(36, 1, 'MK7', 'hgfuyyfy', '2026-02-13 04:22:35'),
(43, 1, 'MK7', 'kjhgf', '2026-02-13 04:23:38'),
(44, 1, 'MK7', 'vj', '2026-02-13 04:53:33'),
(47, 2, 'Hayya', '&lt;div class=&quot;alert alert-warning&quot; style=&quot;background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); color: #ffc107; padding: 12px 18px; border-radius: 10px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;&quot;&gt;                         &lt;i class=&quot;fa-solid fa-clock&quot;&gt;&lt;/i&gt;                         &lt;span&gt;انتهت صلاحية الجلسة. يرجى تسجيل الدخول مرة أخرى.&lt;/span&gt;                     &lt;/div&gt;', '2026-02-15 08:29:54'),
(48, 1, 'MK7', 'heloooooooo', '2026-02-17 18:14:47'),
(49, 1, 'MK7', 'ggg', '2026-03-19 01:01:37'),
(50, 1, 'MK7', 'vv', '2026-03-19 01:04:01');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `created_at`) VALUES
(1, 'Xxnxx Porno', 'xxnxxp090@gmail.com', '7654', 'ytredwsa', '2026-02-10 08:22:56'),
(2, 'Xxnxx Porno', 'xxnxxp090@gmail.com', '7654', '45678', '2026-02-10 08:23:50'),
(3, 'TestUser', 'test@test.com', 'Test', 'TestMessage', '2026-02-17 14:35:37'),
(4, 'TestUser', 'test@test.com', 'Test', 'TestMessage', '2026-02-17 14:35:55'),
(5, 'MK7', 'opsirmiz@gmail.com', 'Failed to retrieve permissions for your account', 'sdfvb', '2026-02-17 14:39:46'),
(6, 'MK7', 'opsirmiz@gmail.com', 'Failed to retrieve permissions for your account', 'sdfghk', '2026-02-17 14:46:19');

-- --------------------------------------------------------

--
-- Table structure for table `match_messages`
--

CREATE TABLE `match_messages` (
  `id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `site_visitors`
--

CREATE TABLE `site_visitors` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `visitor_token` varchar(64) DEFAULT NULL,
  `session_token` varchar(64) DEFAULT NULL,
  `country_code` varchar(10) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `page_url` varchar(500) DEFAULT NULL,
  `referrer` varchar(500) DEFAULT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen_at` datetime DEFAULT NULL,
  `page_views` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_visitors`
--

INSERT INTO `site_visitors` (`id`, `ip_address`, `visitor_token`, `session_token`, `country_code`, `user_agent`, `page_url`, `referrer`, `visit_date`, `visit_time`, `created_at`, `last_seen_at`, `page_views`) VALUES
(9595, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', '', '2026-03-29', '15:32:22', '2026-03-29 13:32:23', NULL, 1),
(9596, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/login/', '2026-03-29', '15:34:20', '2026-03-29 13:34:20', NULL, 1),
(9597, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/?status=success&msg=%D8%AA%D9%85%20%D8%AA%D8%AD%D8%AF%D9%8A%D8%AB%20%D8%A5%D8%B9%D8%AF%D8%A7%D8%AF%D8%A7%D8%AA%20API%20%D8%A8%D9%86%D8%AC%D8%A7%D8%AD', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:35:59', '2026-03-29 13:35:59', NULL, 1),
(9598, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:36:23', '2026-03-29 13:36:23', NULL, 1),
(9599, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/?status=success&msg=%D8%AA%D9%85%20%D8%AA%D8%AD%D8%AF%D9%8A%D8%AB%20%D8%A5%D8%B9%D8%AF%D8%A7%D8%AF%D8%A7%D8%AA%20API%20%D8%A8%D9%86%D8%AC%D8%A7%D8%AD', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:37:54', '2026-03-29 13:37:54', NULL, 1),
(9600, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:37:59', '2026-03-29 13:38:00', NULL, 1),
(9601, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/live-lytwanya-vs-jwrjya-29-03-2026', 'http://localhost/HayyaWeb/home', '2026-03-29', '15:38:04', '2026-03-29 13:38:04', NULL, 1),
(9602, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/live-lytwanya-vs-jwrjya-29-03-2026', '2026-03-29', '15:38:12', '2026-03-29 13:38:12', NULL, 1),
(9603, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/home', '2026-03-29', '15:44:17', '2026-03-29 13:44:17', NULL, 1),
(9604, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/backup_db.php', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:44:22', '2026-03-29 13:44:23', NULL, 1),
(9605, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:46:11', '2026-03-29 13:46:11', NULL, 1),
(9606, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/home', '2026-03-29', '15:46:20', '2026-03-29 13:46:20', NULL, 1),
(9607, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/home', '2026-03-29', '15:46:32', '2026-03-29 13:46:33', NULL, 1),
(9608, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '15:46:55', '2026-03-29 13:46:55', NULL, 1),
(9609, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/live-lytwanya-vs-jwrjya-29-03-2026', 'http://localhost/HayyaWeb/home', '2026-03-29', '15:47:16', '2026-03-29 13:47:16', NULL, 1),
(9610, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/live-lytwanya-vs-jwrjya-29-03-2026', '2026-03-29', '15:47:23', '2026-03-29 13:47:24', NULL, 1),
(9611, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/home', '2026-03-29', '15:49:59', '2026-03-29 13:49:59', NULL, 1),
(9612, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '16:07:40', '2026-03-29 14:07:40', NULL, 1),
(9613, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/live-armynya-vs-rwsya-albydae-29-03-2026', 'http://localhost/HayyaWeb/home', '2026-03-29', '16:14:04', '2026-03-29 14:14:04', NULL, 1),
(9614, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/live-armynya-vs-rwsya-albydae-29-03-2026', '2026-03-29', '16:14:31', '2026-03-29 14:14:31', NULL, 1),
(9615, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/home', '2026-03-29', '16:14:57', '2026-03-29 14:14:57', NULL, 1),
(9616, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/live-alkwkb-almrakshy-vs-aljysh-almlky-29-03-2026', 'http://localhost/HayyaWeb/home', '2026-03-29', '16:15:02', '2026-03-29 14:15:02', NULL, 1),
(9617, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/live-alkwkb-almrakshy-vs-aljysh-almlky-29-03-2026', 'http://localhost/HayyaWeb/home', '2026-03-29', '16:15:03', '2026-03-29 14:15:04', NULL, 1),
(9618, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/live-alkwkb-almrakshy-vs-aljysh-almlky-29-03-2026', '2026-03-29', '16:15:20', '2026-03-29 14:15:20', NULL, 1),
(9619, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/live-alkwkb-almrakshy-vs-aljysh-almlky-29-03-2026', '2026-03-29', '16:15:20', '2026-03-29 14:15:20', NULL, 1),
(9620, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', '', '2026-03-29', '16:53:49', '2026-03-29 14:53:50', NULL, 1),
(9621, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/dashboard/', 'http://localhost/HayyaWeb/home', '2026-03-29', '16:53:55', '2026-03-29 14:53:55', NULL, 1),
(9622, '::1', NULL, NULL, NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-03-29', '16:54:01', '2026-03-29 14:54:02', NULL, 1),
(9623, '::1', '509aa60b36bdcabad35898bcd2ce8e46', 'a81dba382c20d14b5e1258964b905cdf', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', '', '2026-04-06', '01:21:39', '2026-04-06 01:21:39', '2026-04-06 01:21:39', 1),
(9624, '::1', '509aa60b36bdcabad35898bcd2ce8e46', 'a81dba382c20d14b5e1258964b905cdf', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', '', '2026-04-08', '01:28:10', '2026-04-08 01:28:10', '2026-04-08 01:28:10', 1),
(9625, '::1', '509aa60b36bdcabad35898bcd2ce8e46', 'a81dba382c20d14b5e1258964b905cdf', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-04-08', '02:07:11', '2026-04-08 02:07:11', '2026-04-08 02:40:28', 14),
(9626, '::1', 'e1993aaa13126ec88bc4200b799d18fd', 'e47becb971e7b7cd323d3dc44990f96e', NULL, 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.22621.6133', '/HayyaWeb/home', '', '2026-04-08', '02:35:32', '2026-04-08 02:35:32', '2026-04-08 02:35:32', 2),
(9627, '::1', '509aa60b36bdcabad35898bcd2ce8e46', 'a81dba382c20d14b5e1258964b905cdf', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/live-alhlal-vs-alkhlwd-08-04-2026', '2026-04-08', '03:13:05', '2026-04-08 03:13:05', '2026-04-08 03:26:36', 7),
(9628, '::1', '509aa60b36bdcabad35898bcd2ce8e46', 'a81dba382c20d14b5e1258964b905cdf', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/home', '2026-04-08', '04:21:44', '2026-04-08 04:21:44', '2026-04-08 04:22:26', 9),
(9629, '::1', '509aa60b36bdcabad35898bcd2ce8e46', '70375333f4d7b6453f46164af47179fc', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/news-details.php?id=31', '2026-04-11', '02:41:25', '2026-04-11 02:41:25', '2026-04-11 03:11:33', 21),
(9630, '::1', '509aa60b36bdcabad35898bcd2ce8e46', '70375333f4d7b6453f46164af47179fc', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/news-details.php?id=31', '2026-04-11', '03:55:49', '2026-04-11 03:55:49', '2026-04-11 04:01:38', 2),
(9631, '::1', '509aa60b36bdcabad35898bcd2ce8e46', '70375333f4d7b6453f46164af47179fc', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/dashboard/', '2026-04-12', '00:27:52', '2026-04-12 00:27:52', '2026-04-12 00:28:42', 4),
(9632, '::1', '509aa60b36bdcabad35898bcd2ce8e46', '70375333f4d7b6453f46164af47179fc', NULL, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 OPR/129.0.0.0', '/HayyaWeb/home', 'http://localhost/HayyaWeb/home', '2026-04-12', '02:19:12', '2026-04-12 02:19:12', '2026-04-12 02:20:52', 30);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','premium') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `avatar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`, `avatar`) VALUES
(1, 'MK7', 'opsirmiz@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$U2RKWmJadHBhM042eWl3dw$TRrz+Vf6EY8mIJRXSldn69W7/KvO7elUfoHGMvEeO+Y', 'admin', '2026-02-07 07:59:32', NULL),
(2, 'Hayya', 'rty77ui@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$R01MblZKcGdwaXAvU1BRMQ$K1hLD3mJSHcNKzmWeAn8A31kUdn/ZaHVuVA4G75FFAo', 'premium', '2026-02-12 22:55:30', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `visitor_stats`
--

CREATE TABLE `visitor_stats` (
  `id` int(11) NOT NULL,
  `stat_date` date NOT NULL,
  `total_visits` int(11) DEFAULT 0,
  `unique_visitors` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `visitor_stats`
--

INSERT INTO `visitor_stats` (`id`, `stat_date`, `total_visits`, `unique_visitors`, `updated_at`) VALUES
(1, '2026-02-08', 41, 1, '2026-02-08 18:02:56'),
(43, '2026-02-09', 386, 1, '2026-02-09 09:17:26'),
(429, '2026-02-10', 420, 1, '2026-02-10 20:49:59'),
(849, '2026-02-11', 452, 1, '2026-02-11 19:14:35'),
(1301, '2026-02-12', 939, 2, '2026-02-12 22:59:13'),
(2240, '2026-02-13', 648, 2, '2026-02-13 09:25:53'),
(2888, '2026-02-14', 573, 1, '2026-02-14 22:26:58'),
(3461, '2026-02-15', 715, 1, '2026-02-15 11:19:21'),
(4176, '2026-02-16', 1008, 1, '2026-02-16 14:03:53'),
(5184, '2026-02-17', 938, 1, '2026-02-17 22:56:42'),
(6122, '2026-02-18', 644, 1, '2026-02-18 22:53:01'),
(6765, '2026-02-19', 168, 1, '2026-02-19 22:40:50'),
(6933, '2026-02-20', 96, 1, '2026-02-20 21:09:06'),
(7029, '2026-02-21', 115, 1, '2026-02-21 22:11:25'),
(7144, '2026-02-22', 70, 1, '2026-02-22 19:38:00'),
(7214, '2026-02-23', 35, 1, '2026-02-23 17:56:42'),
(7249, '2026-02-24', 115, 1, '2026-02-24 14:40:04'),
(7364, '2026-02-25', 150, 1, '2026-02-25 20:46:39'),
(7514, '2026-02-26', 361, 1, '2026-02-26 22:48:01'),
(7875, '2026-02-27', 113, 1, '2026-02-27 21:42:48'),
(7988, '2026-02-28', 481, 2, '2026-02-28 22:54:37'),
(8469, '2026-03-01', 354, 1, '2026-03-01 22:58:22'),
(8823, '2026-03-02', 569, 1, '2026-03-02 15:00:48'),
(9392, '2026-03-04', 4, 1, '2026-03-04 00:55:42'),
(9396, '2026-03-17', 16, 1, '2026-03-17 14:53:13'),
(9412, '2026-03-19', 183, 1, '2026-03-19 12:47:33'),
(9595, '2026-03-29', 28, 1, '2026-03-29 14:54:02'),
(9623, '2026-04-06', 1, 1, '2026-04-06 01:21:39'),
(9624, '2026-04-08', 5, 2, '2026-04-08 04:21:44'),
(9629, '2026-04-11', 2, 1, '2026-04-11 03:55:49'),
(9631, '2026-04-12', 2, 1, '2026-04-12 02:19:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ads`
--
ALTER TABLE `ads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `placement` (`placement`);

--
-- Indexes for table `api_settings`
--
ALTER TABLE `api_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `match_messages`
--
ALTER TABLE `match_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `match_id` (`match_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `site_visitors`
--
ALTER TABLE `site_visitors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_visit_date` (`visit_date`),
  ADD KEY `idx_ip_date` (`ip_address`,`visit_date`),
  ADD KEY `idx_site_visitors_last_seen` (`last_seen_at`),
  ADD KEY `idx_site_visitors_visitor_token` (`visitor_token`),
  ADD KEY `idx_site_visitors_session_token` (`session_token`),
  ADD KEY `idx_site_visitors_page_recent` (`page_url`(191),`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `visitor_stats`
--
ALTER TABLE `visitor_stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stat_date` (`stat_date`),
  ADD KEY `idx_stat_date` (`stat_date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ads`
--
ALTER TABLE `ads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `api_settings`
--
ALTER TABLE `api_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `match_messages`
--
ALTER TABLE `match_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `site_visitors`
--
ALTER TABLE `site_visitors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9633;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `visitor_stats`
--
ALTER TABLE `visitor_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9633;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `match_messages`
--
ALTER TABLE `match_messages`
  ADD CONSTRAINT `match_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
