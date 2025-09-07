<?php
$page_title = "Classes Management";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$trainer = $_GET['trainer'] ?? 'all';
$sort = $_GET['sort'] ?? 'name_asc';
$status = $_GET['status'] ?? 'all';

// Handle class deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_class'])) {
    try {
        $class_id = (int)$_POST['class_id'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Check for active bookings
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as active_bookings 
            FROM bookings b
            JOIN time_slots ts ON b.slot_id = ts.slot_id
            WHERE ts.class_id = ? AND b.status = 'confirmed'
        ");
        $stmt->execute([$class_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['active_bookings'] > 0) {
            throw new Exception("Cannot delete class with active bookings");
        }
        
        // Delete class
        $stmt = $pdo->prepare("DELETE FROM classes WHERE class_id = ?");
        $stmt->execute([$class_id]);
        
        $pdo->commit();
        $success_message = "Class deleted successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT c.*,
           u.first_name as trainer_name,
           COUNT(DISTINCT b.booking_id) as total_bookings,
           MAX(ts.status) as class_status
    FROM classes c
    LEFT JOIN time_slots ts ON c.class_id = ts.class_id
    LEFT JOIN trainer_profiles tp ON ts.trainer_id = tp.trainer_id
    LEFT JOIN users u ON tp.user_id = u.user_id
    LEFT JOIN bookings b ON ts.slot_id = b.slot_id
    WHERE 1=1
";

$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "(c.name LIKE ? OR c.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
}

if ($status !== 'all') {
    $where_conditions[] = "ts.status = ?";
    $params[] = $status;
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

$sql .= " GROUP BY c.class_id";

// Add sorting
switch ($sort) {
    case 'date_desc':
        $sql .= " ORDER BY c.created_at DESC";
        break;
    case 'date_asc':
        $sql .= " ORDER BY c.created_at ASC";
        break;
    case 'bookings_desc':
        $sql .= " ORDER BY total_bookings DESC";
        break;
    case 'bookings_asc':
        $sql .= " ORDER BY total_bookings ASC";
        break;
    default:
        $sql .= " ORDER BY c.created_at DESC";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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

    // Get class summary
    $stmt = $pdo->query("
        SELECT 
            COUNT(DISTINCT c.class_id) as total_classes,
            COUNT(DISTINCT tp.trainer_id) as total_trainers,
            COUNT(DISTINCT CASE WHEN ts.status = 'available' THEN c.class_id END) as active_classes,
            COUNT(DISTINCT CASE WHEN ts.status = 'cancelled' THEN c.class_id END) as inactive_classes
        FROM classes c
        LEFT JOIN time_slots ts ON c.class_id = ts.class_id
        LEFT JOIN trainer_profiles tp ON ts.trainer_id = tp.trainer_id
    ");
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $classes = [];
    $trainers = [];
    $summary = [
        'total_classes' => 0,
        'active_classes' => 0,
        'inactive_classes' => 0,
        'total_trainers' => 0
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
        <i class="fas fa-dumbbell"></i>
        Classes Management
    </h1>
    <div class="action-buttons">
        <a href="add_class.php" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add New Class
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
                <h6 class="card-subtitle mb-2">Total Classes</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['total_classes']); ?></h3>
                <p class="card-text"><?php echo number_format((int)$summary['active_classes']); ?> active</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Active Classes</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['active_classes']); ?></h3>
                <p class="card-text">Currently available</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Inactive Classes</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['inactive_classes']); ?></h3>
                <p class="card-text">Currently unavailable</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Total Trainers</h6>
                <h3 class="card-title"><?php echo number_format((int)$summary['total_trainers']); ?></h3>
                <p class="card-text">Currently active</p>
            </div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group col-md-4">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by name or description" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <select name="status" class="form-control">
                        <option value="all">All Status</option>
                        <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="booked" <?php echo $status === 'booked' ? 'selected' : ''; ?>>Booked</option>
                        <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <select name="sort" class="form-control">
                        <option value="date_desc" <?php echo $sort === 'date_desc' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="date_asc" <?php echo $sort === 'date_asc' ? 'selected' : ''; ?>>Oldest First</option>
                        <option value="bookings_desc" <?php echo $sort === 'bookings_desc' ? 'selected' : ''; ?>>Most Bookings</option>
                        <option value="bookings_asc" <?php echo $sort === 'bookings_asc' ? 'selected' : ''; ?>>Least Bookings</option>
                    </select>
                </div>
                
                <div class="form-group col-md-2">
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
                    <th>Name</th>
                    <th>Trainer</th>
                    <th>Bookings</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($classes)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No classes found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($classes as $class): ?>
                        <tr>
                            <td>
                                <a href="view_class.php?id=<?php echo $class['class_id']; ?>" class="text-primary">
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($class['trainer_name']); ?></td>
                            <td><?php echo number_format((int)$class['total_bookings']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($class['created_at'])); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $class['class_status'] === 'available' ? 'success' : 
                                        ($class['class_status'] === 'cancelled' ? 'danger' : 'warning'); 
                                ?>">
                                    <?php echo ucfirst($class['class_status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" 
                                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        Actions
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="edit_class.php?id=<?php echo $class['class_id']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a class="dropdown-item" href="view_class.php?id=<?php echo $class['class_id']; ?>">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this class?');">
                                            <input type="hidden" name="class_id" value="<?php echo $class['class_id']; ?>">
                                            <button type="submit" name="delete_class" class="dropdown-item text-danger">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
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