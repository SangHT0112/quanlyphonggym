-- phpMyAdmin SQL Dump
-- PowerGym Database Schema
-- version 2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `quanlyphonggym`
--

DROP DATABASE IF EXISTS `quanlyphonggym`;
CREATE DATABASE `quanlyphonggym` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `quanlyphonggym`;

-- ========================================
-- TABLE: MEMBERS (Hội viên)
-- ========================================

CREATE TABLE `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Họ tên hội viên',
  `dob` date NOT NULL COMMENT 'Ngày sinh',
  `gender` enum('Nam','Nữ','Khác') NOT NULL COMMENT 'Giới tính',
  `height` decimal(5,2) DEFAULT NULL COMMENT 'Chiều cao (cm)',
  `weight` decimal(5,2) DEFAULT NULL COMMENT 'Cân nặng (kg)',
  `phone` varchar(20) NOT NULL COMMENT 'Số điện thoại',
  `email` varchar(255) NOT NULL COMMENT 'Email',
  `package_type` enum('Tháng','3 tháng','6 tháng','1 năm') NOT NULL COMMENT 'Loại gói tập',
  `start_date` date NOT NULL COMMENT 'Ngày bắt đầu',
  `end_date` date NOT NULL COMMENT 'Ngày kết thúc',
  `pt_sessions` int(11) DEFAULT 0 COMMENT 'Số buổi PT đã mua',
  `payment_status` enum('Đã thanh toán','Chưa thanh toán','Hoàn tiền') DEFAULT 'Chưa thanh toán' COMMENT 'Trạng thái thanh toán',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_end_date` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý hội viên';

-- ========================================
-- TABLE: TRAINERS (Huấn luyện viên)
-- ========================================

CREATE TABLE `trainers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Tên PT',
  `phone` varchar(20) DEFAULT NULL COMMENT 'Số điện thoại',
  `email` varchar(255) DEFAULT NULL COMMENT 'Email',
  `specialization` varchar(100) DEFAULT NULL COMMENT 'Chuyên môn (Tập lực, Cardio, Yoga, etc.)',
  `experience_years` int(11) DEFAULT 0 COMMENT 'Số năm kinh nghiệm',
  `students_count` int(11) DEFAULT 0 COMMENT 'Số học viên đang phụ trách',
  `status` enum('Hoạt động','Nghỉ phép','Nghỉ việc') DEFAULT 'Hoạt động' COMMENT 'Trạng thái làm việc',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý huấn luyện viên';

-- ========================================
-- TABLE: EQUIPMENT (Thiết bị)
-- ========================================

CREATE TABLE `equipment` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Tên thiết bị',
  `type` varchar(100) DEFAULT NULL COMMENT 'Loại thiết bị',
  `quantity` int(11) DEFAULT 1 COMMENT 'Số lượng',
  `status` enum('Hoạt động','Sửa chữa','Ngừng sử dụng') DEFAULT 'Hoạt động' COMMENT 'Trạng thái',
  `last_maintenance` date DEFAULT NULL COMMENT 'Ngày bảo trì cuối cùng',
  `next_maintenance` date DEFAULT NULL COMMENT 'Ngày bảo trì tiếp theo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_next_maintenance` (`next_maintenance`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý thiết bị';

-- ========================================
-- TABLE: SERVICES (Dịch vụ)
-- ========================================

CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Tên dịch vụ',
  `description` text DEFAULT NULL COMMENT 'Mô tả dịch vụ',
  `price` decimal(10,2) NOT NULL COMMENT 'Giá dịch vụ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý dịch vụ bổ sung';

-- ========================================
-- TABLE: SCHEDULES (Lịch tập)
-- ========================================

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL COMMENT 'ID hội viên',
  `trainer_id` int(11) NOT NULL COMMENT 'ID PT',
  `schedule_date` date NOT NULL COMMENT 'Ngày tập',
  `schedule_time` time NOT NULL COMMENT 'Giờ tập',
  `duration` int(11) DEFAULT NULL COMMENT 'Thời lượng (phút)',
  `exercises` text DEFAULT NULL COMMENT 'Bài tập',
  `notes` text DEFAULT NULL COMMENT 'Ghi chú',
  `completed` tinyint(1) DEFAULT 0 COMMENT 'Đã hoàn thành',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Ngày tạo',
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `trainer_id` (`trainer_id`),
  KEY `idx_schedule_date` (`schedule_date`),
  CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng quản lý lịch tập';

-- ========================================
-- SAMPLE DATA / DỮ LIỆU MẪU
-- ========================================

-- Sample members
INSERT INTO `members` (`name`, `dob`, `gender`, `height`, `weight`, `phone`, `email`, `package_type`, `start_date`, `end_date`, `pt_sessions`, `payment_status`) VALUES
('Nguyễn Văn A', '1990-05-15', 'Nam', 175.50, 75.00, '0912345678', 'nguyena@example.com', 'Tháng', '2025-01-01', '2025-01-31', 4, 'Đã thanh toán'),
('Trần Thị B', '1995-08-20', 'Nữ', 163.00, 60.00, '0987654321', 'tranb@example.com', '3 tháng', '2024-12-01', '2025-03-01', 8, 'Đã thanh toán'),
('Lê Văn C', '1988-03-10', 'Nam', 180.00, 85.00, '0898765432', 'levanc@example.com', '6 tháng', '2024-10-15', '2025-04-15', 12, 'Chưa thanh toán'),
('Hoàng Thị D', '1992-12-25', 'Nữ', 160.00, 58.00, '0909876543', 'hoangd@example.com', '1 năm', '2024-01-01', '2025-01-01', 24, 'Đã thanh toán');

-- Sample trainers
INSERT INTO `trainers` (`name`, `phone`, `email`, `specialization`, `experience_years`, `students_count`, `status`) VALUES
('Phạm Minh Đức', '0901234567', 'phamminhduc@gym.com', 'Tập lực', 5, 8, 'Hoạt động'),
('Đỗ Thị Hương', '0912345678', 'dothihuong@gym.com', 'Yoga', 3, 6, 'Hoạt động'),
('Bùi Văn Hùng', '0923456789', 'buivanhung@gym.com', 'Cardio', 7, 10, 'Hoạt động'),
('Ngô Thị Linh', '0934567890', 'ngothilinh@gym.com', 'Đa năng', 4, 7, 'Hoạt động');

-- Sample equipment
INSERT INTO `equipment` (`name`, `type`, `quantity`, `status`, `last_maintenance`, `next_maintenance`) VALUES
('Treadmill Pro 2000', 'Máy chạy bộ', 3, 'Hoạt động', '2025-11-01', '2026-02-01'),
('Dumbbell Set 10-50kg', 'Tạ tay', 20, 'Hoạt động', '2025-10-15', '2026-01-15'),
('Leg Press Machine', 'Máy tập chân', 2, 'Hoạt động', '2025-12-01', '2026-03-01'),
('Rowing Machine', 'Máy chèo', 2, 'Hoạt động', '2025-11-15', '2026-02-15'),
('Barbell Set Olympic', 'Thanh sắt', 5, 'Sửa chữa', '2025-09-01', '2025-12-05'),
('Smith Machine', 'Máy Smith', 1, 'Hoạt động', '2025-10-01', '2026-01-01'),
('Pull-up Bar Station', 'Xà kéo', 4, 'Hoạt động', '2025-11-20', '2026-02-20');

-- Sample services
INSERT INTO `services` (`name`, `description`, `price`) VALUES
('Xông hơi', 'Xông hơi thải độc sau tập', 100000.00),
('Massage', 'Massage thư giãn 30 phút', 200000.00),
('Tủ đồ cá nhân', 'Thuê tủ đồ tháng', 50000.00),
('Lớp Group-X', 'Tham gia lớp nhóm (1 buổi)', 150000.00);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
