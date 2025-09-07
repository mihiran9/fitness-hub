<?php
$page_title = "Payments Management";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$type = $_GET['type'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$sort = $_GET['sort'] ?? 'date_desc';

// Handle refund approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_refund'])) {
    try {
        $refund_id = (int)$_POST['refund_id'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update refund status
        $stmt = $pdo->prepare("
            UPDATE refunds 
            SET status = 'approved', processed_at = NOW()
            WHERE refund_id = ? AND status = 'pending'
        ");
        $stmt->execute([$refund_id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("Refund not found or already processed");
        }
        
        $pdo->commit();
        $success_message = "Refund approved successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT p.payment_id,
           p.user_id,
           p.amount,
           p.payment_type,
           p.status,
           p.payment_date,
           CONCAT(u.first_name, ' ', u.last_name) as member_name,
           CASE 
               WHEN p.payment_type = 'class_booking' THEN 
                   (SELECT c.name 
                    FROM classes c 
                    JOIN time_slots ts ON c.class_id = ts.class_id 
                    JOIN bookings b ON ts.slot_id = b.slot_id 
                    WHERE b.user_id = p.user_id 
                    LIMIT 1)
               ELSE 'Membership Payment'
           END as payment_item
    FROM payments p
    LEFT JOIN users u ON p.user_id = u.user_id
    WHERE 1=1
";

$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR p.payment_id LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($status !== 'all') {
    $where_conditions[] = "p.status = ?";
    $params[] = $status;
}

if ($type !== 'all') {
    $where_conditions[] = "p.payment_type = ?";
    $params[] = $type;
}

if ($date_from) {
    $where_conditions[] = "DATE(p.payment_date) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "DATE(p.payment_date) <= ?";
    $params[] = $date_to;
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

// Add sorting
switch ($sort) {
    case 'date_desc':
        $sql .= " ORDER BY p.payment_date DESC";
        break;
    case 'amount_asc':
        $sql .= " ORDER BY p.amount ASC";
        break;
    case 'amount_desc':
        $sql .= " ORDER BY p.amount DESC";
        break;
    case 'member_asc':
        $sql .= " ORDER BY member_name ASC";
        break;
    case 'member_desc':
        $sql .= " ORDER BY member_name DESC";
        break;
    default: // date_asc
        $sql .= " ORDER BY p.payment_date ASC";
}

// Get payment summary
$summary_sql = "
    SELECT 
        COUNT(*) as total_payments,
        SUM(CASE WHEN p.status = 'completed' THEN p.amount ELSE 0 END) as total_revenue,
        COUNT(DISTINCT p.user_id) as total_customers,
        AVG(CASE WHEN p.status = 'completed' THEN p.amount ELSE NULL END) as avg_payment
    FROM payments p
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get payment summary
    $stmt = $pdo->query($summary_sql);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $payments = [];
    $summary = [
        'total_payments' => 0,
        'total_revenue' => 0,
        'total_customers' => 0,
        'avg_payment' => 0
    ];
}

// Payment type options
$type_options = [
    'class_booking' => 'Class Booking',
    'membership' => 'Membership'
];

// Status options
$status_options = [
    'pending' => 'Pending',
    'completed' => 'Completed',
    'failed' => 'Failed',
    'refunded' => 'Refunded'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-dollar-sign"></i>
        Payments Management
    </h1>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Total Revenue</h6>
                <h3 class="card-title">$<?php echo number_format((float)($summary['total_revenue'] ?? 0), 2); ?></h3>
                <p class="card-text"><?php echo number_format((int)($summary['total_payments'] ?? 0)); ?> payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Average Payment</h6>
                <h3 class="card-title">$<?php echo number_format((float)($summary['avg_payment'] ?? 0), 2); ?></h3>
                <p class="card-text">Per transaction</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Total Customers</h6>
                <h3 class="card-title"><?php echo number_format((int)($summary['total_customers'] ?? 0)); ?></h3>
                <p class="card-text">Unique paying customers</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Average Payment</h6>
                <h3 class="card-title">$<?php 
                    $total_payments = (int)($summary['total_payments'] ?? 0);
                    $total_revenue = (float)($summary['total_revenue'] ?? 0);
                    echo $total_payments > 0 
                        ? number_format($total_revenue / $total_payments, 2)
                        : '0.00';
                ?></h3>
                <p class="card-text">Per transaction</p>
            </div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by member or transaction" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <select name="status" class="form-control">
                        <option value="all">All Status</option>
                        <?php foreach ($status_options as $value => $label): ?>
                            <option value="<?php echo $value; ?>" 
                                    <?php echo $status === $value ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-2">
                    <select name="type" class="form-control">
                        <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Types</option>
                        <?php foreach ($type_options as $value => $label): ?>
                            <option value="<?php echo $value; ?>" 
                                    <?php echo $type === $value ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group col-md-2">
                    <input type="date" name="date_from" class="form-control" 
                           value="<?php echo htmlspecialchars($date_from); ?>" 
                           placeholder="From Date">
                </div>

                <div class="form-group col-md-2">
                    <input type="date" name="date_to" class="form-control" 
                           value="<?php echo htmlspecialchars($date_to); ?>" 
                           placeholder="To Date">
                </div>
                
                <div class="form-group col-md-1">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Transaction ID</th>
                    <th>Member</th>
                    <th>Type</th>
                    <th>Item</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No payments found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?php echo date('M d, Y h:i A', strtotime($payment['payment_date'])); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_id']); ?></td>
                            <td><?php echo htmlspecialchars($payment['member_name']); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_type']); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_item']); ?></td>
                            <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $payment['status'] === 'completed' ? 'success' : 
                                        ($payment['status'] === 'failed' ? 'danger' : 
                                        ($payment['status'] === 'refunded' ? 'info' : 'warning')); 
                                ?>">
                                    <?php echo ucfirst($payment['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="#" class="btn btn-sm btn-info" title="View Details" 
                                   onclick="alert('Payment details view not implemented yet');">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 