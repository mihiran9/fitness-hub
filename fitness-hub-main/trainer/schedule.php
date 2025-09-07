<?php
$page_title = "My Schedule - Pulse Fitness Hub";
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
    // Get today's schedule
    $stmt = $pdo->prepare("
        SELECT 
            ts.slot_id,
            ts.start_time,
            ts.end_time,
            ts.status,
            c.name as class_name,
            c.difficulty_level,
            COALESCE(COUNT(b.booking_id), 0) as booked_slots
        FROM time_slots ts
        JOIN classes c ON ts.class_id = c.class_id
        LEFT JOIN bookings b ON ts.slot_id = b.slot_id
        WHERE ts.trainer_id = ? 
        AND DATE(ts.start_time) = CURDATE()
        GROUP BY ts.slot_id
        ORDER BY ts.start_time ASC
    ");
    $stmt->execute([$trainer_id]);
    $todays_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get upcoming schedule
    $stmt = $pdo->prepare("
        SELECT 
            ts.slot_id,
            ts.start_time,
            ts.end_time,
            ts.status,
            c.name as class_name,
            c.difficulty_level,
            COALESCE(COUNT(b.booking_id), 0) as booked_slots
        FROM time_slots ts
        JOIN classes c ON ts.class_id = c.class_id
        LEFT JOIN bookings b ON ts.slot_id = b.slot_id
        WHERE ts.trainer_id = ? 
        AND DATE(ts.start_time) > CURDATE()
        GROUP BY ts.slot_id
        ORDER BY ts.start_time ASC
        LIMIT 10
    ");
    $stmt->execute([$trainer_id]);
    $upcoming_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            <a class="nav-link active" href="schedule.php">Schedule</a>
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
        <h1>My Schedule</h1>
        <div>
            <a href="slots.php" class="btn btn-primary me-2">
                <i class="fas fa-plus"></i> Add Time Slot
            </a>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Today's Schedule -->
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Today's Schedule</h5>
        </div>
        <div class="card-body">
            <?php if (count($todays_schedule) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Class</th>
                                <th>Duration</th>
                                <th>Bookings</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($todays_schedule as $slot): ?>
                                <tr>
                                    <td>
                                        <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - 
                                        <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($slot['class_name']); ?>
                                        <span class="badge bg-<?php 
                                            echo $slot['difficulty_level'] === 'beginner' ? 'success' : 
                                                ($slot['difficulty_level'] === 'intermediate' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($slot['difficulty_level']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                            $duration = round((strtotime($slot['end_time']) - strtotime($slot['start_time'])) / 60);
                                            echo $duration . ' mins';
                                        ?>
                                    </td>
                                    <td><?php echo $slot['booked_slots']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $slot['status'] === 'available' ? 'success' : 
                                                ($slot['status'] === 'booked' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($slot['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="slots.php?action=edit&id=<?php echo $slot['slot_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-day fa-3x text-muted mb-3"></i>
                    <h5>No Classes Today</h5>
                    <p class="text-muted">You don't have any classes scheduled for today.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upcoming Schedule -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Upcoming Schedule</h5>
        </div>
        <div class="card-body">
            <?php if (count($upcoming_schedule) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Class</th>
                                <th>Duration</th>
                                <th>Bookings</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcoming_schedule as $slot): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($slot['start_time'])); ?></td>
                                    <td>
                                        <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - 
                                        <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($slot['class_name']); ?>
                                        <span class="badge bg-<?php 
                                            echo $slot['difficulty_level'] === 'beginner' ? 'success' : 
                                                ($slot['difficulty_level'] === 'intermediate' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($slot['difficulty_level']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                            $duration = round((strtotime($slot['end_time']) - strtotime($slot['start_time'])) / 60);
                                            echo $duration . ' mins';
                                        ?>
                                    </td>
                                    <td><?php echo $slot['booked_slots']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $slot['status'] === 'available' ? 'success' : 
                                                ($slot['status'] === 'booked' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($slot['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="slots.php?action=edit&id=<?php echo $slot['slot_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                    <h5>No Upcoming Classes</h5>
                    <p class="text-muted">You don't have any upcoming classes scheduled.</p>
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