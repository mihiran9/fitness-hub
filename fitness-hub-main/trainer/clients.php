<?php
$page_title = "My Clients - Pulse Fitness Hub";
require_once '../includes/config.php';

// Check if user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../login.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

try {
    // Initialize variables
    $clients = [];
    $stats = [
        'total_clients' => 0,
        'active_clients' => 0,
        'inactive_clients' => 0,
        'average_rating' => 0
    ];

    // Get client statistics
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(COUNT(DISTINCT b.user_id), 0) as total_clients,
            COALESCE(COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.user_id END), 0) as active_clients,
            COALESCE(COUNT(DISTINCT CASE WHEN b.status = 'cancelled' THEN b.user_id END), 0) as inactive_clients,
            COALESCE(AVG(r.rating), 0) as average_rating
        FROM bookings b
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        LEFT JOIN trainer_reviews r ON b.user_id = r.user_id AND ts.trainer_id = r.trainer_id
        WHERE ts.trainer_id = ?
    ");
    $stmt->execute([$trainer_id]);
    $stats = array_merge($stats, $stmt->fetch(PDO::FETCH_ASSOC));

    // Format the stats
    $stats['total_clients'] = (int)$stats['total_clients'];
    $stats['active_clients'] = (int)$stats['active_clients'];
    $stats['inactive_clients'] = (int)$stats['inactive_clients'];
    $stats['average_rating'] = number_format((float)$stats['average_rating'], 1);

    // Get all clients
    $stmt = $pdo->prepare("
        SELECT 
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.phone,
            COUNT(DISTINCT b.booking_id) as total_sessions,
            COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.booking_id END) as completed_sessions,
            COUNT(DISTINCT CASE WHEN b.status = 'cancelled' THEN b.booking_id END) as cancelled_sessions,
            MAX(b.created_at) as last_session,
            COALESCE(AVG(r.rating), 0) as client_rating
        FROM users u
        JOIN bookings b ON u.user_id = b.user_id
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        LEFT JOIN trainer_reviews r ON u.user_id = r.user_id AND ts.trainer_id = r.trainer_id
        WHERE ts.trainer_id = ?
        GROUP BY u.user_id
        ORDER BY last_session DESC
    ");
    $stmt->execute([$trainer_id]);
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format client data
    foreach ($clients as &$client) {
        $client['total_sessions'] = (int)$client['total_sessions'];
        $client['completed_sessions'] = (int)$client['completed_sessions'];
        $client['cancelled_sessions'] = (int)$client['cancelled_sessions'];
        $client['client_rating'] = number_format((float)$client['client_rating'], 1);
    }

} catch(PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
    $clients = []; // Ensure $clients is always an array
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
            <a class="nav-link active" href="clients.php">Clients</a>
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
        <h1>My Clients</h1>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Client Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Clients</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['total_clients'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Active Clients</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['active_clients'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Inactive Clients</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['inactive_clients'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Average Rating</h6>
                    <h3 class="mb-0">
                        <?php if ($stats['average_rating']): ?>
                            <i class="fas fa-star text-warning"></i>
                            <?php echo $stats['average_rating']; ?>
                        <?php else: ?>
                            <span class="text-muted">No ratings</span>
                        <?php endif; ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Clients List -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">All Clients</h5>
        </div>
        <div class="card-body">
            <?php if (count($clients) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Contact</th>
                                <th>Sessions</th>
                                <th>Completion Rate</th>
                                <th>Last Session</th>
                                <th>Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="../assets/images/default-profile.jpg" 
                                                 class="rounded-circle me-2" 
                                                 style="width: 40px; height: 40px; object-fit: cover;">
                                            <div>
                                                <h6 class="mb-0">
                                                    <?php echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']); ?>
                                                </h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <i class="fas fa-envelope text-muted me-1"></i>
                                            <?php echo htmlspecialchars($client['email']); ?>
                                        </div>
                                        <?php if ($client['phone']): ?>
                                            <div>
                                                <i class="fas fa-phone text-muted me-1"></i>
                                                <?php echo htmlspecialchars($client['phone']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>Total: <?php echo $client['total_sessions']; ?></div>
                                        <small class="text-success">
                                            Completed: <?php echo $client['completed_sessions']; ?>
                                        </small>
                                        <small class="text-danger d-block">
                                            Cancelled: <?php echo $client['cancelled_sessions']; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php
                                            $completion_rate = $client['total_sessions'] > 0 
                                                ? ($client['completed_sessions'] / $client['total_sessions']) * 100 
                                                : 0;
                                        ?>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar bg-success" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $completion_rate; ?>%"
                                                 aria-valuenow="<?php echo $completion_rate; ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo number_format($completion_rate, 1); ?>%
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($client['last_session']): ?>
                                            <?php echo date('M d, Y', strtotime($client['last_session'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Never</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($client['client_rating'] > 0): ?>
                                            <div class="text-warning">
                                                <i class="fas fa-star"></i>
                                                <?php echo $client['client_rating']; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">No rating</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5>No Clients Yet</h5>
                    <p class="text-muted">You haven't had any clients book your sessions yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js"></script>

</body>