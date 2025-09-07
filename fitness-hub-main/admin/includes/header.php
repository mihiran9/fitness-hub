<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Admin Dashboard'; ?> - Pulse Fitness Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/pulsefitnesshubbb/assets/css/style.css">
    <link rel="stylesheet" href="/pulsefitnesshubbb/assets/css/admin.css">
    <link rel="stylesheet" href="/pulsefitnesshubbb/assets/css/admin-pages.css">
</head>
<body>
    <div class="sidebar">
        <a href="dashboard.php" class="sidebar-brand">
            <i class="fas fa-dumbbell"></i>
            <span>Pulse Fitness Hub</span>
        </a>
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
            </li>
            <li>
                <a href="trainers.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'trainers.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-tie"></i>
                    <span>Trainers</span>
                </a>
            </li>
            <li>
                <a href="classes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'classes.php' ? 'active' : ''; ?>">
                    <i class="fas fa-dumbbell"></i>
                    <span>Classes</span>
                </a>
            </li>
            <li>
                <a href="slots.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'slots.php' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i>
                    <span>Time Slots</span>
                </a>
            </li>
            <li>
                <a href="bookings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>Bookings</span>
                </a>
            </li>
            <li>
                <a href="payments.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>">
                    <i class="fas fa-credit-card"></i>
                    <span>Payments</span>
                </a>
            </li>
            <li>
                <a href="memberships.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'memberships.php' ? 'active' : ''; ?>">
                    <i class="fas fa-id-card"></i>
                    <span>Memberships</span>
                </a>
            </li>
            <li>
                <a href="blog.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'blog.php' ? 'active' : ''; ?>">
                    <i class="fas fa-blog"></i>
                    <span>Blog</span>
                </a>
            </li>
            <li>
                <a href="notifications.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
            </li>
            <li>
                <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
    <div class="admin-container">
        <div class="main-content fade-in"> 