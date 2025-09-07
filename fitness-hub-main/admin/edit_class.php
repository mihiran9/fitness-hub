<?php
$page_title = "Edit Class";
require_once 'includes/header.php';
require_once '../includes/config.php';

$error_message = '';
$success_message = '';
$class = null;

// Get class ID from URL
$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$class_id) {
    header("Location: classes.php");
    exit();
}

try {
    // Fetch class data
    $stmt = $pdo->prepare("
        SELECT c.*, u.first_name, u.last_name
        FROM classes c
        LEFT JOIN users u ON c.trainer_id = u.user_id
        WHERE c.class_id = ?
    ");
    $stmt->execute([$class_id]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$class) {
        header("Location: classes.php");
        exit();
    }

} catch (Exception $e) {
    $error_message = "Error fetching class data: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $required_fields = [
            'name', 'description', 'trainer_id', 'duration',
            'capacity', 'price', 'difficulty_level'
        ];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = ucfirst(str_replace('_', ' ', $field));
            }
        }

        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }

        // Validate numeric fields
        if (!is_numeric($_POST['duration']) || $_POST['duration'] <= 0) {
            throw new Exception("Duration must be a positive number");
        }

        if (!is_numeric($_POST['capacity']) || $_POST['capacity'] <= 0) {
            throw new Exception("Capacity must be a positive number");
        }

        if (!is_numeric($_POST['price']) || $_POST['price'] < 0) {
            throw new Exception("Price must be a non-negative number");
        }

        // Check if reducing capacity is possible
        if ($_POST['capacity'] < $class['capacity']) {
            $stmt = $pdo->prepare("
                SELECT ts.time_slot_id, COUNT(b.booking_id) as booked_count
                FROM time_slots ts
                LEFT JOIN bookings b ON ts.time_slot_id = b.time_slot_id AND b.status = 'booked'
                WHERE ts.class_id = ?
                GROUP BY ts.time_slot_id
                HAVING booked_count > ?
            ");
            $stmt->execute([$class_id, $_POST['capacity']]);
            
            if ($stmt->rowCount() > 0) {
                throw new Exception("Cannot reduce capacity below the number of existing bookings in some time slots");
            }
        }

        // Start transaction
        $pdo->beginTransaction();

        // Update class
        $stmt = $pdo->prepare("
            UPDATE classes 
            SET name = ?, description = ?, trainer_id = ?, duration = ?,
                capacity = ?, price = ?, difficulty_level = ?, status = ?
            WHERE class_id = ?
        ");

        $stmt->execute([
            $_POST['name'],
            $_POST['description'],
            $_POST['trainer_id'],
            $_POST['duration'],
            $_POST['capacity'],
            $_POST['price'],
            $_POST['difficulty_level'],
            $_POST['status'],
            $class_id
        ]);

        $pdo->commit();
        $success_message = "Class updated successfully!";
        
        // Refresh class data
        $stmt = $pdo->prepare("
            SELECT c.*, u.first_name, u.last_name
            FROM classes c
            LEFT JOIN users u ON c.trainer_id = u.user_id
            WHERE c.class_id = ?
        ");
        $stmt->execute([$class_id]);
        $class = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

try {
    // Get active trainers for dropdown
    $stmt = $pdo->query("
        SELECT u.user_id, u.first_name, u.last_name, tp.specialization
        FROM users u
        JOIN trainer_profiles tp ON u.user_id = tp.trainer_id
        WHERE u.status = 'active' AND u.role = 'trainer'
        ORDER BY u.first_name, u.last_name
    ");
    $trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching trainers: " . $e->getMessage();
    $trainers = [];
}

// Difficulty levels
$difficulty_levels = ['Beginner', 'Intermediate', 'Advanced'];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-edit"></i>
        Edit Class
    </h1>
    <div class="action-buttons">
        <a href="classes.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i>
            Back to Classes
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
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-dumbbell"></i>
            Class Information
        </h2>
    </div>
    
    <form method="POST" class="form">
        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="form-label" for="name">Class Name</label>
                <input type="text" id="name" name="name" class="form-control" 
                       value="<?php echo htmlspecialchars($class['name']); ?>" required>
            </div>

            <div class="form-group col-md-6">
                <label class="form-label" for="trainer_id">Trainer</label>
                <select id="trainer_id" name="trainer_id" class="form-control" required>
                    <option value="">Select Trainer</option>
                    <?php foreach ($trainers as $trainer): ?>
                        <option value="<?php echo $trainer['user_id']; ?>" 
                                <?php echo $class['trainer_id'] == $trainer['user_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']); ?> 
                            (<?php echo htmlspecialchars($trainer['specialization']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Description</label>
            <textarea id="description" name="description" class="form-control" rows="4" required><?php 
                echo htmlspecialchars($class['description']); 
            ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group col-md-3">
                <label class="form-label" for="duration">Duration (minutes)</label>
                <input type="number" id="duration" name="duration" class="form-control" min="15" max="180" step="15"
                       value="<?php echo htmlspecialchars($class['duration']); ?>" required>
            </div>

            <div class="form-group col-md-3">
                <label class="form-label" for="capacity">Maximum Capacity</label>
                <input type="number" id="capacity" name="capacity" class="form-control" min="1" max="50"
                       value="<?php echo htmlspecialchars($class['capacity']); ?>" required>
            </div>

            <div class="form-group col-md-3">
                <label class="form-label" for="price">Price ($)</label>
                <input type="number" id="price" name="price" class="form-control" min="0" step="0.01"
                       value="<?php echo htmlspecialchars($class['price']); ?>" required>
            </div>

            <div class="form-group col-md-3">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="active" <?php echo $class['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $class['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="difficulty_level">Difficulty Level</label>
            <select id="difficulty_level" name="difficulty_level" class="form-control" required>
                <option value="">Select Difficulty Level</option>
                <?php foreach ($difficulty_levels as $level): ?>
                    <option value="<?php echo strtolower($level); ?>" 
                            <?php echo $class['difficulty_level'] === strtolower($level) ? 'selected' : ''; ?>>
                        <?php echo $level; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i>
                Update Class
            </button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?> 