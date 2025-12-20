<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - PowerGym' : 'PowerGym - Quản lý'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/public/css/style.css">
</head>
<body class="bg-gray-50">
    <div class="layout-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>💪 Quản lý phòng gym</h3>
            </div>

            <!-- Main Menu -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">Menu Chính</div>
                <ul class="sidebar-menu">
                    <li><a href="/index.php"><i class="fas fa-home"></i> <span>Tổng quan</span></a></li>
                    <li><a href="/members.php"><i class="fas fa-users"></i> <span>Đăng ký tập</span></a></li>
                    <li><a href="/trainers.php"><i class="fas fa-dumbbell"></i> <span>PT</span></a></li>
                    <li><a href="/schedules.php"><i class="fas fa-calendar"></i> <span>Lịch tập</span></a></li>
                    <li><a href="/reports.php"><i class="fas fa-chart-bar"></i> <span>Báo cáo</span></a></li>
                </ul>
            </div>

            <!-- More Menu -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">Khác</div>
                <ul class="sidebar-menu">
                    <li><a href="/equipment.php"><i class="fas fa-cogs"></i> <span>Thiết bị</span></a></li>

                    <li><a href="/services.php"><i class="fas fa-concierge-bell"></i> <span>Dịch vụ</span></a></li>
                    <li><a href="/packages.php"><i class="fas fa-box-open"></i> <span>Gói tập</span></a></li>
                    <li><a href="/payments.php"><i class="fas fa-receipt"></i> <span>Thanh toán</span></a></li>
                </ul>
            </div>

            <!-- Settings -->
            <div class="sidebar-section">
                <div class="sidebar-section-title">Hệ Thống</div>
                <ul class="sidebar-menu">
                    <li><a href="/logout.php"><i class="fas fa-sign-out-alt"></i> <span>Đăng xuất</span></a></li>
                </ul>
            </div>
        </aside>

        <!-- Top Navigation -->
        <nav class="navbar">
            <button class="navbar-toggle" id="sidebarToggle" title="Toggle Sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="navbar-brand">Gym Admin</div>
            <div class="navbar-spacer"></div>
            <div class="navbar-menu">
                <span style="color: #6b7280;">👤 Admin</span>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Flash Messages -->
            <?php 
            $flash = getFlash();
            if($flash): 
            ?>
            <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>">
                <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $flash['message']; ?>
            </div>
            <?php endif; ?>

