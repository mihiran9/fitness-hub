<?php
$page_title = "Trainers Management";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$specialization = $_GET['specialization'] ?? 'all';
$sort = $_GET['sort'] ?? 'name_asc';

// Handle trainer deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_trainer'])) {
    try {
        $trainer_id = (int)$_POST['trainer_id'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Check for active bookings
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as active_bookings 
            FROM bookings b
            JOIN time_slots ts ON b.slot_id = ts.slot_id
            WHERE ts.trainer_id = ? AND b.status = 'confirmed'
        ");
        $stmt->execute([$trainer_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['active_bookings'] > 0) {
            throw new Exception("Cannot delete trainer with active bookings");
        }
        
        // Delete trainer profile
        $stmt = $pdo->prepare("DELETE FROM trainer_profiles WHERE user_id = ?");
        $stmt->execute([$trainer_id]);
        
        // Update user role
        $stmt = $pdo->prepare("UPDATE users SET role = 'member' WHERE user_id = ?");
        $stmt->execute([$trainer_id]);
        
        $pdo->commit();
        $success_message = "Trainer deleted successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT u.user_id, 
           CONCAT(u.first_name, ' ', u.last_name) as name,
           u.email,
           u.phone,
           tp.specialization,
           tp.years_experience,
           tp.hourly_rate,
           tp.bio,
           tp.profile_picture,
           tp.rating,
           u.role,
           COUNT(DISTINCT b.booking_id) as completed_sessions
    FROM users u
    JOIN trainer_profiles tp ON u.user_id = tp.user_id
    LEFT JOIN time_slots ts ON u.user_id = ts.trainer_id
    LEFT JOIN bookings b ON ts.slot_id = b.slot_id AND b.status = 'completed'
    WHERE u.role = 'trainer'
";

$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($status !== 'all') {
    $where_conditions[] = "u.role = ?";
    $params[] = $status === 'active' ? 'trainer' : 'member';
}

if ($specialization !== 'all') {
    $where_conditions[] = "tp.specialization = ?";
    $params[] = $specialization;
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

$sql .= " GROUP BY u.user_id";

// Add sorting
switch ($sort) {
    case 'name_desc':
        $sql .= " ORDER BY name DESC";
        break;
    case 'rate_asc':
        $sql .= " ORDER BY tp.hourly_rate ASC";
        break;
    case 'rate_desc':
        $sql .= " ORDER BY tp.hourly_rate DESC";
        break;
    case 'sessions_asc':
        $sql .= " ORDER BY completed_sessions ASC";
        break;
    case 'sessions_desc':
        $sql .= " ORDER BY completed_sessions DESC";
        break;
    default: // name_asc
        $sql .= " ORDER BY name ASC";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get specializations for filter
    $stmt = $pdo->query("SELECT DISTINCT specialization FROM trainer_profiles ORDER BY specialization");
    $specializations = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Get trainer summary
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_trainers,
            COUNT(DISTINCT CASE WHEN u.role = 'trainer' THEN u.user_id END) as active_trainers,
            COUNT(DISTINCT CASE WHEN u.role = 'member' THEN u.user_id END) as inactive_trainers,
            COALESCE(AVG(tp.hourly_rate), 0) as avg_hourly_rate
        FROM users u
        JOIN trainer_profiles tp ON u.user_id = tp.user_id
        WHERE u.role IN ('trainer', 'member')
    ");
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $trainers = [];
    $specializations = [];
    $summary = [
        'total_trainers' => 0,
        'active_trainers' => 0,
        'inactive_trainers' => 0,
        'avg_hourly_rate' => 0
    ];
}

// Status options
$status_options = [
    'active' => 'Active',
    'inactive' => 'Inactive'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-user-tie"></i>
        Trainers Management
    </h1>
    <div class="action-buttons">
        <a href="add_trainer.php" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add New Trainer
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
        <div class="card stats-card-primary">
            <div class="card-body">
                <h5 class="card-title">Total Trainers</h5>
                <h2 class="card-text"><?php echo $summary['total_trainers']; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card-success">
            <div class="card-body">
                <h5 class="card-title">Active Trainers</h5>
                <h2 class="card-text"><?php echo $summary['active_trainers']; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card-warning">
            <div class="card-body">
                <h5 class="card-title">Inactive Trainers</h5>
                <h2 class="card-text"><?php echo $summary['inactive_trainers']; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card-info">
            <div class="card-body">
                <h5 class="card-title">Avg. Hourly Rate</h5>
                <h2 class="card-text">$<?php echo number_format($summary['avg_hourly_rate'], 2); ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search trainers..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="all">All Status</option>
                    <?php foreach ($status_options as $value => $label): ?>
                        <option value="<?php echo $value; ?>" <?php echo $status === $value ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="specialization">
                    <option value="all">All Specializations</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?php echo htmlspecialchars($spec); ?>" 
                                <?php echo $specialization === $spec ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($spec); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="sort">
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name (Z-A)</option>
                    <option value="rate_asc" <?php echo $sort === 'rate_asc' ? 'selected' : ''; ?>>Rate (Low-High)</option>
                    <option value="rate_desc" <?php echo $sort === 'rate_desc' ? 'selected' : ''; ?>>Rate (High-Low)</option>
                    <option value="sessions_asc" <?php echo $sort === 'sessions_asc' ? 'selected' : ''; ?>>Sessions (Low-High)</option>
                    <option value="sessions_desc" <?php echo $sort === 'sessions_desc' ? 'selected' : ''; ?>>Sessions (High-Low)</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="trainers.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Trainers Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Profile</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Experience</th>
                        <th>Hourly Rate</th>
                        <th>Rating</th>
                        <th>Sessions</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trainers as $trainer): ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($trainer['profile_picture'] ?? '../assets/images/default-profile.jpg'); ?>" 
                                     class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                            </td>
                            <td>
                                <div><?php echo htmlspecialchars($trainer['name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($trainer['email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($trainer['specialization']); ?></td>
                            <td><?php echo htmlspecialchars($trainer['years_experience']); ?> years</td>
                            <td>$<?php echo number_format($trainer['hourly_rate'], 2); ?></td>
                            <td>
                                <?php if ($trainer['rating']): ?>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-star text-warning me-1"></i>
                                        <?php echo number_format($trainer['rating'], 1); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No ratings</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $trainer['completed_sessions']; ?></td>
                            <td>
                                <span class="badge bg-<?php echo $trainer['role'] === 'trainer' ? 'success' : 'warning'; ?>">
                                    <?php echo $trainer['role'] === 'trainer' ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="edit_trainer.php?id=<?php echo $trainer['user_id']; ?>" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="confirmDelete(<?php echo $trainer['user_id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this trainer? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="trainer_id" id="deleteTrainerId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_trainer" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(trainerId) {
    document.getElementById('deleteTrainerId').value = trainerId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?> 