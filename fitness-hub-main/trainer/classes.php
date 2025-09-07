<?php
$page_title = "My Classes - Pulse Fitness Hub";
require_once '../includes/config.php';

// Check if user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../login.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Handle class status updates if any
if (isset($_POST['update_status']) && isset($_POST['class_id']) && isset($_POST['new_status'])) {
    try {
        $stmt = $pdo->prepare("
            UPDATE time_slots 
            SET status = ? 
            WHERE class_id = ? AND trainer_id = ?
        ");
        $stmt->execute([$_POST['new_status'], $_POST['class_id'], $trainer_id]);
        $success_message = "Class status updated successfully!";
    } catch(PDOException $e) {
        $error_message = "Error updating class status: " . $e->getMessage();
    }
}

try {
    // Get trainer's profile ID first
    $stmt = $pdo->prepare("SELECT trainer_id FROM trainer_profiles WHERE user_id = ?");
    $stmt->execute([$trainer_id]);
    $trainer_profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$trainer_profile) {
        throw new Exception("Trainer profile not found");
    }

    // Get trainer's classes with statistics
    $stmt = $pdo->prepare("
        SELECT 
            c.class_id,
            c.name,
            c.description,
            c.difficulty_level,
            c.duration,
            COUNT(DISTINCT ts.slot_id) as total_slots,
            COUNT(DISTINCT b.booking_id) as total_bookings,
            COUNT(DISTINCT CASE WHEN ts.status = 'available' THEN ts.slot_id END) as available_slots,
            MIN(ts.start_time) as next_session
        FROM classes c
        JOIN time_slots ts ON c.class_id = ts.class_id
        LEFT JOIN bookings b ON ts.slot_id = b.slot_id
        WHERE ts.trainer_id = ?
        GROUP BY c.class_id
        ORDER BY next_session ASC
    ");
    $stmt->execute([$trainer_profile['trainer_id']]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        <h1>My Classes</h1>
        <div>
            <a href="slots.php" class="btn btn-primary me-2">
                <i class="fas fa-plus"></i> Add Time Slot
            </a>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <?php if (count($classes) > 0): ?>
        <div class="row">
            <?php foreach ($classes as $class): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($class['name']); ?></h5>
                            <p class="card-text text-muted small">
                                <?php echo htmlspecialchars($class['description']); ?>
                            </p>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Difficulty:</span>
                                    <span class="badge bg-<?php 
                                        echo $class['difficulty_level'] === 'beginner' ? 'success' : 
                                            ($class['difficulty_level'] === 'intermediate' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo ucfirst($class['difficulty_level']); ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Duration:</span>
                                    <span class="fw-bold"><?php echo $class['duration']; ?> minutes</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Total Slots:</span>
                                    <span class="fw-bold"><?php echo $class['total_slots']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Available Slots:</span>
                                    <span class="fw-bold"><?php echo $class['available_slots']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Total Bookings:</span>
                                    <span class="fw-bold"><?php echo $class['total_bookings']; ?></span>
                                </div>
                            </div>

                            <?php if ($class['next_session']): ?>
                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-calendar me-2"></i>
                                    Next Session: <?php echo date('M d, Y h:i A', strtotime($class['next_session'])); ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-grid">
                                <a href="slots.php?class_id=<?php echo $class['class_id']; ?>" 
                                   class="btn btn-primary">
                                    <i class="fas fa-clock me-2"></i>
                                    Manage Time Slots
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-dumbbell fa-3x text-muted mb-3"></i>
                <h5>No Classes Yet</h5>
                <p class="text-muted mb-3">You haven't been assigned to any classes yet.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    Return to Dashboard
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js"></script>

</body>