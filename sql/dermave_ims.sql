-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 05:53 AM
-- Version 1.5: includes the `user_sessions` table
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
-- Database: `dermave_ims_v2`
--

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `name`, `created_at`) VALUES
(1, 'HydraFacial', '2026-11-17 07:30:51'),
(2, 'CoolSculpting', '2026-11-17 07:30:51'),
(3, 'Rejuran', '2026-11-17 07:30:51'),
(4, 'EMLA', '2026-11-17 07:30:51');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `parent_key` int(10) UNSIGNED GENERATED ALWAYS AS (ifnull(`parent_id`,0)) VIRTUAL,
  `name` varchar(150) NOT NULL,
  `applies_to` enum('product','supply','machine','all') NOT NULL DEFAULT 'all',
  `status` enum('active','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `parent_id`, `name`, `applies_to`, `status`, `created_at`) VALUES
(1, NULL, 'Skin Care & Facial Treatments', 'machine', 'active', '2026-11-17 07:30:51'),
(2, NULL, 'Body Contouring & Fat Reduction', 'all', 'active', '2026-11-17 07:30:51'),
(3, NULL, 'Laser and Energy-Based Treatment Machines', 'machine', 'active', '2026-11-17 07:30:51'),
(4, NULL, 'IV Drip & Injection Consumables', 'product', 'active', '2026-11-17 07:30:51'),
(5, NULL, 'Topical & Procedural Consumables', 'product', 'active', '2026-11-17 07:30:51'),
(6, NULL, 'Anesthetics and Topical Preparations', 'product', 'active', '2026-11-17 07:30:51'),
(7, NULL, 'Post-Treatment Products and Skin Care', 'product', 'active', '2026-11-17 07:30:51'),
(8, NULL, 'Chemical Peel and Specialized Treatment Products', 'product', 'active', '2026-11-17 07:30:51'),
(9, NULL, 'Disposables and Protective Wear', 'supply', 'active', '2026-11-17 07:30:51'),
(10, NULL, 'IV Administration Equipment and Supplies', 'supply', 'active', '2026-11-17 07:30:51'),
(11, NULL, 'Cotton, Gauze, and Compresses', 'supply', 'active', '2026-11-17 07:30:51'),
(12, NULL, 'Waste Disposal Supplies', 'supply', 'active', '2026-11-17 07:30:51'),
(13, NULL, 'Sanitization and Disinfection Supplies', 'supply', 'active', '2026-11-17 07:30:51'),
(14, NULL, 'Treatment Room Supplies', 'supply', 'active', '2026-11-17 07:30:51'),
(15, 1, 'Facial Machines', 'machine', 'active', '2026-11-17 07:30:51'),
(16, 2, 'Body Contouring Machines', 'machine', 'active', '2026-11-17 07:30:51'),
(17, 3, 'Laser Machines', 'machine', 'active', '2026-11-17 07:30:51'),
(18, 3, 'Ultrasound Lifting', 'machine', 'active', '2026-11-17 07:30:51'),
(19, 4, 'IV Fluids and Solutions', 'product', 'active', '2026-11-17 07:30:51'),
(20, 4, 'Vitamins, Minerals and Injectables', 'product', 'active', '2026-11-17 07:30:51'),
(21, 5, 'Injectable / Skin Rejuvenation', 'product', 'active', '2026-11-17 07:30:51'),
(22, 2, 'Injectable Fat Reduction', 'product', 'active', '2026-11-17 07:30:51'),
(23, 6, 'Topical Anesthetics', 'product', 'active', '2026-11-17 07:30:51'),
(24, 7, 'Sun Protection', 'product', 'active', '2026-11-17 07:30:51'),
(25, 8, 'Chemical Peels', 'product', 'active', '2026-11-17 07:30:51'),
(26, 9, 'PPE Supplies', 'supply', 'active', '2026-11-17 07:30:51'),
(27, 10, 'IV Admin Supplies', 'supply', 'active', '2026-11-17 07:30:51'),
(28, 11, 'Gauze and Compresses', 'supply', 'active', '2026-11-17 07:30:51'),
(29, 11, 'Cleansing Consumables', 'supply', 'active', '2026-11-17 07:30:51'),
(30, 12, 'Biohazard Disposal', 'supply', 'active', '2026-11-17 07:30:51'),
(31, 13, 'Hygiene Consumables', 'supply', 'active', '2026-11-17 07:30:51'),
(32, 14, 'Room Hygiene', 'supply', 'active', '2026-11-17 07:30:51');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(10) UNSIGNED NOT NULL,
  `item_type` enum('product','supply') NOT NULL,
  `name` varchar(255) NOT NULL,
  `brand_id` int(10) UNSIGNED DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `unit_id` int(10) UNSIGNED DEFAULT NULL,
  `dosage` varchar(120) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `min_stock` int(10) UNSIGNED DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `tracks_batches` tinyint(1) NOT NULL DEFAULT 1,
  `tracks_expiry` tinyint(1) NOT NULL DEFAULT 1,
  `qty_on_hand` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','archived') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `item_type`, `name`, `brand_id`, `category_id`, `unit_id`, `dosage`, `description`, `min_stock`, `price`, `tracks_batches`, `tracks_expiry`, `qty_on_hand`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(11, 'product', 'Normal Saline (0.9% NaCl)', NULL, 19, 4, '500 mL', '0.9% sodium chloride IV solution', 12, 35.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(12, 'product', 'Normal Saline (0.9% NaCl)', NULL, 19, 4, '1,000 mL', '0.9% sodium chloride IV solution', 10, 55.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(13, 'product', 'Lactated Ringer\'s Solution', NULL, 19, 4, '500 mL', 'Balanced electrolyte IV solution', 8, 60.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(14, 'product', 'D5W (Dextrose 5% in Water)', NULL, 19, 4, '500 mL', '5% dextrose IV solution', 8, 58.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(15, 'product', 'Sterile Water for Injection', NULL, 19, 6, '10 mL', 'Diluent for injectable preparations', 20, 12.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(16, 'product', 'Glutathione Vials', NULL, 20, 5, '600 mg', 'Glutathione for IV push / drip', 10, 450.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(17, 'product', 'Glutathione Vials', NULL, 20, 5, '1.2 g', 'Glutathione for IV push / drip', 8, 650.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-06 03:05:21'),
(18, 'product', 'Vitamin C (Ascorbic Acid) Ampoules', NULL, 20, 6, '500 mg', 'Ascorbic acid for IV drip / mesotherapy', 15, 85.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(19, 'product', 'Vitamin C (Ascorbic Acid) Ampoules', NULL, 20, 6, '3 g', 'Ascorbic acid for IV drip', 10, 220.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(20, 'product', 'Cyanocobalamin (B12) Ampoules', NULL, 20, 6, '1 mg/mL', 'Vitamin B12 for IM injection or IV drip', 12, 60.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(21, 'product', 'Magnesium Sulfate Ampoules', NULL, 20, 6, '1 g', 'Magnesium sulfate 500 mg/mL, 2 mL ampoule', 10, 75.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(22, 'product', 'Hyaluronic Acid Filler', NULL, 21, 7, '1 mL (~20 mg/mL)', 'Dermal filler for volume restoration', 5, 2200.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 12:20:23'),
(23, 'product', 'Botulinum Toxin Vials', NULL, 21, 5, '100 units', 'Botulinum toxin for wrinkle smoothing (licensed use only)', 3, 8500.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(24, 'product', 'Rejuran H', 3, 21, 7, NULL, 'Polynucleotide skin booster, intradermal', 4, 3800.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(25, 'product', 'Lemon Bottle Mesolipo', NULL, 22, 8, NULL, 'Fat-dissolving injectable solution', 5, 1200.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(26, 'product', 'Numbing Cream (Lidocaine 5%)', NULL, 23, 9, '5%', 'Topical lidocaine cream, apply before treatment', 8, 250.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(27, 'product', 'EMLA Cream (Lidocaine + Prilocaine)', 4, 23, 9, '5% total', 'Lidocaine 2.5% + prilocaine 2.5% topical cream', 6, 320.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(28, 'product', 'SPF 50 Sunscreen', NULL, 24, 8, 'SPF 50', 'Broad-spectrum UV protection for aftercare', 10, 420.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(29, 'product', 'Glycolic Acid Chemical Peel', NULL, 25, 8, '30%', 'Chemical exfoliant for skin resurfacing', 3, 1500.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 08:15:02'),
(30, 'product', 'Salicylic Acid Chemical Peel', NULL, 25, 8, '20%', 'Chemical peel for acne-prone skin', 3, 1400.00, 1, 1, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 12:03:59'),
(31, 'supply', 'Nitrile Gloves', NULL, 26, 2, NULL, 'Powder-free disposable examination gloves', 15, 220.00, 0, 0, 50, 'active', 'Assorted sizes S / M / L', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(32, 'supply', 'Face Masks', NULL, 26, 2, NULL, '3-ply disposable face masks', 10, 75.00, 0, 0, 8, 'active', '50 masks per box', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(33, 'supply', 'Disposable Caps / Hair Covers', NULL, 26, 3, NULL, 'Disposable hair covers for staff and patients', 6, 90.00, 0, 0, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(34, 'supply', 'Syringes (Assorted Sizes)', NULL, 27, 1, NULL, 'Disposable sterile syringes', 40, 8.50, 0, 0, 150, 'active', 'Common sizes 1 mL / 3 mL / 5 mL / 10 mL', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(35, 'supply', 'Sterile Needles (Assorted Sizes)', NULL, 27, 1, NULL, 'Disposable sterile needles', 50, 3.25, 0, 0, 30, 'active', 'Assorted gauges and lengths', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(36, 'supply', 'Alcohol Swabs', NULL, 27, 2, NULL, 'Single-use 70% isopropyl alcohol prep pads', 10, 45.00, 0, 0, 10, 'active', '100 swabs per box', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(37, 'supply', 'IV Catheters', NULL, 27, 1, NULL, 'Sterile IV cannulas', 20, 35.00, 0, 0, 0, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(38, 'supply', 'IV Tubing', NULL, 27, 1, NULL, 'IV administration sets with drip chamber', 15, 28.00, 0, 0, 12, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(39, 'supply', 'Sterile Gauze Pads', NULL, 28, 3, NULL, 'Sterile gauze pads for dressing and prep', 12, 55.00, 0, 0, 40, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(40, 'supply', 'Cotton Pads', NULL, 29, 3, NULL, 'Soft lint-free cotton pads for facial prep', 12, 35.00, 0, 0, 0, 'active', '100 pads per pack', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(41, 'supply', 'Sharps Containers', NULL, 30, 1, NULL, 'Puncture-resistant bin for used needles and blades', 3, 180.00, 0, 0, 3, 'active', '5 litre capacity', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(42, 'supply', 'Biohazard Bags', NULL, 30, 3, NULL, 'Red bags for medical waste', 6, 120.00, 0, 0, 4, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(43, 'supply', 'Hand Sanitizer', NULL, 31, 8, NULL, '70% alcohol hand disinfectant gel', 6, 110.00, 0, 0, 20, 'active', '500 mL pump bottle', '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(44, 'supply', 'Surface Disinfectant Wipes', NULL, 31, 3, NULL, 'Disinfectant wipes for treatment surfaces', 8, 150.00, 0, 0, 5, 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(45, 'supply', 'Treatment Bed Paper', NULL, 32, 10, NULL, 'Disposable bed paper roll for treatment beds', 4, 150.00, 0, 0, 15, 'active', 'Standard width 60 cm', '2026-11-05 06:09:04', '2026-11-05 06:09:04');

-- --------------------------------------------------------

--
-- Table structure for table `item_barcodes`
--

CREATE TABLE `item_barcodes` (
  `id` int(10) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `barcode` varchar(64) NOT NULL,
  `pack_qty` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `primary_item_id` int(10) UNSIGNED GENERATED ALWAYS AS (if(`is_primary` = 1,`item_id`,NULL)) VIRTUAL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `item_barcodes`
--

INSERT INTO `item_barcodes` (`id`, `item_id`, `barcode`, `pack_qty`, `is_primary`, `created_at`) VALUES
(1, 11, 'DA-P-000011', 1, 1, '2026-11-05 06:09:04'),
(2, 12, 'DA-P-000012', 1, 1, '2026-11-05 06:09:04'),
(3, 13, 'DA-P-000013', 1, 1, '2026-11-05 06:09:04'),
(4, 14, 'DA-P-000014', 1, 1, '2026-11-05 06:09:04'),
(5, 15, 'DA-P-000015', 1, 1, '2026-11-05 06:09:04'),
(6, 16, 'DA-P-000016', 1, 1, '2026-11-05 06:09:04'),
(7, 17, 'DA-P-000017', 1, 1, '2026-11-05 06:09:04'),
(8, 18, 'DA-P-000018', 1, 1, '2026-11-05 06:09:04'),
(9, 19, 'DA-P-000019', 1, 1, '2026-11-05 06:09:04'),
(10, 20, 'DA-P-000020', 1, 1, '2026-11-05 06:09:04'),
(11, 21, 'DA-P-000021', 1, 1, '2026-11-05 06:09:04'),
(12, 22, 'DA-P-000022', 1, 1, '2026-11-05 06:09:04'),
(13, 23, 'DA-P-000023', 1, 1, '2026-11-05 06:09:04'),
(14, 24, 'DA-P-000024', 1, 1, '2026-11-05 06:09:04'),
(15, 25, 'DA-P-000025', 1, 1, '2026-11-05 06:09:04'),
(16, 26, 'DA-P-000026', 1, 1, '2026-11-05 06:09:04'),
(17, 27, 'DA-P-000027', 1, 1, '2026-11-05 06:09:04'),
(18, 28, 'DA-P-000028', 1, 1, '2026-11-05 06:09:04'),
(19, 29, 'DA-P-000029', 1, 1, '2026-11-05 06:09:04'),
(20, 30, 'DA-P-000030', 1, 1, '2026-11-05 06:09:04');

-- --------------------------------------------------------

--
-- Table structure for table `item_batches`
--

CREATE TABLE `item_batches` (
  `id` int(10) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `batch_number` varchar(80) NOT NULL,
  `supplier_id` int(10) UNSIGNED DEFAULT NULL,
  `mfg_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `received_date` date DEFAULT NULL,
  `unit_cost` decimal(12,2) DEFAULT NULL,
  `qty_on_hand` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','quarantined','disposed') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `item_batches`
--

INSERT INTO `item_batches` (`id`, `item_id`, `batch_number`, `supplier_id`, `mfg_date`, `expiry_date`, `received_date`, `unit_cost`, `qty_on_hand`, `status`, `created_at`, `updated_at`) VALUES
(1, 11, 'NS-500-2601', NULL, '2026-01-24', '2027-01-24', NULL, NULL, 40, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(2, 12, 'NS-1000-2601', NULL, '2026-09-26', '2028-03-19', NULL, NULL, 8, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(3, 13, 'LR-500-2602', NULL, '2026-10-01', '2028-01-29', NULL, NULL, 25, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(4, 14, 'D5W-500-2603', NULL, '2025-10-01', '2026-10-26', NULL, NULL, 6, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(5, 15, 'SWI-10-2604', NULL, '2025-12-30', '2026-12-30', NULL, NULL, 60, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(6, 16, 'GLU-600-2605', NULL, '2026-09-06', '2027-09-01', NULL, NULL, 0, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(7, 17, 'GLU-1200-2606', NULL, '2026-09-06', '2027-09-01', NULL, NULL, 2, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(8, 18, 'VTC-500-2607', NULL, '2026-09-21', '2027-08-12', NULL, NULL, 50, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(9, 19, 'VTC-3000-2608', NULL, '2025-11-20', '2026-11-17', NULL, NULL, 10, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(10, 20, 'B12-1-2609', NULL, '2026-10-06', '2027-09-21', NULL, NULL, 20, 'active', '2026-11-05 07:49:26', '2026-11-17 08:50:47'),
(11, 21, 'MGS-1-2610', NULL, '2025-06-23', '2026-09-21', NULL, NULL, 7, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(12, 22, 'HA-1ML-2611', NULL, '2026-09-21', '2027-10-21', NULL, NULL, 1, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(13, 23, 'BTX-100-2612', NULL, '2025-12-05', '2026-11-30', NULL, NULL, 3, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(14, 24, 'REJ-H-2613', NULL, '2026-10-11', '2027-10-01', NULL, NULL, 12, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(15, 25, 'LMN-2614', NULL, '2026-10-06', '2027-07-23', NULL, NULL, 4, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(16, 26, 'LID-5-2615', NULL, '2026-09-26', '2027-12-10', NULL, NULL, 24, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(17, 27, 'EMLA-2616', NULL, '2026-09-26', '2027-11-20', NULL, NULL, 5, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(18, 28, 'SPF-50-2617', NULL, '2026-09-16', '2028-03-19', NULL, NULL, 35, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(19, 29, 'PEEL-GLY-2618', NULL, '2025-12-20', '2026-12-20', NULL, NULL, 2, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26'),
(20, 30, 'PEEL-SAL-2619', NULL, '2026-08-27', '2027-09-01', NULL, NULL, 2, 'active', '2026-11-05 07:49:26', '2026-11-05 07:49:26');

-- --------------------------------------------------------

--
-- Table structure for table `machines`
--

CREATE TABLE `machines` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `unit_label` varchar(60) DEFAULT NULL,
  `brand_id` int(10) UNSIGNED DEFAULT NULL,
  `model` varchar(120) DEFAULT NULL,
  `serial_number` varchar(120) DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `warranty_until` date DEFAULT NULL,
  `maintenance_interval_days` smallint(5) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','under_repair','retired','archived') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `machines`
--

INSERT INTO `machines` (`id`, `name`, `unit_label`, `brand_id`, `model`, `serial_number`, `category_id`, `purchase_date`, `warranty_until`, `maintenance_interval_days`, `description`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'HydraFacial Machine', 'Unit 1', 1, NULL, NULL, 15, NULL, NULL, NULL, 'Facial workstation for cleansing, exfoliation and hydration', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(2, 'Ultrasonic Skin Scrubber', 'Unit 1', NULL, NULL, NULL, 15, NULL, NULL, NULL, 'Ultrasonic spatula for deep pore cleansing', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(3, 'Ultrasonic Skin Scrubber', 'Unit 2', NULL, NULL, NULL, 15, NULL, NULL, NULL, 'Ultrasonic spatula for deep pore cleansing', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(4, 'LED Light Therapy Panel', 'Unit 1', NULL, NULL, NULL, 15, NULL, NULL, NULL, 'LED panel for acne and post-treatment skin calming', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(5, 'LED Light Therapy Panel', 'Unit 2', NULL, NULL, NULL, 15, NULL, NULL, NULL, 'LED panel for acne and post-treatment skin calming', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(6, '2-in-1 Facial Steamer', 'Unit 1', NULL, NULL, NULL, 15, NULL, NULL, NULL, 'Facial steamer used to open pores before extractions', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(7, '2-in-1 Facial Steamer', 'Unit 2', NULL, NULL, NULL, 15, NULL, NULL, NULL, 'Facial steamer used to open pores before extractions', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(8, 'Cryolipolysis / CoolSculpting Machine', 'Unit 1', 2, NULL, NULL, 16, NULL, NULL, NULL, 'Non-surgical fat reduction by controlled cooling', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(9, 'Ultrasound Cavitation Machine', 'Unit 1', NULL, NULL, NULL, 16, NULL, NULL, NULL, 'Ultrasound device for body contouring', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(10, 'Radio Frequency (RF) Body Contouring Device', 'Unit 1', NULL, NULL, NULL, 16, NULL, NULL, NULL, 'RF device for skin tightening and body contouring', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(11, 'Diode Laser Hair Removal Machine', 'Unit 1', NULL, NULL, NULL, 17, NULL, NULL, NULL, 'Laser system for hair reduction', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(12, 'Pico Laser Machine', 'Unit 1', NULL, NULL, NULL, 17, NULL, NULL, NULL, 'Ultra-short pulse laser for pigmentation and skin brightening', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04'),
(13, '12D HIFU Machine', 'Unit 1', NULL, NULL, NULL, 18, NULL, NULL, NULL, 'High-intensity focused ultrasound for lifting and skin tightening', 'active', NULL, '2026-11-05 06:09:04', '2026-11-05 06:09:04');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_logs`
--

CREATE TABLE `maintenance_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `machine_id` int(10) UNSIGNED NOT NULL,
  `performed_on` date NOT NULL,
  `maintenance_type` enum('routine','repair','calibration','inspection') NOT NULL DEFAULT 'routine',
  `performed_by` int(10) UNSIGNED DEFAULT NULL,
  `vendor_id` int(10) UNSIGNED DEFAULT NULL,
  `cost` decimal(12,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `maintenance_logs`
--

INSERT INTO `maintenance_logs` (`id`, `machine_id`, `performed_on`, `maintenance_type`, `performed_by`, `vendor_id`, `cost`, `notes`, `next_due_date`, `created_at`) VALUES
(1, 1, '2026-08-02', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2026-10-31', '2026-11-05 06:09:04'),
(2, 2, '2026-10-16', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-14', '2026-11-05 06:09:04'),
(3, 3, '2026-10-16', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-14', '2026-11-05 06:09:04'),
(4, 4, '2026-10-21', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-19', '2026-11-05 06:09:04'),
(5, 5, '2026-10-21', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-19', '2026-11-05 06:09:04'),
(6, 6, '2026-08-17', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2026-10-16', '2026-11-05 06:09:04'),
(7, 7, '2026-08-17', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2026-10-16', '2026-11-05 06:09:04'),
(8, 8, '2026-09-06', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2026-11-17', '2026-11-05 06:09:04'),
(9, 9, '2026-10-24', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-22', '2026-11-05 06:09:04'),
(10, 10, '2026-08-22', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2026-10-06', '2026-11-05 06:09:04'),
(11, 11, '2026-09-01', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2026-11-30', '2026-11-05 06:09:04'),
(12, 12, '2026-10-14', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-12', '2026-11-05 06:09:04'),
(13, 13, '2026-10-31', 'routine', NULL, NULL, NULL, 'Migrated from dermave_ims (last / next maintenance dates)', '2027-01-29', '2026-11-05 06:09:04');

-- --------------------------------------------------------

--
-- Table structure for table `movement_reasons`
--

CREATE TABLE `movement_reasons` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `direction` enum('in','out','adjust') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `movement_reasons`
--

INSERT INTO `movement_reasons` (`id`, `name`, `direction`, `is_active`) VALUES
(1, 'Restock', 'in', 1),
(2, 'Returned', 'in', 1),
(3, 'Opening balance', 'in', 1),
(4, 'Used in treatment', 'out', 1),
(5, 'Damaged', 'out', 1),
(6, 'Expired', 'out', 1),
(7, 'Lost', 'out', 1),
(8, 'Stock count correction', 'adjust', 1);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(30) NOT NULL,
  `description` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'admin', 'Full access, including user management', '2026-11-17 07:30:05'),
(2, 'staff', 'Daily inventory work', '2026-11-17 07:30:05');

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `batch_id` int(10) UNSIGNED DEFAULT NULL,
  `movement_type` enum('in','out','adjust') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `batch_balance_after` int(11) DEFAULT NULL,
  `item_balance_after` int(11) NOT NULL,
  `reason_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `treatment_log_id` int(10) UNSIGNED DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `item_id`, `batch_id`, `movement_type`, `quantity_change`, `batch_balance_after`, `item_balance_after`, `reason_id`, `user_id`, `treatment_log_id`, `notes`, `created_at`) VALUES
(1, 11, 1, 'in', 40, 40, 40, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(2, 12, 2, 'in', 8, 8, 8, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(3, 13, 3, 'in', 25, 25, 25, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(4, 14, 4, 'in', 6, 6, 6, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(5, 15, 5, 'in', 60, 60, 60, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(6, 17, 7, 'in', 5, 5, 5, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(7, 18, 8, 'in', 50, 50, 50, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(8, 19, 9, 'in', 10, 10, 10, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(9, 21, 11, 'in', 7, 7, 7, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(10, 22, 12, 'in', 18, 18, 18, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(11, 23, 13, 'in', 3, 3, 3, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(12, 24, 14, 'in', 12, 12, 12, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(13, 25, 15, 'in', 4, 4, 4, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(14, 26, 16, 'in', 24, 24, 24, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(15, 27, 17, 'in', 5, 5, 5, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(16, 28, 18, 'in', 35, 35, 35, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(17, 29, 19, 'in', 2, 2, 2, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(18, 30, 20, 'in', 8, 8, 8, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(19, 31, NULL, 'in', 50, NULL, 50, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(20, 32, NULL, 'in', 8, NULL, 8, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(21, 34, NULL, 'in', 150, NULL, 150, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(22, 35, NULL, 'in', 30, NULL, 30, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(23, 36, NULL, 'in', 10, NULL, 10, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(24, 38, NULL, 'in', 12, NULL, 12, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(25, 39, NULL, 'in', 40, NULL, 40, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(26, 41, NULL, 'in', 3, NULL, 3, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(27, 42, NULL, 'in', 4, NULL, 4, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(28, 43, NULL, 'in', 20, NULL, 20, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(29, 44, NULL, 'in', 5, NULL, 5, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(30, 45, NULL, 'in', 15, NULL, 15, 3, NULL, NULL, 'Opening balance at migration', '2026-11-05 06:09:04'),
(31, 30, 20, 'out', -6, 2, 2, 4, 1, NULL, NULL, '2026-11-05 12:03:59'),
(32, 22, 12, 'out', -17, 1, 1, 4, 1, NULL, NULL, '2026-11-05 12:20:23'),
(33, 17, 7, 'out', -1, 4, 4, 4, 1, NULL, NULL, '2026-11-06 03:04:55'),
(34, 17, 7, 'out', -2, 2, 2, 4, 1, NULL, NULL, '2026-11-06 03:05:21'),
(35, 20, 10, 'in', 20, 20, 20, 1, 1, NULL, NULL, '2026-11-17 08:50:47');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `contact_person` varchar(120) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `status` enum('active','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(40) NOT NULL,
  `abbreviation` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `name`, `abbreviation`) VALUES
(1, 'pcs', 'pcs'),
(2, 'box', 'box'),
(3, 'pack', 'pk'),
(4, 'bag', 'bag'),
(5, 'vial', 'vial'),
(6, 'ampoule', 'amp'),
(7, 'syringe', 'syr'),
(8, 'bottle', 'btl'),
(9, 'tube', 'tube'),
(10, 'roll', 'roll');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `failed_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `full_name`, `password_hash`, `role_id`, `status`, `failed_attempts`, `locked_until`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'System Administrator', '$2y$10$WQZIKrX4a5VPvCdI3s5LjukVU01.gaBYUr2tISJUXWprMfV1Uxneq', 1, 'active', 0, NULL, '2026-12-11 12:35:22', '2026-11-03 12:59:17', '2026-12-11 04:35:22'),
(2, 'staff', 'Clinic Staff', '$2y$12$ga3MEsekMFxRQhPsQfZ/C.j8RA8DDwZREEas6nma0MabSUxsuBNXO', 2, 'active', 1, NULL, '2026-11-06 11:09:26', '2026-11-03 12:59:17', '2026-11-17 09:01:43');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
-- (v1.5: one row per login; only a SHA-256 hash of the session id is stored)
--

CREATE TABLE `user_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_hash` char(64) NOT NULL,
  `logged_in_at` datetime NOT NULL,
  `last_activity_at` datetime NOT NULL,
  `logged_out_at` datetime DEFAULT NULL,
  `end_reason` enum('logout','idle_timeout','absolute_timeout','password_reset','account_disabled','admin_revoked') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_expiring_batches`
-- (See below for the actual view)
--
CREATE TABLE `v_expiring_batches` (
`batch_id` int(10) unsigned
,`item_id` int(10) unsigned
,`item_name` varchar(255)
,`batch_number` varchar(80)
,`expiry_date` date
,`qty_on_hand` int(11)
,`days_left` int(7)
,`bucket` varchar(7)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_item_stock`
-- (See below for the actual view)
--
CREATE TABLE `v_item_stock` (
`item_id` int(10) unsigned
,`item_type` enum('product','supply')
,`name` varchar(255)
,`dosage` varchar(120)
,`min_stock` int(10) unsigned
,`status` enum('active','archived')
,`tracks_batches` tinyint(1)
,`total_qty` decimal(32,0)
,`next_expiry` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_low_stock`
-- (See below for the actual view)
--
CREATE TABLE `v_low_stock` (
`item_id` int(10) unsigned
,`item_type` enum('product','supply')
,`name` varchar(255)
,`dosage` varchar(120)
,`min_stock` int(10) unsigned
,`status` enum('active','archived')
,`tracks_batches` tinyint(1)
,`total_qty` decimal(32,0)
,`next_expiry` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_maintenance_due`
-- (See below for the actual view)
--
CREATE TABLE `v_maintenance_due` (
`machine_id` int(10) unsigned
,`name` varchar(255)
,`unit_label` varchar(60)
,`serial_number` varchar(120)
,`last_maintenance` date
,`next_due` date
,`days_left` int(7)
,`due_status` varchar(14)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_out_of_stock`
-- (See below for the actual view)
--
CREATE TABLE `v_out_of_stock` (
`item_id` int(10) unsigned
,`item_type` enum('product','supply')
,`name` varchar(255)
,`dosage` varchar(120)
,`min_stock` int(10) unsigned
,`status` enum('active','archived')
,`tracks_batches` tinyint(1)
,`total_qty` decimal(32,0)
,`next_expiry` date
);

-- --------------------------------------------------------

--
-- Structure for view `v_expiring_batches`
--
DROP TABLE IF EXISTS `v_expiring_batches`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_expiring_batches`  AS SELECT `b`.`id` AS `batch_id`, `b`.`item_id` AS `item_id`, `i`.`name` AS `item_name`, `b`.`batch_number` AS `batch_number`, `b`.`expiry_date` AS `expiry_date`, `b`.`qty_on_hand` AS `qty_on_hand`, to_days(`b`.`expiry_date`) - to_days(curdate()) AS `days_left`, CASE WHEN to_days(`b`.`expiry_date`) - to_days(curdate()) < 0 THEN 'expired' WHEN to_days(`b`.`expiry_date`) - to_days(curdate()) <= 30 THEN '0-30' WHEN to_days(`b`.`expiry_date`) - to_days(curdate()) <= 60 THEN '31-60' ELSE '61-90' END AS `bucket` FROM (`item_batches` `b` join `items` `i` on(`i`.`id` = `b`.`item_id`)) WHERE `b`.`status` = 'active' AND `b`.`qty_on_hand` > 0 AND `b`.`expiry_date` is not null AND `i`.`status` = 'active' AND to_days(`b`.`expiry_date`) - to_days(curdate()) <= 90 ;

-- --------------------------------------------------------

--
-- Structure for view `v_item_stock`
--
DROP TABLE IF EXISTS `v_item_stock`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_item_stock`  AS SELECT `i`.`id` AS `item_id`, `i`.`item_type` AS `item_type`, `i`.`name` AS `name`, `i`.`dosage` AS `dosage`, `i`.`min_stock` AS `min_stock`, `i`.`status` AS `status`, `i`.`tracks_batches` AS `tracks_batches`, CASE WHEN `i`.`tracks_batches` = 1 THEN coalesce(sum(case when `b`.`status` = 'active' then `b`.`qty_on_hand` end),0) ELSE `i`.`qty_on_hand` END AS `total_qty`, min(case when `b`.`status` = 'active' and `b`.`qty_on_hand` > 0 then `b`.`expiry_date` end) AS `next_expiry` FROM (`items` `i` left join `item_batches` `b` on(`b`.`item_id` = `i`.`id`)) GROUP BY `i`.`id`, `i`.`item_type`, `i`.`name`, `i`.`dosage`, `i`.`min_stock`, `i`.`status`, `i`.`tracks_batches`, `i`.`qty_on_hand` ;

-- --------------------------------------------------------

--
-- Structure for view `v_low_stock`
--
DROP TABLE IF EXISTS `v_low_stock`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_low_stock`  AS SELECT `v_item_stock`.`item_id` AS `item_id`, `v_item_stock`.`item_type` AS `item_type`, `v_item_stock`.`name` AS `name`, `v_item_stock`.`dosage` AS `dosage`, `v_item_stock`.`min_stock` AS `min_stock`, `v_item_stock`.`status` AS `status`, `v_item_stock`.`tracks_batches` AS `tracks_batches`, `v_item_stock`.`total_qty` AS `total_qty`, `v_item_stock`.`next_expiry` AS `next_expiry` FROM `v_item_stock` WHERE `v_item_stock`.`status` = 'active' AND `v_item_stock`.`min_stock` is not null AND `v_item_stock`.`total_qty` > 0 AND `v_item_stock`.`total_qty` <= `v_item_stock`.`min_stock` ;

-- --------------------------------------------------------

--
-- Structure for view `v_maintenance_due`
--
DROP TABLE IF EXISTS `v_maintenance_due`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_maintenance_due`  AS SELECT `t`.`machine_id` AS `machine_id`, `t`.`name` AS `name`, `t`.`unit_label` AS `unit_label`, `t`.`serial_number` AS `serial_number`, `t`.`last_maintenance` AS `last_maintenance`, `t`.`next_due` AS `next_due`, `t`.`days_left` AS `days_left`, CASE WHEN `t`.`log_count` = 0 THEN 'never_serviced' WHEN `t`.`days_left` < 0 THEN 'overdue' ELSE 'due_soon' END AS `due_status` FROM (select `m`.`id` AS `machine_id`,`m`.`name` AS `name`,`m`.`unit_label` AS `unit_label`,`m`.`serial_number` AS `serial_number`,(select count(0) from `maintenance_logs` `l` where `l`.`machine_id` = `m`.`id`) AS `log_count`,(select `l`.`performed_on` from `maintenance_logs` `l` where `l`.`machine_id` = `m`.`id` order by `l`.`performed_on` desc,`l`.`id` desc limit 1) AS `last_maintenance`,(select `l`.`next_due_date` from `maintenance_logs` `l` where `l`.`machine_id` = `m`.`id` order by `l`.`performed_on` desc,`l`.`id` desc limit 1) AS `next_due`,to_days((select `l`.`next_due_date` from `maintenance_logs` `l` where `l`.`machine_id` = `m`.`id` order by `l`.`performed_on` desc,`l`.`id` desc limit 1)) - to_days(curdate()) AS `days_left` from `machines` `m` where `m`.`status` = 'active') AS `t` WHERE `t`.`log_count` = 0 OR `t`.`days_left` is not null AND `t`.`days_left` <= 30 ;

-- --------------------------------------------------------

--
-- Structure for view `v_out_of_stock`
--
DROP TABLE IF EXISTS `v_out_of_stock`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_out_of_stock`  AS SELECT `v_item_stock`.`item_id` AS `item_id`, `v_item_stock`.`item_type` AS `item_type`, `v_item_stock`.`name` AS `name`, `v_item_stock`.`dosage` AS `dosage`, `v_item_stock`.`min_stock` AS `min_stock`, `v_item_stock`.`status` AS `status`, `v_item_stock`.`tracks_batches` AS `tracks_batches`, `v_item_stock`.`total_qty` AS `total_qty`, `v_item_stock`.`next_expiry` AS `next_expiry` FROM `v_item_stock` WHERE `v_item_stock`.`status` = 'active' AND `v_item_stock`.`total_qty` <= 0 ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_brand_name` (`name`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_category` (`parent_key`,`name`),
  ADD KEY `idx_category_parent` (`parent_id`),
  ADD KEY `idx_category_name` (`name`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_item_type_status` (`item_type`,`status`,`name`),
  ADD KEY `idx_item_name` (`name`),
  ADD KEY `idx_item_category` (`category_id`),
  ADD KEY `idx_item_brand` (`brand_id`),
  ADD KEY `idx_item_unit` (`unit_id`);

--
-- Indexes for table `item_barcodes`
--
ALTER TABLE `item_barcodes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_barcode` (`barcode`),
  ADD UNIQUE KEY `uq_one_primary_per_item` (`primary_item_id`),
  ADD KEY `idx_barcode_item` (`item_id`);

--
-- Indexes for table `item_batches`
--
ALTER TABLE `item_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_item_batch` (`item_id`,`batch_number`),
  ADD KEY `idx_batch_expiry` (`expiry_date`),
  ADD KEY `idx_batch_supplier` (`supplier_id`),
  ADD KEY `idx_batch_item_status` (`item_id`,`status`,`expiry_date`);

--
-- Indexes for table `machines`
--
ALTER TABLE `machines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_machine_serial` (`serial_number`),
  ADD UNIQUE KEY `uq_machine_unit` (`name`,`unit_label`),
  ADD KEY `idx_machine_name` (`name`),
  ADD KEY `idx_machine_status` (`status`),
  ADD KEY `idx_machine_category` (`category_id`),
  ADD KEY `idx_machine_brand` (`brand_id`);

--
-- Indexes for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_maint_machine_date` (`machine_id`,`performed_on`),
  ADD KEY `idx_maint_next_due` (`next_due_date`),
  ADD KEY `idx_maint_user` (`performed_by`),
  ADD KEY `idx_maint_vendor` (`vendor_id`);

--
-- Indexes for table `movement_reasons`
--
ALTER TABLE `movement_reasons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reason` (`direction`,`name`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_role_name` (`name`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_move_item_date` (`item_id`,`created_at`),
  ADD KEY `idx_move_batch` (`batch_id`),
  ADD KEY `idx_move_reason` (`reason_id`),
  ADD KEY `idx_move_user` (`user_id`),
  ADD KEY `idx_move_created` (`created_at`),
  ADD KEY `idx_move_treatment` (`treatment_log_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_supplier_name` (`name`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_unit_name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_username` (`username`),
  ADD KEY `idx_user_role` (`role_id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_session_hash` (`session_hash`),
  ADD KEY `idx_user_login` (`user_id`,`logged_in_at`),
  ADD KEY `idx_logged_in` (`logged_in_at`),
  ADD KEY `idx_open` (`logged_out_at`,`last_activity_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `item_barcodes`
--
ALTER TABLE `item_barcodes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `item_batches`
--
ALTER TABLE `item_batches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `machines`
--
ALTER TABLE `machines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `movement_reasons`
--
ALTER TABLE `movement_reasons`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `fk_item_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  ADD CONSTRAINT `fk_item_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_item_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`);

--
-- Constraints for table `item_barcodes`
--
ALTER TABLE `item_barcodes`
  ADD CONSTRAINT `fk_barcode_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `item_batches`
--
ALTER TABLE `item_batches`
  ADD CONSTRAINT `fk_batch_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `fk_batch_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `machines`
--
ALTER TABLE `machines`
  ADD CONSTRAINT `fk_machine_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  ADD CONSTRAINT `fk_machine_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD CONSTRAINT `fk_maint_machine` FOREIGN KEY (`machine_id`) REFERENCES `machines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_maint_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_maint_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_move_batch` FOREIGN KEY (`batch_id`) REFERENCES `item_batches` (`id`),
  ADD CONSTRAINT `fk_move_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `fk_move_reason` FOREIGN KEY (`reason_id`) REFERENCES `movement_reasons` (`id`),
  ADD CONSTRAINT `fk_move_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;