<?php
$page_title = "Time Slots Management";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$class = $_GET['class'] ?? 'all';
$trainer = $_GET['trainer'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$sort = $_GET['sort'] ?? 'date_asc';

// Handle slot deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_slot'])) {
    try {
        $slot_id = (int)$_POST['slot_id'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Check for active bookings
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as active_bookings 
            FROM bookings b
            WHERE b.slot_id = ? AND b.status = 'confirmed'
        ");
        $stmt->execute([$slot_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['active_bookings'] > 0) {
            throw new Exception("Cannot delete slot with active bookings");
        }
        
        // Delete slot
        $stmt = $pdo->prepare("DELETE FROM time_slots WHERE slot_id = ?");
        $stmt->execute([$slot_id]);
        
        $pdo->commit();
        $success_message = "Time slot deleted successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT ts.slot_id,
           ts.class_id,
           ts.trainer_id,
           ts.start_time,
           ts.end_time,
           ts.status,
           c.name as class_name,
           CONCAT(u.first_name, ' ', u.last_name) as trainer_name,
           COUNT(DISTINCT b.booking_id) as total_bookings,
           COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN b.booking_id END) as completed_sessions
    FROM time_slots ts
    LEFT JOIN classes c ON ts.class_id = c.class_id
    LEFT JOIN users u ON ts.trainer_id = u.user_id
    LEFT JOIN bookings b ON ts.slot_id = b.slot_id
    LEFT JOIN payments p ON b.user_id = p.user_id AND p.payment_type = 'class_booking'
    WHERE 1=1
";

$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "(c.name LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($class !== 'all') {
    $where_conditions[] = "ts.class_id = ?";
    $params[] = $class;
}

if ($trainer !== 'all') {
    $where_conditions[] = "ts.trainer_id = ?";
    $params[] = $trainer;
}

if ($status !== 'all') {
    $where_conditions[] = "ts.status = ?";
    $params[] = $status;
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

$sql .= " GROUP BY ts.slot_id";

// Add sorting
switch ($sort) {
    case 'date_desc':
        $sql .= " ORDER BY ts.start_time DESC";
        break;
    case 'class_asc':
        $sql .= " ORDER BY c.name ASC";
        break;
    case 'class_desc':
        $sql .= " ORDER BY c.name DESC";
        break;
    case 'trainer_asc':
        $sql .= " ORDER BY trainer_name ASC";
        break;
    case 'trainer_desc':
        $sql .= " ORDER BY trainer_name DESC";
        break;
    case 'bookings_asc':
        $sql .= " ORDER BY total_bookings ASC";
        break;
    case 'bookings_desc':
        $sql .= " ORDER BY total_bookings DESC";
        break;
    default: // date_asc
        $sql .= " ORDER BY ts.start_time ASC";
}

// Get slot summary
$summary_sql = "
    SELECT 
        COUNT(*) as total_slots,
        COUNT(DISTINCT CASE WHEN ts.status = 'available' THEN ts.slot_id END) as available_slots,
        COUNT(DISTINCT CASE WHEN ts.status = 'booked' THEN ts.slot_id END) as booked_slots,
        COUNT(DISTINCT CASE WHEN ts.status = 'cancelled' THEN ts.slot_id END) as cancelled_slots
    FROM time_slots ts
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get classes for filter
    $stmt = $pdo->query("
        SELECT class_id, name 
        FROM classes 
        ORDER BY name
    ");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get trainers for filter
    $stmt = $pdo->query("
        SELECT DISTINCT u.user_id, CONCAT(u.first_name, ' ', u.last_name) as name
        FROM users u
        JOIN trainer_profiles tp ON u.user_id = tp.trainer_id
        WHERE u.role = 'trainer'
        ORDER BY name
    ");
    $trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get slot summary
    $stmt = $pdo->query($summary_sql);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $slots = [];
    $classes = [];
    $trainers = [];
    $summary = [
        'total_slots' => 0,
        'available_slots' => 0,
        'booked_slots' => 0,
        'cancelled_slots' => 0
    ];
}

// Status options
$status_options = [
    'available' => 'Available',
    'booked' => 'Booked',
    'cancelled' => 'Cancelled'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-clock"></i>
        Time Slots Management
    </h1>
    <div class="action-buttons">
        <a href="add_slot.php" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add New Slot
        </a>
    </div>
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
                <h6 class="card-subtitle mb-2">Total Slots</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['total_slots']); ?></h3>
                <p class="card-text"><?php echo number_format((int)$summary['available_slots']); ?> available</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Available Slots</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['available_slots']); ?></h3>
                <p class="card-text">Open for booking</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Full Slots</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['booked_slots']); ?></h3>
                <p class="card-text">Maximum capacity reached</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Cancelled Slots</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['cancelled_slots']); ?></h3>
                <p class="card-text">Cancelled sessions</p>
            </div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group col-md-2">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by class or trainer" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group col-md-2">
                    <select name="class" class="form-control">
                        <option value="all">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['class_id']; ?>" 
                                    <?php echo $class === $c['class_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-md-2">
                    <select name="trainer" class="form-control">
                        <option value="all">All Trainers</option>
                        <?php foreach ($trainers as $t): ?>
                            <option value="<?php echo $t['user_id']; ?>" 
                                    <?php echo $trainer === $t['user_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['name']); ?>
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
                    <th>Class</th>
                    <th>Trainer</th>
                    <th>Bookings</th>
                    <th>Completed</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($slots)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No time slots found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td>
                                <?php 
                                    $start_time = new DateTime($slot['start_time']);
                                    $end_time = new DateTime($slot['end_time']);
                                    echo $start_time->format('M d, Y h:i A') . ' - ' . $end_time->format('h:i A');
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($slot['class_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($slot['trainer_name'] ?? ''); ?></td>
                            <td><?php echo number_format((int)$slot['total_bookings']); ?></td>
                            <td><?php echo number_format((int)$slot['completed_sessions']); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $slot['status'] === 'available' ? 'success' : 
                                        ($slot['status'] === 'booked' ? 'primary' : 'danger'); 
                                ?>">
                                    <?php echo ucfirst($slot['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-primary dropdown-toggle" 
                                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        Update Status
                                    </button>
                                    <div class="dropdown-menu">
                                        <?php foreach (['available', 'booked', 'cancelled'] as $new_status): ?>
                                            <?php if ($new_status !== $slot['status']): ?>
                                                <form method="POST" class="dropdown-item-form">
                                                    <input type="hidden" name="slot_id" value="<?php echo $slot['slot_id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $new_status; ?>">
                                                    <button type="submit" name="update_status" class="dropdown-item">
                                                        Mark as <?php echo ucfirst($new_status); ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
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

<?php require_once 'includes/footer.php'; ?> 