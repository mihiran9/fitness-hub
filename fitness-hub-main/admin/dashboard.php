<?php
$page_title = "Admin Dashboard - Pulse Fitness Hub";
require_once '../includes/config.php';
require_once 'includes/header.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

try {
    // Initialize variables with default values
    $total_users = 0;
    $total_trainers = 0;
    $total_bookings = 0;
    $total_revenue = 0.00;
    $recent_payments = [];
    $pending_slots = [];
    $recent_posts = [];

    // Get total users (excluding trainers and admins)
    $stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM users 
        WHERE role = 'member'
    ");
    $result = $stmt->fetch();
    $total_users = $result['total'];

    // Get total trainers
    $stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM users 
        WHERE role = 'trainer'
    ");
    $result = $stmt->fetch();
    $total_trainers = $result['total'];

    // Get total bookings
    $stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM bookings
    ");
    $result = $stmt->fetch();
    $total_bookings = $result['total'];

    // Get total revenue
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(amount), 0.00) as total 
        FROM payments 
        WHERE status = 'completed'
    ");
    $result = $stmt->fetch();
    $total_revenue = floatval($result['total']);

    // Get active memberships count
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM user_memberships 
        WHERE end_date > NOW() AND status = 'active'
    ");
    $active_memberships = $stmt->fetchColumn();

    // Get recent payments
    $stmt = $pdo->query("
        SELECT p.*, u.first_name, u.last_name
        FROM payments p
        JOIN users u ON p.user_id = u.user_id
        ORDER BY p.payment_date DESC
        LIMIT 5
    ");
    $recent_payments = $stmt->fetchAll();

    // Get pending time slots
    $stmt = $pdo->query("
        SELECT ts.*, c.name as class_name, u.first_name, u.last_name
        FROM time_slots ts
        JOIN classes c ON ts.class_id = c.class_id
        JOIN users u ON ts.trainer_id = u.user_id
        WHERE ts.status = 'pending'
        ORDER BY ts.start_time ASC
        LIMIT 5
    ");
    $pending_slots = $stmt->fetchAll();

    // Get recent blog posts
    $stmt = $pdo->query("
        SELECT bp.*, u.first_name, u.last_name
        FROM blog_posts bp
        JOIN users u ON bp.author_id = u.user_id
        ORDER BY bp.created_at DESC
        LIMIT 5
    ");
    $recent_posts = $stmt->fetchAll();

} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<div class="admin-container">
    <div class="main-content">
        <h1 class="page-title">Dashboard Overview</h1>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="dashboard-cards">
            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-info">
                    <h3><?php echo number_format((int)$total_users); ?></h3>
                    <p>Total Members</p>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="card-info">
                    <h3><?php echo number_format((int)$total_trainers); ?></h3>
                    <p>Total Trainers</p>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="card-info">
                    <h3><?php echo number_format((int)$total_bookings); ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="card-info">
                    <h3>$<?php echo number_format((float)$total_revenue, 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-section">
                <h2><i class="fas fa-money-bill-wave"></i> Recent Payments</h2>
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recent_payments)): ?>
                                <?php foreach ($recent_payments as $payment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                                        <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td><span class="status-badge <?php echo $payment['status']; ?>"><?php echo ucfirst($payment['status']); ?></span></td>
                                        <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">No recent payments</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="dashboard-section">
                <h2><i class="fas fa-clock"></i> Pending Time Slots</h2>
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Trainer</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($pending_slots)): ?>
                                <?php foreach ($pending_slots as $slot): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($slot['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($slot['first_name'] . ' ' . $slot['last_name']); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($slot['start_time'])); ?></td>
                                        <td><span class="status-badge pending">Pending</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">No pending time slots</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="dashboard-section">
                <h2><i class="fas fa-blog"></i> Recent Blog Posts</h2>
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recent_posts)): ?>
                                <?php foreach ($recent_posts as $post): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($post['title']); ?></td>
                                        <td><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($post['created_at'])); ?></td>
                                        <td><span class="status-badge <?php echo $post['status']; ?>"><?php echo ucfirst($post['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">No recent blog posts</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="dashboard-section">
                <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                <div class="quick-actions">
                    <a href="users.php" class="quick-action-btn primary">
                        <i class="fas fa-users"></i>
                        <span>Manage Users</span>
                    </a>
                    <a href="trainers.php" class="quick-action-btn success">
                        <i class="fas fa-user-tie"></i>
                        <span>Manage Trainers</span>
                    </a>
                    <a href="classes.php" class="quick-action-btn info">
                        <i class="fas fa-dumbbell"></i>
                        <span>Manage Classes</span>
                    </a>
                    <a href="memberships.php" class="quick-action-btn warning">
                        <i class="fas fa-id-card"></i>
                        <span>Manage Memberships</span>
                    </a>
                    <a href="blog.php" class="quick-action-btn secondary">
                        <i class="fas fa-blog"></i>
                        <span>Manage Blog</span>
                    </a>
                    <a href="notifications.php" class="quick-action-btn dark">
                        <i class="fas fa-bell"></i>
                        <span>Send Notifications</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 
    <div class="row">
        <!-- Recent Payments -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Payments</h5>
                    <a href="payments.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_payments as $payment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                                        <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($payment['created_at'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $payment['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Time Slots -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Pending Time Slots</h5>
                    <a href="time_slots.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Trainer</th>
                                    <th>Class</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_slots as $slot): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($slot['first_name'] . ' ' . $slot['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($slot['class_name']); ?></td>
                                        <td>
                                            <?php echo date('M d, Y', strtotime($slot['start_time'])); ?><br>
                                            <small class="text-muted">
                                                <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - 
                                                <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning">Pending</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Blog Posts -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Blog Posts</h5>
                    <a href="blog.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_posts as $post): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($post['title']); ?></td>
                                        <td><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($post['created_at'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $post['status'] === 'published' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($post['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <a href="users.php" class="btn btn-primary w-100">
                                <i class="bi bi-people"></i> Manage Users
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="trainers.php" class="btn btn-success w-100">
                                <i class="bi bi-person-badge"></i> Manage Trainers
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="classes.php" class="btn btn-info w-100">
                                <i class="bi bi-calendar-check"></i> Manage Classes
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="memberships.php" class="btn btn-warning w-100">
                                <i class="bi bi-credit-card"></i> Manage Memberships
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="blog.php" class="btn btn-secondary w-100">
                                <i class="bi bi-pencil-square"></i> Manage Blog
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="notifications.php" class="btn btn-dark w-100">
                                <i class="bi bi-bell"></i> Send Notifications
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
