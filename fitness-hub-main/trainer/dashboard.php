<?php
$page_title = "Trainer Dashboard";
require_once '../includes/config.php';

// Check if user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../login.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];

// Get trainer profile and stats
try {
    // First check if trainer profile exists
    $stmt = $pdo->prepare("
        SELECT u.first_name, u.last_name, tp.trainer_id, tp.profile_picture
        FROM users u
        LEFT JOIN trainer_profiles tp ON u.user_id = tp.user_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$trainer_id]);
    $trainer = $stmt->fetch(PDO::FETCH_ASSOC);

    // If trainer profile doesn't exist, create one
    if (!$trainer || !$trainer['trainer_id']) {
        $stmt = $pdo->prepare("
            INSERT INTO trainer_profiles (user_id, specialization, years_experience, hourly_rate, bio)
            VALUES (?, 'General Fitness', 0, 50.00, 'New trainer profile')
        ");
        $stmt->execute([$trainer_id]);
        
        // Get the created profile
        $stmt = $pdo->prepare("
            SELECT u.first_name, u.last_name, tp.trainer_id, tp.profile_picture
            FROM users u
            JOIN trainer_profiles tp ON u.user_id = tp.user_id
            WHERE u.user_id = ?
        ");
        $stmt->execute([$trainer_id]);
        $trainer = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get trainer stats
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(COUNT(DISTINCT b.booking_id), 0) as total_sessions,
            COALESCE(AVG(tr.rating), 0) as average_rating,
            COALESCE(COUNT(DISTINCT tr.review_id), 0) as total_reviews,
            COALESCE(SUM(CASE WHEN b.status = 'completed' THEN tp.hourly_rate ELSE 0 END), 0) as total_earnings
        FROM time_slots ts
        LEFT JOIN bookings b ON ts.slot_id = b.slot_id
        LEFT JOIN trainer_reviews tr ON tr.trainer_id = ts.trainer_id
        LEFT JOIN trainer_profiles tp ON tp.trainer_id = ts.trainer_id
        WHERE ts.trainer_id = ?
    ");
    $stmt->execute([$trainer['trainer_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get earnings breakdown
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN DATE(b.created_at) = CURDATE() THEN tp.hourly_rate ELSE 0 END), 0) as today_earnings,
            COALESCE(SUM(CASE WHEN b.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN tp.hourly_rate ELSE 0 END), 0) as weekly_earnings,
            COALESCE(SUM(CASE WHEN b.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN tp.hourly_rate ELSE 0 END), 0) as monthly_earnings,
            COALESCE(SUM(tp.hourly_rate), 0) as total_earnings
        FROM bookings b
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        JOIN trainer_profiles tp ON ts.trainer_id = tp.trainer_id
        WHERE ts.trainer_id = ? AND b.status = 'completed'
    ");
    $stmt->execute([$trainer['trainer_id']]);
    $earnings = $stmt->fetch(PDO::FETCH_ASSOC);

    // Set default values if earnings are null
    if (!$earnings) {
        $earnings = [
            'today_earnings' => 0,
            'weekly_earnings' => 0,
            'monthly_earnings' => 0,
            'total_earnings' => 0
        ];
    }

    // Ensure all earnings values are numeric
    $earnings['today_earnings'] = floatval($earnings['today_earnings']);
    $earnings['weekly_earnings'] = floatval($earnings['weekly_earnings']);
    $earnings['monthly_earnings'] = floatval($earnings['monthly_earnings']);
    $earnings['total_earnings'] = floatval($earnings['total_earnings']);

    // Get upcoming sessions
    $stmt = $pdo->prepare("
        SELECT 
            ts.slot_id,
            ts.start_time,
            ts.end_time,
            c.name as class_name,
            u.first_name,
            u.last_name
        FROM time_slots ts
        LEFT JOIN bookings b ON ts.slot_id = b.slot_id
        LEFT JOIN classes c ON ts.class_id = c.class_id
        LEFT JOIN users u ON b.user_id = u.user_id
        WHERE ts.trainer_id = ? 
        AND ts.start_time >= CURDATE()
        AND ts.status = 'booked'
        ORDER BY ts.start_time
        LIMIT 5
    ");
    $stmt->execute([$trainer['trainer_id']]);
    $upcoming_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get recent clients
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            u.user_id,
            u.first_name,
            u.last_name,
            u.profile_picture,
            COUNT(b.booking_id) as session_count,
            MAX(b.created_at) as last_booking
        FROM bookings b
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        JOIN users u ON b.user_id = u.user_id
        WHERE ts.trainer_id = ?
        GROUP BY u.user_id
        ORDER BY last_booking DESC
        LIMIT 5
    ");
    $stmt->execute([$trainer['trainer_id']]);
    $recent_clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get recent reviews
    $stmt = $pdo->prepare("
        SELECT tr.*, u.first_name, u.last_name, u.profile_picture
        FROM trainer_reviews tr
        JOIN users u ON tr.user_id = u.user_id
        WHERE tr.trainer_id = ?
        ORDER BY tr.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$trainer['trainer_id']]);
    $recent_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/trainer.css">
    <style>
        .trainer-main {
            padding: 2rem;
            width: 100%;
        }
        .stats-card {
            background: #fff;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        .welcome-header {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .sessions-card, .clients-card {
            height: 100%;
            min-height: 400px;
        }
        .badge {
            padding: 0.5em 1em;
        }
        .list-group-item {
            transition: background-color 0.2s;
        }
        .list-group-item:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="trainer-sidebar">
            <div class="text-center mb-4">
                <h5 class="text-white mb-1"><?php echo htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']); ?></h5>
                <p class="text-white-50 small">Trainer</p>
            </div>
            <nav class="nav flex-column">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a class="nav-link" href="schedule.php">
                    <i class="fas fa-calendar-alt"></i> Schedule
                </a>
                <a class="nav-link" href="clients.php">
                    <i class="fas fa-users"></i> Clients
                </a>
                <a class="nav-link" href="classes.php">
                    <i class="fas fa-dumbbell"></i> Classes
                </a>
                <a class="nav-link" href="reviews.php">
                    <i class="fas fa-star"></i> Reviews
                </a>
                <a class="nav-link" href="earnings.php">
                    <i class="fas fa-money-bill-wave"></i> Earnings
                </a>
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user"></i> Profile
                </a>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="trainer-main">
            <!-- Welcome Header -->
            <div class="welcome-header">
                <h1>Welcome, <?php echo htmlspecialchars($trainer['first_name']); ?>!</h1>
                <p class="mb-0">Manage your schedule and track your progress here.</p>
            </div>

            <!-- Stats Row -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-value"><?php echo number_format($stats['total_sessions']); ?></div>
                        <div class="stat-label">Total Sessions</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-value"><?php echo number_format($stats['average_rating'], 1); ?>/5.0</div>
                        <div class="stat-label">Average Rating</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-value"><?php echo number_format($stats['total_reviews']); ?></div>
                        <div class="stat-label">Total Reviews</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-value">$<?php echo number_format($earnings['today_earnings'], 2); ?></div>
                        <div class="stat-label">Today's Earnings</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Main Content -->
                <div class="col-lg-8">
                    <!-- Upcoming Sessions -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h2 class="card-title h4 mb-0">Upcoming Sessions</h2>
                            <a href="schedule.php" class="btn btn-primary btn-sm">View Full Schedule</a>
                        </div>
                        <div class="card-body">
                            <?php if ($upcoming_sessions): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Class</th>
                                                <th>Client</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($upcoming_sessions as $session): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($session['start_time'])); ?></td>
                                                    <td><?php echo date('h:i A', strtotime($session['start_time'])) . ' - ' . 
                                                                   date('h:i A', strtotime($session['end_time'])); ?></td>
                                                    <td><?php echo htmlspecialchars($session['class_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($session['first_name'] . ' ' . $session['last_name']); ?></td>
                                                    <td><span class="badge bg-success">Confirmed</span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No upcoming sessions scheduled.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Reviews -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title h4 mb-0">Recent Reviews</h2>
                        </div>
                        <div class="card-body">
                            <?php if ($recent_reviews): ?>
                                <div class="list-group">
                                    <?php foreach ($recent_reviews as $review): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex align-items-center mb-2">
                                                <img src="<?php echo htmlspecialchars($review['profile_picture'] ?? '../assets/images/default-profile.jpg'); ?>" 
                                                     class="rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                                <div>
                                                    <h5 class="mb-0"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h5>
                                                    <small class="text-muted">
                                                        <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <div class="ms-auto">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No reviews yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Recent Clients -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h2 class="card-title h4 mb-0">Recent Clients</h2>
                        </div>
                        <div class="card-body">
                            <?php if ($recent_clients): ?>
                                <div class="list-group">
                                    <?php foreach ($recent_clients as $client): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo htmlspecialchars($client['profile_picture'] ?? '../assets/images/default-profile.jpg'); ?>" 
                                                     class="rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                                <div>
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo $client['session_count']; ?> sessions
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No recent clients.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Earnings Summary -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title h4 mb-0">Earnings Summary</h2>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>Today</span>
                                    <strong>$<?php echo number_format($earnings['today_earnings'], 2); ?></strong>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>This Week</span>
                                    <strong>$<?php echo number_format($earnings['weekly_earnings'], 2); ?></strong>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>This Month</span>
                                    <strong>$<?php echo number_format($earnings['monthly_earnings'], 2); ?></strong>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>Total</span>
                                    <strong>$<?php echo number_format($earnings['total_earnings'], 2); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
