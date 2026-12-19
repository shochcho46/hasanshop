-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20250811.7569edf1cc
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 19, 2026 at 01:12 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hasanshop`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `otp` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `otp_expires_at` timestamp NULL DEFAULT NULL,
  `otp_attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `otp_sent_count` smallint UNSIGNED NOT NULL DEFAULT '0',
  `otp_sent_date` date DEFAULT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `phone`, `status`, `email_verified_at`, `mobile_verified_at`, `otp`, `password`, `remember_token`, `created_at`, `updated_at`, `otp_expires_at`, `otp_attempts`, `otp_sent_count`, `otp_sent_date`, `locale`) VALUES
(1, 'Super Admin', 'admin@gmail.com', '01740303508', 1, '2024-12-31 14:16:04', '2024-12-31 14:16:04', '522189', '$2y$12$iMnM1aMcTHHaKFdCjjXJGuPQeBBYEq1NKAAOm7a8F1D4OZCru6gZ2', NULL, NULL, '2026-12-18 22:45:42', NULL, 0, 0, NULL, 'en'),
(2, 'Super Admin', 'najmul.kaushik@gmail.com', '01723360950', 1, '2026-12-19 12:45:16', '2026-12-19 12:45:20', NULL, '$2y$12$xpVeP9vh4q0r/uW7lheh4.MMD4UOnHrhga.cDnY9vWBMLyKbnTW0q', NULL, '2026-12-16 10:49:05', '2026-12-18 22:59:59', NULL, 0, 0, NULL, 'en');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('settings.all', 'a:51:{s:18:\"general.store_name\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:9:\"HasanShop\";s:9:\"encrypted\";b:0;}s:12:\"general.logo\";a:3:{s:4:\"type\";s:4:\"file\";s:5:\"value\";s:27:\"settings/hasanshop-logo.svg\";s:9:\"encrypted\";b:0;}s:15:\"general.favicon\";a:3:{s:4:\"type\";s:4:\"file\";s:5:\"value\";s:30:\"settings/hasanshop-favicon.png\";s:9:\"encrypted\";b:0;}s:13:\"general.phone\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:13:\"general.email\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:15:\"general.address\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:23:\"general.currency_symbol\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:3:\"৳\";s:9:\"encrypted\";b:0;}s:16:\"general.timezone\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:10:\"Asia/Dhaka\";s:9:\"encrypted\";b:0;}s:19:\"general.site_status\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:4:\"live\";s:9:\"encrypted\";b:0;}s:16:\"general.facebook\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:17:\"general.instagram\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:15:\"general.youtube\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:14:\"general.tiktok\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:18:\"general.hero_title\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:21:\"general.hero_subtitle\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:18:\"general.hero_image\";a:3:{s:4:\"type\";s:4:\"file\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:25:\"general.announcement_text\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:31:\"checkout.guest_checkout_enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"1\";s:9:\"encrypted\";b:0;}s:29:\"checkout.registration_enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"1\";s:9:\"encrypted\";b:0;}s:20:\"checkout.cod_enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"1\";s:9:\"encrypted\";b:0;}s:31:\"checkout.online_payment_enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"0\";s:9:\"encrypted\";b:0;}s:20:\"delivery.default_fee\";a:3:{s:4:\"type\";s:7:\"decimal\";s:5:\"value\";s:5:\"80.00\";s:9:\"encrypted\";b:0;}s:31:\"delivery.location_based_enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"0\";s:9:\"encrypted\";b:0;}s:25:\"delivery.inside_dhaka_fee\";a:3:{s:4:\"type\";s:7:\"decimal\";s:5:\"value\";s:5:\"70.00\";s:9:\"encrypted\";b:0;}s:26:\"delivery.outside_dhaka_fee\";a:3:{s:4:\"type\";s:7:\"decimal\";s:5:\"value\";s:6:\"130.00\";s:9:\"encrypted\";b:0;}s:32:\"delivery.free_delivery_threshold\";a:3:{s:4:\"type\";s:7:\"decimal\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:21:\"delivery.instructions\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:15:\"payment.gateway\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:27:\"payment.sslcommerz_store_id\";a:3:{s:4:\"type\";s:6:\"secret\";s:5:\"value\";N;s:9:\"encrypted\";b:1;}s:33:\"payment.sslcommerz_store_password\";a:3:{s:4:\"type\";s:6:\"secret\";s:5:\"value\";N;s:9:\"encrypted\";b:1;}s:15:\"payment.sandbox\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"1\";s:9:\"encrypted\";b:0;}s:25:\"courier.steadfast_enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"1\";s:9:\"encrypted\";b:0;}s:25:\"courier.steadfast_api_key\";a:3:{s:4:\"type\";s:6:\"secret\";s:5:\"value\";N;s:9:\"encrypted\";b:1;}s:28:\"courier.steadfast_secret_key\";a:3:{s:4:\"type\";s:6:\"secret\";s:5:\"value\";N;s:9:\"encrypted\";b:1;}s:26:\"courier.steadfast_base_url\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:32:\"https://portal.packzy.com/api/v1\";s:9:\"encrypted\";b:0;}s:19:\"courier.pickup_name\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:20:\"courier.pickup_phone\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:22:\"courier.pickup_address\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:21:\"courier.webhook_token\";a:3:{s:4:\"type\";s:6:\"secret\";s:5:\"value\";N;s:9:\"encrypted\";b:1;}s:17:\"inventory.enabled\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"1\";s:9:\"encrypted\";b:0;}s:29:\"inventory.low_stock_threshold\";a:3:{s:4:\"type\";s:3:\"int\";s:5:\"value\";s:1:\"5\";s:9:\"encrypted\";b:0;}s:28:\"inventory.reservation_policy\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:15:\"deduct_on_order\";s:9:\"encrypted\";b:0;}s:35:\"notification.order_confirmation_sms\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"0\";s:9:\"encrypted\";b:0;}s:29:\"notification.order_status_sms\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"0\";s:9:\"encrypted\";b:0;}s:34:\"notification.admin_new_order_email\";a:3:{s:4:\"type\";s:4:\"bool\";s:5:\"value\";s:1:\"0\";s:9:\"encrypted\";b:0;}s:31:\"notification.admin_notify_email\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";N;s:9:\"encrypted\";b:0;}s:11:\"pages.about\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:314:\"We are an online shop based in Bangladesh. We choose every product we sell with care and price it fairly.\n\nOrder in a minute with just your name, mobile number and address. No account is needed, and you can pay with cash when your parcel arrives.\n\nQuestions? Call or message us any day and a real person will help.\";s:9:\"encrypted\";b:0;}s:13:\"pages.privacy\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:442:\"We collect only what we need to deliver your order: your name, mobile number and delivery address, plus your email if you choose to give it.\n\nWe share your delivery details with our courier partner only to deliver your parcel. We never sell your information.\n\nOnline payments are processed by our payment gateway. We never see or store your card or mobile banking PIN.\n\nYou can ask us to update or delete your account information at any time.\";s:9:\"encrypted\";b:0;}s:11:\"pages.terms\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:374:\"Prices are shown in Bangladeshi Taka and are confirmed when you place your order. The delivery fee is shown at checkout before you confirm.\n\nWe may call you to confirm an order before it ships. Orders we cannot confirm may be cancelled.\n\nProduct photos are for illustration; small differences in colour or packaging can happen.\n\nBy placing an order you agree to these terms.\";s:9:\"encrypted\";b:0;}s:13:\"pages.returns\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:327:\"Check your parcel when it arrives. If an item is damaged, wrong or missing, tell the delivery person or contact us within 3 days.\n\nUnused items in their original packaging can be returned within 7 days of delivery. We refund or replace the item once we receive it.\n\nDelivery fees are not refundable unless the mistake was ours.\";s:9:\"encrypted\";b:0;}s:22:\"general.default_locale\";a:3:{s:4:\"type\";s:6:\"string\";s:5:\"value\";s:2:\"en\";s:9:\"encrypted\";b:0;}}', 2113044861);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` bigint UNSIGNED NOT NULL,
  `token` char(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`id`, `token`, `user_id`, `expires_at`, `created_at`, `updated_at`) VALUES
(7, 'tzol76hL5Rirls6UdyedOs9Pa0ip11p6hp0vP01Q', 4, NULL, '2026-12-18 18:45:59', '2026-12-18 21:58:46'),
(9, 'NcAPCsT2J9dPX4DgA6yb1u5dms1vhLRAR5d9aXfy', 3, NULL, '2026-12-18 22:38:23', '2026-12-18 22:39:31'),
(13, '1VkV1QNcs52e9fK1CP98XX65099ehVhIfFkJWMO1', NULL, '2027-01-17 22:56:56', '2026-12-18 22:56:56', '2026-12-18 22:56:56'),
(14, 'A5IDvXr3FfAXNoIHm4DnqzQUXkNScDywCUCBdV9u', NULL, '2027-01-17 22:57:15', '2026-12-18 22:57:15', '2026-12-18 22:57:15'),
(15, 'XQIpZPifiWKZGiepwrzN7zovqiz0V2AtVpzB7QkE', NULL, '2027-01-17 22:59:30', '2026-12-18 22:59:30', '2026-12-18 22:59:30'),
(16, '7pgX9kae9NfqTVmwb8RvP5g6iqbPrEZYlCCYOi5Q', NULL, '2027-01-18 10:53:07', '2026-12-19 10:44:13', '2026-12-19 10:53:07');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` bigint UNSIGNED NOT NULL,
  `cart_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`id`, `cart_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(4, 9, 2, 4, '2026-12-18 22:38:23', '2026-12-18 22:39:31'),
(8, 13, 3, 1, '2026-12-18 22:56:56', '2026-12-18 22:56:56'),
(9, 14, 3, 1, '2026-12-18 22:57:15', '2026-12-18 22:57:15'),
(10, 15, 3, 2, '2026-12-18 22:59:30', '2026-12-18 22:59:30');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_bn` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `name_bn`, `slug`, `description`, `description_bn`, `is_active`, `sort_order`, `created_at`, `updated_at`, `deleted_at`) VALUES
(2, 'Smart Gadgets', 'স্মার্ট গ্যাজেট', 'smart-gadgets', 'Everyday tech that makes life smoother: true-wireless earbuds, smartwatches, power banks, portable speakers and keyboards. Every gadget is checked before dispatch and comes with a 7-day replacement warranty.', 'প্রতিদিনের জীবন সহজ করার মতো প্রযুক্তি: ট্রু-ওয়্যারলেস ইয়ারবাড, স্মার্টওয়াচ, পাওয়ার ব্যাংক, পোর্টেবল স্পিকার আর কিবোর্ড। প্রতিটি গ্যাজেট পাঠানোর আগে চেক করা হয় এবং সাথে থাকছে ৭ দিনের রিপ্লেসমেন্ট ওয়ারেন্টি।', 1, 1, '2026-12-18 18:29:33', '2026-12-18 22:26:39', NULL),
(3, 'Urban Fashion', 'আরবান ফ্যাশন', 'urban-fashion', 'Street-ready essentials for everyday style: denim, sneakers, bags, sunglasses and hoodies. Easy exchange within 7 days if the size is not right.', 'প্রতিদিনের স্টাইলের জন্য দরকারি সব: ডেনিম, স্নিকার্স, ব্যাগ, সানগ্লাস আর হুডি। সাইজ না মিললে ৭ দিনের মধ্যে সহজেই এক্সচেঞ্জ করতে পারবেন।', 1, 2, '2026-12-18 18:29:33', '2026-12-18 22:26:39', NULL),
(4, 'boti', NULL, 'boti', NULL, NULL, 1, 3, '2026-12-18 21:56:49', '2026-12-18 21:56:49', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `countries`
--

CREATE TABLE `countries` (
  `id` bigint UNSIGNED NOT NULL,
  `iso` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nicename` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `iso3` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numcode` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phonecode` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `countries`
--

INSERT INTO `countries` (`id`, `iso`, `name`, `nicename`, `iso3`, `numcode`, `phonecode`) VALUES
(1, 'AF', 'AFGHANISTAN', 'Afghanistan', 'AFG', '4', '93'),
(2, 'AL', 'ALBANIA', 'Albania', 'ALB', '8', '355'),
(3, 'DZ', 'ALGERIA', 'Algeria', 'DZA', '12', '213'),
(4, 'AS', 'AMERICAN SAMOA', 'American Samoa', 'ASM', '16', '1684'),
(5, 'AD', 'ANDORRA', 'Andorra', 'AND', '20', '376'),
(6, 'AO', 'ANGOLA', 'Angola', 'AGO', '24', '244'),
(7, 'AI', 'ANGUILLA', 'Anguilla', 'AIA', '660', '1264'),
(8, 'AQ', 'ANTARCTICA', 'Antarctica', NULL, NULL, '0'),
(9, 'AG', 'ANTIGUA AND BARBUDA', 'Antigua and Barbuda', 'ATG', '28', '1268'),
(10, 'AR', 'ARGENTINA', 'Argentina', 'ARG', '32', '54'),
(11, 'AM', 'ARMENIA', 'Armenia', 'ARM', '51', '374'),
(12, 'AW', 'ARUBA', 'Aruba', 'ABW', '533', '297'),
(13, 'AU', 'AUSTRALIA', 'Australia', 'AUS', '36', '61'),
(14, 'AT', 'AUSTRIA', 'Austria', 'AUT', '40', '43'),
(15, 'AZ', 'AZERBAIJAN', 'Azerbaijan', 'AZE', '31', '994'),
(16, 'BS', 'BAHAMAS', 'Bahamas', 'BHS', '44', '1242'),
(17, 'BH', 'BAHRAIN', 'Bahrain', 'BHR', '48', '973'),
(18, 'BD', 'BANGLADESH', 'Bangladesh', 'BGD', '50', '880'),
(19, 'BB', 'BARBADOS', 'Barbados', 'BRB', '52', '1246'),
(20, 'BY', 'BELARUS', 'Belarus', 'BLR', '112', '375'),
(21, 'BE', 'BELGIUM', 'Belgium', 'BEL', '56', '32'),
(22, 'BZ', 'BELIZE', 'Belize', 'BLZ', '84', '501'),
(23, 'BJ', 'BENIN', 'Benin', 'BEN', '204', '229'),
(24, 'BM', 'BERMUDA', 'Bermuda', 'BMU', '60', '1441'),
(25, 'BT', 'BHUTAN', 'Bhutan', 'BTN', '64', '975'),
(26, 'BO', 'BOLIVIA', 'Bolivia', 'BOL', '68', '591'),
(27, 'BA', 'BOSNIA AND HERZEGOVINA', 'Bosnia and Herzegovina', 'BIH', '70', '387'),
(28, 'BW', 'BOTSWANA', 'Botswana', 'BWA', '72', '267'),
(29, 'BV', 'BOUVET ISLAND', 'Bouvet Island', NULL, NULL, '0'),
(30, 'BR', 'BRAZIL', 'Brazil', 'BRA', '76', '55'),
(31, 'IO', 'BRITISH INDIAN OCEAN TERRITORY', 'British Indian Ocean Territory', NULL, NULL, '246'),
(32, 'BN', 'BRUNEI DARUSSALAM', 'Brunei Darussalam', 'BRN', '96', '673'),
(33, 'BG', 'BULGARIA', 'Bulgaria', 'BGR', '100', '359'),
(34, 'BF', 'BURKINA FASO', 'Burkina Faso', 'BFA', '854', '226'),
(35, 'BI', 'BURUNDI', 'Burundi', 'BDI', '108', '257'),
(36, 'KH', 'CAMBODIA', 'Cambodia', 'KHM', '116', '855'),
(37, 'CM', 'CAMEROON', 'Cameroon', 'CMR', '120', '237'),
(38, 'CA', 'CANADA', 'Canada', 'CAN', '124', '1'),
(39, 'CV', 'CAPE VERDE', 'Cape Verde', 'CPV', '132', '238'),
(40, 'KY', 'CAYMAN ISLANDS', 'Cayman Islands', 'CYM', '136', '1345'),
(41, 'CF', 'CENTRAL AFRICAN REPUBLIC', 'Central African Republic', 'CAF', '140', '236'),
(42, 'TD', 'CHAD', 'Chad', 'TCD', '148', '235'),
(43, 'CL', 'CHILE', 'Chile', 'CHL', '152', '56'),
(44, 'CN', 'CHINA', 'China', 'CHN', '156', '86'),
(45, 'CX', 'CHRISTMAS ISLAND', 'Christmas Island', NULL, NULL, '61'),
(46, 'CC', 'COCOS (KEELING) ISLANDS', 'Cocos (Keeling) Islands', NULL, NULL, '672'),
(47, 'CO', 'COLOMBIA', 'Colombia', 'COL', '170', '57'),
(48, 'KM', 'COMOROS', 'Comoros', 'COM', '174', '269'),
(49, 'CG', 'CONGO', 'Congo', 'COG', '178', '242'),
(50, 'CD', 'CONGO, THE DEMOCRATIC REPUBLIC OF THE', 'Congo, the Democratic Republic of the', 'COD', '180', '242'),
(51, 'CK', 'COOK ISLANDS', 'Cook Islands', 'COK', '184', '682'),
(52, 'CR', 'COSTA RICA', 'Costa Rica', 'CRI', '188', '506'),
(53, 'CI', 'COTE D\'IVOIRE', 'Cote D\'Ivoire', 'CIV', '384', '225'),
(54, 'HR', 'CROATIA', 'Croatia', 'HRV', '191', '385'),
(55, 'CU', 'CUBA', 'Cuba', 'CUB', '192', '53'),
(56, 'CY', 'CYPRUS', 'Cyprus', 'CYP', '196', '357'),
(57, 'CZ', 'CZECH REPUBLIC', 'Czech Republic', 'CZE', '203', '420'),
(58, 'DK', 'DENMARK', 'Denmark', 'DNK', '208', '45'),
(59, 'DJ', 'DJIBOUTI', 'Djibouti', 'DJI', '262', '253'),
(60, 'DM', 'DOMINICA', 'Dominica', 'DMA', '212', '1767'),
(61, 'DO', 'DOMINICAN REPUBLIC', 'Dominican Republic', 'DOM', '214', '1809'),
(62, 'EC', 'ECUADOR', 'Ecuador', 'ECU', '218', '593'),
(63, 'EG', 'EGYPT', 'Egypt', 'EGY', '818', '20'),
(64, 'SV', 'EL SALVADOR', 'El Salvador', 'SLV', '222', '503'),
(65, 'GQ', 'EQUATORIAL GUINEA', 'Equatorial Guinea', 'GNQ', '226', '240'),
(66, 'ER', 'ERITREA', 'Eritrea', 'ERI', '232', '291'),
(67, 'EE', 'ESTONIA', 'Estonia', 'EST', '233', '372'),
(68, 'ET', 'ETHIOPIA', 'Ethiopia', 'ETH', '231', '251'),
(69, 'FK', 'FALKLAND ISLANDS (MALVINAS)', 'Falkland Islands (Malvinas)', 'FLK', '238', '500'),
(70, 'FO', 'FAROE ISLANDS', 'Faroe Islands', 'FRO', '234', '298'),
(71, 'FJ', 'FIJI', 'Fiji', 'FJI', '242', '679'),
(72, 'FI', 'FINLAND', 'Finland', 'FIN', '246', '358'),
(73, 'FR', 'FRANCE', 'France', 'FRA', '250', '33'),
(74, 'GF', 'FRENCH GUIANA', 'French Guiana', 'GUF', '254', '594'),
(75, 'PF', 'FRENCH POLYNESIA', 'French Polynesia', 'PYF', '258', '689'),
(76, 'TF', 'FRENCH SOUTHERN TERRITORIES', 'French Southern Territories', NULL, NULL, '0'),
(77, 'GA', 'GABON', 'Gabon', 'GAB', '266', '241'),
(78, 'GM', 'GAMBIA', 'Gambia', 'GMB', '270', '220'),
(79, 'GE', 'GEORGIA', 'Georgia', 'GEO', '268', '995'),
(80, 'DE', 'GERMANY', 'Germany', 'DEU', '276', '49'),
(81, 'GH', 'GHANA', 'Ghana', 'GHA', '288', '233'),
(82, 'GI', 'GIBRALTAR', 'Gibraltar', 'GIB', '292', '350'),
(83, 'GR', 'GREECE', 'Greece', 'GRC', '300', '30'),
(84, 'GL', 'GREENLAND', 'Greenland', 'GRL', '304', '299'),
(85, 'GD', 'GRENADA', 'Grenada', 'GRD', '308', '1473'),
(86, 'GP', 'GUADELOUPE', 'Guadeloupe', 'GLP', '312', '590'),
(87, 'GU', 'GUAM', 'Guam', 'GUM', '316', '1671'),
(88, 'GT', 'GUATEMALA', 'Guatemala', 'GTM', '320', '502'),
(89, 'GN', 'GUINEA', 'Guinea', 'GIN', '324', '224'),
(90, 'GW', 'GUINEA-BISSAU', 'Guinea-Bissau', 'GNB', '624', '245'),
(91, 'GY', 'GUYANA', 'Guyana', 'GUY', '328', '592'),
(92, 'HT', 'HAITI', 'Haiti', 'HTI', '332', '509'),
(93, 'HM', 'HEARD ISLAND AND MCDONALD ISLANDS', 'Heard Island and Mcdonald Islands', NULL, NULL, '0'),
(94, 'VA', 'HOLY SEE (VATICAN CITY STATE)', 'Holy See (Vatican City State)', 'VAT', '336', '39'),
(95, 'HN', 'HONDURAS', 'Honduras', 'HND', '340', '504'),
(96, 'HK', 'HONG KONG', 'Hong Kong', 'HKG', '344', '852'),
(97, 'HU', 'HUNGARY', 'Hungary', 'HUN', '348', '36'),
(98, 'IS', 'ICELAND', 'Iceland', 'ISL', '352', '354'),
(99, 'IN', 'INDIA', 'India', 'IND', '356', '91'),
(100, 'ID', 'INDONESIA', 'Indonesia', 'IDN', '360', '62'),
(101, 'IR', 'IRAN, ISLAMIC REPUBLIC OF', 'Iran, Islamic Republic of', 'IRN', '364', '98'),
(102, 'IQ', 'IRAQ', 'Iraq', 'IRQ', '368', '964'),
(103, 'IE', 'IRELAND', 'Ireland', 'IRL', '372', '353'),
(104, 'IL', 'ISRAEL', 'Israel', 'ISR', '376', '972'),
(105, 'IT', 'ITALY', 'Italy', 'ITA', '380', '39'),
(106, 'JM', 'JAMAICA', 'Jamaica', 'JAM', '388', '1876'),
(107, 'JP', 'JAPAN', 'Japan', 'JPN', '392', '81'),
(108, 'JO', 'JORDAN', 'Jordan', 'JOR', '400', '962'),
(109, 'KZ', 'KAZAKHSTAN', 'Kazakhstan', 'KAZ', '398', '7'),
(110, 'KE', 'KENYA', 'Kenya', 'KEN', '404', '254'),
(111, 'KI', 'KIRIBATI', 'Kiribati', 'KIR', '296', '686'),
(112, 'KP', 'KOREA, DEMOCRATIC PEOPLE\'S REPUBLIC OF', 'Korea, Democratic People\'s Republic of', 'PRK', '408', '850'),
(113, 'KR', 'KOREA, REPUBLIC OF', 'Korea, Republic of', 'KOR', '410', '82'),
(114, 'KW', 'KUWAIT', 'Kuwait', 'KWT', '414', '965'),
(115, 'KG', 'KYRGYZSTAN', 'Kyrgyzstan', 'KGZ', '417', '996'),
(116, 'LA', 'LAO PEOPLE\'S DEMOCRATIC REPUBLIC', 'Lao People\'s Democratic Republic', 'LAO', '418', '856'),
(117, 'LV', 'LATVIA', 'Latvia', 'LVA', '428', '371'),
(118, 'LB', 'LEBANON', 'Lebanon', 'LBN', '422', '961'),
(119, 'LS', 'LESOTHO', 'Lesotho', 'LSO', '426', '266'),
(120, 'LR', 'LIBERIA', 'Liberia', 'LBR', '430', '231'),
(121, 'LY', 'LIBYAN ARAB JAMAHIRIYA', 'Libyan Arab Jamahiriya', 'LBY', '434', '218'),
(122, 'LI', 'LIECHTENSTEIN', 'Liechtenstein', 'LIE', '438', '423'),
(123, 'LT', 'LITHUANIA', 'Lithuania', 'LTU', '440', '370'),
(124, 'LU', 'LUXEMBOURG', 'Luxembourg', 'LUX', '442', '352'),
(125, 'MO', 'MACAO', 'Macao', 'MAC', '446', '853'),
(126, 'MK', 'MACEDONIA, THE FORMER YUGOSLAV REPUBLIC OF', 'Macedonia, the Former Yugoslav Republic of', 'MKD', '807', '389'),
(127, 'MG', 'MADAGASCAR', 'Madagascar', 'MDG', '450', '261'),
(128, 'MW', 'MALAWI', 'Malawi', 'MWI', '454', '265'),
(129, 'MY', 'MALAYSIA', 'Malaysia', 'MYS', '458', '60'),
(130, 'MV', 'MALDIVES', 'Maldives', 'MDV', '462', '960'),
(131, 'ML', 'MALI', 'Mali', 'MLI', '466', '223'),
(132, 'MT', 'MALTA', 'Malta', 'MLT', '470', '356'),
(133, 'MH', 'MARSHALL ISLANDS', 'Marshall Islands', 'MHL', '584', '692'),
(134, 'MQ', 'MARTINIQUE', 'Martinique', 'MTQ', '474', '596'),
(135, 'MR', 'MAURITANIA', 'Mauritania', 'MRT', '478', '222'),
(136, 'MU', 'MAURITIUS', 'Mauritius', 'MUS', '480', '230'),
(137, 'YT', 'MAYOTTE', 'Mayotte', NULL, NULL, '269'),
(138, 'MX', 'MEXICO', 'Mexico', 'MEX', '484', '52'),
(139, 'FM', 'MICRONESIA, FEDERATED STATES OF', 'Micronesia, Federated States of', 'FSM', '583', '691'),
(140, 'MD', 'MOLDOVA, REPUBLIC OF', 'Moldova, Republic of', 'MDA', '498', '373'),
(141, 'MC', 'MONACO', 'Monaco', 'MCO', '492', '377'),
(142, 'MN', 'MONGOLIA', 'Mongolia', 'MNG', '496', '976'),
(143, 'MS', 'MONTSERRAT', 'Montserrat', 'MSR', '500', '1664'),
(144, 'MA', 'MOROCCO', 'Morocco', 'MAR', '504', '212'),
(145, 'MZ', 'MOZAMBIQUE', 'Mozambique', 'MOZ', '508', '258'),
(146, 'MM', 'MYANMAR', 'Myanmar', 'MMR', '104', '95'),
(147, 'NA', 'NAMIBIA', 'Namibia', 'NAM', '516', '264'),
(148, 'NR', 'NAURU', 'Nauru', 'NRU', '520', '674'),
(149, 'NP', 'NEPAL', 'Nepal', 'NPL', '524', '977'),
(150, 'NL', 'NETHERLANDS', 'Netherlands', 'NLD', '528', '31'),
(151, 'AN', 'NETHERLANDS ANTILLES', 'Netherlands Antilles', 'ANT', '530', '599'),
(152, 'NC', 'NEW CALEDONIA', 'New Caledonia', 'NCL', '540', '687'),
(153, 'NZ', 'NEW ZEALAND', 'New Zealand', 'NZL', '554', '64'),
(154, 'NI', 'NICARAGUA', 'Nicaragua', 'NIC', '558', '505'),
(155, 'NE', 'NIGER', 'Niger', 'NER', '562', '227'),
(156, 'NG', 'NIGERIA', 'Nigeria', 'NGA', '566', '234'),
(157, 'NU', 'NIUE', 'Niue', 'NIU', '570', '683'),
(158, 'NF', 'NORFOLK ISLAND', 'Norfolk Island', 'NFK', '574', '672'),
(159, 'MP', 'NORTHERN MARIANA ISLANDS', 'Northern Mariana Islands', 'MNP', '580', '1670'),
(160, 'NO', 'NORWAY', 'Norway', 'NOR', '578', '47'),
(161, 'OM', 'OMAN', 'Oman', 'OMN', '512', '968'),
(162, 'PK', 'PAKISTAN', 'Pakistan', 'PAK', '586', '92'),
(163, 'PW', 'PALAU', 'Palau', 'PLW', '585', '680'),
(164, 'PS', 'PALESTINIAN TERRITORY, OCCUPIED', 'Palestinian Territory, Occupied', NULL, NULL, '970'),
(165, 'PA', 'PANAMA', 'Panama', 'PAN', '591', '507'),
(166, 'PG', 'PAPUA NEW GUINEA', 'Papua New Guinea', 'PNG', '598', '675'),
(167, 'PY', 'PARAGUAY', 'Paraguay', 'PRY', '600', '595'),
(168, 'PE', 'PERU', 'Peru', 'PER', '604', '51'),
(169, 'PH', 'PHILIPPINES', 'Philippines', 'PHL', '608', '63'),
(170, 'PN', 'PITCAIRN', 'Pitcairn', 'PCN', '612', '0'),
(171, 'PL', 'POLAND', 'Poland', 'POL', '616', '48'),
(172, 'PT', 'PORTUGAL', 'Portugal', 'PRT', '620', '351'),
(173, 'PR', 'PUERTO RICO', 'Puerto Rico', 'PRI', '630', '1787'),
(174, 'QA', 'QATAR', 'Qatar', 'QAT', '634', '974'),
(175, 'RE', 'REUNION', 'Reunion', 'REU', '638', '262'),
(176, 'RO', 'ROMANIA', 'Romania', 'ROM', '642', '40'),
(177, 'RU', 'RUSSIAN FEDERATION', 'Russian Federation', 'RUS', '643', '70'),
(178, 'RW', 'RWANDA', 'Rwanda', 'RWA', '646', '250'),
(179, 'SH', 'SAINT HELENA', 'Saint Helena', 'SHN', '654', '290'),
(180, 'KN', 'SAINT KITTS AND NEVIS', 'Saint Kitts and Nevis', 'KNA', '659', '1869'),
(181, 'LC', 'SAINT LUCIA', 'Saint Lucia', 'LCA', '662', '1758'),
(182, 'PM', 'SAINT PIERRE AND MIQUELON', 'Saint Pierre and Miquelon', 'SPM', '666', '508'),
(183, 'VC', 'SAINT VINCENT AND THE GRENADINES', 'Saint Vincent and the Grenadines', 'VCT', '670', '1784'),
(184, 'WS', 'SAMOA', 'Samoa', 'WSM', '882', '684'),
(185, 'SM', 'SAN MARINO', 'San Marino', 'SMR', '674', '378'),
(186, 'ST', 'SAO TOME AND PRINCIPE', 'Sao Tome and Principe', 'STP', '678', '239'),
(187, 'SA', 'SAUDI ARABIA', 'Saudi Arabia', 'SAU', '682', '966'),
(188, 'SN', 'SENEGAL', 'Senegal', 'SEN', '686', '221'),
(189, 'CS', 'SERBIA AND MONTENEGRO', 'Serbia and Montenegro', NULL, NULL, '381'),
(190, 'SC', 'SEYCHELLES', 'Seychelles', 'SYC', '690', '248'),
(191, 'SL', 'SIERRA LEONE', 'Sierra Leone', 'SLE', '694', '232'),
(192, 'SG', 'SINGAPORE', 'Singapore', 'SGP', '702', '65'),
(193, 'SK', 'SLOVAKIA', 'Slovakia', 'SVK', '703', '421'),
(194, 'SI', 'SLOVENIA', 'Slovenia', 'SVN', '705', '386'),
(195, 'SB', 'SOLOMON ISLANDS', 'Solomon Islands', 'SLB', '90', '677'),
(196, 'SO', 'SOMALIA', 'Somalia', 'SOM', '706', '252'),
(197, 'ZA', 'SOUTH AFRICA', 'South Africa', 'ZAF', '710', '27'),
(198, 'GS', 'SOUTH GEORGIA AND THE SOUTH SANDWICH ISLANDS', 'South Georgia and the South Sandwich Islands', NULL, NULL, '0'),
(199, 'ES', 'SPAIN', 'Spain', 'ESP', '724', '34'),
(200, 'LK', 'SRI LANKA', 'Sri Lanka', 'LKA', '144', '94'),
(201, 'SD', 'SUDAN', 'Sudan', 'SDN', '736', '249'),
(202, 'SR', 'SURINAME', 'Suriname', 'SUR', '740', '597'),
(203, 'SJ', 'SVALBARD AND JAN MAYEN', 'Svalbard and Jan Mayen', 'SJM', '744', '47'),
(204, 'SZ', 'SWAZILAND', 'Swaziland', 'SWZ', '748', '268'),
(205, 'SE', 'SWEDEN', 'Sweden', 'SWE', '752', '46'),
(206, 'CH', 'SWITZERLAND', 'Switzerland', 'CHE', '756', '41'),
(207, 'SY', 'SYRIAN ARAB REPUBLIC', 'Syrian Arab Republic', 'SYR', '760', '963'),
(208, 'TW', 'TAIWAN, PROVINCE OF CHINA', 'Taiwan, Province of China', 'TWN', '158', '886'),
(209, 'TJ', 'TAJIKISTAN', 'Tajikistan', 'TJK', '762', '992'),
(210, 'TZ', 'TANZANIA, UNITED REPUBLIC OF', 'Tanzania, United Republic of', 'TZA', '834', '191'),
(211, 'TH', 'THAILAND', 'Thailand', 'THA', '764', '66'),
(212, 'TL', 'TIMOR-LESTE', 'Timor-Leste', NULL, NULL, '670'),
(213, 'TG', 'TOGO', 'Togo', 'TGO', '768', '228'),
(214, 'TK', 'TOKELAU', 'Tokelau', 'TKL', '772', '690'),
(215, 'TO', 'TONGA', 'Tonga', 'TON', '776', '676'),
(216, 'TT', 'TRINIDAD AND TOBAGO', 'Trinidad and Tobago', 'TTO', '780', '1868'),
(217, 'TN', 'TUNISIA', 'Tunisia', 'TUN', '788', '216'),
(218, 'TR', 'TURKEY', 'Turkey', 'TUR', '792', '90'),
(219, 'TM', 'TURKMENISTAN', 'Turkmenistan', 'TKM', '795', '7370'),
(220, 'TC', 'TURKS AND CAICOS ISLANDS', 'Turks and Caicos Islands', 'TCA', '796', '1649'),
(221, 'TV', 'TUVALU', 'Tuvalu', 'TUV', '798', '688'),
(222, 'UG', 'UGANDA', 'Uganda', 'UGA', '800', '256'),
(223, 'UA', 'UKRAINE', 'Ukraine', 'UKR', '804', '380'),
(224, 'AE', 'UNITED ARAB EMIRATES', 'United Arab Emirates', 'ARE', '784', '971'),
(225, 'GB', 'UNITED KINGDOM', 'United Kingdom', 'GBR', '826', '44'),
(226, 'US', 'UNITED STATES', 'United States', 'USA', '840', '1'),
(227, 'UM', 'UNITED STATES MINOR OUTLYING ISLANDS', 'United States Minor Outlying Islands', NULL, NULL, '1'),
(228, 'UY', 'URUGUAY', 'Uruguay', 'URY', '858', '598'),
(229, 'UZ', 'UZBEKISTAN', 'Uzbekistan', 'UZB', '860', '998'),
(230, 'VU', 'VANUATU', 'Vanuatu', 'VUT', '548', '678'),
(231, 'VE', 'VENEZUELA', 'Venezuela', 'VEN', '862', '58'),
(232, 'VN', 'VIET NAM', 'Viet Nam', 'VNM', '704', '84'),
(233, 'VG', 'VIRGIN ISLANDS, BRITISH', 'Virgin Islands, British', 'VGB', '92', '1284'),
(234, 'VI', 'VIRGIN ISLANDS, U.S.', 'Virgin Islands, U.s.', 'VIR', '850', '1340'),
(235, 'WF', 'WALLIS AND FUTUNA', 'Wallis and Futuna', 'WLF', '876', '681'),
(236, 'EH', 'WESTERN SAHARA', 'Western Sahara', 'ESH', '732', '212'),
(237, 'YE', 'YEMEN', 'Yemen', 'YEM', '887', '967'),
(238, 'ZM', 'ZAMBIA', 'Zambia', 'ZMB', '894', '260'),
(239, 'ZW', 'ZIMBABWE', 'Zimbabwe', 'ZWE', '716', '263');

-- --------------------------------------------------------

--
-- Table structure for table `courier_accounts`
--

CREATE TABLE `courier_accounts` (
  `id` bigint UNSIGNED NOT NULL,
  `driver` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credentials` text COLLATE utf8mb4_unicode_ci,
  `base_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `webhook_token` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `settings` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courier_accounts`
--

INSERT INTO `courier_accounts` (`id`, `driver`, `name`, `credentials`, `base_url`, `webhook_token`, `is_active`, `is_default`, `settings`, `created_at`, `updated_at`) VALUES
(1, 'steadfast', 'SteadFast', 'eyJpdiI6IkMybEM3ampRR3lsMEFxaitwNnVONnc9PSIsInZhbHVlIjoiaDB3T0c4U2FVaXFabDZmZ28vYmdVVEQ1aVNrR3YyRWhUdDdRMlVSRVlRRHlveXJ4akdiVGV0aklLZmt3UW1tb2xoWmU2TU9ncnM2RnJvbUEwL0xQdFRpakN1WUwrUGYxTlJVaDJhUG80V3VQeUpybFhReXdxV2dGSENqTGl2T2IiLCJtYWMiOiI4OWEyYTdlNWUzNGVjZDE3YWViZDBjMGIwZjljZDUwNGM1YTgxNzFlMDA1MjZiMmYyNmU1MGQxMjE2ODA4NmQ5IiwidGFnIjoiIn0=', 'https://portal.packzy.com/api/v1', 'eyJpdiI6ImxlLzNmQXdBOUtFUHJSZ0h2ZTViRnc9PSIsInZhbHVlIjoiMXJWekJTclBmN3VvL1dBN0piR3p5bFE0dE9xUTJiMFlQTmRFMER3L3RwOEwvN3JVbkhLdHk4aUx1cHQyYy92dCIsIm1hYyI6IjY3NzczMGRiZGViYTk1YjAzMTA1ZGIzMmQ1NGUyYTg5MDQ2ODgxYTI1ZTE4YjY2M2E3NzE4MTJkZjc4NDZjMjgiLCJ0YWciOiIifQ==', 1, 1, NULL, '2026-12-19 12:31:00', '2026-12-19 12:35:19');

-- --------------------------------------------------------

--
-- Table structure for table `courier_shipments`
--

CREATE TABLE `courier_shipments` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `courier_account_id` bigint UNSIGNED DEFAULT NULL,
  `consignment_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `courier_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cod_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `request_payload` json DEFAULT NULL,
  `response_payload` json DEFAULT NULL,
  `last_error` text COLLATE utf8mb4_unicode_ci,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `booked_at` timestamp NULL DEFAULT NULL,
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courier_status_logs`
--

CREATE TABLE `courier_status_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `shipment_id` bigint UNSIGNED NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `payload` json DEFAULT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_addresses`
--

CREATE TABLE `customer_addresses` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `label` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Home',
  `recipient_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address_line` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `area` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'inside_dhaka|outside_dhaka',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `education_types`
--

CREATE TABLE `education_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint UNSIGNED NOT NULL,
  `expense_category_id` bigint UNSIGNED NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `expense_date` date NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_by_admin_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_delivery_expense` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `slug`, `is_delivery_expense`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Packaging', 'packaging', 0, 1, '2026-12-16 21:34:07', '2026-12-16 21:34:07'),
(2, 'Marketing', 'marketing', 0, 1, '2026-12-16 21:34:07', '2026-12-16 21:34:07'),
(3, 'Office', 'office', 0, 1, '2026-12-16 21:34:07', '2026-12-16 21:34:07'),
(4, 'Courier', 'courier', 1, 1, '2026-12-16 21:34:07', '2026-12-16 21:34:07'),
(5, 'Other', 'other', 0, 1, '2026-12-16 21:34:07', '2026-12-16 21:34:07');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `genders`
--

CREATE TABLE `genders` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_movements`
--

CREATE TABLE `inventory_movements` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity_change` int NOT NULL,
  `stock_after` int UNSIGNED NOT NULL,
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint UNSIGNED DEFAULT NULL,
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_movements`
--

INSERT INTO `inventory_movements` (`id`, `product_id`, `type`, `quantity_change`, `stock_after`, `reference_type`, `reference_id`, `note`, `created_by_type`, `created_by_id`, `created_at`) VALUES
(2, 2, 'initial', 42, 42, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(3, 3, 'initial', 18, 18, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(4, 4, 'initial', 60, 60, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(5, 5, 'initial', 4, 4, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(6, 6, 'initial', 12, 12, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(7, 7, 'initial', 25, 25, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(8, 8, 'initial', 30, 30, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(9, 9, 'initial', 9, 9, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(10, 10, 'initial', 48, 48, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(11, 11, 'initial', 35, 35, NULL, NULL, 'Initial stock', NULL, NULL, '2026-12-18 18:29:33'),
(14, 13, 'initial', 300, 300, NULL, NULL, 'Initial stock', 'App\\Models\\Admin', 2, '2026-12-18 21:58:13'),
(16, 13, 'adjustment', 12, 311, NULL, NULL, 'new purchase', 'App\\Models\\Admin', 1, '2026-12-18 22:43:58');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(111, 'default', '{\"uuid\":\"63e3b5c1-0388-4742-a15b-5f1d36f7c086\",\"displayName\":\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Jobs\\\\PerformConversionsJob\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"deleteWhenMissingModels\":true,\"data\":{\"commandName\":\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Jobs\\\\PerformConversionsJob\",\"command\":\"O:58:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Jobs\\\\PerformConversionsJob\\\":6:{s:14:\\\"\\u0000*\\u0000conversions\\\";O:52:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\ConversionCollection\\\":2:{s:8:\\\"\\u0000*\\u0000items\\\";a:3:{i:0;O:42:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Conversion\\\":12:{s:12:\\\"\\u0000*\\u0000fileNamer\\\";O:54:\\\"Spatie\\\\MediaLibrary\\\\Support\\\\FileNamer\\\\DefaultFileNamer\\\":0:{}s:28:\\\"\\u0000*\\u0000extractVideoFrameAtSecond\\\";d:0;s:16:\\\"\\u0000*\\u0000manipulations\\\";O:45:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Manipulations\\\":1:{s:16:\\\"\\u0000*\\u0000manipulations\\\";a:3:{s:8:\\\"optimize\\\";a:1:{i:0;O:36:\\\"Spatie\\\\ImageOptimizer\\\\OptimizerChain\\\":4:{s:13:\\\"\\u0000*\\u0000optimizers\\\";a:7:{i:0;O:42:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Jpegoptim\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m85\\\";i:1;s:7:\\\"--force\\\";i:2;s:11:\\\"--strip-all\\\";i:3;s:17:\\\"--all-progressive\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:9:\\\"jpegoptim\\\";}i:1;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Pngquant\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:7:\\\"--force\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"pngquant\\\";}i:2;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Optipng\\\":5:{s:7:\\\"options\\\";a:3:{i:0;s:3:\\\"-i0\\\";i:1;s:3:\\\"-o2\\\";i:2;s:6:\\\"-quiet\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"optipng\\\";}i:3;O:37:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Svgo\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:20:\\\"--disable=cleanupIDs\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:4:\\\"svgo\\\";}i:4;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Gifsicle\\\":5:{s:7:\\\"options\\\";a:2:{i:0;s:2:\\\"-b\\\";i:1;s:3:\\\"-O3\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"gifsicle\\\";}i:5;O:38:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Cwebp\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m 6\\\";i:1;s:8:\\\"-pass 10\\\";i:2;s:3:\\\"-mt\\\";i:3;s:5:\\\"-q 90\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:5:\\\"cwebp\\\";}i:6;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Avifenc\\\":6:{s:7:\\\"options\\\";a:8:{i:0;s:14:\\\"-a cq-level=23\\\";i:1;s:6:\\\"-j all\\\";i:2;s:7:\\\"--min 0\\\";i:3;s:8:\\\"--max 63\\\";i:4;s:12:\\\"--minalpha 0\\\";i:5;s:13:\\\"--maxalpha 63\\\";i:6;s:14:\\\"-a end-usage=q\\\";i:7;s:12:\\\"-a tune=ssim\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"avifenc\\\";s:16:\\\"decodeBinaryName\\\";s:7:\\\"avifdec\\\";}}s:9:\\\"\\u0000*\\u0000logger\\\";O:33:\\\"Spatie\\\\ImageOptimizer\\\\DummyLogger\\\":0:{}s:10:\\\"\\u0000*\\u0000timeout\\\";i:60;s:15:\\\"\\u0000*\\u0000errorHandler\\\";N;}}s:6:\\\"format\\\";a:1:{i:0;s:4:\\\"webp\\\";}s:5:\\\"width\\\";a:1:{i:0;i:400;}}}s:23:\\\"\\u0000*\\u0000performOnCollections\\\";a:0:{}s:17:\\\"\\u0000*\\u0000performOnQueue\\\";b:1;s:18:\\\"\\u0000*\\u0000performDeferred\\\";b:0;s:26:\\\"\\u0000*\\u0000keepOriginalImageFormat\\\";b:0;s:27:\\\"\\u0000*\\u0000generateResponsiveImages\\\";b:0;s:18:\\\"\\u0000*\\u0000widthCalculator\\\";N;s:24:\\\"\\u0000*\\u0000loadingAttributeValue\\\";N;s:16:\\\"\\u0000*\\u0000pdfPageNumber\\\";i:1;s:7:\\\"\\u0000*\\u0000name\\\";s:5:\\\"thumb\\\";}i:1;O:42:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Conversion\\\":12:{s:12:\\\"\\u0000*\\u0000fileNamer\\\";O:54:\\\"Spatie\\\\MediaLibrary\\\\Support\\\\FileNamer\\\\DefaultFileNamer\\\":0:{}s:28:\\\"\\u0000*\\u0000extractVideoFrameAtSecond\\\";d:0;s:16:\\\"\\u0000*\\u0000manipulations\\\";O:45:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Manipulations\\\":1:{s:16:\\\"\\u0000*\\u0000manipulations\\\";a:3:{s:8:\\\"optimize\\\";a:1:{i:0;O:36:\\\"Spatie\\\\ImageOptimizer\\\\OptimizerChain\\\":4:{s:13:\\\"\\u0000*\\u0000optimizers\\\";a:7:{i:0;O:42:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Jpegoptim\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m85\\\";i:1;s:7:\\\"--force\\\";i:2;s:11:\\\"--strip-all\\\";i:3;s:17:\\\"--all-progressive\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:9:\\\"jpegoptim\\\";}i:1;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Pngquant\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:7:\\\"--force\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"pngquant\\\";}i:2;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Optipng\\\":5:{s:7:\\\"options\\\";a:3:{i:0;s:3:\\\"-i0\\\";i:1;s:3:\\\"-o2\\\";i:2;s:6:\\\"-quiet\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"optipng\\\";}i:3;O:37:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Svgo\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:20:\\\"--disable=cleanupIDs\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:4:\\\"svgo\\\";}i:4;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Gifsicle\\\":5:{s:7:\\\"options\\\";a:2:{i:0;s:2:\\\"-b\\\";i:1;s:3:\\\"-O3\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"gifsicle\\\";}i:5;O:38:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Cwebp\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m 6\\\";i:1;s:8:\\\"-pass 10\\\";i:2;s:3:\\\"-mt\\\";i:3;s:5:\\\"-q 90\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:5:\\\"cwebp\\\";}i:6;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Avifenc\\\":6:{s:7:\\\"options\\\";a:8:{i:0;s:14:\\\"-a cq-level=23\\\";i:1;s:6:\\\"-j all\\\";i:2;s:7:\\\"--min 0\\\";i:3;s:8:\\\"--max 63\\\";i:4;s:12:\\\"--minalpha 0\\\";i:5;s:13:\\\"--maxalpha 63\\\";i:6;s:14:\\\"-a end-usage=q\\\";i:7;s:12:\\\"-a tune=ssim\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"avifenc\\\";s:16:\\\"decodeBinaryName\\\";s:7:\\\"avifdec\\\";}}s:9:\\\"\\u0000*\\u0000logger\\\";O:33:\\\"Spatie\\\\ImageOptimizer\\\\DummyLogger\\\":0:{}s:10:\\\"\\u0000*\\u0000timeout\\\";i:60;s:15:\\\"\\u0000*\\u0000errorHandler\\\";N;}}s:6:\\\"format\\\";a:1:{i:0;s:4:\\\"webp\\\";}s:5:\\\"width\\\";a:1:{i:0;i:800;}}}s:23:\\\"\\u0000*\\u0000performOnCollections\\\";a:0:{}s:17:\\\"\\u0000*\\u0000performOnQueue\\\";b:1;s:18:\\\"\\u0000*\\u0000performDeferred\\\";b:0;s:26:\\\"\\u0000*\\u0000keepOriginalImageFormat\\\";b:0;s:27:\\\"\\u0000*\\u0000generateResponsiveImages\\\";b:0;s:18:\\\"\\u0000*\\u0000widthCalculator\\\";N;s:24:\\\"\\u0000*\\u0000loadingAttributeValue\\\";N;s:16:\\\"\\u0000*\\u0000pdfPageNumber\\\";i:1;s:7:\\\"\\u0000*\\u0000name\\\";s:4:\\\"card\\\";}i:2;O:42:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Conversion\\\":12:{s:12:\\\"\\u0000*\\u0000fileNamer\\\";O:54:\\\"Spatie\\\\MediaLibrary\\\\Support\\\\FileNamer\\\\DefaultFileNamer\\\":0:{}s:28:\\\"\\u0000*\\u0000extractVideoFrameAtSecond\\\";d:0;s:16:\\\"\\u0000*\\u0000manipulations\\\";O:45:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Manipulations\\\":1:{s:16:\\\"\\u0000*\\u0000manipulations\\\";a:3:{s:8:\\\"optimize\\\";a:1:{i:0;O:36:\\\"Spatie\\\\ImageOptimizer\\\\OptimizerChain\\\":4:{s:13:\\\"\\u0000*\\u0000optimizers\\\";a:7:{i:0;O:42:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Jpegoptim\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m85\\\";i:1;s:7:\\\"--force\\\";i:2;s:11:\\\"--strip-all\\\";i:3;s:17:\\\"--all-progressive\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:9:\\\"jpegoptim\\\";}i:1;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Pngquant\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:7:\\\"--force\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"pngquant\\\";}i:2;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Optipng\\\":5:{s:7:\\\"options\\\";a:3:{i:0;s:3:\\\"-i0\\\";i:1;s:3:\\\"-o2\\\";i:2;s:6:\\\"-quiet\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"optipng\\\";}i:3;O:37:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Svgo\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:20:\\\"--disable=cleanupIDs\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:4:\\\"svgo\\\";}i:4;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Gifsicle\\\":5:{s:7:\\\"options\\\";a:2:{i:0;s:2:\\\"-b\\\";i:1;s:3:\\\"-O3\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"gifsicle\\\";}i:5;O:38:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Cwebp\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m 6\\\";i:1;s:8:\\\"-pass 10\\\";i:2;s:3:\\\"-mt\\\";i:3;s:5:\\\"-q 90\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:5:\\\"cwebp\\\";}i:6;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Avifenc\\\":6:{s:7:\\\"options\\\";a:8:{i:0;s:14:\\\"-a cq-level=23\\\";i:1;s:6:\\\"-j all\\\";i:2;s:7:\\\"--min 0\\\";i:3;s:8:\\\"--max 63\\\";i:4;s:12:\\\"--minalpha 0\\\";i:5;s:13:\\\"--maxalpha 63\\\";i:6;s:14:\\\"-a end-usage=q\\\";i:7;s:12:\\\"-a tune=ssim\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"avifenc\\\";s:16:\\\"decodeBinaryName\\\";s:7:\\\"avifdec\\\";}}s:9:\\\"\\u0000*\\u0000logger\\\";O:33:\\\"Spatie\\\\ImageOptimizer\\\\DummyLogger\\\":0:{}s:10:\\\"\\u0000*\\u0000timeout\\\";i:60;s:15:\\\"\\u0000*\\u0000errorHandler\\\";N;}}s:6:\\\"format\\\";a:1:{i:0;s:4:\\\"webp\\\";}s:5:\\\"width\\\";a:1:{i:0;i:1600;}}}s:23:\\\"\\u0000*\\u0000performOnCollections\\\";a:0:{}s:17:\\\"\\u0000*\\u0000performOnQueue\\\";b:1;s:18:\\\"\\u0000*\\u0000performDeferred\\\";b:0;s:26:\\\"\\u0000*\\u0000keepOriginalImageFormat\\\";b:0;s:27:\\\"\\u0000*\\u0000generateResponsiveImages\\\";b:0;s:18:\\\"\\u0000*\\u0000widthCalculator\\\";N;s:24:\\\"\\u0000*\\u0000loadingAttributeValue\\\";N;s:16:\\\"\\u0000*\\u0000pdfPageNumber\\\";i:1;s:7:\\\"\\u0000*\\u0000name\\\";s:5:\\\"large\\\";}}s:28:\\\"\\u0000*\\u0000escapeWhenCastingToString\\\";b:0;}s:8:\\\"\\u0000*\\u0000media\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:49:\\\"Spatie\\\\MediaLibrary\\\\MediaCollections\\\\Models\\\\Media\\\";s:2:\\\"id\\\";i:36;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:14:\\\"\\u0000*\\u0000onlyMissing\\\";b:0;s:10:\\\"connection\\\";s:8:\\\"database\\\";s:5:\\\"queue\\\";s:0:\\\"\\\";s:11:\\\"afterCommit\\\";b:1;}\",\"batchId\":null},\"createdAt\":1797631094,\"delay\":null}', 0, NULL, 1797631094, 1797631094),
(112, 'default', '{\"uuid\":\"bd70dc2e-3722-449c-b994-115d7ebe36d4\",\"displayName\":\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Jobs\\\\PerformConversionsJob\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"countCrashesAsExceptions\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"deleteWhenMissingModels\":true,\"data\":{\"commandName\":\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Jobs\\\\PerformConversionsJob\",\"command\":\"O:58:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Jobs\\\\PerformConversionsJob\\\":6:{s:14:\\\"\\u0000*\\u0000conversions\\\";O:52:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\ConversionCollection\\\":2:{s:8:\\\"\\u0000*\\u0000items\\\";a:3:{i:0;O:42:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Conversion\\\":12:{s:12:\\\"\\u0000*\\u0000fileNamer\\\";O:54:\\\"Spatie\\\\MediaLibrary\\\\Support\\\\FileNamer\\\\DefaultFileNamer\\\":0:{}s:28:\\\"\\u0000*\\u0000extractVideoFrameAtSecond\\\";d:0;s:16:\\\"\\u0000*\\u0000manipulations\\\";O:45:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Manipulations\\\":1:{s:16:\\\"\\u0000*\\u0000manipulations\\\";a:3:{s:8:\\\"optimize\\\";a:1:{i:0;O:36:\\\"Spatie\\\\ImageOptimizer\\\\OptimizerChain\\\":4:{s:13:\\\"\\u0000*\\u0000optimizers\\\";a:7:{i:0;O:42:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Jpegoptim\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m85\\\";i:1;s:7:\\\"--force\\\";i:2;s:11:\\\"--strip-all\\\";i:3;s:17:\\\"--all-progressive\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:9:\\\"jpegoptim\\\";}i:1;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Pngquant\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:7:\\\"--force\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"pngquant\\\";}i:2;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Optipng\\\":5:{s:7:\\\"options\\\";a:3:{i:0;s:3:\\\"-i0\\\";i:1;s:3:\\\"-o2\\\";i:2;s:6:\\\"-quiet\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"optipng\\\";}i:3;O:37:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Svgo\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:20:\\\"--disable=cleanupIDs\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:4:\\\"svgo\\\";}i:4;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Gifsicle\\\":5:{s:7:\\\"options\\\";a:2:{i:0;s:2:\\\"-b\\\";i:1;s:3:\\\"-O3\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"gifsicle\\\";}i:5;O:38:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Cwebp\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m 6\\\";i:1;s:8:\\\"-pass 10\\\";i:2;s:3:\\\"-mt\\\";i:3;s:5:\\\"-q 90\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:5:\\\"cwebp\\\";}i:6;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Avifenc\\\":6:{s:7:\\\"options\\\";a:8:{i:0;s:14:\\\"-a cq-level=23\\\";i:1;s:6:\\\"-j all\\\";i:2;s:7:\\\"--min 0\\\";i:3;s:8:\\\"--max 63\\\";i:4;s:12:\\\"--minalpha 0\\\";i:5;s:13:\\\"--maxalpha 63\\\";i:6;s:14:\\\"-a end-usage=q\\\";i:7;s:12:\\\"-a tune=ssim\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"avifenc\\\";s:16:\\\"decodeBinaryName\\\";s:7:\\\"avifdec\\\";}}s:9:\\\"\\u0000*\\u0000logger\\\";O:33:\\\"Spatie\\\\ImageOptimizer\\\\DummyLogger\\\":0:{}s:10:\\\"\\u0000*\\u0000timeout\\\";i:60;s:15:\\\"\\u0000*\\u0000errorHandler\\\";N;}}s:6:\\\"format\\\";a:1:{i:0;s:4:\\\"webp\\\";}s:5:\\\"width\\\";a:1:{i:0;i:400;}}}s:23:\\\"\\u0000*\\u0000performOnCollections\\\";a:0:{}s:17:\\\"\\u0000*\\u0000performOnQueue\\\";b:1;s:18:\\\"\\u0000*\\u0000performDeferred\\\";b:0;s:26:\\\"\\u0000*\\u0000keepOriginalImageFormat\\\";b:0;s:27:\\\"\\u0000*\\u0000generateResponsiveImages\\\";b:0;s:18:\\\"\\u0000*\\u0000widthCalculator\\\";N;s:24:\\\"\\u0000*\\u0000loadingAttributeValue\\\";N;s:16:\\\"\\u0000*\\u0000pdfPageNumber\\\";i:1;s:7:\\\"\\u0000*\\u0000name\\\";s:5:\\\"thumb\\\";}i:1;O:42:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Conversion\\\":12:{s:12:\\\"\\u0000*\\u0000fileNamer\\\";O:54:\\\"Spatie\\\\MediaLibrary\\\\Support\\\\FileNamer\\\\DefaultFileNamer\\\":0:{}s:28:\\\"\\u0000*\\u0000extractVideoFrameAtSecond\\\";d:0;s:16:\\\"\\u0000*\\u0000manipulations\\\";O:45:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Manipulations\\\":1:{s:16:\\\"\\u0000*\\u0000manipulations\\\";a:3:{s:8:\\\"optimize\\\";a:1:{i:0;O:36:\\\"Spatie\\\\ImageOptimizer\\\\OptimizerChain\\\":4:{s:13:\\\"\\u0000*\\u0000optimizers\\\";a:7:{i:0;O:42:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Jpegoptim\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m85\\\";i:1;s:7:\\\"--force\\\";i:2;s:11:\\\"--strip-all\\\";i:3;s:17:\\\"--all-progressive\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:9:\\\"jpegoptim\\\";}i:1;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Pngquant\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:7:\\\"--force\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"pngquant\\\";}i:2;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Optipng\\\":5:{s:7:\\\"options\\\";a:3:{i:0;s:3:\\\"-i0\\\";i:1;s:3:\\\"-o2\\\";i:2;s:6:\\\"-quiet\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"optipng\\\";}i:3;O:37:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Svgo\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:20:\\\"--disable=cleanupIDs\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:4:\\\"svgo\\\";}i:4;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Gifsicle\\\":5:{s:7:\\\"options\\\";a:2:{i:0;s:2:\\\"-b\\\";i:1;s:3:\\\"-O3\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"gifsicle\\\";}i:5;O:38:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Cwebp\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m 6\\\";i:1;s:8:\\\"-pass 10\\\";i:2;s:3:\\\"-mt\\\";i:3;s:5:\\\"-q 90\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:5:\\\"cwebp\\\";}i:6;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Avifenc\\\":6:{s:7:\\\"options\\\";a:8:{i:0;s:14:\\\"-a cq-level=23\\\";i:1;s:6:\\\"-j all\\\";i:2;s:7:\\\"--min 0\\\";i:3;s:8:\\\"--max 63\\\";i:4;s:12:\\\"--minalpha 0\\\";i:5;s:13:\\\"--maxalpha 63\\\";i:6;s:14:\\\"-a end-usage=q\\\";i:7;s:12:\\\"-a tune=ssim\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"avifenc\\\";s:16:\\\"decodeBinaryName\\\";s:7:\\\"avifdec\\\";}}s:9:\\\"\\u0000*\\u0000logger\\\";O:33:\\\"Spatie\\\\ImageOptimizer\\\\DummyLogger\\\":0:{}s:10:\\\"\\u0000*\\u0000timeout\\\";i:60;s:15:\\\"\\u0000*\\u0000errorHandler\\\";N;}}s:6:\\\"format\\\";a:1:{i:0;s:4:\\\"webp\\\";}s:5:\\\"width\\\";a:1:{i:0;i:800;}}}s:23:\\\"\\u0000*\\u0000performOnCollections\\\";a:0:{}s:17:\\\"\\u0000*\\u0000performOnQueue\\\";b:1;s:18:\\\"\\u0000*\\u0000performDeferred\\\";b:0;s:26:\\\"\\u0000*\\u0000keepOriginalImageFormat\\\";b:0;s:27:\\\"\\u0000*\\u0000generateResponsiveImages\\\";b:0;s:18:\\\"\\u0000*\\u0000widthCalculator\\\";N;s:24:\\\"\\u0000*\\u0000loadingAttributeValue\\\";N;s:16:\\\"\\u0000*\\u0000pdfPageNumber\\\";i:1;s:7:\\\"\\u0000*\\u0000name\\\";s:4:\\\"card\\\";}i:2;O:42:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Conversion\\\":12:{s:12:\\\"\\u0000*\\u0000fileNamer\\\";O:54:\\\"Spatie\\\\MediaLibrary\\\\Support\\\\FileNamer\\\\DefaultFileNamer\\\":0:{}s:28:\\\"\\u0000*\\u0000extractVideoFrameAtSecond\\\";d:0;s:16:\\\"\\u0000*\\u0000manipulations\\\";O:45:\\\"Spatie\\\\MediaLibrary\\\\Conversions\\\\Manipulations\\\":1:{s:16:\\\"\\u0000*\\u0000manipulations\\\";a:3:{s:8:\\\"optimize\\\";a:1:{i:0;O:36:\\\"Spatie\\\\ImageOptimizer\\\\OptimizerChain\\\":4:{s:13:\\\"\\u0000*\\u0000optimizers\\\";a:7:{i:0;O:42:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Jpegoptim\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m85\\\";i:1;s:7:\\\"--force\\\";i:2;s:11:\\\"--strip-all\\\";i:3;s:17:\\\"--all-progressive\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:9:\\\"jpegoptim\\\";}i:1;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Pngquant\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:7:\\\"--force\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"pngquant\\\";}i:2;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Optipng\\\":5:{s:7:\\\"options\\\";a:3:{i:0;s:3:\\\"-i0\\\";i:1;s:3:\\\"-o2\\\";i:2;s:6:\\\"-quiet\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"optipng\\\";}i:3;O:37:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Svgo\\\":5:{s:7:\\\"options\\\";a:1:{i:0;s:20:\\\"--disable=cleanupIDs\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:4:\\\"svgo\\\";}i:4;O:41:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Gifsicle\\\":5:{s:7:\\\"options\\\";a:2:{i:0;s:2:\\\"-b\\\";i:1;s:3:\\\"-O3\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:8:\\\"gifsicle\\\";}i:5;O:38:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Cwebp\\\":5:{s:7:\\\"options\\\";a:4:{i:0;s:4:\\\"-m 6\\\";i:1;s:8:\\\"-pass 10\\\";i:2;s:3:\\\"-mt\\\";i:3;s:5:\\\"-q 90\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:5:\\\"cwebp\\\";}i:6;O:40:\\\"Spatie\\\\ImageOptimizer\\\\Optimizers\\\\Avifenc\\\":6:{s:7:\\\"options\\\";a:8:{i:0;s:14:\\\"-a cq-level=23\\\";i:1;s:6:\\\"-j all\\\";i:2;s:7:\\\"--min 0\\\";i:3;s:8:\\\"--max 63\\\";i:4;s:12:\\\"--minalpha 0\\\";i:5;s:13:\\\"--maxalpha 63\\\";i:6;s:14:\\\"-a end-usage=q\\\";i:7;s:12:\\\"-a tune=ssim\\\";}s:9:\\\"imagePath\\\";s:0:\\\"\\\";s:10:\\\"binaryPath\\\";s:0:\\\"\\\";s:7:\\\"tmpPath\\\";N;s:10:\\\"binaryName\\\";s:7:\\\"avifenc\\\";s:16:\\\"decodeBinaryName\\\";s:7:\\\"avifdec\\\";}}s:9:\\\"\\u0000*\\u0000logger\\\";O:33:\\\"Spatie\\\\ImageOptimizer\\\\DummyLogger\\\":0:{}s:10:\\\"\\u0000*\\u0000timeout\\\";i:60;s:15:\\\"\\u0000*\\u0000errorHandler\\\";N;}}s:6:\\\"format\\\";a:1:{i:0;s:4:\\\"webp\\\";}s:5:\\\"width\\\";a:1:{i:0;i:1600;}}}s:23:\\\"\\u0000*\\u0000performOnCollections\\\";a:0:{}s:17:\\\"\\u0000*\\u0000performOnQueue\\\";b:1;s:18:\\\"\\u0000*\\u0000performDeferred\\\";b:0;s:26:\\\"\\u0000*\\u0000keepOriginalImageFormat\\\";b:0;s:27:\\\"\\u0000*\\u0000generateResponsiveImages\\\";b:0;s:18:\\\"\\u0000*\\u0000widthCalculator\\\";N;s:24:\\\"\\u0000*\\u0000loadingAttributeValue\\\";N;s:16:\\\"\\u0000*\\u0000pdfPageNumber\\\";i:1;s:7:\\\"\\u0000*\\u0000name\\\";s:5:\\\"large\\\";}}s:28:\\\"\\u0000*\\u0000escapeWhenCastingToString\\\";b:0;}s:8:\\\"\\u0000*\\u0000media\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:49:\\\"Spatie\\\\MediaLibrary\\\\MediaCollections\\\\Models\\\\Media\\\";s:2:\\\"id\\\";i:37;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:14:\\\"\\u0000*\\u0000onlyMissing\\\";b:0;s:10:\\\"connection\\\";s:8:\\\"database\\\";s:5:\\\"queue\\\";s:0:\\\"\\\";s:11:\\\"afterCommit\\\";b:1;}\",\"batchId\":null},\"createdAt\":1797631094,\"delay\":null}', 0, NULL, 1797631094, 1797631094);

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `media`
--

CREATE TABLE `media` (
  `id` bigint UNSIGNED NOT NULL,
  `model_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint UNSIGNED NOT NULL,
  `uuid` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disk` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `conversions_disk` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint UNSIGNED NOT NULL,
  `manipulations` json NOT NULL,
  `custom_properties` json NOT NULL,
  `generated_conversions` json NOT NULL,
  `responsive_images` json NOT NULL,
  `order_column` int UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `media`
--

INSERT INTO `media` (`id`, `model_type`, `model_id`, `uuid`, `collection_name`, `name`, `file_name`, `mime_type`, `disk`, `conversions_disk`, `size`, `manipulations`, `custom_properties`, `generated_conversions`, `responsive_images`, `order_column`, `created_at`, `updated_at`) VALUES
(3, 'Modules\\Category\\Models\\Category', 2, '42edbae7-03e7-48ee-a538-cda7247d1390', 'image', 'category', 'category.jpg', 'image/jpeg', 's3', 's3', 321751, '[]', '[]', '{\"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:23:38'),
(4, 'Modules\\Product\\Models\\Product', 2, '7e9c9388-113f-427c-bc55-f40d23d429d6', 'main', 'aurora-buds-pro-anc-wireless-earbuds-main', 'aurora-buds-pro-anc-wireless-earbuds-main.jpg', 'image/jpeg', 's3', 's3', 243002, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:23:45'),
(5, 'Modules\\Product\\Models\\Product', 2, 'e9909edb-0230-4060-85ad-1d0822a2117f', 'gallery', 'aurora-buds-pro-anc-wireless-earbuds-1', 'aurora-buds-pro-anc-wireless-earbuds-1.jpg', 'image/jpeg', 's3', 's3', 117606, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:23:49'),
(6, 'Modules\\Product\\Models\\Product', 2, 'c96c2bc4-2f02-415f-91ba-64644f2cb988', 'gallery', 'aurora-buds-pro-anc-wireless-earbuds-2', 'aurora-buds-pro-anc-wireless-earbuds-2.jpg', 'image/jpeg', 's3', 's3', 62618, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:23:54'),
(7, 'Modules\\Product\\Models\\Product', 3, '9aeab8ad-6fda-4a7a-88ad-f55ab9d22989', 'main', 'pulse-fit-smartwatch-s2-main', 'pulse-fit-smartwatch-s2-main.jpg', 'image/jpeg', 's3', 's3', 91721, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:23:58'),
(8, 'Modules\\Product\\Models\\Product', 3, '6ffa60f5-2c07-4b6d-916b-c3bd9516bc81', 'gallery', 'pulse-fit-smartwatch-s2-1', 'pulse-fit-smartwatch-s2-1.jpg', 'image/jpeg', 's3', 's3', 64062, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:24:03'),
(9, 'Modules\\Product\\Models\\Product', 3, '9a73f4ff-12bc-44ac-868b-30bf1d0653ae', 'gallery', 'pulse-fit-smartwatch-s2-2', 'pulse-fit-smartwatch-s2-2.jpg', 'image/jpeg', 's3', 's3', 162988, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:24:07'),
(10, 'Modules\\Product\\Models\\Product', 4, '5151ba14-b365-4e06-9df6-86f43f5c2a54', 'main', 'voltmax-20000mah-power-bank-main', 'voltmax-20000mah-power-bank-main.jpg', 'image/jpeg', 's3', 's3', 405318, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:24:12'),
(11, 'Modules\\Product\\Models\\Product', 4, 'e26cd325-d408-4bc4-80bf-ee89a40c23ca', 'gallery', 'voltmax-20000mah-power-bank-1', 'voltmax-20000mah-power-bank-1.jpg', 'image/jpeg', 's3', 's3', 111124, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:24:16'),
(12, 'Modules\\Product\\Models\\Product', 4, '20ba8ab3-7503-4fdc-aa5a-5bca017b5786', 'gallery', 'voltmax-20000mah-power-bank-2', 'voltmax-20000mah-power-bank-2.jpg', 'image/jpeg', 's3', 's3', 157441, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:24:21'),
(13, 'Modules\\Product\\Models\\Product', 5, 'f5a71aba-194c-4146-b9b0-726d11dd2d24', 'main', 'bassdrum-portable-bluetooth-speaker-main', 'bassdrum-portable-bluetooth-speaker-main.jpg', 'image/jpeg', 's3', 's3', 194126, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:24:25'),
(14, 'Modules\\Product\\Models\\Product', 5, '68ef8248-6aff-47a0-899b-06ae94936379', 'gallery', 'bassdrum-portable-bluetooth-speaker-1', 'bassdrum-portable-bluetooth-speaker-1.jpg', 'image/jpeg', 's3', 's3', 127436, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:24:29'),
(15, 'Modules\\Product\\Models\\Product', 5, '0d76be24-d1a9-4f0a-a710-3d28bc3a55f3', 'gallery', 'bassdrum-portable-bluetooth-speaker-2', 'bassdrum-portable-bluetooth-speaker-2.jpg', 'image/jpeg', 's3', 's3', 120239, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:24:32'),
(16, 'Modules\\Product\\Models\\Product', 6, '1ee58cb9-c71d-4fcf-91e0-2e52b15aa742', 'main', 'keyforge-75-mechanical-keyboard-main', 'keyforge-75-mechanical-keyboard-main.jpg', 'image/jpeg', 's3', 's3', 235305, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:24:36'),
(17, 'Modules\\Product\\Models\\Product', 6, '300438d5-fcfa-4f1f-b571-e6c33ac97511', 'gallery', 'keyforge-75-mechanical-keyboard-1', 'keyforge-75-mechanical-keyboard-1.jpg', 'image/jpeg', 's3', 's3', 165566, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:24:40'),
(18, 'Modules\\Product\\Models\\Product', 6, '803b0039-270d-4a31-8ec4-98c4ccfa0f07', 'gallery', 'keyforge-75-mechanical-keyboard-2', 'keyforge-75-mechanical-keyboard-2.jpg', 'image/jpeg', 's3', 's3', 200852, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:24:44'),
(19, 'Modules\\Category\\Models\\Category', 3, '7b6dd3b3-5a94-4a9b-be2b-ee24f9335123', 'image', 'category', 'category.jpg', 'image/jpeg', 's3', 's3', 186005, '[]', '[]', '{\"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:24:46'),
(20, 'Modules\\Product\\Models\\Product', 7, '1dc8ec7f-6e36-48cc-92de-b1811c491846', 'main', 'raw-indigo-denim-jacket-main', 'raw-indigo-denim-jacket-main.jpg', 'image/jpeg', 's3', 's3', 221081, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:24:51'),
(21, 'Modules\\Product\\Models\\Product', 7, '80021f8f-9f9f-480e-a47b-512f0509f513', 'gallery', 'raw-indigo-denim-jacket-1', 'raw-indigo-denim-jacket-1.jpg', 'image/jpeg', 's3', 's3', 167790, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:24:55'),
(22, 'Modules\\Product\\Models\\Product', 7, 'd67f4078-2df9-48cd-ba4e-297b29fb2831', 'gallery', 'raw-indigo-denim-jacket-2', 'raw-indigo-denim-jacket-2.jpg', 'image/jpeg', 's3', 's3', 206596, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:24:59'),
(23, 'Modules\\Product\\Models\\Product', 8, '25b69e1c-8dfe-4fc2-95f3-c282a63bbdc1', 'main', 'cloudstep-white-leather-sneakers-main', 'cloudstep-white-leather-sneakers-main.jpg', 'image/jpeg', 's3', 's3', 95353, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:25:03'),
(24, 'Modules\\Product\\Models\\Product', 8, 'e15384b8-e5d5-4a8b-9748-42e8ce4d6256', 'gallery', 'cloudstep-white-leather-sneakers-1', 'cloudstep-white-leather-sneakers-1.jpg', 'image/jpeg', 's3', 's3', 184558, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:25:07'),
(25, 'Modules\\Product\\Models\\Product', 8, '3d70cd3f-5695-4478-aef4-a1ca55cfd671', 'gallery', 'cloudstep-white-leather-sneakers-2', 'cloudstep-white-leather-sneakers-2.jpg', 'image/jpeg', 's3', 's3', 102239, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:25:12'),
(26, 'Modules\\Product\\Models\\Product', 9, 'ca9e03be-0d0b-4a31-a367-2c16575480dd', 'main', 'heritage-leather-backpack-main', 'heritage-leather-backpack-main.jpg', 'image/jpeg', 's3', 's3', 137910, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:25:15'),
(27, 'Modules\\Product\\Models\\Product', 9, 'c72ba9ba-6caa-430f-ab13-c738ab79a96b', 'gallery', 'heritage-leather-backpack-1', 'heritage-leather-backpack-1.jpg', 'image/jpeg', 's3', 's3', 109908, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:25:19'),
(28, 'Modules\\Product\\Models\\Product', 9, 'f3a61ccb-9f62-4dec-8d38-cfd60d81d163', 'gallery', 'heritage-leather-backpack-2', 'heritage-leather-backpack-2.jpg', 'image/jpeg', 's3', 's3', 124349, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:25:23'),
(29, 'Modules\\Product\\Models\\Product', 10, '294d2fad-07b0-43a6-b86d-e09092b1c3bf', 'main', 'classic-polarized-wayfarer-sunglasses-main', 'classic-polarized-wayfarer-sunglasses-main.jpg', 'image/jpeg', 's3', 's3', 116476, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:25:27'),
(30, 'Modules\\Product\\Models\\Product', 10, '8b87e8c7-5108-4b32-89eb-1ff5642b362c', 'gallery', 'classic-polarized-wayfarer-sunglasses-1', 'classic-polarized-wayfarer-sunglasses-1.jpg', 'image/jpeg', 's3', 's3', 187231, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:25:31'),
(31, 'Modules\\Product\\Models\\Product', 10, '2c0982c3-d256-4c68-b9de-55b79991107d', 'gallery', 'classic-polarized-wayfarer-sunglasses-2', 'classic-polarized-wayfarer-sunglasses-2.jpg', 'image/jpeg', 's3', 's3', 50535, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:25:35'),
(32, 'Modules\\Product\\Models\\Product', 11, 'fdcf6f75-dc64-414f-b4ae-c18391e71c38', 'main', 'essential-fleece-pullover-hoodie-main', 'essential-fleece-pullover-hoodie-main.jpg', 'image/jpeg', 's3', 's3', 235165, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 1, '2026-12-18 18:29:33', '2026-12-18 20:25:39'),
(33, 'Modules\\Product\\Models\\Product', 11, '7c80c6d4-e20a-4359-8f0e-c88f299696f0', 'gallery', 'essential-fleece-pullover-hoodie-1', 'essential-fleece-pullover-hoodie-1.jpg', 'image/jpeg', 's3', 's3', 234145, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 2, '2026-12-18 18:29:33', '2026-12-18 20:25:44'),
(34, 'Modules\\Product\\Models\\Product', 11, '0a8e2647-1377-44b2-bd2d-eebd4a315758', 'gallery', 'essential-fleece-pullover-hoodie-2', 'essential-fleece-pullover-hoodie-2.jpg', 'image/jpeg', 's3', 's3', 208526, '[]', '[]', '{\"card\": true, \"large\": true, \"thumb\": true}', '[]', 3, '2026-12-18 18:29:33', '2026-12-18 20:25:47'),
(36, 'Modules\\Product\\Models\\Product', 13, '468d1327-b70b-4b9e-a325-a63373a0f155', 'main', '5.cherry-sour-new-768x819', '5.cherry-sour-new-768x819.jpg', 'image/jpeg', 's3', 's3', 50800, '[]', '[]', '[]', '[]', 1, '2026-12-18 21:58:13', '2026-12-18 21:58:13'),
(37, 'Modules\\Product\\Models\\Product', 13, 'c8d60111-3928-4370-bf87-acb2f49075cd', 'gallery', '2.mango-chilly-new-768x819', '2.mango-chilly-new-768x819.jpg', 'image/jpeg', 's3', 's3', 50737, '[]', '[]', '[]', '[]', 2, '2026-12-18 21:58:14', '2026-12-18 21:58:14');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2024_08_25_062138_create_countries_table', 1),
(5, '2024_08_25_065003_create_personal_access_tokens_table', 1),
(6, '2024_08_25_082908_create_professions_table', 1),
(7, '2024_08_25_083055_create_education_types_table', 1),
(8, '2024_08_25_083117_create_genders_table', 1),
(9, '2024_08_25_083340_create_user_details_table', 1),
(10, '2024_08_25_093802_create_religions_table', 1),
(11, '2024_08_27_054752_create_admins_table', 1),
(12, '2024_08_31_163847_create_permission_tables', 2),
(13, '2024_08_31_164000_create_media_table', 2),
(14, '2025_01_15_155437_create_oauth_auth_codes_table', 3),
(15, '2025_01_15_155438_create_oauth_access_tokens_table', 3),
(16, '2025_01_15_155439_create_oauth_refresh_tokens_table', 3),
(17, '2025_01_15_155440_create_oauth_clients_table', 3),
(18, '2025_01_15_155441_create_oauth_personal_access_clients_table', 3),
(19, '2026_12_16_000010_update_users_and_admins_for_foundation', 3),
(20, '2026_12_16_000020_upgrade_oauth_tables_to_passport_13', 3),
(21, '2026_12_16_000100_create_settings_table', 4),
(22, '2026_12_16_000400_create_customer_addresses_table', 5),
(23, '2026_12_16_000200_create_categories_table', 6),
(24, '2026_12_16_000300_create_products_table', 6),
(25, '2026_12_16_000301_create_inventory_movements_table', 6),
(26, '2026_12_16_000500_create_carts_tables', 7),
(27, '2026_12_16_000600_create_orders_table', 8),
(28, '2026_12_16_000601_create_order_items_table', 8),
(29, '2026_12_16_000602_create_order_status_histories_table', 8),
(30, '2026_12_16_000603_create_order_notes_table', 8),
(31, '2026_12_16_000604_create_order_number_sequences_table', 8),
(32, '2026_12_16_000700_create_payments_table', 9),
(33, '2026_12_16_000701_create_payment_transactions_table', 10),
(34, '2026_12_16_000800_create_courier_shipments_table', 11),
(35, '2026_12_16_000801_create_courier_status_logs_table', 11),
(36, '2026_12_16_000900_create_expense_categories_table', 12),
(37, '2026_12_16_000901_create_expenses_table', 13),
(38, '2026_12_19_000200_add_bangla_fields_to_categories_table', 14),
(39, '2026_12_19_000300_add_bangla_fields_to_products_table', 14),
(40, '2026_12_19_000400_add_locale_to_users_and_admins_tables', 14),
(41, '2026_12_16_000802_create_courier_accounts_table', 15),
(42, '2026_12_16_000803_add_courier_account_id_to_courier_shipments_table', 15);

-- --------------------------------------------------------

--
-- Table structure for table `model_has_permissions`
--

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint UNSIGNED NOT NULL,
  `model_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `model_has_roles`
--

CREATE TABLE `model_has_roles` (
  `role_id` bigint UNSIGNED NOT NULL,
  `model_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `model_has_roles`
--

INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES
(1, 'App\\Models\\Admin', 1),
(1, 'App\\Models\\Admin', 2);

-- --------------------------------------------------------

--
-- Table structure for table `oauth_access_tokens`
--

CREATE TABLE `oauth_access_tokens` (
  `id` char(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `client_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scopes` text COLLATE utf8mb4_unicode_ci,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_auth_codes`
--

CREATE TABLE `oauth_auth_codes` (
  `id` char(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `client_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scopes` text COLLATE utf8mb4_unicode_ci,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_clients`
--

CREATE TABLE `oauth_clients` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `owner_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `secret` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `redirect_uris` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `grant_types` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `oauth_clients`
--

INSERT INTO `oauth_clients` (`id`, `owner_type`, `owner_id`, `name`, `secret`, `provider`, `redirect_uris`, `grant_types`, `revoked`, `created_at`, `updated_at`) VALUES
('01a27fc1-efde-7c56-8c2e-46d2c313e05e', NULL, NULL, 'HasanShop Personal Access Client', '$2y$12$e8CA1jbPiaq6nALr/BowMOI4c5/OvzK3In5KFv3WxldMMsyR0hes6', 'users', '[]', '[\"personal_access\"]', 0, '2026-12-16 10:49:06', '2026-12-16 10:49:06');

-- --------------------------------------------------------

--
-- Table structure for table `oauth_device_codes`
--

CREATE TABLE `oauth_device_codes` (
  `id` char(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `client_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_code` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scopes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `user_approved_at` datetime DEFAULT NULL,
  `last_polled_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oauth_refresh_tokens`
--

CREATE TABLE `oauth_refresh_tokens` (
  `id` char(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_token_id` char(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoked` tinyint(1) NOT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint UNSIGNED NOT NULL,
  `order_number` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tracking_token` char(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `idempotency_key` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_id` bigint UNSIGNED DEFAULT NULL,
  `customer_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_zone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `items_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `delivery_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `returned_at` timestamp NULL DEFAULT NULL,
  `stock_restored_at` timestamp NULL DEFAULT NULL,
  `customer_note` text COLLATE utf8mb4_unicode_ci,
  `admin_note` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED DEFAULT NULL,
  `product_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_regular_price` decimal(12,2) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `unit_discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `unit_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity` int UNSIGNED NOT NULL,
  `line_subtotal` decimal(12,2) NOT NULL,
  `line_discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(12,2) NOT NULL,
  `line_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_notes`
--

CREATE TABLE `order_notes` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_number_sequences`
--

CREATE TABLE `order_number_sequences` (
  `period` char(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_number` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_number_sequences`
--

INSERT INTO `order_number_sequences` (`period`, `last_number`) VALUES
('202612', 3);

-- --------------------------------------------------------

--
-- Table structure for table `order_status_histories`
--

CREATE TABLE `order_status_histories` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by_id` bigint UNSIGNED DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `collected_by_admin_id` bigint UNSIGNED DEFAULT NULL,
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `id` bigint UNSIGNED NOT NULL,
  `payment_id` bigint UNSIGNED NOT NULL,
  `gateway` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `val_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BDT',
  `request_payload` json DEFAULT NULL,
  `response_payload` json DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'dashboard.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(2, 'products.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(3, 'products.create', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(4, 'products.edit', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(5, 'products.delete', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(6, 'categories.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(7, 'categories.create', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(8, 'categories.edit', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(9, 'categories.delete', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(10, 'inventory.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(11, 'inventory.adjust', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(12, 'orders.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(13, 'orders.update', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(14, 'orders.cancel', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(15, 'orders.export', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(16, 'customers.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(17, 'courier.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(18, 'courier.book', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(19, 'courier.sync', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(20, 'payments.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(21, 'payments.collect', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(22, 'expenses.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(23, 'expenses.create', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(24, 'expenses.edit', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(25, 'expenses.delete', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(26, 'reports.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(27, 'reports.export', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(28, 'settings.view', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(29, 'settings.edit', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(30, 'roles.manage', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04');

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint UNSIGNED NOT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `short_description` text COLLATE utf8mb4_unicode_ci,
  `short_description_bn` text COLLATE utf8mb4_unicode_ci,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `description_bn` longtext COLLATE utf8mb4_unicode_ci,
  `regular_price` decimal(12,2) NOT NULL,
  `selling_price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `track_stock` tinyint(1) NOT NULL DEFAULT '1',
  `stock_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `low_stock_threshold` int UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `sold_count` int UNSIGNED NOT NULL DEFAULT '0',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `name_bn`, `slug`, `sku`, `short_description`, `short_description_bn`, `description`, `description_bn`, `regular_price`, `selling_price`, `cost_price`, `track_stock`, `stock_quantity`, `low_stock_threshold`, `is_active`, `is_featured`, `sold_count`, `views`, `created_at`, `updated_at`, `deleted_at`) VALUES
(2, 2, 'Aurora Buds Pro ANC Wireless Earbuds', 'Aurora Buds Pro ANC ওয়্যারলেস ইয়ারবাড', 'aurora-buds-pro-anc-wireless-earbuds', 'SG-001', 'Active noise cancelling true-wireless earbuds with Bluetooth 5.3, 30-hour total battery and a pocket-size charging case.', 'অ্যাক্টিভ নয়েজ ক্যান্সেলিংসহ ট্রু-ওয়্যারলেস ইয়ারবাড, ব্লুটুথ ৫.৩, মোট ৩০ ঘণ্টা ব্যাটারি আর পকেটে রাখার মতো চার্জিং কেস।', 'Aurora Buds Pro block out the noise of a busy Dhaka street, a crowded bus or the office AC with hybrid active noise cancellation (up to 35 dB). Switch to transparency mode with a long-press when you need to hear an announcement or talk to someone, without taking the buds out.\n\nEach bud has a 10 mm dynamic driver tuned for clear vocals and punchy bass. Bluetooth 5.3 keeps the connection stable and low-latency for videos and casual gaming, and the buds pair automatically as soon as you open the case.\n\nYou get about 7 hours of playback per charge and 30 hours in total with the case. Ten minutes of charging over USB-C gives roughly 2 hours of music. The buds are IPX4 sweat and splash resistant, so they are safe for the gym and light rain.\n\nIn the box: earbuds, charging case, USB-C cable, three sizes of silicone ear tips (S/M/L) and a user guide. Warranty: 7-day replacement for manufacturing defects.', 'ঢাকার ব্যস্ত রাস্তা, ভিড়ের বাস কিংবা অফিসের এসির শব্দ — Aurora Buds Pro-এর হাইব্রিড অ্যাক্টিভ নয়েজ ক্যান্সেলেশন (৩৫ ডেসিবেল পর্যন্ত) সব আটকে দেয়। ঘোষণা শুনতে বা কারও সাথে কথা বলতে চাইলে লং-প্রেস করে ট্রান্সপারেন্সি মোডে যান, ইয়ারবাড খোলার দরকার নেই।\n\nপ্রতিটি ইয়ারবাডে আছে ১০ মিমি ডায়নামিক ড্রাইভার, যা পরিষ্কার ভোকাল আর জোরালো বেসের জন্য টিউন করা। ব্লুটুথ ৫.৩ ভিডিও ও হালকা গেমিংয়ে কানেকশন স্থির ও ল্যাগ-মুক্ত রাখে, আর কেস খুললেই ইয়ারবাড নিজে থেকে কানেক্ট হয়ে যায়।\n\nএকবার চার্জে প্রায় ৭ ঘণ্টা আর কেসসহ মোট ৩০ ঘণ্টা গান শোনা যায়। USB-C দিয়ে মাত্র ১০ মিনিট চার্জে প্রায় ২ ঘণ্টা চলে। IPX4 ঘাম ও পানির ছিটা প্রতিরোধী, তাই জিমে বা হালকা বৃষ্টিতেও নিশ্চিন্তে ব্যবহার করতে পারবেন।\n\nবক্সে যা থাকছে: ইয়ারবাড, চার্জিং কেস, USB-C ক্যাবল, তিন সাইজের সিলিকন ইয়ার টিপ (S/M/L) ও ইউজার গাইড। ওয়ারেন্টি: ম্যানুফ্যাকচারিং ত্রুটিতে ৭ দিনের রিপ্লেসমেন্ট।', 4500.00, 3490.00, 2300.00, 1, 42, NULL, 1, 1, 0, 8, '2026-12-18 18:29:33', '2026-12-18 22:39:26', NULL),
(3, 2, 'Pulse Fit Smartwatch S2', 'Pulse Fit স্মার্টওয়াচ S2', 'pulse-fit-smartwatch-s2', 'SG-002', '1.9-inch AMOLED smartwatch with Bluetooth calling, heart-rate and SpO2 tracking, 100+ sport modes and up to 7 days of battery.', '১.৯ ইঞ্চি AMOLED স্মার্টওয়াচ, ব্লুটুথ কলিং, হার্ট-রেট ও SpO2 ট্র্যাকিং, ১০০+ স্পোর্ট মোড আর ৭ দিন পর্যন্ত ব্যাটারি।', 'The Pulse Fit S2 puts a bright 1.9-inch AMOLED display on your wrist that stays readable in direct sunlight. Choose from more than 150 watch faces in the companion app, or set your own photo as the background.\n\nTake and make calls straight from the watch over Bluetooth with the built-in mic and speaker, and see notifications from WhatsApp, Messenger, SMS and your calendar at a glance. Quick replies and music controls work with both Android and iPhone.\n\nHealth tracking covers 24-hour heart rate, blood oxygen (SpO2), sleep stages, stress and steps, with more than 100 sport modes for walking, running, cycling and cricket. The watch is IP68 dust and water resistant for workouts and handwashing.\n\nA full charge takes about 2 hours on the magnetic charger and lasts up to 7 days of typical use (3 days with heavy calling). In the box: watch, silicone strap, magnetic charging cable and a user guide.', 'Pulse Fit S2-এর ১.৯ ইঞ্চি উজ্জ্বল AMOLED ডিসপ্লে কড়া রোদেও পরিষ্কার পড়া যায়। কম্প্যানিয়ন অ্যাপ থেকে ১৫০টিরও বেশি ওয়াচ ফেস বেছে নিন, অথবা নিজের ছবি ব্যাকগ্রাউন্ডে দিন।\n\nবিল্ট-ইন মাইক ও স্পিকার থাকায় ঘড়ি থেকেই ব্লুটুথে কল ধরা ও করা যায়। WhatsApp, Messenger, SMS আর ক্যালেন্ডারের নোটিফিকেশন এক নজরে দেখুন। কুইক রিপ্লাই ও মিউজিক কন্ট্রোল Android ও iPhone দুটোতেই কাজ করে।\n\nহেলথ ট্র্যাকিংয়ে আছে ২৪ ঘণ্টা হার্ট রেট, রক্তে অক্সিজেন (SpO2), ঘুমের ধাপ, স্ট্রেস ও স্টেপ কাউন্ট; হাঁটা, দৌড়, সাইক্লিং ও ক্রিকেটসহ ১০০টির বেশি স্পোর্ট মোড। IP68 ধুলা ও পানি প্রতিরোধী, তাই ব্যায়াম বা হাত ধোয়ার সময়ও খুলতে হবে না।\n\nম্যাগনেটিক চার্জারে পুরো চার্জ হতে প্রায় ২ ঘণ্টা লাগে, আর স্বাভাবিক ব্যবহারে চলে ৭ দিন পর্যন্ত (বেশি কল করলে ৩ দিন)। বক্সে থাকছে: ঘড়ি, সিলিকন স্ট্র্যাপ, ম্যাগনেটিক চার্জিং ক্যাবল ও ইউজার গাইড।', 6500.00, 5290.00, 3600.00, 1, 18, NULL, 1, 1, 0, 18, '2026-12-18 18:29:33', '2026-12-19 10:44:10', NULL),
(4, 2, 'VoltMax 20000mAh Power Bank', 'VoltMax ২০০০০mAh পাওয়ার ব্যাংক', 'voltmax-20000mah-power-bank', 'SG-003', '20000mAh power bank with 22.5W fast charging, USB-C PD input/output and two USB-A ports: charge three devices at once.', '২২.৫W ফাস্ট চার্জিং, USB-C PD ইনপুট/আউটপুট আর দুটি USB-A পোর্টসহ ২০০০০mAh পাওয়ার ব্যাংক: একসাথে তিনটি ডিভাইস চার্জ করুন।', 'VoltMax keeps your phone alive through load-shedding, long trips and back-to-back days. Its 20000mAh lithium-polymer cells charge a typical smartphone four to five times, or a tablet about twice.\n\nThe USB-C port supports Power Delivery up to 20W and the two USB-A ports support Quick Charge up to 22.5W, so a compatible phone reaches around 50% in 30 minutes. You can charge three devices at the same time.\n\nThe power bank itself recharges in about 5 hours through the USB-C port with an 18W or faster charger. Four LED dots show the remaining charge, and built-in protection guards against over-charge, over-current, short circuit and overheating.\n\nSlim aluminium-alloy body, airline-safe capacity for carry-on luggage. In the box: power bank and a USB-A to USB-C cable.', 'লোডশেডিং, লম্বা জার্নি কিংবা টানা ব্যস্ত দিনে VoltMax আপনার ফোন সচল রাখবে। এর ২০০০০mAh লিথিয়াম-পলিমার সেল দিয়ে সাধারণ একটি স্মার্টফোন ৪-৫ বার, আর ট্যাবলেট প্রায় ২ বার চার্জ করা যায়।\n\nUSB-C পোর্টে ২০W পর্যন্ত পাওয়ার ডেলিভারি আর দুটি USB-A পোর্টে ২২.৫W পর্যন্ত কুইক চার্জ সাপোর্ট আছে, তাই কম্প্যাটিবল ফোন ৩০ মিনিটে প্রায় ৫০% চার্জ হয়। একসাথে তিনটি ডিভাইস চার্জ করতে পারবেন।\n\n১৮W বা তার বেশি চার্জার দিয়ে USB-C পোর্টে পাওয়ার ব্যাংকটি নিজে প্রায় ৫ ঘণ্টায় ফুল চার্জ হয়। চারটি LED বাতি বাকি চার্জ দেখায়, আর বিল্ট-ইন সুরক্ষা ওভার-চার্জ, ওভার-কারেন্ট, শর্ট সার্কিট ও অতিরিক্ত গরম হওয়া থেকে রক্ষা করে।\n\nস্লিম অ্যালুমিনিয়াম-অ্যালয় বডি, প্লেনের হ্যান্ড লাগেজে নেওয়ার উপযোগী ক্যাপাসিটি। বক্সে থাকছে: পাওয়ার ব্যাংক ও একটি USB-A থেকে USB-C ক্যাবল।', 2800.00, 2800.00, 1650.00, 1, 60, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:39', NULL),
(5, 2, 'BassDrum Portable Bluetooth Speaker', 'BassDrum পোর্টেবল ব্লুটুথ স্পিকার', 'bassdrum-portable-bluetooth-speaker', 'SG-004', 'Waterproof IPX7 portable speaker with deep 20W stereo sound, 12-hour battery and a strap for carrying anywhere.', 'IPX7 ওয়াটারপ্রুফ পোর্টেবল স্পিকার, গভীর ২০W স্টেরিও সাউন্ড, ১২ ঘণ্টা ব্যাটারি আর যেকোনো জায়গায় নেওয়ার জন্য স্ট্র্যাপ।', 'BassDrum packs two full-range drivers and a passive bass radiator into a rugged cylinder the size of a water bottle, for 20W of room-filling stereo sound with a surprisingly deep low end.\n\nIt is IPX7 waterproof, so rooftop parties, picnics and the occasional rain shower are no problem. The fabric grille and rubber end caps protect it from bumps, and the built-in strap hooks onto a bag or bike handle.\n\nBluetooth 5.3 connects from up to 10 metres away, and you can pair two BassDrum speakers for true stereo. The built-in microphone also works as a hands-free speakerphone for calls.\n\nUp to 12 hours of playback at medium volume; recharge in about 3 hours over USB-C. In the box: speaker, USB-C charging cable and a user guide.', 'পানির বোতলের সমান একটি মজবুত সিলিন্ডারে BassDrum রেখেছে দুটি ফুল-রেঞ্জ ড্রাইভার আর একটি প্যাসিভ বেস রেডিয়েটর — পুরো ঘর ভরিয়ে দেওয়া ২০W স্টেরিও সাউন্ড, সাথে চমৎকার গভীর বেস।\n\nIPX7 ওয়াটারপ্রুফ হওয়ায় ছাদের আড্ডা, পিকনিক কিংবা হঠাৎ বৃষ্টিতেও কোনো চিন্তা নেই। ফ্যাব্রিক গ্রিল ও রাবারের ক্যাপ ধাক্কা থেকে রক্ষা করে, আর বিল্ট-ইন স্ট্র্যাপ দিয়ে ব্যাগ বা সাইকেলের হ্যান্ডেলে ঝুলিয়ে নিতে পারবেন।\n\nব্লুটুথ ৫.৩ দিয়ে ১০ মিটার দূর থেকেও কানেক্ট হয়, আর দুটি BassDrum জোড়া দিয়ে ট্রু স্টেরিও উপভোগ করতে পারবেন। বিল্ট-ইন মাইক্রোফোন থাকায় কলের সময় হ্যান্ডস-ফ্রি স্পিকারফোন হিসেবেও কাজ করে।\n\nমাঝারি ভলিউমে ১২ ঘণ্টা পর্যন্ত গান শোনা যায়; USB-C দিয়ে প্রায় ৩ ঘণ্টায় ফুল চার্জ। বক্সে থাকছে: স্পিকার, USB-C চার্জিং ক্যাবল ও ইউজার গাইড।', 3900.00, 3250.00, 2150.00, 1, 4, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:39', NULL),
(6, 2, 'KeyForge 75% Mechanical Keyboard', 'KeyForge ৭৫% মেকানিক্যাল কিবোর্ড', 'keyforge-75-mechanical-keyboard', 'SG-005', 'Compact 75% hot-swappable mechanical keyboard with tactile brown switches, PBT keycaps, white backlight and Bluetooth + wired modes.', 'কমপ্যাক্ট ৭৫% হট-সোয়াপেবল মেকানিক্যাল কিবোর্ড, ট্যাকটাইল ব্রাউন সুইচ, PBT কি-ক্যাপ, সাদা ব্যাকলাইট এবং ব্লুটুথ ও তার — দুই মোডেই চলে।', 'KeyForge fits a full set of arrow and function keys into a compact 75% layout, freeing up desk space for your mouse while keeping every key you need for coding, writing and gaming.\n\nTactile brown switches give a satisfying bump without the loud click, and the hot-swap sockets let you change switches later without soldering. Double-shot PBT keycaps resist shine and the printed legends never wear off.\n\nConnect over Bluetooth 5.1 to up to three devices (laptop, tablet, phone) and switch between them with a key combination, or plug in the USB-C cable for a lag-free wired connection. It works with Windows, macOS and Android.\n\nA 4000mAh battery lasts around two weeks with the backlight off. In the box: keyboard, braided USB-C cable, keycap and switch puller, and a user guide.', 'KeyForge কমপ্যাক্ট ৭৫% লেআউটে সব অ্যারো ও ফাংশন কি রেখেছে, ফলে মাউসের জন্য ডেস্কে বাড়তি জায়গা পাবেন, অথচ কোডিং, লেখালেখি ও গেমিংয়ের দরকারি কোনো কি বাদ পড়বে না।\n\nট্যাকটাইল ব্রাউন সুইচে জোরালো ক্লিকের শব্দ ছাড়াই আরামদায়ক ফিডব্যাক পাবেন, আর হট-সোয়াপ সকেট থাকায় পরে সোল্ডারিং ছাড়াই সুইচ বদলাতে পারবেন। ডাবল-শট PBT কি-ক্যাপ চকচকে হয়ে যায় না, লেখাও কখনো মোছে না।\n\nব্লুটুথ ৫.১ দিয়ে তিনটি ডিভাইসে (ল্যাপটপ, ট্যাবলেট, ফোন) কানেক্ট করে কি-কম্বিনেশন দিয়ে সহজে বদলান, অথবা ল্যাগ-মুক্ত ব্যবহারের জন্য USB-C ক্যাবল লাগিয়ে নিন। Windows, macOS ও Android-এ চলে।\n\n৪০০০mAh ব্যাটারি ব্যাকলাইট বন্ধ রাখলে প্রায় দুই সপ্তাহ চলে। বক্সে থাকছে: কিবোর্ড, ব্রেইডেড USB-C ক্যাবল, কি-ক্যাপ ও সুইচ পুলার এবং ইউজার গাইড।', 7200.00, 6490.00, 4500.00, 1, 12, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:40', NULL),
(7, 3, 'Raw Indigo Denim Jacket', 'র ইন্ডিগো ডেনিম জ্যাকেট', 'raw-indigo-denim-jacket', 'UF-001', 'Classic trucker-style denim jacket in deep indigo, 100% cotton 13oz denim with a soft corduroy collar.', 'গাঢ় ইন্ডিগো রঙের ক্লাসিক ট্রাকার-স্টাইল ডেনিম জ্যাকেট, ১০০% কটন ১৩oz ডেনিম আর নরম কর্ডুরয় কলার।', 'A wardrobe staple that only gets better with age. This trucker jacket is cut from 13oz 100% cotton denim in a deep raw indigo that fades naturally with wear, so every jacket ends up uniquely yours.\n\nDetails include a brown corduroy collar, two chest flap pockets, two side hand pockets, metal shank buttons and adjustable button tabs at the waist. The regular fit leaves room for a hoodie underneath in winter.\n\nAvailable in M, L, XL and XXL. Size guide (chest): M 40 in, L 42 in, XL 44 in, XXL 46 in. If you are between sizes, choose the larger one for layering.\n\nCare: wash inside-out in cold water with similar colours and dry in the shade. The first few washes may release some indigo dye; this is normal for raw denim.', 'যত পুরনো হবে, তত সুন্দর হবে — এমন একটি ওয়ার্ডরোব স্টেপল। ১৩oz ১০০% কটন ডেনিমের এই ট্রাকার জ্যাকেটের গাঢ় র ইন্ডিগো রং পরতে পরতে স্বাভাবিকভাবে ফেড হয়, তাই প্রতিটি জ্যাকেট হয়ে ওঠে একদম আপনার নিজের মতো।\n\nবাদামি কর্ডুরয় কলার, বুকে দুটি ফ্ল্যাপ পকেট, দুই পাশে দুটি হ্যান্ড পকেট, মেটাল বাটন আর কোমরে অ্যাডজাস্টেবল বাটন ট্যাব। রেগুলার ফিট হওয়ায় শীতে ভেতরে হুডি পরার জায়গা থাকে।\n\nসাইজ পাওয়া যাচ্ছে M, L, XL ও XXL। সাইজ গাইড (বুক): M ৪০ ইঞ্চি, L ৪২ ইঞ্চি, XL ৪৪ ইঞ্চি, XXL ৪৬ ইঞ্চি। দুই সাইজের মাঝামাঝি হলে লেয়ারিংয়ের জন্য বড়টি নিন।\n\nযত্ন: উল্টো করে ঠান্ডা পানিতে একই রঙের কাপড়ের সাথে ধুয়ে ছায়ায় শুকান। প্রথম কয়েকবার ধোয়ার সময় কিছুটা ইন্ডিগো রং উঠতে পারে; র ডেনিমে এটা স্বাভাবিক।', 3800.00, 2990.00, 1700.00, 1, 25, NULL, 1, 1, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:40', NULL),
(8, 3, 'Cloudstep White Leather Sneakers', 'Cloudstep সাদা লেদার স্নিকার্স', 'cloudstep-white-leather-sneakers', 'UF-002', 'Clean all-white low-top sneakers with a synthetic-leather upper, cushioned insole and a non-slip rubber sole.', 'সিনথেটিক লেদারের আপার, কুশনড ইনসোল আর পিছলে না যাওয়া রাবার সোলসহ ক্লিন অল-হোয়াইট লো-টপ স্নিকার্স।', 'Cloudstep is the white sneaker that goes with everything: jeans, chinos, joggers or a panjabi on a casual day. The minimal low-top design has perforated side panels for airflow and a padded collar for comfort around the ankle.\n\nThe upper is made of easy-clean synthetic leather that wipes clean with a damp cloth. Inside, a removable memory-foam insole cushions every step, so they are comfortable for a full day on your feet.\n\nA stitched rubber cupsole gives a solid grip on wet floors and pavements and lasts much longer than glued soles.\n\nAvailable in sizes 39 to 44 (EU). They run true to size; if you have wide feet, take one size up. Exchange within 7 days if unworn.', 'Cloudstep এমন এক সাদা স্নিকার যা সবকিছুর সাথে মানায়: জিন্স, চিনো, জগার, এমনকি ক্যাজুয়াল দিনে পাঞ্জাবির সাথেও। মিনিমাল লো-টপ ডিজাইনের পাশে বাতাস চলাচলের ছিদ্র আর গোড়ালির আরামের জন্য প্যাডেড কলার।\n\nআপার তৈরি সহজে পরিষ্কারযোগ্য সিনথেটিক লেদারে — ভেজা কাপড় দিয়ে মুছলেই ঝকঝকে। ভেতরের খোলা যায় এমন মেমরি-ফোম ইনসোল প্রতিটি পদক্ষেপে আরাম দেয়, তাই সারাদিন পরে থাকলেও কষ্ট হয় না।\n\nসেলাই করা রাবার কাপসোল ভেজা মেঝে ও ফুটপাতে ভালো গ্রিপ দেয় এবং আঠা দিয়ে লাগানো সোলের চেয়ে অনেক বেশি টেকে।\n\nসাইজ ৩৯ থেকে ৪৪ (EU)। মাপ একদম ঠিকঠাক; পা চওড়া হলে এক সাইজ বড় নিন। না পরে থাকলে ৭ দিনের মধ্যে এক্সচেঞ্জ করা যাবে।', 4200.00, 4200.00, 2500.00, 1, 30, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:40', NULL),
(9, 3, 'Heritage Leather Backpack', 'Heritage লেদার ব্যাকপ্যাক', 'heritage-leather-backpack', 'UF-003', 'Full-grain brown leather backpack with a padded 15.6-inch laptop sleeve and plenty of pockets for daily commuting.', 'ফুল-গ্রেইন বাদামি চামড়ার ব্যাকপ্যাক, ১৫.৬ ইঞ্চি ল্যাপটপের প্যাডেড স্লিভ আর প্রতিদিনের যাতায়াতের জন্য অনেকগুলো পকেট।', 'Handmade from full-grain cowhide leather, the Heritage backpack develops a rich patina over the years. It looks just as right at the office as it does on a weekend trip to Sylhet or Cox\'s Bazar.\n\nThe main compartment holds a padded sleeve for laptops up to 15.6 inches, plus room for a jacket, lunch box and documents. A zipped front pocket keeps your phone, keys and charger organised, and two side pockets fit a water bottle or umbrella.\n\nPadded, adjustable shoulder straps and a padded back panel keep heavier loads comfortable. Solid brass zips and riveted stress points are built to last.\n\nDimensions: 42 x 30 x 14 cm, capacity about 18 litres, weight 1.3 kg. Natural leather can show small marks and colour variation; these are signs of genuine leather, not defects.', 'ফুল-গ্রেইন গরুর চামড়ায় হাতে তৈরি Heritage ব্যাকপ্যাক বছরের পর বছর ব্যবহারে আরও সুন্দর প্যাটিনা পায়। অফিসে যেমন মানায়, তেমনি সিলেট বা কক্সবাজারে উইকেন্ড ট্রিপেও।\n\nমূল কম্পার্টমেন্টে ১৫.৬ ইঞ্চি পর্যন্ত ল্যাপটপের প্যাডেড স্লিভ, সাথে জ্যাকেট, লাঞ্চবক্স ও কাগজপত্র রাখার জায়গা। সামনের চেইন পকেটে ফোন, চাবি ও চার্জার গুছিয়ে রাখুন, আর দুই পাশের পকেটে পানির বোতল বা ছাতা রাখা যায়।\n\nপ্যাডেড অ্যাডজাস্টেবল কাঁধের স্ট্র্যাপ ও প্যাডেড ব্যাক প্যানেল ভারী বোঝাও আরামদায়ক রাখে। মজবুত পিতলের চেইন আর রিভেট করা জোড়া অনেকদিন টেকে।\n\nমাপ: ৪২ x ৩০ x ১৪ সেমি, ধারণক্ষমতা প্রায় ১৮ লিটার, ওজন ১.৩ কেজি। প্রাকৃতিক চামড়ায় ছোটখাটো দাগ বা রঙের তারতম্য থাকতে পারে; এগুলো আসল চামড়ার চিহ্ন, ত্রুটি নয়।', 5500.00, 4690.00, 2900.00, 1, 9, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:40', NULL),
(10, 3, 'Classic Polarized Wayfarer Sunglasses', 'ক্লাসিক পোলারাইজড ওয়েফেয়ারার সানগ্লাস', 'classic-polarized-wayfarer-sunglasses', 'UF-004', 'Timeless black wayfarer sunglasses with polarized UV400 lenses that cut glare on the road and by the water.', 'পোলারাইজড UV400 লেন্সসহ চিরচেনা কালো ওয়েফেয়ারার সানগ্লাস, যা রাস্তা ও পানির ঝলক কমিয়ে দেয়।', 'The wayfarer shape suits almost every face, and this classic black frame works with both casual and formal outfits. It is a reliable everyday pair for riding, driving or a day at the beach.\n\nPolarized lenses cut glare from roads, car windscreens and water, and UV400 protection blocks 100% of UVA and UVB rays to protect your eyes in the strong Bangladeshi sun.\n\nThe lightweight acetate frame and reinforced metal hinges are comfortable for all-day wear and hold their shape over time.\n\nLens width 52 mm, bridge 18 mm, temple length 145 mm. In the box: sunglasses, hard protective case and a microfibre cleaning cloth.', 'ওয়েফেয়ারার শেপ প্রায় সব মুখেই মানায়, আর এই ক্লাসিক কালো ফ্রেম ক্যাজুয়াল ও ফরমাল দুই পোশাকের সাথেই যায়। বাইক চালানো, ড্রাইভিং কিংবা সমুদ্রসৈকতে দিন কাটানোর জন্য প্রতিদিনের নির্ভরযোগ্য সঙ্গী।\n\nপোলারাইজড লেন্স রাস্তা, গাড়ির কাচ ও পানির ঝলক কমায়, আর UV400 সুরক্ষা ১০০% UVA ও UVB রশ্মি আটকে বাংলাদেশের কড়া রোদে আপনার চোখ ভালো রাখে।\n\nহালকা অ্যাসিটেট ফ্রেম আর মজবুত মেটাল হিঞ্জ সারাদিন পরে থাকলেও আরামদায়ক এবং দীর্ঘদিন আকৃতি ঠিক রাখে।\n\nলেন্সের প্রস্থ ৫২ মিমি, ব্রিজ ১৮ মিমি, ডাঁটির দৈর্ঘ্য ১৪৫ মিমি। বক্সে থাকছে: সানগ্লাস, শক্ত প্রটেক্টিভ কেস ও মাইক্রোফাইবার ক্লিনিং কাপড়।', 1800.00, 1290.00, 550.00, 1, 48, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:40', NULL),
(11, 3, 'Essential Fleece Pullover Hoodie', 'এসেনশিয়াল ফ্লিস পুলওভার হুডি', 'essential-fleece-pullover-hoodie', 'UF-005', 'Soft heather-grey pullover hoodie in brushed cotton fleece with a lined hood and front kangaroo pocket.', 'ব্রাশড কটন ফ্লিসের নরম হেদার-গ্রে পুলওভার হুডি, লাইনিং দেওয়া হুড আর সামনে ক্যাঙ্গারু পকেট।', 'The Essential hoodie is the one you will reach for every winter evening. It is made from a 320 GSM cotton-polyester fleece that is brushed on the inside for warmth without bulk.\n\nFeatures include a double-layer hood with flat drawcords, a roomy kangaroo pocket, and ribbed cuffs and hem that keep their shape wash after wash.\n\nRelaxed, unisex fit. Sizes M to XXL (chest): M 42 in, L 44 in, XL 46 in, XXL 48 in. Choose your usual size for a relaxed fit, or one size down for a closer fit.\n\nCare: machine wash cold inside-out, do not bleach, tumble dry low or dry in the shade. Pre-shrunk fabric keeps its size after washing.', 'শীতের প্রতিটি সন্ধ্যায় যে হুডিটা আগে হাতে নেবেন, সেটাই Essential হুডি। ৩২০ GSM কটন-পলিয়েস্টার ফ্লিসের ভেতরের দিক ব্রাশ করা, তাই ভারী না হয়েও বেশ উষ্ণ।\n\nডাবল-লেয়ার হুডে ফ্ল্যাট ড্রস্ট্রিং, বড় ক্যাঙ্গারু পকেট, আর রিব করা কাফ ও নিচের অংশ বারবার ধোয়ার পরও আকৃতি ঠিক রাখে।\n\nরিল্যাক্সড, ইউনিসেক্স ফিট। সাইজ M থেকে XXL (বুক): M ৪২ ইঞ্চি, L ৪৪ ইঞ্চি, XL ৪৬ ইঞ্চি, XXL ৪৮ ইঞ্চি। ঢিলেঢালা ফিটের জন্য আপনার স্বাভাবিক সাইজ, আর একটু আঁটসাঁট চাইলে এক সাইজ ছোট নিন।\n\nযত্ন: উল্টো করে ঠান্ডা পানিতে মেশিনে ধুতে পারেন, ব্লিচ দেবেন না, কম তাপে ড্রায়ার বা ছায়ায় শুকান। প্রি-শ্রাঙ্ক কাপড় হওয়ায় ধোয়ার পরও সাইজ ঠিক থাকে।', 2200.00, 2200.00, 1100.00, 1, 35, NULL, 1, 0, 0, 0, '2026-12-18 18:29:33', '2026-12-18 22:26:40', NULL),
(13, 4, 'boti', NULL, 'boti', NULL, 'test', NULL, 'test', NULL, 600.00, 550.00, 400.00, 1, 312, 5, 1, 0, 0, 1, '2026-12-18 21:58:13', '2026-12-18 22:43:58', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `professions`
--

CREATE TABLE `professions` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `religions`
--

CREATE TABLE `religions` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'SuperAdmin', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04'),
(2, 'Manager', 'admin', '2026-12-16 10:49:04', '2026-12-16 10:49:04');

-- --------------------------------------------------------

--
-- Table structure for table `role_has_permissions`
--

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_has_permissions`
--

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1),
(10, 1),
(11, 1),
(12, 1),
(13, 1),
(14, 1),
(15, 1),
(16, 1),
(17, 1),
(18, 1),
(19, 1),
(20, 1),
(21, 1),
(22, 1),
(23, 1),
(24, 1),
(25, 1),
(26, 1),
(27, 1),
(28, 1),
(29, 1),
(30, 1),
(1, 2),
(2, 2),
(3, 2),
(4, 2),
(5, 2),
(6, 2),
(7, 2),
(8, 2),
(9, 2),
(10, 2),
(11, 2),
(12, 2),
(13, 2),
(14, 2),
(15, 2),
(16, 2),
(17, 2),
(18, 2),
(19, 2),
(20, 2),
(21, 2),
(22, 2),
(23, 2),
(24, 2),
(25, 2),
(26, 2),
(27, 2),
(28, 2);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('0NKZ6M53xjvRdA2EZoW5fNqgpTtlPQwdZxmBG0fS', NULL, '127.0.0.1', 'curl/8.23.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiMmoyNVZCMjhUUGk1ckhvSnptR1pQYklKOFBDTG9hcUViRUZObzlqeCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0NToiaHR0cDovL2hhc2Fuc2hvcC50ZXN0L2FkbWluL2NvdXJpZXIvZGFzaGJvYXJkIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9oYXNhbnNob3AudGVzdC9hZG1pbi9jb3VyaWVyL2Rhc2hib2FyZCI7czo1OiJyb3V0ZSI7czoyMzoiYWRtaW4uY291cmllci5kYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1797680256),
('6VZLET3q9l5kVLYN53tzltwwkLE03dSxcMp8BFh7', NULL, '127.0.0.1', 'curl/8.23.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoid1laU3dYTWFJSGIwcHJVZ2IzZDdQaUp6SjJEUTFqQ0NmVjFacVFCSCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0NDoiaHR0cDovL2hhc2Fuc2hvcC50ZXN0L2FkbWluL2NvdXJpZXIvYWNjb3VudHMiO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czo0NDoiaHR0cDovL2hhc2Fuc2hvcC50ZXN0L2FkbWluL2NvdXJpZXIvYWNjb3VudHMiO3M6NToicm91dGUiO3M6Mjg6ImFkbWluLmNvdXJpZXIuYWNjb3VudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1797680256),
('cMF1qG8iZFV0fQq5YcnRG4AYrQNg5wegJsFypMn8', NULL, '127.0.0.1', 'curl/8.23.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiRDd5bWl0QXk4Nm1LSW1OYWk1RFE4WTUyYnJsc0VOcVNvazN1ODJDbiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MDoiaHR0cDovL2hhc2Fuc2hvcC50ZXN0L2FkbWluL2NvdXJpZXIvYnVsayI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vaGFzYW5zaG9wLnRlc3QvYWRtaW4vY291cmllci9idWxrIjtzOjU6InJvdXRlIjtzOjI0OiJhZG1pbi5jb3VyaWVyLmJ1bGsuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1797680256),
('OXOoPTyVFbfATGsLzfadVzBeyprh85z11WIYhyiv', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', 'YTo3OntzOjY6Il90b2tlbiI7czo0MDoiSXQ5ZW9Jc0ExY21VUWd6MnBSbGpCZ2NwNVJSTDdHOWVrSm42YlBjcCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czozNjoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluL3BheW1lbnRzIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9jb3VyaWVyIjtzOjU6InJvdXRlIjtzOjE5OiJhZG1pbi5jb3VyaWVyLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MjoibG9naW5fYWRtaW5fNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTk6InBhc3N3b3JkX2hhc2hfYWRtaW4iO3M6NjQ6ImFlNTJlN2NhODVhNzdkZmEwNmQ1OTQyZjk5NjE5MzRkNmQyNmY4MDliZDFkMjQ1OGEzOGQ2NzRkNDRjMTQzN2UiO3M6MTA6ImNhcnRfdG9rZW4iO3M6NDA6IjdwZ1g5a2FlOU5mcVRWbXdiOFJ2UDVnNmlxYlByRVpZbENDWU9pNVEiO30=', 1797684178);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `is_encrypted` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `is_encrypted`, `created_at`, `updated_at`) VALUES
(1, 'general', 'store_name', 'HasanShop', 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(2, 'general', 'logo', 'settings/hasanshop-logo.svg', 'file', 0, '2026-12-16 16:57:55', '2026-12-18 21:53:08'),
(3, 'general', 'favicon', 'settings/hasanshop-favicon.png', 'file', 0, '2026-12-16 16:57:55', '2026-12-18 21:53:08'),
(4, 'general', 'phone', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(5, 'general', 'email', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(6, 'general', 'address', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(7, 'general', 'currency_symbol', '৳', 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(8, 'general', 'timezone', 'Asia/Dhaka', 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(9, 'general', 'site_status', 'live', 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(10, 'general', 'facebook', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(11, 'general', 'instagram', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(12, 'general', 'youtube', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(13, 'general', 'tiktok', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(14, 'general', 'hero_title', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(15, 'general', 'hero_subtitle', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(16, 'general', 'hero_image', NULL, 'file', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(17, 'general', 'announcement_text', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(18, 'checkout', 'guest_checkout_enabled', '1', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(19, 'checkout', 'registration_enabled', '1', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(20, 'checkout', 'cod_enabled', '1', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(21, 'checkout', 'online_payment_enabled', '0', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(22, 'delivery', 'default_fee', '80.00', 'decimal', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(23, 'delivery', 'location_based_enabled', '0', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(24, 'delivery', 'inside_dhaka_fee', '70.00', 'decimal', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(25, 'delivery', 'outside_dhaka_fee', '130.00', 'decimal', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(26, 'delivery', 'free_delivery_threshold', NULL, 'decimal', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(27, 'delivery', 'instructions', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(28, 'payment', 'gateway', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(29, 'payment', 'sslcommerz_store_id', NULL, 'secret', 1, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(30, 'payment', 'sslcommerz_store_password', NULL, 'secret', 1, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(31, 'payment', 'sandbox', '1', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(32, 'courier', 'steadfast_enabled', '1', 'bool', 0, '2026-12-16 16:57:55', '2026-12-18 21:51:58'),
(33, 'courier', 'steadfast_api_key', NULL, 'secret', 1, '2026-12-16 16:57:55', '2026-12-19 10:33:25'),
(34, 'courier', 'steadfast_secret_key', NULL, 'secret', 1, '2026-12-16 16:57:55', '2026-12-19 10:33:25'),
(35, 'courier', 'steadfast_base_url', 'https://portal.packzy.com/api/v1', 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(36, 'courier', 'pickup_name', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(37, 'courier', 'pickup_phone', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(38, 'courier', 'pickup_address', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(39, 'courier', 'webhook_token', NULL, 'secret', 1, '2026-12-16 16:57:55', '2026-12-19 10:33:25'),
(40, 'inventory', 'enabled', '1', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(41, 'inventory', 'low_stock_threshold', '5', 'int', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(42, 'inventory', 'reservation_policy', 'deduct_on_order', 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(43, 'notification', 'order_confirmation_sms', '0', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(44, 'notification', 'order_status_sms', '0', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(45, 'notification', 'admin_new_order_email', '0', 'bool', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(46, 'notification', 'admin_notify_email', NULL, 'string', 0, '2026-12-16 16:57:55', '2026-12-16 16:57:55'),
(47, 'pages', 'about', 'We are an online shop based in Bangladesh. We choose every product we sell with care and price it fairly.\n\nOrder in a minute with just your name, mobile number and address. No account is needed, and you can pay with cash when your parcel arrives.\n\nQuestions? Call or message us any day and a real person will help.', 'string', 0, '2026-12-17 12:38:34', '2026-12-17 12:38:34'),
(48, 'pages', 'privacy', 'We collect only what we need to deliver your order: your name, mobile number and delivery address, plus your email if you choose to give it.\n\nWe share your delivery details with our courier partner only to deliver your parcel. We never sell your information.\n\nOnline payments are processed by our payment gateway. We never see or store your card or mobile banking PIN.\n\nYou can ask us to update or delete your account information at any time.', 'string', 0, '2026-12-17 12:38:34', '2026-12-17 12:38:34'),
(49, 'pages', 'terms', 'Prices are shown in Bangladeshi Taka and are confirmed when you place your order. The delivery fee is shown at checkout before you confirm.\n\nWe may call you to confirm an order before it ships. Orders we cannot confirm may be cancelled.\n\nProduct photos are for illustration; small differences in colour or packaging can happen.\n\nBy placing an order you agree to these terms.', 'string', 0, '2026-12-17 12:38:34', '2026-12-17 12:38:34'),
(50, 'pages', 'returns', 'Check your parcel when it arrives. If an item is damaged, wrong or missing, tell the delivery person or contact us within 3 days.\n\nUnused items in their original packaging can be returned within 7 days of delivery. We refund or replace the item once we receive it.\n\nDelivery fees are not refundable unless the mistake was ours.', 'string', 0, '2026-12-17 12:38:34', '2026-12-17 12:38:34'),
(51, 'general', 'default_locale', 'en', 'string', 0, '2026-12-18 21:53:14', '2026-12-18 21:53:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `otp` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone_verified_at` timestamp NULL DEFAULT NULL,
  `otp_expires_at` timestamp NULL DEFAULT NULL,
  `otp_attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `otp_sent_count` smallint UNSIGNED NOT NULL DEFAULT '0',
  `otp_sent_date` date DEFAULT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `status`, `email_verified_at`, `mobile_verified_at`, `otp`, `password`, `remember_token`, `created_at`, `updated_at`, `phone_verified_at`, `otp_expires_at`, `otp_attempts`, `otp_sent_count`, `otp_sent_date`, `locale`) VALUES
(1, 'Laurel Noel', 'sidype@mailinator.com', '01568359528', 1, NULL, NULL, '647794', '$2y$12$cuQGZRraEoxS6WLa7XuReeyKoU1mNI/DmrjPxtmXbR9P1Kag87Mxq', NULL, '2025-01-09 10:16:06', '2025-01-09 11:20:19', NULL, NULL, 0, 0, NULL, NULL),
(3, 'Test User', 'test@example.com', '01785008164', 1, '2026-12-17 12:38:34', NULL, NULL, '$2y$12$TPwphLM1kBsE4//d2Ky.s.5273GiooE4UN/gqykYUY56AU45mVb9K', 'SmONdfTXLN', '2026-12-17 12:38:34', '2026-12-17 12:38:34', NULL, NULL, 0, 0, NULL, NULL),
(4, 'Demo Customer', NULL, '01710045580', 1, NULL, NULL, NULL, '$2y$12$xpVeP9vh4q0r/uW7lheh4.MMD4UOnHrhga.cDnY9vWBMLyKbnTW0q', NULL, '2026-12-18 18:45:58', '2026-12-18 22:39:35', NULL, NULL, 0, 0, NULL, 'en');

-- --------------------------------------------------------

--
-- Table structure for table `user_details`
--

CREATE TABLE `user_details` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `division_id` bigint UNSIGNED DEFAULT NULL,
  `district_id` bigint UNSIGNED DEFAULT NULL,
  `upazila_id` bigint UNSIGNED DEFAULT NULL,
  `union_id` bigint UNSIGNED DEFAULT NULL,
  `education_type_id` bigint UNSIGNED DEFAULT NULL,
  `profession_id` bigint UNSIGNED DEFAULT NULL,
  `gender_id` bigint UNSIGNED NOT NULL,
  `country_id` bigint UNSIGNED DEFAULT NULL,
  `religion_id` bigint UNSIGNED DEFAULT NULL,
  `nid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passport` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_certificate` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dob` date DEFAULT NULL,
  `is_autism` tinyint(1) DEFAULT '1' COMMENT '1:normal,0:disable',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_details`
--

INSERT INTO `user_details` (`id`, `user_id`, `division_id`, `district_id`, `upazila_id`, `union_id`, `education_type_id`, `profession_id`, `gender_id`, `country_id`, `religion_id`, `nid`, `passport`, `birth_certificate`, `full_address`, `dob`, `is_autism`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2025-01-09 10:16:06', '2025-01-09 10:16:06');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admins_email_unique` (`email`),
  ADD UNIQUE KEY `admins_phone_unique` (`phone`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `carts_token_unique` (`token`),
  ADD UNIQUE KEY `carts_user_id_unique` (`user_id`),
  ADD KEY `carts_expires_at_index` (`expires_at`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cart_items_cart_id_product_id_unique` (`cart_id`,`product_id`),
  ADD KEY `cart_items_product_id_foreign` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_slug_unique` (`slug`),
  ADD KEY `categories_is_active_index` (`is_active`),
  ADD KEY `categories_sort_order_index` (`sort_order`);

--
-- Indexes for table `countries`
--
ALTER TABLE `countries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `courier_accounts`
--
ALTER TABLE `courier_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `courier_accounts_driver_index` (`driver`);

--
-- Indexes for table `courier_shipments`
--
ALTER TABLE `courier_shipments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `courier_shipments_order_id_provider_unique` (`order_id`,`provider`),
  ADD KEY `courier_shipments_provider_invoice_index` (`provider`,`invoice`),
  ADD KEY `courier_shipments_consignment_id_index` (`consignment_id`),
  ADD KEY `courier_shipments_tracking_code_index` (`tracking_code`),
  ADD KEY `courier_shipments_status_index` (`status`),
  ADD KEY `courier_shipments_courier_status_index` (`courier_status`),
  ADD KEY `courier_shipments_booked_at_index` (`booked_at`),
  ADD KEY `courier_shipments_courier_account_id_index` (`courier_account_id`);

--
-- Indexes for table `courier_status_logs`
--
ALTER TABLE `courier_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `courier_status_logs_shipment_id_created_at_index` (`shipment_id`,`created_at`);

--
-- Indexes for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_addresses_user_id_is_default_index` (`user_id`,`is_default`);

--
-- Indexes for table `education_types`
--
ALTER TABLE `education_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expenses_created_by_admin_id_foreign` (`created_by_admin_id`),
  ADD KEY `expenses_expense_category_id_expense_date_index` (`expense_category_id`,`expense_date`),
  ADD KEY `expenses_expense_date_index` (`expense_date`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `expense_categories_slug_unique` (`slug`),
  ADD KEY `expense_categories_is_delivery_expense_index` (`is_delivery_expense`),
  ADD KEY `expense_categories_is_active_index` (`is_active`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `genders`
--
ALTER TABLE `genders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  ADD KEY `inventory_movements_created_by_type_created_by_id_index` (`created_by_type`,`created_by_id`),
  ADD KEY `inventory_movements_product_id_created_at_index` (`product_id`,`created_at`),
  ADD KEY `inventory_movements_type_index` (`type`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `media`
--
ALTER TABLE `media`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `media_uuid_unique` (`uuid`),
  ADD KEY `media_model_type_model_id_index` (`model_type`,`model_id`),
  ADD KEY `media_order_column_index` (`order_column`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  ADD KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  ADD KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `oauth_access_tokens`
--
ALTER TABLE `oauth_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_access_tokens_user_id_index` (`user_id`);

--
-- Indexes for table `oauth_auth_codes`
--
ALTER TABLE `oauth_auth_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_auth_codes_user_id_index` (`user_id`);

--
-- Indexes for table `oauth_clients`
--
ALTER TABLE `oauth_clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_clients_owner_type_owner_id_index` (`owner_type`,`owner_id`);

--
-- Indexes for table `oauth_device_codes`
--
ALTER TABLE `oauth_device_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `oauth_device_codes_user_code_unique` (`user_code`),
  ADD KEY `oauth_device_codes_user_id_index` (`user_id`),
  ADD KEY `oauth_device_codes_client_id_index` (`client_id`);

--
-- Indexes for table `oauth_refresh_tokens`
--
ALTER TABLE `oauth_refresh_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `oauth_refresh_tokens_access_token_id_index` (`access_token_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_order_number_unique` (`order_number`),
  ADD UNIQUE KEY `orders_tracking_token_unique` (`tracking_token`),
  ADD UNIQUE KEY `orders_idempotency_key_unique` (`idempotency_key`),
  ADD KEY `orders_status_created_at_index` (`status`,`created_at`),
  ADD KEY `orders_customer_id_index` (`customer_id`),
  ADD KEY `orders_customer_phone_index` (`customer_phone`),
  ADD KEY `orders_payment_method_index` (`payment_method`),
  ADD KEY `orders_payment_status_index` (`payment_status`),
  ADD KEY `orders_status_index` (`status`),
  ADD KEY `orders_delivered_at_index` (`delivered_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_product_id_foreign` (`product_id`);

--
-- Indexes for table `order_notes`
--
ALTER TABLE `order_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_notes_admin_id_foreign` (`admin_id`),
  ADD KEY `order_notes_order_id_created_at_index` (`order_id`,`created_at`);

--
-- Indexes for table `order_number_sequences`
--
ALTER TABLE `order_number_sequences`
  ADD PRIMARY KEY (`period`);

--
-- Indexes for table `order_status_histories`
--
ALTER TABLE `order_status_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_status_histories_order_id_created_at_index` (`order_id`,`created_at`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payments_collected_by_admin_id_foreign` (`collected_by_admin_id`),
  ADD KEY `payments_order_id_status_index` (`order_id`,`status`),
  ADD KEY `payments_method_index` (`method`),
  ADD KEY `payments_status_index` (`status`),
  ADD KEY `payments_paid_at_index` (`paid_at`);

--
-- Indexes for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_transactions_transaction_id_unique` (`transaction_id`),
  ADD KEY `payment_transactions_payment_id_foreign` (`payment_id`),
  ADD KEY `payment_transactions_gateway_index` (`gateway`),
  ADD KEY `payment_transactions_status_index` (`status`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_slug_unique` (`slug`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_category_id_foreign` (`category_id`),
  ADD KEY `products_is_active_created_at_index` (`is_active`,`created_at`),
  ADD KEY `products_is_active_index` (`is_active`),
  ADD KEY `products_is_featured_index` (`is_featured`),
  ADD KEY `products_sold_count_index` (`sold_count`);

--
-- Indexes for table `professions`
--
ALTER TABLE `professions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `religions`
--
ALTER TABLE `religions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `role_has_permissions_role_id_foreign` (`role_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_group_key_unique` (`group`,`key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_phone_unique` (`phone`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indexes for table `user_details`
--
ALTER TABLE `user_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_details_nid_unique` (`nid`),
  ADD UNIQUE KEY `user_details_passport_unique` (`passport`),
  ADD UNIQUE KEY `user_details_birth_certificate_unique` (`birth_certificate`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `countries`
--
ALTER TABLE `countries`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=240;

--
-- AUTO_INCREMENT for table `courier_accounts`
--
ALTER TABLE `courier_accounts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `courier_shipments`
--
ALTER TABLE `courier_shipments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `courier_status_logs`
--
ALTER TABLE `courier_status_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `education_types`
--
ALTER TABLE `education_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `genders`
--
ALTER TABLE `genders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT for table `media`
--
ALTER TABLE `media`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_notes`
--
ALTER TABLE `order_notes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_status_histories`
--
ALTER TABLE `order_status_histories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `professions`
--
ALTER TABLE `professions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `religions`
--
ALTER TABLE `religions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_details`
--
ALTER TABLE `user_details`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `courier_shipments`
--
ALTER TABLE `courier_shipments`
  ADD CONSTRAINT `courier_shipments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `courier_status_logs`
--
ALTER TABLE `courier_status_logs`
  ADD CONSTRAINT `courier_status_logs_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `courier_shipments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD CONSTRAINT `customer_addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_created_by_admin_id_foreign` FOREIGN KEY (`created_by_admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD CONSTRAINT `inventory_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_notes`
--
ALTER TABLE `order_notes`
  ADD CONSTRAINT `order_notes_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_notes_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_status_histories`
--
ALTER TABLE `order_status_histories`
  ADD CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_collected_by_admin_id_foreign` FOREIGN KEY (`collected_by_admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD CONSTRAINT `payment_transactions_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
