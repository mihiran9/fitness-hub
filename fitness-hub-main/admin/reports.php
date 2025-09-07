<?php
$page_title = "Revenue Reports - Pulse Fitness Hub";
require_once '../includes/config.php';
require_once '../includes/header.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');
$type = isset($_GET['type']) ? $_GET['type'] : 'all';

try {
    // Get revenue summary
    $query = "
        SELECT 
            COUNT(*) as total_payments,
            SUM(amount) as total_revenue,
            AVG(amount) as average_payment,
            MIN(amount) as min_payment,
            MAX(amount) as max_payment
        FROM payments
        WHERE created_at BETWEEN ? AND ?
    ";
    $params = [$start_date, $end_date];

    if ($type !== 'all') {
        $query .= " AND payment_type = ?";
        $params[] = $type;
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get revenue by payment type
    $query = "
        SELECT 
            payment_type,
            COUNT(*) as count,
            SUM(amount) as total
        FROM payments
        WHERE created_at BETWEEN ? AND ?
        GROUP BY payment_type
        ORDER BY total DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $by_type = $stmt->fetchAll();

    // Get revenue by class
    $query = "
        SELECT 
            c.name as class_name,
            COUNT(DISTINCT p.id) as payment_count,
            SUM(p.amount) as total_revenue,
            COUNT(DISTINCT b.id) as booking_count
        FROM payments p
        JOIN bookings b ON p.booking_id = b.id
        JOIN time_slots ts ON b.time_slot_id = ts.id
        JOIN classes c ON ts.class_id = c.id
        WHERE p.created_at BETWEEN ? AND ?
        GROUP BY c.id
        ORDER BY total_revenue DESC
        LIMIT 10
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $by_class = $stmt->fetchAll();

    // Get revenue by trainer
    $query = "
        SELECT 
            CONCAT(u.first_name, ' ', u.last_name) as trainer_name,
            COUNT(DISTINCT p.id) as payment_count,
            SUM(p.amount) as total_revenue,
            COUNT(DISTINCT b.id) as booking_count
        FROM payments p
        JOIN bookings b ON p.booking_id = b.id
        JOIN time_slots ts ON b.time_slot_id = ts.id
        JOIN users u ON ts.trainer_id = u.id
        WHERE p.created_at BETWEEN ? AND ?
        GROUP BY u.id
        ORDER BY total_revenue DESC
        LIMIT 10
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $by_trainer = $stmt->fetchAll();

    // Get daily revenue
    $query = "
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as payment_count,
            SUM(amount) as daily_revenue
        FROM payments
        WHERE created_at BETWEEN ? AND ?
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $daily = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<div class="container mt-4">
    <h1 class="mb-4">Revenue Reports</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Date Range Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Payment Type</label>
                    <select name="type" class="form-select">
                        <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="class" <?php echo $type === 'class' ? 'selected' : ''; ?>>Class Bookings</option>
                        <option value="membership" <?php echo $type === 'membership' ? 'selected' : ''; ?>>Memberships</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6 class="card-title">Total Payments</h6>
                    <h2><?php echo number_format($summary['total_payments']); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6 class="card-title">Total Revenue</h6>
                    <h2>$<?php echo number_format($summary['total_revenue'], 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6 class="card-title">Average Payment</h6>
                    <h2>$<?php echo number_format($summary['average_payment'], 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6 class="card-title">Payment Range</h6>
                    <h2>$<?php echo number_format($summary['min_payment'], 2); ?> - $<?php echo number_format($summary['max_payment'], 2); ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue by Type -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Revenue by Payment Type</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Count</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($by_type as $type): ?>
                                    <tr>
                                        <td><?php echo ucfirst($type['payment_type']); ?></td>
                                        <td><?php echo number_format($type['count']); ?></td>
                                        <td>$<?php echo number_format($type['total'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue by Class -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Classes by Revenue</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($by_class as $class): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                        <td><?php echo number_format($class['booking_count']); ?></td>
                                        <td>$<?php echo number_format($class['total_revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue by Trainer -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Trainers by Revenue</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Trainer</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($by_trainer as $trainer): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($trainer['trainer_name']); ?></td>
                                        <td><?php echo number_format($trainer['booking_count']); ?></td>
                                        <td>$<?php echo number_format($trainer['total_revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Revenue Chart -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Daily Revenue</h5>
        </div>
        <div class="card-body">
            <canvas id="dailyChart" height="100"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('dailyChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($daily, 'date')); ?>,
        datasets: [{
            label: 'Daily Revenue',
            data: <?php echo json_encode(array_column($daily, 'daily_revenue')); ?>,
            borderColor: 'rgb(75, 192, 192)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '$' + value.toLocaleString();
                    }
                }
            }
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?> 