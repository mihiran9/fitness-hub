<?php
$page_title = "Manage Users";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

try {
    // Base query
    $query = "SELECT 
                u.user_id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                u.role,
                u.created_at,
                up.profile_id,
                up.height,
                up.weight,
                up.fitness_goals,
                up.medical_conditions,
                up.emergency_contact
              FROM users u 
              LEFT JOIN user_profiles up ON u.user_id = up.user_id 
              WHERE u.role = 'user'
              ORDER BY u.created_at DESC";
    
    // Debug the query
    error_log("SQL Query: " . $query);
    
    $count_query = "SELECT COUNT(*) FROM users u WHERE u.role = 'user'";
    $params = [];

    // Add search condition
    if (!empty($search)) {
        $query = "SELECT 
                    u.user_id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.phone,
                    u.role,
                    u.created_at,
                    up.profile_id,
                    up.height,
                    up.weight,
                    up.fitness_goals,
                    up.medical_conditions,
                    up.emergency_contact
                  FROM users u 
                  LEFT JOIN user_profiles up ON u.user_id = up.user_id 
                  WHERE u.role = 'user'
                  AND (u.first_name LIKE ? 
                       OR u.last_name LIKE ? 
                       OR u.email LIKE ? 
                       OR u.phone LIKE ? 
                       OR up.fitness_goals LIKE ? 
                       OR up.medical_conditions LIKE ? 
                       OR up.emergency_contact LIKE ?)
                  ORDER BY u.created_at DESC";
        
        $count_query = "SELECT COUNT(*) 
                        FROM users u 
                        LEFT JOIN user_profiles up ON u.user_id = up.user_id 
                        WHERE u.role = 'user'
                        AND (u.first_name LIKE ? 
                             OR u.last_name LIKE ? 
                             OR u.email LIKE ? 
                             OR u.phone LIKE ? 
                             OR up.fitness_goals LIKE ? 
                             OR up.medical_conditions LIKE ? 
                             OR up.emergency_contact LIKE ?)";
        
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, 
                                      $search_param, $search_param, $search_param]);
    }

    // Get total count
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_items = $stmt->fetchColumn();
    $total_pages = ceil($total_items / $items_per_page);

    // Add pagination
    $query .= " LIMIT $items_per_page OFFSET $offset";
    
    // Get users
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Debug output
    if (empty($users)) {
        error_log("No users found with the current query");
    } else {
        error_log("Found " . count($users) . " users");
        foreach ($users as $index => $user) {
            error_log("User $index data: " . print_r($user, true));
        }
    }

} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-users"></i>
        Manage Users
    </h1>
    <div class="action-buttons">
        <a href="add_user.php" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add New User
        </a>
    </div>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-search"></i>
            Filter Users
        </h2>
    </div>
    <form class="filters">
        <div class="filter-item">
            <input type="text" name="search" class="form-control" placeholder="Search by name or email" value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="filter-item">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
                Search
            </button>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Height</th>
                    <th>Weight</th>
                    <th>Fitness Goals</th>
                    <th>Medical Conditions</th>
                    <th>Emergency Contact</th>
                    <th>Join Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                            <td><?php echo $user['height'] !== null ? htmlspecialchars($user['height']) . ' cm' : 'N/A'; ?></td>
                            <td><?php echo $user['weight'] !== null ? htmlspecialchars($user['weight']) . ' kg' : 'N/A'; ?></td>
                            <td><?php echo !empty($user['fitness_goals']) ? htmlspecialchars($user['fitness_goals']) : 'N/A'; ?></td>
                            <td><?php echo !empty($user['medical_conditions']) ? htmlspecialchars($user['medical_conditions']) : 'N/A'; ?></td>
                            <td><?php echo !empty($user['emergency_contact']) ? htmlspecialchars($user['emergency_contact']) : 'N/A'; ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_user.php?id=<?php echo $user['user_id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </a>
                                    <button onclick="deleteUser(<?php echo $user['user_id']; ?>)" class="btn btn-danger">
                                        <i class="fas fa-trash"></i>
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center">No users found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
                   class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user?')) {
        window.location.href = `delete_user.php?id=${userId}`;
    }
}
</script>