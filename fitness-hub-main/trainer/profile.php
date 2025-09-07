<?php
$page_title = "Trainer Profile - Pulse Fitness Hub";
require_once '../includes/config.php';

// Check if user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../login.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Initialize default values
$trainer = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'specialization' => '',
    'years_experience' => 0,
    'hourly_rate' => 0,
    'bio' => '',
    'certifications' => '',
    'profile_picture' => 'assets/images/default-profile.png',
    'rating' => 0
];

try {
    // Get trainer details
    $stmt = $pdo->prepare("
        SELECT 
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.phone,
            tp.specialization,
            tp.years_experience,
            tp.hourly_rate,
            tp.bio,
            tp.certifications,
            tp.profile_picture,
            tp.rating,
            tp.created_at,
            tp.updated_at
        FROM users u
        LEFT JOIN trainer_profiles tp ON u.user_id = tp.user_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$trainer_id]);
    $trainer_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($trainer_data) {
        $trainer = array_merge($trainer, $trainer_data);
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update basic profile information
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $specialization = $_POST['specialization'];
        $years_experience = $_POST['years_experience'];
        $hourly_rate = $_POST['hourly_rate'];
        $bio = $_POST['bio'];
        $certifications = $_POST['certifications'];

        // Handle profile picture upload
        $profile_picture = $trainer['profile_picture'];
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/trainers/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            $new_filename = 'trainer_' . $trainer_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                // Delete old profile picture if exists and is not the default
                if ($profile_picture && $profile_picture !== 'assets/images/default-profile.png' && file_exists('../' . $profile_picture)) {
                    unlink('../' . $profile_picture);
                }
                $profile_picture = 'assets/images/trainers/' . $new_filename;
            }
        }

        // Start transaction
        $pdo->beginTransaction();

        try {
            // Update users table
            $stmt = $pdo->prepare("
                UPDATE users 
                SET first_name = ?, last_name = ?, email = ?, phone = ?
                WHERE user_id = ?
            ");
            $stmt->execute([
                $first_name, $last_name, $email, $phone,
                $trainer_id
            ]);

            // Update or insert trainer profile
            if (isset($trainer['trainer_id'])) {
                $stmt = $pdo->prepare("
                    UPDATE trainer_profiles 
                    SET specialization = ?, years_experience = ?, hourly_rate = ?,
                        bio = ?, certifications = ?, profile_picture = ?,
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $specialization, $years_experience, $hourly_rate,
                    $bio, $certifications, $profile_picture, $trainer_id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO trainer_profiles 
                    (user_id, specialization, years_experience, hourly_rate, bio, certifications, profile_picture, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([
                    $trainer_id, $specialization, $years_experience,
                    $hourly_rate, $bio, $certifications, $profile_picture
                ]);
            }

            $pdo->commit();
            $success_message = "Profile updated successfully.";
            
            // Refresh trainer data
            $stmt = $pdo->prepare("
                SELECT 
                    u.user_id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.phone,
                    tp.specialization,
                    tp.years_experience,
                    tp.hourly_rate,
                    tp.bio,
                    tp.certifications,
                    tp.profile_picture,
                    tp.rating,
                    tp.created_at,
                    tp.updated_at
                FROM users u
                LEFT JOIN trainer_profiles tp ON u.user_id = tp.user_id
                WHERE u.user_id = ?
            ");
            $stmt->execute([$trainer_id]);
            $trainer_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($trainer_data) {
                $trainer = array_merge($trainer, $trainer_data);
            }

        } catch(PDOException $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

} catch(PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
}

// Get trainer stats
try {
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(COUNT(DISTINCT b.booking_id), 0) as total_sessions,
            COALESCE(COUNT(DISTINCT b.user_id), 0) as total_clients,
            COALESCE(AVG(tr.rating), 0) as average_rating,
            COALESCE(COUNT(DISTINCT tr.review_id), 0) as total_reviews
        FROM bookings b
        JOIN time_slots ts ON b.slot_id = ts.slot_id
        LEFT JOIN trainer_reviews tr ON ts.trainer_id = tr.trainer_id
        WHERE ts.trainer_id = ? AND b.status = 'completed'
    ");
    $stmt->execute([$trainer_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $stats = [
        'total_sessions' => 0,
        'total_clients' => 0,
        'average_rating' => 0,
        'total_reviews' => 0
    ];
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
            <a class="nav-link active" href="profile.php">Profile</a>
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
        <h1>My Profile</h1>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Profile Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Sessions</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['total_sessions']); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Clients</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['total_clients']); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Average Rating</h6>
                    <h3 class="mb-0">
                        <?php if ($stats['average_rating'] > 0): ?>
                            <i class="fas fa-star text-warning"></i>
                            <?php echo number_format($stats['average_rating'], 1); ?>
                        <?php else: ?>
                            <span class="text-muted">No ratings</span>
                        <?php endif; ?>
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Reviews</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['total_reviews']); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Form -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Edit Profile</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <!-- Profile Picture -->
                    <div class="col-md-3 text-center mb-4">
                        <img src="../<?php echo htmlspecialchars($trainer['profile_picture']); ?>" 
                             class="rounded-circle mb-3" 
                             style="width: 150px; height: 150px; object-fit: cover;">
                        <div class="mb-3">
                            <label for="profile_picture" class="form-label">Update Profile Picture</label>
                            <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                        </div>
                    </div>

                    <!-- Profile Details -->
                    <div class="col-md-9">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($trainer['first_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($trainer['last_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($trainer['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($trainer['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="specialization" class="form-label">Specialization</label>
                                <input type="text" class="form-control" id="specialization" name="specialization" 
                                       value="<?php echo htmlspecialchars($trainer['specialization'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="years_experience" class="form-label">Years of Experience</label>
                                <input type="number" class="form-control" id="years_experience" name="years_experience" 
                                       value="<?php echo htmlspecialchars($trainer['years_experience'] ?? 0); ?>" min="0" required>
                            </div>
                            <div class="col-md-3">
                                <label for="hourly_rate" class="form-label">Hourly Rate (₱)</label>
                                <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" 
                                       value="<?php echo htmlspecialchars($trainer['hourly_rate'] ?? 0); ?>" min="0" required>
                            </div>
                            <div class="col-12">
                                <label for="bio" class="form-label">Bio</label>
                                <textarea class="form-control" id="bio" name="bio" rows="4"><?php echo htmlspecialchars($trainer['bio'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label for="certifications" class="form-label">Certifications</label>
                                <textarea class="form-control" id="certifications" name="certifications" rows="3"><?php echo htmlspecialchars($trainer['certifications'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js"></script>

</body>
</html> 