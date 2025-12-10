-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2025 at 05:31 AM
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
-- Database: `quanlyphonggym2`
--

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Tên thiết bị',
  `type` varchar(100) DEFAULT NULL COMMENT 'Loại thiết bị',
  `quantity` int(11) DEFAULT 1 COMMENT 'Số lượng',
  `status` enum('Hoạt động','Sửa chữa','Ngừng sử dụng') DEFAULT 'Hoạt động' COMMENT 'Trạng thái',
  `last_maintenance` date DEFAULT NULL COMMENT 'Ngày bảo trì cuối cùng',
  `next_maintenance` date DEFAULT NULL COMMENT 'Ngày bảo trì tiếp theo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý thiết bị';

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `name`, `type`, `quantity`, `status`, `last_maintenance`, `next_maintenance`, `created_at`) VALUES
(1, 'Treadmill Pro 2000', 'Máy chạy bộ', 3, 'Hoạt động', '2025-11-01', '2026-02-01', '2025-12-08 00:43:08'),
(2, 'Dumbbell Set 10-50kg', 'Tạ tay', 20, 'Hoạt động', '2025-10-15', '2026-01-15', '2025-12-08 00:43:08'),
(3, 'Leg Press Machine', 'Máy tập chân', 2, 'Hoạt động', '2025-12-01', '2026-03-01', '2025-12-08 00:43:08'),
(4, 'Rowing Machine', 'Máy chèo', 2, 'Hoạt động', '2025-11-15', '2026-02-15', '2025-12-08 00:43:08'),
(5, 'Barbell Set Olympic', 'Thanh sắt', 5, 'Sửa chữa', '2025-09-01', '2025-12-05', '2025-12-08 00:43:08'),
(6, 'Smith Machine', 'Máy Smith', 1, 'Hoạt động', '2025-10-01', '2026-01-01', '2025-12-08 00:43:08'),
(7, 'Pull-up Bar Station', 'Xà kéo', 4, 'Hoạt động', '2025-11-20', '2026-02-20', '2025-12-08 00:43:08');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Họ tên hội viên',
  `dob` date NOT NULL COMMENT 'Ngày sinh',
  `gender` enum('Nam','Nữ','Khác') NOT NULL COMMENT 'Giới tính',
  `height` decimal(5,2) DEFAULT NULL COMMENT 'Chiều cao (cm)',
  `weight` decimal(5,2) DEFAULT NULL COMMENT 'Cân nặng (kg)',
  `phone` varchar(20) NOT NULL COMMENT 'Số điện thoại',
  `email` varchar(255) NOT NULL COMMENT 'Email',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý hồ sơ hội viên (profile only)';

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `name`, `dob`, `gender`, `height`, `weight`, `phone`, `email`, `created_at`) VALUES
(1, 'Nguyễn Văn A', '1990-05-15', 'Nam', 175.50, 75.00, '0912345678', 'nguyena@example.com', '2025-12-08 00:43:08'),
(2, 'Trần Thị B', '1995-08-20', 'Nữ', 163.00, 60.00, '0987654321', 'tranb@example.com', '2025-12-08 00:43:08'),
(3, 'Lê Văn C', '1988-03-10', 'Nam', 180.00, 85.00, '0898765432', 'levanc@example.com', '2025-12-08 00:43:08'),
(4, 'Hoàng Thị D', '1992-12-25', 'Nữ', 160.00, 58.00, '0909876543', 'hoangd@example.com', '2025-12-08 00:43:08');

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `pt_remaining` int(11) DEFAULT 0 COMMENT 'Số buổi PT còn lại',
  `payment_status` enum('Đã thanh toán','Chưa thanh toán','Hoàn tiền') DEFAULT 'Chưa thanh toán' COMMENT 'Trạng thái thanh toán',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý gói tập hiện tại của hội viên';

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `member_id`, `package_id`, `start_date`, `end_date`, `pt_remaining`, `payment_status`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '2025-12-08', '2026-12-08', 4, 'Đã thanh toán', '2025-12-08 00:43:08', '2025-12-08 00:43:08'),
(6, 2, 1, '2025-12-08', '2025-11-01', 0, 'Đã thanh toán', '2025-12-08 09:45:51', '2025-12-08 09:48:12'),
(7, 3, 1, '2025-12-08', '2025-11-01', 0, 'Đã thanh toán', '2025-12-08 09:50:27', '2025-12-08 09:50:59'),
(8, 4, 1, '2025-12-08', '2026-01-08', 0, 'Đã thanh toán', '2025-12-08 10:56:45', '2025-12-08 10:56:45');

-- --------------------------------------------------------

--
-- Table structure for table `membership_history`
--

CREATE TABLE `membership_history` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `package_id` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `action` enum('purchase','renew','cancel') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `membership_history`
--

INSERT INTO `membership_history` (`id`, `member_id`, `package_id`, `start_date`, `end_date`, `payment_id`, `action`, `created_at`) VALUES
(1, 1, 2, '2025-12-08', '2026-03-08', 1, 'purchase', '2025-12-08 01:38:31'),
(5, 2, 1, '2025-12-08', '2025-12-01', 5, 'purchase', '2025-12-08 09:45:51'),
(6, 3, 1, '2025-12-08', '2026-01-08', 6, 'purchase', '2025-12-08 09:50:27'),
(7, 4, 1, '2025-12-08', '2026-01-08', 7, 'purchase', '2025-12-08 10:56:45');

-- --------------------------------------------------------

--
-- Table structure for table `membership_packages`
--

CREATE TABLE `membership_packages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `duration_months` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `membership_packages`
--

INSERT INTO `membership_packages` (`id`, `name`, `duration_months`, `price`, `description`, `created_at`) VALUES
(1, 'Gói 1 Tháng', 1, 300000.00, 'Gói tập 1 tháng - phù hợp thử nghiệm', '2025-12-08 01:17:49'),
(2, 'Gói 3 Tháng', 3, 800000.00, 'Gói 3 tháng - tiết kiệm hơn', '2025-12-08 01:17:49'),
(3, 'Gói 6 Tháng', 6, 1500000.00, 'Gói 6 tháng - ưu đãi dài hạn', '2025-12-08 01:17:49'),
(4, 'Gói 12 Tháng', 12, 2800000.00, 'Gói 1 năm - tiết kiệm tối đa', '2025-12-08 01:17:49');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `package_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` datetime NOT NULL DEFAULT current_timestamp(),
  `method` varchar(50) DEFAULT 'cash',
  `status` enum('completed','pending','failed') DEFAULT 'completed',
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `member_id`, `package_id`, `amount`, `payment_date`, `method`, `status`, `note`) VALUES
(1, 1, 2, 800000.00, '2025-12-08 08:38:31', 'cash', 'completed', 'Purchase package'),
(2, 1, 1, 300000.00, '2025-12-08 09:09:30', 'cash', 'completed', 'Purchase package'),
(3, 1, 4, 2800000.00, '2025-12-08 09:09:53', 'cash', 'completed', 'Purchase package'),
(4, 2, 1, 300000.00, '2025-12-08 09:51:48', 'cash', 'completed', 'Renew package'),
(5, 2, 1, 300000.00, '2025-12-08 16:45:51', 'cash', 'completed', 'Purchase package'),
(6, 3, 1, 300000.00, '2025-12-08 16:50:27', 'cash', 'completed', 'Purchase package'),
(7, 4, 1, 300000.00, '2025-12-08 17:56:45', 'cash', 'completed', 'Purchase package');

-- --------------------------------------------------------

--
-- Table structure for table `recurring_schedules`
--

CREATE TABLE `recurring_schedules` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT 'ID hội viên',
  `trainer_id` int(11) NOT NULL COMMENT 'ID huấn luyện viên',
  `days_of_week` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Mảng ngày trong tuần: [1=CN,2=T2,...,7=T7] e.g. [2,3,5]' CHECK (json_valid(`days_of_week`)),
  `schedule_time` time NOT NULL COMMENT 'Giờ bắt đầu tập (cố định hàng tuần)',
  `duration_minutes` int(11) NOT NULL DEFAULT 60 COMMENT 'Thời lượng (phút)',
  `start_date` date NOT NULL COMMENT 'Ngày bắt đầu áp dụng lịch lặp',
  `end_date` date NOT NULL COMMENT 'Ngày kết thúc lịch lặp',
  `exercises` text DEFAULT NULL COMMENT 'Bài tập mặc định',
  `notes` text DEFAULT NULL COMMENT 'Ghi chú',
  `status` enum('Hoạt động','Hủy','Tạm dừng') DEFAULT 'Hoạt động' COMMENT 'Trạng thái lịch',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo',
  `day_1_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'1')) STORED COMMENT 'Có lịch CN (1)',
  `day_2_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'2')) STORED COMMENT 'Có lịch T2 (2)',
  `day_3_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'3')) STORED COMMENT 'Có lịch T3 (3)',
  `day_4_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'4')) STORED COMMENT 'Có lịch T4 (4)',
  `day_5_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'5')) STORED COMMENT 'Có lịch T5 (5)',
  `day_6_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'6')) STORED COMMENT 'Có lịch T6 (6)',
  `day_7_active` tinyint(1) GENERATED ALWAYS AS (json_contains(`days_of_week`,'7')) STORED COMMENT 'Có lịch T7 (7)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng lịch tập lặp hàng tuần';

--
-- Dumping data for table `recurring_schedules`
--

INSERT INTO `recurring_schedules` (`id`, `member_id`, `trainer_id`, `days_of_week`, `schedule_time`, `duration_minutes`, `start_date`, `end_date`, `exercises`, `notes`, `status`, `created_at`) VALUES
(3, 1, 3, '[2,3,4]', '09:00:00', 60, '2025-12-08', '2026-01-08', 'đẩy tạ', 'đẩy tạ', 'Hoạt động', '2025-12-08 02:51:39');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT 'ID hội viên',
  `trainer_id` int(11) NOT NULL COMMENT 'ID PT',
  `schedule_date` date NOT NULL COMMENT 'Ngày tập',
  `schedule_time` time NOT NULL COMMENT 'Giờ tập',
  `duration` int(11) DEFAULT NULL COMMENT 'Thời lượng (phút)',
  `exercises` text DEFAULT NULL COMMENT 'Bài tập',
  `notes` text DEFAULT NULL COMMENT 'Ghi chú',
  `completed` tinyint(1) DEFAULT 0 COMMENT 'Đã hoàn thành',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý lịch tập';

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `member_id`, `trainer_id`, `schedule_date`, `schedule_time`, `duration`, `exercises`, `notes`, `completed`, `created_at`) VALUES
(1, 4, 3, '2025-12-08', '09:00:00', 60, 'dsvdvs', 'sdfds', 0, '2025-12-08 10:56:53');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Tên dịch vụ',
  `description` text DEFAULT NULL COMMENT 'Mô tả dịch vụ',
  `price` decimal(10,2) NOT NULL COMMENT 'Giá dịch vụ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý dịch vụ bổ sung';

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `price`, `created_at`) VALUES
(1, 'Xông hơi', 'Xông hơi thải độc sau tập', 100000.00, '2025-12-08 00:43:08'),
(2, 'Massage', 'Massage thư giãn 30 phút', 200000.00, '2025-12-08 00:43:08'),
(3, 'Tủ đồ cá nhân', 'Thuê tủ đồ tháng', 50000.00, '2025-12-08 00:43:08'),
(4, 'Lớp Group-X', 'Tham gia lớp nhóm (1 buổi)', 150000.00, '2025-12-08 00:43:08');

-- --------------------------------------------------------

--
-- Table structure for table `trainers`
--

CREATE TABLE `trainers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Tên PT',
  `phone` varchar(20) DEFAULT NULL COMMENT 'Số điện thoại',
  `email` varchar(255) DEFAULT NULL COMMENT 'Email',
  `specialization` varchar(100) DEFAULT NULL COMMENT 'Chuyên môn (Tập lực, Cardio, Yoga, etc.)',
  `experience_years` int(11) DEFAULT 0 COMMENT 'Số năm kinh nghiệm',
  `students_count` int(11) DEFAULT 0 COMMENT 'Số học viên đang phụ trách',
  `status` enum('Hoạt động','Nghỉ phép','Nghỉ việc') DEFAULT 'Hoạt động' COMMENT 'Trạng thái làm việc',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý huấn luyện viên';

--
-- Dumping data for table `trainers`
--

INSERT INTO `trainers` (`id`, `name`, `phone`, `email`, `specialization`, `experience_years`, `students_count`, `status`, `created_at`) VALUES
(1, 'Phạm Minh Đức', '0901234567', 'phamminhduc@gym.com', 'Tập lực', 5, 0, 'Hoạt động', '2025-12-08 00:43:08'),
(2, 'Đỗ Thị Hương', '0912345678', 'dothihuong@gym.com', 'Yoga', 3, 0, 'Hoạt động', '2025-12-08 00:43:08'),
(3, 'Bùi Văn Hùng', '0923456789', 'buivanhung@gym.com', 'Cardio', 7, 1, 'Hoạt động', '2025-12-08 00:43:08'),
(4, 'Ngô Thị Linh', '0934567890', 'ngothilinh@gym.com', 'Đa năng', 4, 0, 'Hoạt động', '2025-12-08 00:43:08');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_next_maintenance` (`next_maintenance`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member` (`member_id`),
  ADD KEY `idx_package` (`package_id`),
  ADD KEY `idx_end_date` (`end_date`),
  ADD KEY `idx_payment_status` (`payment_status`);

--
-- Indexes for table `membership_history`
--
ALTER TABLE `membership_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member` (`member_id`),
  ADD KEY `membership_history_payment_fk` (`payment_id`),
  ADD KEY `membership_history_package_fk` (`package_id`);

--
-- Indexes for table `membership_packages`
--
ALTER TABLE `membership_packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member` (`member_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member` (`member_id`),
  ADD KEY `idx_package` (`package_id`);

--
-- Indexes for table `recurring_schedules`
--
ALTER TABLE `recurring_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member` (`member_id`),
  ADD KEY `idx_trainer` (`trainer_id`),
  ADD KEY `idx_start_end` (`start_date`,`end_date`),
  ADD KEY `idx_day_1` (`day_1_active`),
  ADD KEY `idx_day_2` (`day_2_active`),
  ADD KEY `idx_day_3` (`day_3_active`),
  ADD KEY `idx_day_4` (`day_4_active`),
  ADD KEY `idx_day_5` (`day_5_active`),
  ADD KEY `idx_day_6` (`day_6_active`),
  ADD KEY `idx_day_7` (`day_7_active`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `trainer_id` (`trainer_id`),
  ADD KEY `idx_schedule_date` (`schedule_date`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trainers`
--
ALTER TABLE `trainers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `membership_history`
--
ALTER TABLE `membership_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `membership_packages`
--
ALTER TABLE `membership_packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `recurring_schedules`
--
ALTER TABLE `recurring_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `trainers`
--
ALTER TABLE `trainers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_member_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `memberships_package_fk` FOREIGN KEY (`package_id`) REFERENCES `membership_packages` (`id`);

--
-- Constraints for table `membership_history`
--
ALTER TABLE `membership_history`
  ADD CONSTRAINT `membership_history_member_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `membership_history_package_fk` FOREIGN KEY (`package_id`) REFERENCES `membership_packages` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `membership_history_payment_fk` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_member_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_member_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_package_fk` FOREIGN KEY (`package_id`) REFERENCES `membership_packages` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `recurring_schedules`
--
ALTER TABLE `recurring_schedules`
  ADD CONSTRAINT `recurring_schedules_member_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recurring_schedules_trainer_fk` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
