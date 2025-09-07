<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Pulse Fitness Hub'; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Main CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .header {
            background: #fff;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            margin-bottom: 0;
        }

        .navbar {
            padding: 0;
        }

        .navbar-brand {
            color: #4e73df;
            font-size: 24px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-brand i {
            font-size: 28px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links a {
            color: #5a5c69;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 50px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-links a:hover {
            color: #4e73df;
            background: rgba(78, 115, 223, 0.1);
        }

        .nav-links a.active {
            color: #4e73df;
            background: rgba(78, 115, 223, 0.1);
        }

        .nav-links a i {
            font-size: 16px;
        }

        .nav-link.dropdown-toggle {
            position: relative;
            padding-right: 28px;
        }

        .nav-link.dropdown-toggle::after {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
        }

        .dropdown {
            position: relative;
        }

        .dropdown-toggle {
            white-space: nowrap;
        }

        .dropdown-menu {
            margin-top: 0 !important;
            border: none !important;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1) !important;
            border-radius: 15px !important;
            padding: 8px !important;
            min-width: 220px !important;
            display: none;
        }

        .dropdown-menu.show {
            display: block;
            pointer-events: auto !important;
        }

        .dropdown:hover .dropdown-menu,
        .dropdown-menu:hover {
            display: block;
            pointer-events: auto !important;
        }

        .dropdown-item {
            color: #5a5c69 !important;
            border-radius: 8px !important;
            padding: 10px 16px !important;
            font-weight: 500 !important;
            transition: all 0.2s ease !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
        }

        .dropdown-item:hover {
            color: #4e73df !important;
            background: rgba(78, 115, 223, 0.1) !important;
        }

        .dropdown-item i {
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        .dropdown-divider {
            margin: 8px 0 !important;
            opacity: 0.1 !important;
        }

        @media (max-width: 991px) {
            .nav-links {
                flex-wrap: wrap;
            }
        }

        main.container {
            padding-top: 0;
            margin-top: 0;
        }

        .page-header {
            margin-top: 0;
            padding-top: 2rem;
        }
    </style>
    
    <!-- Page Specific CSS -->
    <?php if (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false): ?>
        <link rel="stylesheet" href="assets/css/dashboard.css">
    <?php endif; ?>
    
    <?php if (strpos($_SERVER['PHP_SELF'], 'login.php') !== false || strpos($_SERVER['PHP_SELF'], 'register.php') !== false): ?>
        <link rel="stylesheet" href="assets/css/auth.css">
    <?php endif; ?>

    <!-- Move Bootstrap JS to head -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="navbar-brand">
                    <i class="fas fa-dumbbell"></i>
                    <span>Pulse Fitness Hub</span>
                </a>
                <div class="nav-links">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="admin/dashboard.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'dashboard') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a href="admin/users.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'users') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-users"></i> Users
                            </a>
                            <a href="admin/classes.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'classes') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-calendar-alt"></i> Classes
                            </a>
                            <a href="admin/trainers.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'trainers') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-user-tie"></i> Trainers
                            </a>
                        <?php elseif ($_SESSION['role'] === 'trainer'): ?>
                            <a href="trainer/dashboard.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'dashboard') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a href="trainer/schedule.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'schedule') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-calendar-alt"></i> Schedule
                            </a>
                            <a href="trainer/slots.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'slots') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-clock"></i> Time Slots
                            </a>
                            <a href="trainer/clients.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'clients') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-users"></i> Clients
                            </a>
                            <a href="trainer/reviews.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'reviews') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-star"></i> Reviews
                            </a>
                        <?php else: ?>
                            <a href="dashboard.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'dashboard') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a href="classes.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'classes.php') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-dumbbell"></i> Classes
                            </a>
                            <a href="bookings.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'bookings') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-calendar-check"></i> My Bookings
                            </a>
                            <a href="trainers.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'trainers') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-user-tie"></i> Trainers
                            </a>
                            <a href="membership.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'membership') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-id-card"></i> Membership
                            </a>
                            <a href="progress.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'progress') !== false ? 'active' : ''; ?>">
                                <i class="fas fa-chart-line"></i> Progress
                            </a>
                            <div class="dropdown">
                                <a href="#" class="nav-link dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-circle"></i> My Account
                                </a>
                                <div class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="userMenu">
                                    <a class="dropdown-item" href="profile.php">
                                        <i class="fas fa-user"></i>
                                        <span>Profile</span>
                                    </a>
                                    <a class="dropdown-item" href="payment-history.php">
                                        <i class="fas fa-history"></i>
                                        <span>Payment History</span>
                                    </a>
                                    <a class="dropdown-item" href="notifications.php">
                                        <i class="fas fa-bell"></i>
                                        <span>Notifications</span>
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="logout.php">
                                        <i class="fas fa-sign-out-alt"></i>
                                        <span>Logout</span>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'login') !== false ? 'active' : ''; ?>">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                        <a href="register.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'register') !== false ? 'active' : ''; ?>">
                            <i class="fas fa-user-plus"></i> Register
                        </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="container">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html> 
