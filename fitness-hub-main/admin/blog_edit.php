<?php
$page_title = "Edit Blog Post - Pulse Fitness Hub";
require_once '../includes/config.php';
require_once '../includes/header.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$success = $error = '';
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$post_id) {
    header("Location: blog.php");
    exit();
}

try {
    // Fetch blog post
    $stmt = $pdo->prepare("
        SELECT * FROM blog_posts 
        WHERE id = ?
    ");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();

    if (!$post) {
        header("Location: blog.php");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $category = trim($_POST['category']);
        $status = $_POST['status'];
        $current_image = $post['image'];

        // Validate input
        if (empty($title) || empty($content) || empty($category)) {
            $error = "Please fill in all required fields.";
        } else {
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($_FILES['image']['type'], $allowed_types)) {
                    throw new Exception("Invalid file type. Only JPG, PNG, and GIF are allowed.");
                }

                if ($_FILES['image']['size'] > $max_size) {
                    throw new Exception("File size too large. Maximum size is 5MB.");
                }

                $upload_dir = '../uploads/blog/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image = uniqid() . '.' . $file_extension;
                $target_path = $upload_dir . $image;

                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                    throw new Exception("Failed to upload image.");
                }

                // Delete old image if exists
                if ($current_image && file_exists($upload_dir . $current_image)) {
                    unlink($upload_dir . $current_image);
                }

                $current_image = $image;
            }

            // Update blog post
            $stmt = $pdo->prepare("
                UPDATE blog_posts 
                SET title = ?, content = ?, category = ?, image = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$title, $content, $category, $current_image, $status, $post_id]);

            $success = "Blog post updated successfully!";
            
            // Refresh post data
            $stmt = $pdo->prepare("
                SELECT * FROM blog_posts 
                WHERE id = ?
            ");
            $stmt->execute([$post_id]);
            $post = $stmt->fetch();
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Edit Blog Post</h1>
        <a href="blog.php" class="btn btn-outline-secondary">Back to Blog Management</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="title" class="form-label">Title *</label>
                    <input type="text" class="form-control" id="title" name="title" 
                           value="<?php echo htmlspecialchars($post['title']); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="content" class="form-label">Content *</label>
                    <textarea class="form-control" id="content" name="content" rows="10" 
                              required><?php echo htmlspecialchars($post['content']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="category" class="form-label">Category *</label>
                    <input type="text" class="form-control" id="category" name="category" 
                           value="<?php echo htmlspecialchars($post['category']); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="image" class="form-label">Featured Image</label>
                    <?php if ($post['image']): ?>
                        <div class="mb-2">
                            <img src="../uploads/blog/<?php echo htmlspecialchars($post['image']); ?>" 
                                 alt="Current featured image" class="img-thumbnail" style="max-height: 200px;">
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <div class="form-text">Maximum file size: 5MB. Allowed types: JPG, PNG, GIF</div>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label">Status *</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="draft" <?php echo $post['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="published" <?php echo $post['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
                    </select>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Update Blog Post</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?> 