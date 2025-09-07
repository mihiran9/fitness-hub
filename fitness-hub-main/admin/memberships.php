<?php
$page_title = "Memberships Management";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$type = $_GET['type'] ?? 'all';
$sort = $_GET['sort'] ?? 'date_desc';

// Handle membership status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $membership_id = (int)$_POST['membership_id'];
        $new_status = $_POST['new_status'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update membership status
        $stmt = $pdo->prepare("
            UPDATE memberships 
            SET status = ?, updated_at = NOW()
            WHERE membership_id = ?
        ");
        $stmt->execute([$new_status, $membership_id]);
        
        $pdo->commit();
        $success_message = "Membership status updated successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT m.membership_id,
           m.name,
           m.description,
           m.price,
           m.duration,
           m.features,
           COUNT(DISTINCT um.user_id) as total_members,
           COUNT(DISTINCT CASE WHEN um.status = 'active' AND um.end_date >= CURDATE() THEN um.user_id END) as active_members,
           COUNT(DISTINCT CASE WHEN um.status = 'expired' OR um.end_date < CURDATE() THEN um.user_id END) as expired_members
    FROM memberships m
    LEFT JOIN user_memberships um ON m.membership_id = um.membership_id
    WHERE 1=1
";

$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "(m.name LIKE ? OR m.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
}

if ($status !== 'all') {
    if ($status === 'active') {
        $where_conditions[] = "(EXISTS (
            SELECT 1 FROM user_memberships um2 
            WHERE um2.membership_id = m.membership_id 
            AND um2.status = 'active' 
            AND um2.end_date >= CURDATE()
        ))";
    } elseif ($status === 'expired') {
        $where_conditions[] = "(EXISTS (
            SELECT 1 FROM user_memberships um2 
            WHERE um2.membership_id = m.membership_id 
            AND (um2.status = 'expired' OR um2.end_date < CURDATE())
        ))";
    }
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

$sql .= " GROUP BY m.membership_id";

// Add sorting
switch ($sort) {
    case 'name_desc':
        $sql .= " ORDER BY m.name DESC";
        break;
    case 'price_asc':
        $sql .= " ORDER BY m.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY m.price DESC";
        break;
    case 'members_asc':
        $sql .= " ORDER BY total_members ASC";
        break;
    case 'members_desc':
        $sql .= " ORDER BY total_members DESC";
        break;
    default: // name_asc
        $sql .= " ORDER BY m.name ASC";
}

// Get membership summary
$summary_sql = "
    SELECT 
        COUNT(DISTINCT m.membership_id) as total_memberships,
        COUNT(DISTINCT um.user_id) as total_members,
        COUNT(DISTINCT CASE WHEN um.status = 'active' AND um.end_date >= CURDATE() THEN um.user_id END) as active_members,
        COUNT(DISTINCT CASE WHEN um.status = 'expired' OR um.end_date < CURDATE() THEN um.user_id END) as expired_members
    FROM memberships m
    LEFT JOIN user_memberships um ON m.membership_id = um.membership_id
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get membership summary
    $stmt = $pdo->query($summary_sql);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $memberships = [];
    $summary = [
        'total_memberships' => 0,
        'total_members' => 0,
        'active_members' => 0,
        'expired_members' => 0
    ];
}

// Status options
$status_options = [
    'active' => 'Active',
    'expired' => 'Expired'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-id-card"></i>
        Memberships Management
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
                <h6 class="card-subtitle mb-2">Total Memberships</h6>
                <h3 class="card-title"><?php echo number_format((int)($summary['total_memberships'] ?? 0)); ?></h3>
                <p class="card-text">Available plans</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Active Members</h6>
                <h3 class="card-title"><?php echo number_format((int)($summary['active_members'] ?? 0)); ?></h3>
                <p class="card-text">Current subscribers</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Total Members</h6>
                <h3 class="card-title"><?php echo number_format((int)($summary['total_members'] ?? 0)); ?></h3>
                <p class="card-text">All time members</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Expired Members</h6>
                <h3 class="card-title"><?php echo number_format((int)($summary['expired_members'] ?? 0)); ?></h3>
                <p class="card-text">Renewal opportunities</p>
            </div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <form method="GET" class="filter-form flex-grow-1 me-3">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by name or description" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="form-group col-md-3">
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
            
            <a href="add_membership.php" class="btn btn-success">
                <i class="fas fa-plus"></i>
                Add Membership
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Duration</th>
                    <th>Price</th>
                    <th>Total Members</th>
                    <th>Active Members</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($memberships)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No memberships found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($memberships as $membership): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($membership['name']); ?></td>
                            <td><?php echo htmlspecialchars($membership['description']); ?></td>
                            <td><?php echo $membership['duration']; ?> months</td>
                            <td>$<?php echo number_format((float)$membership['price'], 2); ?></td>
                            <td><?php echo number_format((int)$membership['total_members']); ?></td>
                            <td><?php echo number_format((int)$membership['active_members']); ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="edit_membership.php?id=<?php echo $membership['membership_id']; ?>" 
                                       class="btn btn-sm btn-primary" title="Edit Membership">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" class="d-inline" 
                                          onsubmit="return confirm('Are you sure you want to delete this membership?');">
                                        <input type="hidden" name="membership_id" 
                                               value="<?php echo $membership['membership_id']; ?>">
                                        <button type="submit" name="delete_membership" 
                                                class="btn btn-sm btn-danger" title="Delete Membership">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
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