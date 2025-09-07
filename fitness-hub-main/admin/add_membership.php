<?php
$page_title = "Add New Membership";
require_once 'includes/header.php';
require_once '../includes/config.php';

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = (float)$_POST['price'];
        $duration = (int)$_POST['duration'];
        $features = trim($_POST['features']);
        $status = $_POST['status'];

        // Validate input
        if (empty($name) || empty($description) || $price <= 0 || $duration <= 0) {
            throw new Exception("Please fill in all required fields with valid values.");
        }

        // Insert new membership
        $stmt = $pdo->prepare("
            INSERT INTO memberships (name, description, price, duration, features, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");

        $stmt->execute([$name, $description, $price, $duration, $features]);
        
        $success_message = "Membership plan created successfully!";
        
        // Redirect to memberships page after 2 seconds
        header("refresh:2;url=memberships.php");
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-plus-circle"></i>
        Add New Membership
    </h1>
</div>

<div class="content-card">
    <div class="card-body">
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <form method="POST" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="name">Membership Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                        <div class="invalid-feedback">Please enter a membership name.</div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="description">Description *</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        <div class="invalid-feedback">Please enter a description.</div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="features">Features</label>
                        <textarea class="form-control" id="features" name="features" rows="3"></textarea>
                        <small class="form-text text-muted">Enter each feature on a new line.</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="price">Price ($) *</label>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                        <div class="invalid-feedback">Please enter a valid price.</div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="duration">Duration (months) *</label>
                        <input type="number" class="form-control" id="duration" name="duration" min="1" required>
                        <div class="invalid-feedback">Please enter a valid duration.</div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="status">Status *</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <div class="invalid-feedback">Please select a status.</div>
                    </div>
                </div>
            </div>

            <div class="form-group mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Create Membership
                </button>
                <a href="memberships.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?> 