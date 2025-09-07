<?php
$page_title = "My Reviews - Pulse Fitness Hub";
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
    // Get trainer's reviews
    $stmt = $pdo->prepare("
        SELECT 
            tr.review_id,
            tr.rating,
            tr.comment,
            tr.created_at,
            u.first_name,
            u.last_name
        FROM trainer_reviews tr
        JOIN users u ON tr.user_id = u.user_id
        WHERE tr.trainer_id = ?
        ORDER BY tr.created_at DESC
    ");
    $stmt->execute([$trainer_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate average rating
    $stmt = $pdo->prepare("
        SELECT 
            AVG(rating) as avg_rating,
            COUNT(*) as total_reviews
        FROM trainer_reviews
        WHERE trainer_id = ?
    ");
    $stmt->execute([$trainer_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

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
            <a class="nav-link active" href="reviews.php">Reviews</a>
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
        <h1>My Reviews</h1>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Review Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Reviews</h6>
                    <h3 class="mb-0"><?php echo number_format($stats['total_reviews'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title text-muted">Average Rating</h6>
                    <h3 class="mb-0">
                        <?php if ($stats['avg_rating']): ?>
                            <i class="fas fa-star text-warning"></i>
                            <?php echo number_format($stats['avg_rating'], 1); ?>
                        <?php else: ?>
                            <span class="text-muted">No ratings</span>
                        <?php endif; ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews List -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">All Reviews</h5>
        </div>
        <div class="card-body">
            <?php if (count($reviews) > 0): ?>
                <div class="row">
                    <?php foreach ($reviews as $review): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="d-flex align-items-center">
                                            <img src="../assets/images/default-profile.jpg" 
                                                 class="rounded-circle me-3" 
                                                 style="width: 48px; height: 48px; object-fit: cover;">
                                            <div>
                                                <h6 class="mb-0">
                                                    <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>
                                                </h6>
                                            </div>
                                        </div>
                                        <div class="text-warning">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="card-text">
                                        <?php echo htmlspecialchars($review['comment']); ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <small class="text-muted">
                                            <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-star fa-3x text-muted mb-3"></i>
                    <h5>No Reviews Yet</h5>
                    <p class="text-muted">You haven't received any reviews from your clients yet.</p>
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