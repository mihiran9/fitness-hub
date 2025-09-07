<?php
$page_title = "Add New Class";
require_once 'includes/header.php';
require_once '../includes/config.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $required_fields = [
            'name', 'description', 'trainer_id', 'duration',
            'difficulty_level'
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

        // Start transaction
        $pdo->beginTransaction();

        // Insert new class
        $stmt = $pdo->prepare("
            INSERT INTO classes (
                name, description, duration,
                difficulty_level, created_at
            ) VALUES (?, ?, ?, ?, NOW())
        ");

        $stmt->execute([
            $_POST['name'],
            $_POST['description'],
            $_POST['duration'],
            $_POST['difficulty_level']
        ]);

        $class_id = $pdo->lastInsertId();

        // Create initial time slot for the class with the selected trainer
        $stmt = $pdo->prepare("
            INSERT INTO time_slots (
                class_id, trainer_id, start_time, end_time, status
            ) VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), 'available')
        ");

        $stmt->execute([
            $class_id,
            $_POST['trainer_id'],
            $_POST['duration']
        ]);

        $pdo->commit();
        $success_message = "Class added successfully!";
        
        // Redirect after successful addition
        header("Location: classes.php?success=1");
        exit();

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
        SELECT tp.trainer_id, u.first_name, u.last_name, tp.specialization
        FROM trainer_profiles tp
        JOIN users u ON tp.user_id = u.user_id
        WHERE u.role = 'trainer'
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
        <i class="fas fa-plus-circle"></i>
        Add New Class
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
                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
            </div>

            <div class="form-group col-md-6">
                <label class="form-label" for="trainer_id">Trainer</label>
                <select id="trainer_id" name="trainer_id" class="form-control" required>
                    <option value="">Select Trainer</option>
                    <?php foreach ($trainers as $trainer): ?>
                        <option value="<?php echo $trainer['trainer_id']; ?>" 
                                <?php echo isset($_POST['trainer_id']) && $_POST['trainer_id'] == $trainer['trainer_id'] ? 'selected' : ''; ?>>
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
                echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; 
            ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="form-label" for="duration">Duration (minutes)</label>
                <input type="number" id="duration" name="duration" class="form-control" min="15" max="180" step="15"
                       value="<?php echo isset($_POST['duration']) ? htmlspecialchars($_POST['duration']) : '60'; ?>" required>
            </div>

            <div class="form-group col-md-6">
                <label class="form-label" for="difficulty_level">Difficulty Level</label>
                <select id="difficulty_level" name="difficulty_level" class="form-control" required>
                    <option value="">Select Difficulty Level</option>
                    <?php foreach ($difficulty_levels as $level): ?>
                        <option value="<?php echo strtolower($level); ?>" 
                                <?php echo isset($_POST['difficulty_level']) && $_POST['difficulty_level'] === strtolower($level) ? 'selected' : ''; ?>>
                            <?php echo $level; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i>
                Add Class
            </button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?> 