<?php
$page_title = "Edit Time Slot";
require_once 'includes/header.php';
require_once '../includes/config.php';

$error_message = '';
$success_message = '';

// Get slot ID from URL
$slot_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$slot_id) {
    header("Location: slots.php");
    exit();
}

// Get classes and trainers for dropdowns
try {
    $stmt = $pdo->query("SELECT class_id, name FROM classes ORDER BY name");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) as name
        FROM users u
        JOIN trainer_profiles tp ON u.user_id = tp.trainer_id
        WHERE u.role = 'trainer'
        ORDER BY name
    ");
    $trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get current slot data
    $stmt = $pdo->prepare("
        SELECT ts.*, c.name as class_name, 
               CONCAT(u.first_name, ' ', u.last_name) as trainer_name
        FROM time_slots ts
        LEFT JOIN classes c ON ts.class_id = c.class_id
        LEFT JOIN users u ON ts.trainer_id = u.user_id
        WHERE ts.slot_id = ?
    ");
    $stmt->execute([$slot_id]);
    $slot = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$slot) {
        header("Location: slots.php");
        exit();
    }
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $class_id = (int)$_POST['class_id'];
        $trainer_id = (int)$_POST['trainer_id'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $max_participants = (int)$_POST['max_participants'];
        $status = $_POST['status'];
        
        // Validate time slot
        if (strtotime($end_time) <= strtotime($start_time)) {
            throw new Exception("End time must be after start time");
        }
        
        // Check for overlapping slots (excluding current slot)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM time_slots
            WHERE trainer_id = ? 
            AND slot_id != ?
            AND (
                (start_time <= ? AND end_time > ?)
                OR (start_time < ? AND end_time >= ?)
                OR (start_time >= ? AND end_time <= ?)
            )
        ");
        $stmt->execute([$trainer_id, $slot_id, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            throw new Exception("Trainer already has a slot scheduled during this time");
        }
        
        // Update slot
        $stmt = $pdo->prepare("
            UPDATE time_slots 
            SET class_id = ?, trainer_id = ?, start_time = ?, 
                end_time = ?, max_participants = ?, status = ?
            WHERE slot_id = ?
        ");
        $stmt->execute([$class_id, $trainer_id, $start_time, $end_time, $max_participants, $status, $slot_id]);
        
        $success_message = "Time slot updated successfully!";
        
        // Refresh slot data
        $stmt = $pdo->prepare("
            SELECT ts.*, c.name as class_name, 
                   CONCAT(u.first_name, ' ', u.last_name) as trainer_name
            FROM time_slots ts
            LEFT JOIN classes c ON ts.class_id = c.class_id
            LEFT JOIN users u ON ts.trainer_id = u.user_id
            WHERE ts.slot_id = ?
        ");
        $stmt->execute([$slot_id]);
        $slot = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Status options
$status_options = [
    'available' => 'Available',
    'full' => 'Full',
    'cancelled' => 'Cancelled'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-edit"></i>
        Edit Time Slot
    </h1>
    <div class="action-buttons">
        <a href="slots.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Back to Time Slots
        </a>
    </div>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
<?php endif; ?>

<div class="content-card">
    <form method="POST" class="needs-validation" novalidate>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="class_id">Class</label>
                <select name="class_id" id="class_id" class="form-control" required>
                    <option value="">Select a class</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo $class['class_id']; ?>" 
                                <?php echo $slot['class_id'] == $class['class_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Please select a class</div>
            </div>

            <div class="form-group col-md-6">
                <label for="trainer_id">Trainer</label>
                <select name="trainer_id" id="trainer_id" class="form-control" required>
                    <option value="">Select a trainer</option>
                    <?php foreach ($trainers as $trainer): ?>
                        <option value="<?php echo $trainer['user_id']; ?>" 
                                <?php echo $slot['trainer_id'] == $trainer['user_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($trainer['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Please select a trainer</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="start_time">Start Time</label>
                <input type="datetime-local" name="start_time" id="start_time" 
                       class="form-control" required
                       value="<?php echo date('Y-m-d\TH:i', strtotime($slot['start_time'])); ?>">
                <div class="invalid-feedback">Please enter a start time</div>
            </div>

            <div class="form-group col-md-6">
                <label for="end_time">End Time</label>
                <input type="datetime-local" name="end_time" id="end_time" 
                       class="form-control" required
                       value="<?php echo date('Y-m-d\TH:i', strtotime($slot['end_time'])); ?>">
                <div class="invalid-feedback">Please enter an end time</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="max_participants">Maximum Participants</label>
                <input type="number" name="max_participants" id="max_participants" 
                       class="form-control" required min="1"
                       value="<?php echo $slot['max_participants']; ?>">
                <div class="invalid-feedback">Please enter a valid number of participants</div>
            </div>

            <div class="form-group col-md-6">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control" required>
                    <?php foreach ($status_options as $value => $label): ?>
                        <option value="<?php echo $value; ?>" 
                                <?php echo $slot['status'] === $value ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Please select a status</div>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i>
                Update Time Slot
            </button>
        </div>
    </form>
</div>

<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php require_once 'includes/footer.php'; ?> 