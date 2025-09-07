<?php
$page_title = "Time Slots - Pulse Fitness Hub";
require_once '../includes/config.php';

// Check if user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../login.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Get trainer's profile ID
try {
    $stmt = $pdo->prepare("SELECT trainer_id FROM trainer_profiles WHERE user_id = ?");
    $stmt->execute([$trainer_id]);
    $trainer_profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$trainer_profile) {
        throw new Exception("Trainer profile not found");
    }

    // Handle slot status updates
    if (isset($_POST['update_status']) && isset($_POST['slot_id']) && isset($_POST['new_status'])) {
        try {
            $stmt = $pdo->prepare("UPDATE time_slots SET status = ? WHERE slot_id = ? AND trainer_id = ?");
            $stmt->execute([$_POST['new_status'], $_POST['slot_id'], $trainer_profile['trainer_id']]);
            $success_message = "Slot status updated successfully!";
        } catch(PDOException $e) {
            $error_message = "Error updating slot status: " . $e->getMessage();
        }
    }

    // Get all time slots for the trainer
    $stmt = $pdo->prepare("
        SELECT 
            ts.slot_id,
            ts.start_time,
            ts.end_time,
            ts.status,
            c.name as class_name,
            c.difficulty_level,
            COUNT(b.booking_id) as booked_slots
        FROM time_slots ts
        JOIN classes c ON ts.class_id = c.class_id
        LEFT JOIN bookings b ON ts.slot_id = b.slot_id
        WHERE ts.trainer_id = ?
        GROUP BY ts.slot_id
        ORDER BY ts.start_time DESC
    ");
    $stmt->execute([$trainer_profile['trainer_id']]);
    $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get available classes for the trainer
    $stmt = $pdo->prepare("
        SELECT class_id, name, difficulty_level, duration 
        FROM classes 
        ORDER BY name ASC
    ");
    $stmt->execute();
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
            <a class="nav-link active" href="slots.php">Time Slots</a>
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
        <h1>Time Slots</h1>
        <div>
            <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addSlotModal">
                <i class="fas fa-plus"></i> Add New Slot
            </button>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Time Slots Table -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">All Time Slots</h5>
        </div>
        <div class="card-body">
            <?php if (count($slots) > 0): ?>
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
                            <?php foreach ($slots as $slot): ?>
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
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                Actions
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <form method="POST">
                                                        <input type="hidden" name="slot_id" value="<?php echo $slot['slot_id']; ?>">
                                                        <input type="hidden" name="new_status" value="available">
                                                        <button type="submit" name="update_status" class="dropdown-item">
                                                            <i class="fas fa-check text-success"></i> Mark Available
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST">
                                                        <input type="hidden" name="slot_id" value="<?php echo $slot['slot_id']; ?>">
                                                        <input type="hidden" name="new_status" value="cancelled">
                                                        <button type="submit" name="update_status" class="dropdown-item">
                                                            <i class="fas fa-times text-danger"></i> Cancel Slot
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                    <h5>No Time Slots</h5>
                    <p class="text-muted">You haven't created any time slots yet.</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSlotModal">
                        Create Your First Slot
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Slot Modal -->
<div class="modal fade" id="addSlotModal" tabindex="-1" aria-labelledby="addSlotModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addSlotModalLabel">Add New Time Slot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="add_slot.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-select" id="class_id" name="class_id" required>
                            <option value="">Select a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['class_id']; ?>">
                                    <?php echo htmlspecialchars($class['name']); ?> 
                                    (<?php echo ucfirst($class['difficulty_level']); ?>) - 
                                    <?php echo $class['duration']; ?> mins
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="start_time" class="form-label">Start Time</label>
                        <input type="datetime-local" class="form-control" id="start_time" name="start_time" required>
                    </div>
                    <div class="mb-3">
                        <label for="end_time" class="form-label">End Time</label>
                        <input type="datetime-local" class="form-control" id="end_time" name="end_time" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Slot</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js"></script>

</body>