-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 13, 2026 at 03:08 PM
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
-- Database: `everglow_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', 'admin'),
(2, 'admin', '$2y$10$xewWn.9Q1tsELdmYzyHZ1etlWSORxRwbWcQDzQpZ9l7Iz2u6jiI2W');

-- --------------------------------------------------------

--
-- Table structure for table `advanced_settings`
--

CREATE TABLE `advanced_settings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `two_factor_enabled` tinyint(1) DEFAULT 0,
  `profile_visibility` varchar(20) DEFAULT 'public',
  `show_email` tinyint(1) DEFAULT 1,
  `show_phone` tinyint(1) DEFAULT 1,
  `booking_reminders` tinyint(1) DEFAULT 1,
  `promotional_emails` tinyint(1) DEFAULT 1,
  `sms_notifications` tinyint(1) DEFAULT 0,
  `analytics_cookies` tinyint(1) DEFAULT 1,
  `marketing_cookies` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advanced_settings`
--

INSERT INTO `advanced_settings` (`id`, `user_id`, `two_factor_enabled`, `profile_visibility`, `show_email`, `show_phone`, `booking_reminders`, `promotional_emails`, `sms_notifications`, `analytics_cookies`, `marketing_cookies`, `created_at`, `updated_at`) VALUES
(1, 12, 0, 'public', 1, 1, 1, 1, 0, 1, 0, '2026-07-11 02:47:21', '2026-07-11 02:47:21');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `event_date` date NOT NULL,
  `address` text NOT NULL,
  `notes` text DEFAULT NULL,
  `booking_date` datetime DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'Pending',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `item_name`, `name`, `email`, `phone`, `event_date`, `address`, `notes`, `booking_date`, `status`, `updated_at`, `user_id`, `product_id`, `created_at`) VALUES
(4, '13', 'dilki  tharushika', 'amali@gmail.com', '+94715947491', '2026-07-01', 'Pethum sri, Galgewatta, Welimada', '', '2026-06-27 14:08:20', 'Approved', '2026-06-30 11:05:06', NULL, NULL, '2026-07-11 02:43:08'),
(18, '17', 'Imalsha', 'ima@gamil.com', '0784156417', '2026-08-02', 'Mahiyanganaya ', '', '2026-08-01 00:00:00', 'Approved', '2026-06-30 12:47:38', NULL, NULL, '2026-07-11 02:43:08'),
(19, '14', 'Maduwanthi', 'madu@gamil.com', '07512568305', '2026-07-01', 'wellawaya ', '', '2026-06-30 00:00:00', 'Approved', '2026-06-30 17:17:38', NULL, NULL, '2026-07-11 02:43:08'),
(20, '8', 'sewwandi ', 'sew@gamil.com', '0767834904', '2026-07-01', 'mahanuwra ', '', '2026-06-30 00:00:00', 'Approved', '2026-06-30 13:10:09', NULL, NULL, '2026-07-11 02:43:08'),
(21, '35', 'sewwandi ', 'sew@gamil.com', '0767834904', '2026-07-03', 'mahanuwra ', '', '2026-07-02 00:00:00', 'Completed', '2026-07-11 17:21:50', NULL, NULL, '2026-07-11 02:43:08'),
(22, '42', 'Navindu Akalanka', 'navindu991@gmail.com', '0753844991', '2026-07-02', 'Welimada', '', '2026-07-01 00:00:00', 'Approved', '2026-07-10 22:20:13', 12, NULL, '2026-07-11 02:43:08'),
(23, '37', 'Imasha Nethmini', 'imasha12@gmail.com', '0754319376', '2026-07-03', 'Bandarawela ', '', '2026-07-02 00:00:00', 'Approved', '2026-06-30 17:16:38', NULL, NULL, '2026-07-11 02:43:08'),
(24, '27', 'Navindu Akalanka', 'navindu991@gmail.com', '0753844991', '2026-07-05', 'Welimada', '', '2026-07-04 00:00:00', 'Completed', '2026-07-10 22:20:13', 12, NULL, '2026-07-11 02:43:08'),
(25, '62', 'dilhani sewwandi', 'dilhani@gmail.com', '0769543806', '2026-07-05', 'Nuwara', '', '2026-07-04 00:00:00', 'Completed', '2026-07-11 17:21:58', NULL, NULL, '2026-07-11 02:43:08'),
(26, '44', 'dilhani sewwandi', 'dilhani@gmail.com', '0769543806', '2026-07-06', 'Nuwara', '', '2026-07-05 00:00:00', 'Cancelled', '2026-07-11 17:22:10', NULL, NULL, '2026-07-11 02:43:08'),
(27, '18', 'Fathima Farwina ', 'fathimafarwina05@gmail.com', '0716651383', '2027-04-22', '327/17B, Greenlane drive, Badulla ', '', '2027-04-18 00:00:00', 'Approved', '2026-07-10 10:49:55', NULL, NULL, '2026-07-11 02:43:08'),
(28, '18', 'Fathima Farwina ', 'fathimafarwina05@gmail.com', '0716651383', '2027-04-15', '327/17B, Greenlane drive, Badulla ', 'I am happy to order my wedding dress from one of my best friend', '2027-04-10 00:00:00', 'Pending', '2026-07-10 11:06:14', NULL, NULL, '2026-07-11 02:43:08'),
(29, '65', 'Fathima Farwina ', 'fathimafarwina05@gmail.com', '0716651383', '2026-07-17', '327/17B, Greenlane drive, Badulla ', '', '2026-07-16 00:00:00', 'Pending', '2026-07-11 13:09:28', NULL, NULL, '2026-07-11 07:39:28'),
(30, '1', 'Navindu Akalanka', 'navindu991@gmail.com', '+94715947491', '2026-07-12', 'Pethum sri, Galgewatta, Welimada', '', '2026-07-11 00:00:00', 'Approved', '2026-07-11 13:25:43', NULL, NULL, '2026-07-11 07:54:56'),
(31, '3', 'Navindu Akalanka', 'navindu991@gmail.com', '+94715947491', '2026-07-12', 'Pethum sri, Galgewatta, Welimada', '', '2026-07-11 00:00:00', 'Approved', '2026-07-11 13:35:04', NULL, NULL, '2026-07-11 07:56:30'),
(32, '48', 'Vishoda Devindi', 'amali@gmail.com', '+94715947491', '2026-07-13', 'Pethum sri, Galgewatta, Welimada', '', '2026-07-23 00:00:00', 'Pending', '2026-07-12 12:27:20', NULL, NULL, '2026-07-12 06:57:20'),
(33, '3', 'Navindu Akalanka', 'navindu991@gmail.com', '0753844991', '2026-07-24', 'Welimada', '', '2026-07-23 00:00:00', 'Confirmed', '2026-07-12 13:33:55', NULL, NULL, '2026-07-12 07:46:56'),
(34, '36', 'Nirmala samanthi', 'nirmala123@gmail.com', '0756373839', '2026-07-14', 'badulla ', '', '2026-07-13 00:00:00', 'Confirmed', '2026-07-12 13:37:27', NULL, NULL, '2026-07-12 08:07:04'),
(35, '36', 'Kondasinhala', 'kondasinha@gmail.com', '0756373839', '2026-07-21', 'Welimada', '', '2026-07-20 00:00:00', 'Confirmed', '2026-07-13 12:35:51', NULL, NULL, '2026-07-13 06:56:07');

-- --------------------------------------------------------

--
-- Table structure for table `chatbot_messages`
--

CREATE TABLE `chatbot_messages` (
  `id` int(11) NOT NULL,
  `user_message` text NOT NULL,
  `bot_response` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chatbot_messages`
--

INSERT INTO `chatbot_messages` (`id`, `user_message`, `bot_response`, `created_at`) VALUES
(1, 'අද බුකිං', '📅 **අද (2026-07-12) බුකිං නැත** 😊\n\nඅද දින සඳහා කිසිදු බුකිං කිරීමක් සටහන් කර නොමැත.\nනිදහස් දිනයක්! 🎉', '2026-07-12 03:00:49'),
(2, 'මුළු බුකිං', '📊 **මුළු බුකිං සංඛ්‍යාව**\n\n📌 **මුළු:** 15 කි\n⏳ **Pending:** 2 කි\n✅ **Confirmed:** 0 කි\n✔️ **Completed:** 3 කි\n❌ **Cancelled:** 1 කි\n\n---\n📈 සම්පූර්ණ අනුපාතය: 20%', '2026-07-12 03:00:54'),
(3, 'හෙලෝ', '🌅 ආයුබෝවන්! සුභ උදෑසනක්! ඔබට අද උදව් කරන්න මම මෙතනින්. කොහොමද ඔබගේ දවස? 😊', '2026-07-12 03:01:09'),
(4, 'උදව්', '🤖 **මට කරන්න පුළුවන් දේවල්**\n\n1️⃣ **\'අද බුකිං\'** - අද බුකිං පෙන්වයි (නම, ඊමේල්, ෆෝන්)\n2️⃣ **\'මාසෙ බුකිං\'** - මේ මාසෙ බුකිං සංඛ්‍යාව\n3️⃣ **\'මුළු බුකිං\'** - සම්පූර්ණ බුකිං ගණන\n4️⃣ **\'උදව්\'** - මේ ලිස්ට් එක පෙන්වයි\n5️⃣ **\'සුබ උදෑසන/හෙලෝ\'** - සුබ පැතුම්\n\n😊 මට ඕනෑම දෙයක් අහන්න පුළුවන්!', '2026-07-12 03:01:12'),
(5, 'hi', '🌅 ආයුබෝවන්! සුභ උදෑසනක්! ඔබට අද උදව් කරන්න මම මෙතනින්. කොහොමද ඔබගේ දවස? 😊', '2026-07-12 03:02:15'),
(6, 'මුළු බුකිං', '📊 **මුළු බුකිං සංඛ්‍යාව**\n\n📌 **මුළු:** 15 කි\n⏳ **Pending:** 2 කි\n✅ **Confirmed:** 0 කි\n✔️ **Completed:** 3 කි\n❌ **Cancelled:** 1 කි\n\n---\n📈 සම්පූර්ණ අනුපාතය: 20%', '2026-07-12 03:02:19'),
(7, 'අද බුකිං', '📅 **TODAY\'S BOOKINGS**\n━━━━━━━━━━━━━━━━━━━━━\n📆 Sunday, July 12, 2026\n━━━━━━━━━━━━━━━━━━━━━\n\n🎉 **No bookings today!**\n\nEnjoy a free day! 😊\n\n📌 Tomorrow: 0 bookings', '2026-07-12 03:21:29'),
(8, 'top 10', '🏆 **TOP 10 CUSTOMERS**\n━━━━━━━━━━━━━━━━━━━━━\n📊 Most bookings per customer\n━━━━━━━━━━━━━━━━━━━━━\n\n👥 Total Customers: **8**\n\n🥇 **Navindu Akalanka**\n   📧 navindu991@gmail.com\n   📊 4 bookings\n   ─────────────────\n🥈 **Fathima Farwina **\n   📧 fathimafarwina05@gmail.com\n   📊 3 bookings\n   ─────────────────\n🥉 **sewwandi **\n   📧 sew@gamil.com\n   📊 2 bookings\n   ─────────────────\n4. **dilhani sewwandi**\n   📧 dilhani@gmail.com\n   📊 2 bookings\n   ─────────────────\n5. **dilki  tharushika**\n   📧 amali@gmail.com\n   📊 1 bookings\n   ─────────────────\n6. **Imalsha**\n   📧 ima@gamil.com\n   📊 1 bookings\n   ─────────────────\n7. **Maduwanthi**\n   📧 madu@gamil.com\n   📊 1 bookings\n   ─────────────────\n8. **Imasha Nethmini**\n   📧 imasha12@gmail.com\n   📊 1 bookings\n   ─────────────────\n', '2026-07-12 03:43:44'),
(9, 'අද බුකිං', '📅 **TODAY\'S BOOKINGS**\n━━━━━━━━━━━━━━━━━━━━━\n📆 Sunday, July 12, 2026\n━━━━━━━━━━━━━━━━━━━━━\n\n🎉 **No bookings today!**\n\nඅද දින සඳහා කිසිදු බුකිං කිරීමක් සටහන් කර නොමැත.\nනිදහස් දිනයක්! 😊\n\n📌 **Tomorrow:** 0 bookings\n📊 **This Month:** 9 bookings', '2026-07-12 04:00:56'),
(10, 'top 10', '🏆 **TOP 10 CUSTOMERS**\n━━━━━━━━━━━━━━━━━━━━━\n📊 Most bookings per customer\n━━━━━━━━━━━━━━━━━━━━━\n\n👥 Total Customers: **8**\n\n🥇 **Navindu Akalanka**\n   📧 navindu991@gmail.com\n   📊 4 bookings\n   ─────────────────\n🥈 **Fathima Farwina **\n   📧 fathimafarwina05@gmail.com\n   📊 3 bookings\n   ─────────────────\n🥉 **sewwandi **\n   📧 sew@gamil.com\n   📊 2 bookings\n   ─────────────────\n4. **dilhani sewwandi**\n   📧 dilhani@gmail.com\n   📊 2 bookings\n   ─────────────────\n5. **dilki  tharushika**\n   📧 amali@gmail.com\n   📊 1 bookings\n   ─────────────────\n6. **Imalsha**\n   📧 ima@gamil.com\n   📊 1 bookings\n   ─────────────────\n7. **Maduwanthi**\n   📧 madu@gamil.com\n   📊 1 bookings\n   ─────────────────\n8. **Imasha Nethmini**\n   📧 imasha12@gmail.com\n   📊 1 bookings\n   ─────────────────\n', '2026-07-12 04:01:00'),
(11, 'අද බුකිං', '📅 **TODAY\'S BOOKINGS**\n━━━━━━━━━━━━━━━━━━━━━\n📆 Sunday, July 12, 2026\n━━━━━━━━━━━━━━━━━━━━━\n\n🎉 **No bookings today!**\n\nඅද දින සඳහා කිසිදු බුකිං කිරීමක් සටහන් කර නොමැත.\nනිදහස් දිනයක්! 😊\n\n📌 **Tomorrow:** 0 bookings\n📊 **This Month:** 9 bookings', '2026-07-12 04:10:35'),
(12, 'ඩිසයින් එක', '👗 **DESIGN STATUS**\n━━━━━━━━━━━━━━━━━━━━━\n\n📌 **Most Booked Design:** **18**\n📊 **Bookings:** **2** times\n\n✅ This design is still good to use!\n📈 It has less than 10 bookings (2).\n💡 Continue using this design for now.', '2026-07-12 04:10:39'),
(13, 'උදව්', '🤖 **AI ASSISTANT - COMMANDS**\n━━━━━━━━━━━━━━━━━━━━━\n\n📌 **Bookings:**\n   • \'අද බුකිං\' - Today\'s bookings (with empty state)\n   • \'මාසෙ බුකිං\' - Monthly report\n   • \'මුළු බුකිං\' - Total statistics\n\n👗 **Designs:**\n   • \'ඩිසයින් එක\' - Check most booked design (10+ alert)\n\n🏆 **Customers:**\n   • \'top 10\' - Top 10 customers\n\n💬 **Others:**\n   • \'හෙලෝ\' - Greetings\n   • \'උදව්\' - This help menu\n\n✨ Ask anything! 😊', '2026-07-12 04:10:42'),
(14, 'top 10 design', '👗 **TOP 10 DESIGNS**\n━━━━━━━━━━━━━━━━━━━━━\n📊 Most booked designs\n━━━━━━━━━━━━━━━━━━━━━\n\n📌 Total Designs: **14**\n\n🥇 **18**\n   📊 2 bookings ✅\n   ─────────────────\n🥈 **13**\n   📊 1 bookings ✅\n   ─────────────────\n🥉 **17**\n   📊 1 bookings ✅\n   ─────────────────\n4. **14**\n   📊 1 bookings ✅\n   ─────────────────\n5. **8**\n   📊 1 bookings ✅\n   ─────────────────\n6. **35**\n   📊 1 bookings ✅\n   ─────────────────\n7. **42**\n   📊 1 bookings ✅\n   ─────────────────\n8. **37**\n   📊 1 bookings ✅\n   ─────────────────\n9. **27**\n   📊 1 bookings ✅\n   ─────────────────\n10. **62**\n   📊 1 bookings ✅\n   ─────────────────\n', '2026-07-12 04:27:50'),
(15, 'top 10', '🏆 **TOP 10 CUSTOMERS**\n━━━━━━━━━━━━━━━━━━━━━\n📊 Most bookings per customer\n━━━━━━━━━━━━━━━━━━━━━\n\n👥 Total Customers: **8**\n\n🥇 **Navindu Akalanka**\n   📧 navindu991@gmail.com\n   📊 4 bookings\n   ─────────────────\n🥈 **Fathima Farwina **\n   📧 fathimafarwina05@gmail.com\n   📊 3 bookings\n   ─────────────────\n🥉 **sewwandi **\n   📧 sew@gamil.com\n   📊 2 bookings\n   ─────────────────\n4. **dilhani sewwandi**\n   📧 dilhani@gmail.com\n   📊 2 bookings\n   ─────────────────\n5. **dilki  tharushika**\n   📧 amali@gmail.com\n   📊 1 bookings\n   ─────────────────\n6. **Imalsha**\n   📧 ima@gamil.com\n   📊 1 bookings\n   ─────────────────\n7. **Maduwanthi**\n   📧 madu@gamil.com\n   📊 1 bookings\n   ─────────────────\n8. **Imasha Nethmini**\n   📧 imasha12@gmail.com\n   📊 1 bookings\n   ─────────────────\n', '2026-07-12 04:27:57'),
(16, 'අද බුකිං', '📅 **TODAY\'S BOOKINGS**\n━━━━━━━━━━━━━━━━━━━━━\n📆 Sunday, July 12, 2026\n━━━━━━━━━━━━━━━━━━━━━\n\n🎉 **No bookings today!**\n\nඅද දින සඳහා කිසිදු බුකිං කිරීමක් සටහන් කර නොමැත.\nනිදහස් දිනයක්! 😊\n\n📌 **Tomorrow:** 0 bookings\n📊 **This Month:** 9 bookings', '2026-07-12 04:28:10'),
(17, 'මුළු බුකිං', '📊 **මුළු බුකිං සංඛ්‍යාව**\n\n📌 **මුළු:** 15 කි\n⏳ **Pending:** 2 කි\n✅ **Confirmed:** 0 කි\n✔️ **Completed:** 3 කි\n❌ **Cancelled:** 1 කි\n\n---\n📈 සම්පූර්ණ අනුපාතය: 20%', '2026-07-12 04:52:42'),
(18, 'top 10', '🏆 **TOP 10 CUSTOMERS**\n━━━━━━━━━━━━━━━━━━━━━\n\n🥇 **Navindu Akalanka** - 4 bookings\n🥈 **Fathima Farwina ** - 3 bookings\n🥉 **sewwandi ** - 2 bookings\n4. **dilhani sewwandi** - 2 bookings\n5. **dilki  tharushika** - 1 bookings\n6. **Imalsha** - 1 bookings\n7. **Maduwanthi** - 1 bookings\n8. **Imasha Nethmini** - 1 bookings\n', '2026-07-12 05:03:44'),
(19, 'today booking', '📅 **No bookings today!** 🎉\n\nToday is a free day! Enjoy! 😊\n\n📌 Tomorrow: 0 bookings\n📊 This Month: 9 bookings', '2026-07-12 05:03:54');

-- --------------------------------------------------------

--
-- Table structure for table `designs`
--

CREATE TABLE `designs` (
  `id` int(11) NOT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `category` enum('Bridal','Groom','Decoration','Jewelry','Other') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Bridal',
  `sub_category` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `style_tag` varchar(100) DEFAULT NULL,
  `upload_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `designs`
--

INSERT INTO `designs` (`id`, `image_path`, `title`, `category`, `sub_category`, `price`, `created_at`, `description`, `updated_at`, `style_tag`, `upload_date`) VALUES
(1, 'uploads/1.jpg', 'Classic Royal Frock', '', 'Frock', 45000.00, '2026-06-27 00:45:50', 'Traditional elegance combined with modern craftsmanship.', '2026-07-11 05:57:01', 'Bridal', '2026-07-01 07:18:15'),
(2, 'uploads/2.jpg', 'Elegant White Frock', 'Bridal', 'Frock', 55000.00, '2026-06-27 00:45:50', 'Sophisticated gown featuring delicate pearl work.', '2026-07-11 05:57:01', 'Vintage', '2026-07-01 07:18:15'),
(3, 'uploads/3.jpg', 'Modern Frock', 'Bridal', 'Frock', 42000.00, '2026-06-27 00:45:50', 'Hand-woven silk fabric with intricate floral patterns.', '2026-07-11 05:57:01', 'Bridal', '2026-07-01 07:18:15'),
(4, 'uploads/4.jpg', 'Floral Frock', 'Bridal', 'Frock', 48000.00, '2026-06-27 00:45:50', 'Rich golden hues perfect for a graceful look.', '2026-07-11 05:57:01', 'Bridal', '2026-07-01 07:18:15'),
(5, 'uploads/5.jpg', 'Silk Frock', 'Bridal', 'Frock', 35000.00, '2026-06-27 00:45:50', 'Simple yet stunning design for a graceful appearance.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(6, 'uploads/6.jpg', 'Vintage Frock', 'Bridal', 'Frock', 60000.00, '2026-06-27 00:45:50', 'Breathtaking design with premium crystal detailing.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(7, 'uploads/7.jpg', 'Princess Frock', 'Bridal', 'Frock', 46000.00, '2026-06-27 00:45:50', 'Timeless silk frock with authentic cultural patterns.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(8, 'uploads/8.jpg', 'Simple Elegance Frock', 'Bridal', 'Frock', 52000.00, '2026-06-27 00:45:50', 'Luxury velvet fabric with royal gold embroidery.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(9, 'uploads/9.jpg', 'Evening Frock', 'Bridal', 'Frock', 44000.00, '2026-06-27 00:45:50', 'Sophisticated lace work for a classy appearance.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(10, 'uploads/11.jpg', 'Lace Bridal Frock', 'Bridal', 'Frock', 62000.00, '2026-06-27 00:45:50', 'Exclusive designer piece with vibrant color tones.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(11, 'uploads/12.jpg', 'Traditional Kandyan', 'Bridal', 'Kandyan Set', 41000.00, '2026-06-27 00:45:50', 'Soft pastel shades for a modern bridal vibe.', '2026-07-11 05:57:01', 'Bridal', '2026-07-01 07:18:15'),
(12, 'uploads/13.jpg', 'Royal Kandyan', 'Bridal', 'Kandyan Set', 49000.00, '2026-06-27 00:45:50', 'Masterful embroidery on premium lightweight fabric.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(13, 'uploads/14.jpg', 'Classic Kandyan', 'Bridal', 'Kandyan Set', 53000.00, '2026-06-27 00:45:50', 'Perfect for your reception with sparkling details.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(14, 'uploads/15.jpg', 'Embroidery Kandyan', 'Bridal', 'Kandyan Set', 57000.00, '2026-06-27 00:45:50', 'A touch of vintage beauty for your special day.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(15, 'uploads/16.jpg', 'Gold Pattern Kandyan', 'Bridal', 'Kandyan Set', 65000.00, '2026-06-27 00:45:50', 'Luxurious blend of pure silk and traditional zari.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(16, 'uploads/17.jpg', 'Modern Kandyan', 'Bridal', 'Kandyan Set', 47000.00, '2026-06-27 00:45:50', 'Lightweight net lehenga with delicate handwork.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(17, 'uploads/18.jpg', 'Royal Lehenga', 'Bridal', 'Lehenga', 68000.00, '2026-06-27 00:45:50', 'Highly detailed royal lehenga for a showstopper look.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(18, 'uploads/19.jpg', 'Bridal Lehenga', 'Bridal', 'Lehenga\r\n', 50000.00, '2026-06-27 00:45:50', 'Pure white ethereal lehenga for a dream-like wedding.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(22, 'uploads/20.jpg', 'Black Elegant Frock', 'Bridal', 'Frock', 12500.00, '2026-06-27 06:04:12', 'This is a beautiful black color frock design.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(23, 'uploads/1782540367_21.jpeg', 'white party  frock', 'Bridal', 'Frock', 16000.00, '2026-06-27 06:06:07', 'This is a beautiful black color frock design', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(24, 'uploads/1782673164_1.10.jpg', 'Royal Kandyan Nilame', 'Groom', 'Kandyan Set', 20000.00, '2026-06-28 18:59:24', 'Traditional Sri Lankan Nilame attire with intricate gold embroidery and royal ornaments.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(25, 'uploads/1.4.jpg', 'Premium Groom Tuxedo', 'Groom', 'Full Suit', 35000.00, '2026-06-28 19:05:13', 'A sophisticated white and black three-piece tuxedo.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(26, 'uploads/1.5.jpg', 'Classic Black & White Tuxedo', 'Groom', 'Full Suit', 32000.00, '2026-06-28 19:05:13', 'Elegant slim-fit tuxedo featuring a sleek design.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(27, 'uploads/1.6.jpg', 'Royal Burgundy Suit', 'Groom', 'Full Suit', 42000.00, '2026-06-28 19:05:13', 'A stylish burgundy jacket paired with a white vest.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(28, 'uploads/1.7.jpg', 'Traditional Kandyan Nilame', 'Groom', 'Kandyan Set', 45000.00, '2026-06-28 19:05:13', 'Traditional Sri Lankan Nilame attire with gold embroidery.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(30, 'uploads/1.9.jpg', 'Blue Royal Kandyan', 'Groom', 'Kandyan Set', 46000.00, '2026-06-28 19:05:13', 'A majestic blue velvet Nilame outfit.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(31, 'uploads/2.1.jpg', 'Purple Royal Kandyan', 'Groom', 'Kandyan Set', 47000.00, '2026-06-28 19:05:13', 'Premium purple velvet Nilame attire.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(32, 'uploads/2.2.jpg', 'Vintage Grey Kandyan', 'Groom', 'Kandyan Set', 44000.00, '2026-06-28 19:05:13', 'An elegant grey-toned traditional Nilame outfit.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(33, 'uploads/2.3.jpg', 'Luxury Velvet Kandyan', 'Groom', 'Kandyan Set', 49000.00, '2026-06-28 19:05:13', 'High-end velvet Nilame attire.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(34, 'uploads/2.4.jpg', 'Modern Groom Kurta Set', 'Groom', 'Nilame Attire', 28000.00, '2026-06-28 19:05:13', 'A minimalist yet stylish kurta set.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(35, 'uploads/1782701342_24.jpg', 'Exquisite Traditional Kandyan Saree', 'Bridal', 'Kandyan Set', 25000.00, '2026-06-29 02:49:02', 'A premium white Kandyan bridal saree featuring intricate hand-worked embroidery and elegant puff sleeves, perfect for a traditional wedding', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(36, 'uploads/1782701477_22.jpg', 'Classic Elegance Bridal Kandyan', 'Bridal', 'Kandyan Set', 23000.00, '2026-06-29 02:51:17', 'A timeless white bridal Kandyan saree adorned with delicate pearl detailing and traditional ornaments, capturing a regal aesthetic.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(37, 'uploads/1782702166_2.6.jpg', 'Royal Gold Bridal Choker', 'Jewelry', 'Gold Set', 4500.00, '2026-06-29 03:02:46', 'Traditional heavy gold-plated choker set with intricate stone work and hanging pearls.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(38, 'uploads/1782702259_2.9.jpg', 'Floral CZ Gold Necklace', 'Jewelry', 'Gold Set', 5000.00, '2026-06-29 03:04:19', 'Elegant multi-layered gold necklace adorned with floral motifs and tear-drop crystals.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(39, 'uploads/1782702345_2.10.jpg', 'Classic Crystal Drop Set', 'Jewelry', 'Silver Set', 3500.00, '2026-06-29 03:05:45', 'Refined necklace set featuring marquise-cut stones and elegant pear-shaped drops.', '2026-07-11 05:57:01', 'Royal', '2026-07-01 07:18:15'),
(40, 'uploads/1782702428_3.1.jpg', 'Modern Minimalist silver Set', 'Jewelry', 'Silver Set', 3000.00, '2026-06-29 03:07:08', 'Stylish and sleek gold jewelry set suitable for a modern bridal or evening look.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(41, 'uploads/1782702571_2.7.jpg', 'Elegant Silver Bridal Jewelry Set', 'Jewelry', 'Silver Set', 4000.00, '2026-06-29 03:09:31', 'A sophisticated silver jewelry set featuring a detailed necklace and matching earrings, perfect for a refined bridal look.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(42, 'uploads/1782702733_2.8.jpg', 'Royal Golden Bridal Choker Set', 'Jewelry', 'Gold Set', 5000.00, '2026-06-29 03:12:13', 'A grand gold-plated choker set featuring intricate filigree work, stone embellishments, and traditional hanging pearl drops.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(43, 'uploads/1782702914_3.2.jpg', 'Classic Silver Bridal Jewelry Set', 'Jewelry', 'Silver Set', 10000.00, '2026-06-29 03:15:14', 'An elegant silver bridal set including a detailed necklace, matching earrings, and a sparkling crystal crown (tiara), perfect for a sophisticated look.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(44, 'uploads/1782702974_3.3.jpg', 'Royal Silver Crystal Tiara & Set', 'Jewelry', 'Silver Set', 13000.00, '2026-06-29 03:16:14', 'A premium silver jewelry ensemble featuring a regal crystal-encrusted crown and an intricately designed necklace set.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(45, 'uploads/1782703107_3.4.jpg', 'Royal Silver Crystal Tiara', 'Jewelry', 'Silver Set', 7000.00, '2026-06-29 03:18:27', 'A majestic silver-plated bridal crown featuring intricate crystal patterns and a sophisticated design, ideal for a queenly look.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(46, 'uploads/1782703183_3.5.jpg', 'Elegant Silver Floral Tiara', 'Jewelry', 'Silver set', 8000.00, '2026-06-29 03:19:43', 'A graceful silver-toned bridal tiara adorned with delicate floral accents and sparkling stones, perfect for a refined bridal aesthetic.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(47, 'uploads/1782703402_3.7.jpg', 'Golden Star Headband', 'Jewelry', 'Gold Set', 5500.00, '2026-06-29 03:23:22', 'A bridal headband handcrafted with delicate gold wire, embellished with tiny pearls and star-shaped crystal accents.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(48, 'uploads/1782703468_3.6.jpg', 'Crystal Leaf Headband', 'Jewelry', 'Sliver Set', 5500.00, '2026-06-29 03:24:28', 'A stunning silver-toned headpiece featuring intricately arranged sparkling crystals in a leaf and vine pattern.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(49, 'uploads/1782703518_3.8.jpg', 'Floral Gold Headband', 'Jewelry', 'Gold Set', 6500.00, '2026-06-29 03:25:18', 'An elegant gold-toned headband featuring delicate floral motifs, accented with small pearls and crystals for a chic look.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 07:18:15'),
(61, 'uploads/1782875359_005.jpg', 'Classic Wedding Set', 'Jewelry', 'Gold Set', 15000.00, '2026-07-01 03:09:19', 'Beautifully detailed bridal set, perfect for a traditional wedding.', '2026-07-11 05:57:01', 'Modern', '2026-07-01 08:39:19'),
(62, 'uploads/1782875923_004.jpg', 'Modern Bridal Set gold', 'Jewelry', 'Gold Set', 16000.00, '2026-07-01 03:18:43', 'Beautifully detailed bridal set, perfect for a traditional wedding', '2026-07-11 05:57:01', 'Modern', '2026-07-01 08:48:43'),
(67, 'uploads/1783758819_6a51ffe356bf5.jpg', 'kandiyan set gold', 'Jewelry', 'Gold Set', 25000.00, '2026-07-11 08:33:39', 'best kandiyan set', '2026-07-11 08:33:39', 'modern', '2026-07-11 14:03:39');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_deleted` tinyint(1) DEFAULT 0,
  `deleted_by` enum('admin','user','both') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 'system', 'Welcome to your admin dashboard!', 'admin_dashboard.php', 1, '2026-07-10 03:42:06'),
(2, 'system', 'Check pending bookings regularly.', 'admin_bookings.php', 1, '2026-07-10 03:42:06'),
(3, 'booking', 'Booking #24 status updated to Completed', 'admin_bookings.php', 1, '2026-07-10 03:59:06'),
(4, 'booking', 'Booking #27 status updated to Approved', 'admin_bookings.php', 1, '2026-07-10 05:19:55'),
(5, 'booking', 'Booking #30 status updated to Approved', 'admin_bookings.php', 1, '2026-07-11 07:55:43'),
(6, 'booking', 'Booking #31 status updated to Approved', 'admin_bookings.php', 1, '2026-07-11 08:05:04'),
(7, 'booking', 'Booking #21 status updated to Completed', 'admin_bookings.php', 1, '2026-07-11 11:51:50'),
(8, 'booking', 'Booking #25 status updated to Completed', 'admin_bookings.php', 1, '2026-07-11 11:51:58'),
(9, 'system', 'Booking #26 status updated to Cancelled', 'admin_bookings.php', 1, '2026-07-11 11:52:10'),
(10, 'testimonial', 'A testimonial has been approved.', 'admin_dashboard.php', 0, '2026-07-12 06:41:08'),
(11, 'booking', 'Booking #33 has been accepted.', 'admin_bookings.php', 0, '2026-07-12 08:03:55'),
(12, 'booking', 'Booking #34 has been accepted.', 'admin_bookings.php', 0, '2026-07-12 08:07:27'),
(13, 'booking', 'Booking #35 has been accepted.', 'admin_bookings.php', 0, '2026-07-13 07:05:51'),
(14, 'testimonial', 'A testimonial has been approved.', 'admin_dashboard.php', 0, '2026-07-13 07:49:17');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(50) DEFAULT 'text',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `setting_group` varchar(50) DEFAULT 'general',
  `is_required` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `created_at`, `updated_at`, `setting_group`, `is_required`) VALUES
(37, 'site_name', 'EverGlow.lk', 'text', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(38, 'site_tagline', 'Premium Wedding Studio', 'text', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(39, 'site_email', 'info@everglow.lk', 'email', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(40, 'site_phone', '+94 77 123 4567', 'text', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(41, 'site_address', 'Colombo, Sri Lanka', 'textarea', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(42, 'site_logo', '', 'image', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(43, 'site_favicon', '', 'image', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(44, 'social_facebook', 'https://facebook.com/everglow', 'url', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(45, 'social_instagram', 'https://instagram.com/everglow', 'url', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(46, 'social_youtube', 'https://youtube.com/everglow', 'url', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(47, 'social_twitter', 'https://twitter.com/everglow', 'url', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(48, 'social_linkedin', 'https://linkedin.com/company/everglow', 'url', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(49, 'booking_enabled', '1', 'toggle', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(50, 'booking_confirmation_email', '1', 'toggle', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(51, 'maintenance_mode', '0', 'toggle', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(52, 'timezone', 'Asia/Colombo', 'text', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(53, 'currency', 'LKR', 'text', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(54, 'currency_symbol', 'Rs', 'text', '2026-07-10 06:54:32', '2026-07-10 06:54:32', 'general', 0),
(55, 'dark_mode', '1', 'toggle', '2026-07-10 06:54:32', '2026-07-12 11:54:24', 'general', 0);

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `comment` text NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `name`, `comment`, `status`, `created_at`) VALUES
(1, 'sewwandi ', 'EverGlow team did an amazing job for my wedding! The bridal dressing was perfect and the service was very professional. Highly recommended!', 'approved', '2026-07-04 02:31:20'),
(2, 'dilhani sewwandi', 'fantastic website! The design is clean, professional, and incredibly easy to navigate. Highly recommended!', 'approved', '2026-07-08 16:34:01'),
(3, 'Navindu Akalanka', '\"The decoration team at EverGlow.lk did an amazing job! The Poruwa setup was beautiful and everything was perfect. They truly understood our vision. Highly recommended!', 'pending', '2026-07-11 10:33:28');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('active','inactive','pending') DEFAULT 'active',
  `role` enum('admin','user') DEFAULT 'user',
  `profile_picture` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`, `phone`, `address`, `status`, `role`, `profile_picture`) VALUES
(1, 'Vishoda Devindi', 'devindivishoda1231@gmail.com', '$2y$10$Ou7DtEPLsOMSIrXBpjtueOO42hVjU0YMDnWM6.y8Fa2Ls6Vq9H7I6', '2026-06-29 05:07:52', NULL, NULL, 'active', 'user', NULL),
(2, 'manjula samanthi', 'manjula1231@gmail.com', '$2y$10$up9GIUSlXsiQEjIjkQ9uQOJxPCuVorr6sBWBOnhWEXuH/axtUT16.', '2026-06-29 05:14:58', NULL, NULL, 'active', 'user', NULL),
(3, 'vishoda Devindi', 'vishodalk@gamil.com', '$2y$10$Mw37le34Opdre2/PrASMFeIBtS1TyLcRWaF2FfcJnSLGVgQacVsKa', '2026-06-29 05:18:48', NULL, NULL, 'active', 'user', NULL),
(10, 'nadeera ', 'nadeera@gamil.com', '$2y$10$Yv8nuHYcQbY09qRAMjp8geMKewEAmU9UfMYYrM5xecP8XCuhqgZZC', '2026-06-29 05:24:35', NULL, NULL, 'active', 'user', NULL),
(11, 'Amarasiri', 'amarasiri@gmail.com', '$2y$10$wjYcAJKLAeT2i7oGFiZXXeJhDw5fWHJruQXMxnYdl0l1wiuuuezr2', '2026-06-30 02:54:30', NULL, NULL, 'active', 'user', NULL),
(12, 'Navindu Akalanka', 'navindu991@gmail.com', '$2y$10$g5nGN/TJ09mttU5UgSrrNuOnH8eYEqcPY6RLyd5N7Oko8tfZCezSK', '2026-06-30 05:49:06', '0753844991', 'Welimada', 'active', 'user', 'uploads/profiles/profile_12_1783756998.jpg'),
(13, 'Imasha Nethmini', 'imasha12@gmail.com', '$2y$10$6DkjEOP5Eo2Kt8y21Q16/uzHHNhS250Ts05dZ5in25W5jlJxFrcGO', '2026-06-30 11:44:52', NULL, NULL, 'active', 'user', NULL),
(14, 'Dilhani Sewwandi', 'dilhani@gmail.com', '$2y$10$wokduoaJc655iPSidULyl.Prkrg3nqY4oFdiyImbbjAvfwcFSKgIW', '2026-07-04 05:53:00', NULL, NULL, 'active', 'user', NULL),
(15, 'Fathima Farwina', 'fathimafarwina05@gmail.com', '$2y$10$lLjOdHju51DuwndLvGYzqeS6JSRZvlSW0/bN/1iZgpSk4DjoPhcsq', '2026-07-10 05:32:34', '0716651383', 'Badulla', 'active', 'user', NULL),
(16, 'Nirmala samanthi', 'nirmala123@gmail.com', '$2y$10$sQEvAkeBTBzeij/8.3Y31OmW1NY0F97txOhhgZr7c3ycjJuVOiBqy', '2026-07-12 08:05:50', '0757352890', 'Badulla', 'active', 'user', NULL),
(17, 'Kondasinhala', 'kondasinha@gmail.com', '$2y$10$BQdJA.3bUfTi..f0bkKU4OSB5WX8VkXmNVACVVytdZMzw4b9LATWO', '2026-07-13 06:46:03', '07512568305', 'welimada', 'active', 'user', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `dark_mode` tinyint(1) DEFAULT 0,
  `notification_enabled` tinyint(1) DEFAULT 1,
  `email_notifications` tinyint(1) DEFAULT 1,
  `language` varchar(10) DEFAULT 'en',
  `theme_color` varchar(20) DEFAULT 'purple',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`id`, `user_id`, `dark_mode`, `notification_enabled`, `email_notifications`, `language`, `theme_color`, `created_at`, `updated_at`) VALUES
(1, 12, 1, 1, 1, 'en', 'purple', '2026-07-11 02:09:22', '2026-07-11 02:30:41'),
(2, 1, 0, 1, 1, 'en', 'purple', '2026-07-11 02:21:17', '2026-07-11 02:21:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `advanced_settings`
--
ALTER TABLE `advanced_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `chatbot_messages`
--
ALTER TABLE `chatbot_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `designs`
--
ALTER TABLE `designs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `advanced_settings`
--
ALTER TABLE `advanced_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `chatbot_messages`
--
ALTER TABLE `chatbot_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `designs`
--
ALTER TABLE `designs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `site_settings`
--
ALTER TABLE `site_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advanced_settings`
--
ALTER TABLE `advanced_settings`
  ADD CONSTRAINT `advanced_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `user_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
