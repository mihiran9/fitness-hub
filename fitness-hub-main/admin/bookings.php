<?php
$page_title = "Bookings Management";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$class = $_GET['class'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$sort = $_GET['sort'] ?? 'date_desc';

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $booking_id = (int)$_POST['booking_id'];
        $new_status = $_POST['new_status'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update payment status instead
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = ?
            WHERE user_id = (SELECT user_id FROM bookings WHERE booking_id = ?)
            AND payment_type = 'class_booking'
        ");
        $stmt->execute([$new_status, $booking_id]);

        $pdo->commit();
        $success_message = "Payment status updated successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT b.booking_id,
           b.user_id,
           b.slot_id,
           b.created_at,
           CONCAT(u.first_name, ' ', u.last_name) as member_name,
           u.email as member_email,
           u.phone as member_phone,
           ts.start_time,
           ts.end_time,
           c.name as class_name,
           CONCAT(t.first_name, ' ', t.last_name) as trainer_name,
           p.amount,
           p.status as payment_status,
           p.payment_type,
           p.payment_date
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    LEFT JOIN time_slots ts ON b.slot_id = ts.slot_id
    LEFT JOIN classes c ON ts.class_id = c.class_id
    LEFT JOIN users t ON ts.trainer_id = t.user_id
    LEFT JOIN payments p ON b.user_id = p.user_id AND p.payment_type = 'class_booking'
    WHERE 1=1
";

$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR c.name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($class !== 'all') {
    $where_conditions[] = "c.class_id = ?";
    $params[] = $class;
}

if ($date_from) {
    $where_conditions[] = "DATE(ts.start_time) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "DATE(ts.start_time) <= ?";
    $params[] = $date_to;
}

if ($status !== 'all') {
    $where_conditions[] = "p.status = ?";
    $params[] = $status;
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

// Add sorting
switch ($sort) {
    case 'date_asc':
        $sql .= " ORDER BY ts.start_time ASC";
        break;
    case 'member_asc':
        $sql .= " ORDER BY member_name ASC";
        break;
    case 'member_desc':
        $sql .= " ORDER BY member_name DESC";
        break;
    case 'class_asc':
        $sql .= " ORDER BY c.name ASC";
        break;
    case 'class_desc':
        $sql .= " ORDER BY c.name DESC";
        break;
    default: // date_desc
        $sql .= " ORDER BY ts.start_time DESC";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get classes for filter
    $stmt = $pdo->query("
        SELECT class_id, name 
        FROM classes 
        ORDER BY name
    ");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $bookings = [];
    $classes = [];
}

// Status options for dropdown
$status_options = [
    'pending' => 'Pending',
    'completed' => 'Completed',
    'failed' => 'Failed',
    'refunded' => 'Refunded'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-calendar-check"></i>
        Bookings Management
    </h1>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by member or class" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <select name="class" class="form-control">
                        <option value="all">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['class_id']; ?>" 
                                    <?php echo $class == $c['class_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
                    <th>Date & Time</th>
                    <th>Member</th>
                    <th>Class</th>
                    <th>Trainer</th>
                    <th>Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No bookings found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <tr class="booking-row" data-booking-id="<?php echo $booking['booking_id']; ?>">
                            <td><?php echo date('M d, Y h:i A', strtotime($booking['start_time'])); ?></td>
                            <td><?php echo htmlspecialchars($booking['member_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['trainer_name']); ?></td>
                            <td>
                                <?php if ($booking['amount']): ?>
                                    $<?php echo number_format((float)$booking['amount'], 2); ?>
                                    <span class="badge badge-<?php 
                                        echo $booking['payment_status'] === 'completed' ? 'success' : 
                                            ($booking['payment_status'] === 'cancelled' ? 'danger' : 
                                            ($booking['payment_status'] === 'confirmed' ? 'primary' : 
                                            ($booking['payment_status'] === 'no_show' ? 'dark' : 'warning'))); 
                                    ?>">
                                        <?php echo $booking['payment_status'] ? ucfirst($booking['payment_status']) : 'Unknown'; ?>
                                    </span>
                                <?php else: ?>
                                    No payment
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info toggle-details" type="button">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu">
                                        <!-- Update Status -->
                                        <li>
                                            <a href="#" class="dropdown-item" data-bs-toggle="modal" 
                                               data-bs-target="#updateStatusModal<?php echo $booking['booking_id']; ?>">
                                                <i class="fas fa-edit text-primary"></i> Update Status
                                            </a>
                                        </li>

                                        <!-- Cancel Booking -->
                                        <?php if ($booking['payment_status'] !== 'cancelled' && $booking['payment_status'] !== 'completed'): ?>
                                        <li>
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                <input type="hidden" name="new_status" value="cancelled">
                                                <button type="submit" name="update_status" class="dropdown-item">
                                                    <i class="fas fa-times text-danger"></i> Cancel Booking
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>

                                        <!-- Send Reminder -->
                                        <?php if ($booking['payment_status'] === 'pending'): ?>
                                        <li>
                                            <form method="POST" action="send_reminder.php">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                <button type="submit" name="send_reminder" class="dropdown-item">
                                                    <i class="fas fa-bell text-warning"></i> Send Reminder
                                                </button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <tr class="booking-details" id="details-<?php echo $booking['booking_id']; ?>" style="display: none;">
                            <td colspan="6">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>Member Information</h6>
                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['member_name']); ?></p>
                                                <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['member_email']); ?></p>
                                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['member_phone']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6>Class Information</h6>
                                                <p><strong>Class:</strong> <?php echo htmlspecialchars($booking['class_name']); ?></p>
                                                <p><strong>Trainer:</strong> <?php echo htmlspecialchars($booking['trainer_name']); ?></p>
                                                <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($booking['start_time'])); ?></p>
                                                <p><strong>Time:</strong> <?php echo date('h:i A', strtotime($booking['start_time'])) . ' - ' . 
                                                                                  date('h:i A', strtotime($booking['end_time'])); ?></p>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>Payment Information</h6>
                                                <p><strong>Amount:</strong> $<?php echo isset($booking['amount']) ? number_format((float)$booking['amount'], 2) : '0.00'; ?></p>
                                                <p><strong>Status:</strong> 
                                                    <span class="badge bg-<?php 
                                                        echo $booking['payment_status'] === 'completed' ? 'success' : 
                                                            ($booking['payment_status'] === 'pending' ? 'warning' : 
                                                            ($booking['payment_status'] === 'cancelled' ? 'danger' : 'secondary')); 
                                                    ?>">
                                                        <?php echo $booking['payment_status'] ? ucfirst($booking['payment_status']) : 'Unknown'; ?>
                                                    </span>
                                                </p>
                                                <?php if ($booking['payment_date']): ?>
                                                    <p><strong>Payment Date:</strong> <?php echo date('M d, Y h:i A', strtotime($booking['payment_date'])); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6">
                                                <h6>Booking Information</h6>
                                                <p><strong>Booking ID:</strong> #<?php echo $booking['booking_id']; ?></p>
                                                <p><strong>Created:</strong> <?php echo date('M d, Y h:i A', strtotime($booking['created_at'])); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Update Status Modals -->
<?php foreach ($bookings as $booking): ?>
    <div class="modal fade" id="updateStatusModal<?php echo $booking['booking_id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Booking Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                        <div class="mb-3">
                            <label for="new_status" class="form-label">New Status</label>
                            <select class="form-select" name="new_status" required>
                                <option value="pending" <?php echo $booking['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="completed" <?php echo $booking['payment_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $booking['payment_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="refunded" <?php echo $booking['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Add necessary JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all tooltips
    var tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(function(tooltip) {
        new bootstrap.Tooltip(tooltip);
    });

    // Handle status updates
    var statusForms = document.querySelectorAll('form[name="updateStatus"]');
    statusForms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to update this booking status?')) {
                e.preventDefault();
            }
        });
    });

    // Handle expanding/collapsing booking details
    document.querySelectorAll('.toggle-details').forEach(function(button) {
        button.addEventListener('click', function() {
            const bookingRow = this.closest('.booking-row');
            const bookingId = bookingRow.dataset.bookingId;
            const detailsRow = document.getElementById('details-' + bookingId);
            
            if (detailsRow.style.display === 'none') {
                detailsRow.style.display = 'table-row';
                this.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Details';
                this.classList.remove('btn-info');
                this.classList.add('btn-secondary');
            } else {
                detailsRow.style.display = 'none';
                this.innerHTML = '<i class="fas fa-eye"></i> View Details';
                this.classList.remove('btn-secondary');
                this.classList.add('btn-info');
            }
        });
    });
});
</script>

<style>
.booking-details td {
    padding: 0;
}
.booking-details .card {
    margin: 0;
    border-radius: 0;
    border-top: none;
}
.booking-details .card-body {
    background-color: #f8f9fa;
}
.toggle-details {
    margin-right: 10px;
}
</style>

<?php require_once 'includes/footer.php'; ?> 