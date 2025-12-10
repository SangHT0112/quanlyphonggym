-- Seed sample membership packages
-- Run this on your development DB to create initial package records

INSERT INTO `membership_packages` (`name`, `duration_months`, `price`, `description`) VALUES
('Gói 1 Tháng', 1, 300000.00, 'Gói tập 1 tháng - phù hợp thử nghiệm'),
('Gói 3 Tháng', 3, 800000.00, 'Gói 3 tháng - tiết kiệm hơn'),
('Gói 6 Tháng', 6, 1500000.00, 'Gói 6 tháng - ưu đãi dài hạn'),
('Gói 12 Tháng', 12, 2800000.00, 'Gói 1 năm - tiết kiệm tối đa');
