<?php
$page_title = "Edit Trainer";
require_once 'includes/header.php';
require_once '../includes/config.php';

$error_message = '';
$success_message = '';
$trainer = null;

// Get trainer ID from URL
$trainer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$trainer_id) {
    header("Location: trainers.php");
    exit();
}

try {
    // Fetch trainer data
    $stmt = $pdo->prepare("
        SELECT u.*, tp.specialization, tp.years_experience, tp.hourly_rate, tp.bio
        FROM users u
        LEFT JOIN trainer_profiles tp ON u.user_id = tp.trainer_id
        WHERE u.user_id = ? AND u.role = 'trainer'
    ");
    $stmt->execute([$trainer_id]);
    $trainer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$trainer) {
        header("Location: trainers.php");
        exit();
    }

} catch (Exception $e) {
    $error_message = "Error fetching trainer data: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $required_fields = [
            'first_name', 'last_name', 'email', 'phone',
            'specialization', 'years_experience', 'hourly_rate'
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

        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address");
        }

        // Check if email already exists for other users
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$_POST['email'], $trainer_id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("This email address is already registered");
        }

        // Start transaction
        $pdo->beginTransaction();

        // Update user data
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?, phone = ?, status = ?
            WHERE user_id = ?
        ");

        $stmt->execute([
            $_POST['first_name'],
            $_POST['last_name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['status'],
            $trainer_id
        ]);

        // Update password if provided
        if (!empty($_POST['password'])) {
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->execute([$password_hash, $trainer_id]);
        }

        // Update trainer profile
        $stmt = $pdo->prepare("
            UPDATE trainer_profiles 
            SET specialization = ?, years_experience = ?, hourly_rate = ?, bio = ?
            WHERE trainer_id = ?
        ");

        $stmt->execute([
            $_POST['specialization'],
            $_POST['years_experience'],
            $_POST['hourly_rate'],
            $_POST['bio'] ?? null,
            $trainer_id
        ]);

        $pdo->commit();
        $success_message = "Trainer updated successfully!";
        
        // Refresh trainer data
        $stmt = $pdo->prepare("
            SELECT u.*, tp.specialization, tp.years_experience, tp.hourly_rate, tp.bio
            FROM users u
            LEFT JOIN trainer_profiles tp ON u.user_id = tp.trainer_id
            WHERE u.user_id = ?
        ");
        $stmt->execute([$trainer_id]);
        $trainer = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Get list of specializations for dropdown
$specializations = [
    'Strength Training',
    'Cardio',
    'Yoga',
    'Pilates',
    'CrossFit',
    'HIIT',
    'Nutrition',
    'Personal Training',
    'Group Fitness',
    'Sports Conditioning'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-user-edit"></i>
        Edit Trainer
    </h1>
    <div class="action-buttons">
        <a href="trainers.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i>
            Back to Trainers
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
            <i class="fas fa-user-tie"></i>
            Trainer Information
        </h2>
    </div>
    
    <form method="POST" class="form">
        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="form-label" for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" class="form-control" 
                       value="<?php echo htmlspecialchars($trainer['first_name']); ?>" required>
            </div>

            <div class="form-group col-md-6">
                <label class="form-label" for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" class="form-control" 
                       value="<?php echo htmlspecialchars($trainer['last_name']); ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo htmlspecialchars($trainer['email']); ?>" required>
            </div>

            <div class="form-group col-md-6">
                <label class="form-label" for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control" 
                       value="<?php echo htmlspecialchars($trainer['phone']); ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="form-label" for="password">New Password (leave blank to keep current)</label>
                <input type="password" id="password" name="password" class="form-control">
            </div>

            <div class="form-group col-md-6">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="active" <?php echo $trainer['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $trainer['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="form-label" for="specialization">Specialization</label>
                <select id="specialization" name="specialization" class="form-control" required>
                    <option value="">Select Specialization</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?php echo htmlspecialchars($spec); ?>" 
                                <?php echo $trainer['specialization'] === $spec ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($spec); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group col-md-3">
                <label class="form-label" for="years_experience">Years of Experience</label>
                <input type="number" id="years_experience" name="years_experience" class="form-control" min="0" max="50"
                       value="<?php echo htmlspecialchars($trainer['years_experience']); ?>" required>
            </div>

            <div class="form-group col-md-3">
                <label class="form-label" for="hourly_rate">Hourly Rate ($)</label>
                <input type="number" id="hourly_rate" name="hourly_rate" class="form-control" min="0" step="0.01"
                       value="<?php echo htmlspecialchars($trainer['hourly_rate']); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="bio">Bio</label>
            <textarea id="bio" name="bio" class="form-control" rows="4"><?php echo htmlspecialchars($trainer['bio'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i>
                Update Trainer
            </button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?> 