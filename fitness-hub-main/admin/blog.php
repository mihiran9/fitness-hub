<?php
$page_title = "Blog Management";
require_once 'includes/header.php';
require_once '../includes/config.php';

// Initialize variables
$error_message = '';
$success_message = '';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$sort = $_GET['sort'] ?? 'date_desc';
$params = []; // Initialize params array

// Handle post status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $post_id = (int)$_POST['post_id'];
        $new_status = $_POST['new_status'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update post status
        $stmt = $pdo->prepare("
            UPDATE blog_posts 
            SET status = ?, updated_at = NOW()
            WHERE post_id = ?
        ");
        $stmt->execute([$new_status, $post_id]);
        
        $pdo->commit();
        $success_message = "Post status updated successfully!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

// Build SQL query
$sql = "
    SELECT b.*,
           u.first_name as author_name
    FROM blog_posts b
    LEFT JOIN users u ON b.author_id = u.user_id
    WHERE 1=1
";

// Add search condition
if ($search) {
    $sql .= " AND (b.title LIKE ? OR b.content LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
}

// Add status filter
if ($status !== 'all') {
    $sql .= " AND b.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY b.created_at DESC";

// Get blog summary
$summary_sql = "
    SELECT 
        COUNT(DISTINCT b.post_id) as total_posts,
        COUNT(DISTINCT b.author_id) as total_authors,
        COUNT(DISTINCT CASE WHEN b.status = 'published' THEN b.post_id END) as published_posts,
        COUNT(DISTINCT CASE WHEN b.status = 'draft' THEN b.post_id END) as draft_posts
    FROM blog_posts b
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get blog summary
    $stmt = $pdo->query($summary_sql);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
    $posts = [];
    $summary = [
        'total_posts' => 0,
        'total_authors' => 0,
        'published_posts' => 0,
        'draft_posts' => 0
    ];
}

// Status options
$status_options = [
    'draft' => 'Draft',
    'published' => 'Published'
];
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-blog"></i>
        Blog Management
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
                <h6 class="card-subtitle mb-2">Total Posts</h6>
                <h3 class="card-title"><?php echo number_format($summary['total_posts']); ?></h3>
                <p class="card-text"><?php echo number_format($summary['total_authors']); ?> authors</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Published Posts</h6>
                <h3 class="card-title"><?php echo number_format($summary['published_posts']); ?></h3>
                <p class="card-text">Currently live</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Draft Posts</h6>
                <h3 class="card-title"><?php echo number_format($summary['draft_posts']); ?></h3>
                <p class="card-text">In progress</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-subtitle mb-2">Publication Rate</h6>
                <h3 class="card-title"><?php 
                    echo $summary['total_posts'] > 0 
                        ? number_format(($summary['published_posts'] / $summary['total_posts']) * 100, 1) . '%'
                        : '0%';
                ?></h3>
                <p class="card-text">Published content</p>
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
                           placeholder="Search by title or content" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group col-md-3">
                    <select name="status" class="form-control">
                        <option value="all">All Status</option>
                        <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                    </select>
                </div>
                
                <div class="form-group col-md-3">
                    <select name="sort" class="form-control">
                        <option value="date_desc" <?php echo $sort === 'date_desc' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="date_asc" <?php echo $sort === 'date_asc' ? 'selected' : ''; ?>>Oldest First</option>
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
                    <th>Title</th>
                    <th>Author</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posts)): ?>
                    <tr>
                        <td colspan="5" class="text-center">No blog posts found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td>
                                <a href="view_post.php?id=<?php echo $post['post_id']; ?>" class="text-primary">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($post['created_at'])); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $post['status'] === 'published' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($post['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" 
                                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        Actions
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="edit_post.php?id=<?php echo $post['post_id']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a class="dropdown-item" href="view_post.php?id=<?php echo $post['post_id']; ?>">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this post?');">
                                            <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                            <button type="submit" name="delete_post" class="dropdown-item text-danger">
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

<style>
.dropdown-item-form {
    margin: 0;
    padding: 0;
}

.dropdown-item-form button {
    background: none;
    border: none;
    width: 100%;
    text-align: left;
    padding: .25rem 1.5rem;
    color: #212529;
}

.dropdown-item-form button:hover {
    background-color: #f8f9fa;
    color: #16181b;
}
</style>

<?php require_once 'includes/footer.php'; ?> 