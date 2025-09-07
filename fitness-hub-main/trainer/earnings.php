<?php
$page_title = "My Earnings - Pulse Fitness Hub";
require_once '../includes/config.php';

// Check if user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../login.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Get earnings data
try {
    // Get total earnings
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT b.booking_id) as total_sessions,
            COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN b.booking_id END) as completed_sessions,
            SUM(CASE WHEN p.status = 'completed' THEN p.amount ELSE 0 END) as total_earnings
        FROM bookings b
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        LEFT JOIN payments p ON b.booking_id = p.booking_id
        WHERE ts.trainer_id = ?
    ");
    $stmt->execute([$trainer_id]);
    $earnings_summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get monthly earnings
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(p.payment_date, '%Y-%m') as month,
            COUNT(DISTINCT b.booking_id) as total_sessions,
            SUM(p.amount) as monthly_earnings
        FROM bookings b
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        JOIN payments p ON b.booking_id = p.booking_id
        WHERE ts.trainer_id = ? AND p.status = 'completed'
        GROUP BY DATE_FORMAT(p.payment_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$trainer_id]);
    $monthly_earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/trainer.css">
</head>
<body>

<!-- Top Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="../index.php">
            <i class="fas fa-dumbbell"></i> Pulse Fitness Hub
        </a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="dashboard.php">Dashboard</a>
            <a class="nav-link" href="schedule.php">Schedule</a>
            <a class="nav-link" href="slots.php">Time Slots</a>
            <a class="nav-link" href="clients.php">Clients</a>
            <a class="nav-link" href="reviews.php">Reviews</a>
            <a class="nav-link" href="profile.php">Profile</a>
            <a class="nav-link" href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>My Earnings</h1>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Earnings Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Earnings</h6>
                    <h3 class="mb-0">₱<?php echo number_format($earnings_summary['total_earnings'] ?? 0, 2); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Sessions</h6>
                    <h3 class="mb-0"><?php echo number_format($earnings_summary['total_sessions'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Completed Sessions</h6>
                    <h3 class="mb-0"><?php echo number_format($earnings_summary['completed_sessions'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Earnings Table -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Monthly Earnings</h5>
        </div>
        <div class="card-body">
            <?php if (count($monthly_earnings) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Sessions</th>
                                <th>Earnings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthly_earnings as $earning): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($earning['month'] . '-01')); ?></td>
                                    <td><?php echo number_format($earning['total_sessions']); ?></td>
                                    <td>₱<?php echo number_format($earning['monthly_earnings'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-coins fa-3x text-muted mb-3"></i>
                    <h5>No Earnings Yet</h5>
                    <p class="text-muted">You haven't received any payments yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js"></script>

</body>
</html> 
<?php require_once '../includes/footer.php'; ?> 