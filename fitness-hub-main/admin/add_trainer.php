<?php
$page_title = "Add New Trainer";
require_once 'includes/header.php';
require_once '../includes/config.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start transaction
        $pdo->beginTransaction();

        // Insert into users table first
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, email, role, first_name, last_name, phone)
            VALUES (?, ?, ?, 'trainer', ?, ?, ?)
        ");

        $username = $_POST['email']; // Using email as username
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $email = $_POST['email'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $phone = $_POST['phone'];

        $stmt->execute([$username, $password, $email, $first_name, $last_name, $phone]);
        $user_id = $pdo->lastInsertId();

        // Handle profile picture upload
        $profile_picture = null;
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/trainers/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            $new_filename = 'trainer_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                $profile_picture = 'assets/images/trainers/' . $new_filename;
            }
        }

        // Insert into trainer_profiles table
        $stmt = $pdo->prepare("
            INSERT INTO trainer_profiles (
                user_id, specialization, years_experience, hourly_rate, 
                bio, certifications, profile_picture
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $user_id,
            $_POST['specialization'],
            $_POST['years_experience'],
            $_POST['hourly_rate'],
            $_POST['bio'],
            $_POST['certifications'],
            $profile_picture
        ]);

        $pdo->commit();
        $success_message = "Trainer added successfully!";
        
        // Redirect to trainers list after successful addition
        header("Location: trainers.php");
        exit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = "Error adding trainer: " . $e->getMessage();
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
        <i class="fas fa-user-plus"></i>
        Add New Trainer
    </h1>
    <div class="action-buttons">
        <a href="trainers.php" class="btn btn-secondary">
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

<div class="card">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
            <div class="row">
                <!-- Basic Information -->
                <div class="col-md-6">
                    <h5 class="mb-3">Basic Information</h5>
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                        <div class="invalid-feedback">Please enter first name</div>
                    </div>

                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                        <div class="invalid-feedback">Please enter last name</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                        <div class="invalid-feedback">Please enter a valid email</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="tel" class="form-control" id="phone" name="phone">
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">Please enter a password</div>
                    </div>
                </div>

                <!-- Trainer Profile -->
                <div class="col-md-6">
                    <h5 class="mb-3">Trainer Profile</h5>

                    <div class="mb-3">
                        <label for="profile_picture" class="form-label">Profile Picture</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                    </div>

                    <div class="mb-3">
                        <label for="specialization" class="form-label">Specialization</label>
                        <input type="text" class="form-control" id="specialization" name="specialization" required>
                        <div class="invalid-feedback">Please enter specialization</div>
                    </div>

                    <div class="mb-3">
                        <label for="years_experience" class="form-label">Years of Experience</label>
                        <input type="number" class="form-control" id="years_experience" name="years_experience" min="0" required>
                        <div class="invalid-feedback">Please enter years of experience</div>
                    </div>

                    <div class="mb-3">
                        <label for="hourly_rate" class="form-label">Hourly Rate ($)</label>
                        <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" min="0" step="0.01" required>
                        <div class="invalid-feedback">Please enter hourly rate</div>
                    </div>

                    <div class="mb-3">
                        <label for="bio" class="form-label">Bio</label>
                        <textarea class="form-control" id="bio" name="bio" rows="3" required></textarea>
                        <div class="invalid-feedback">Please enter bio</div>
                    </div>

                    <div class="mb-3">
                        <label for="certifications" class="form-label">Certifications (one per line)</label>
                        <textarea class="form-control" id="certifications" name="certifications" rows="3"></textarea>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Add Trainer
                </button>
                <a href="trainers.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms)
        .forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                form.classList.add('was-validated')
            }, false)
        })
})()
</script>

<?php require_once 'includes/footer.php'; ?> 