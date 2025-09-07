<?php
require_once '../includes/config.php';

// Admin credentials
$admin_username = 'admin';
$admin_password = 'admin123';
$admin_email = 'admin@pulsefitness.com';
$admin_first_name = 'Admin';
$admin_last_name = 'User';

try {
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$admin_username]);
    $admin_exists = $stmt->fetchColumn();

    if (!$admin_exists) {
        // Hash password
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

        // Insert admin user
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, first_name, last_name, role) VALUES (?, ?, ?, ?, ?, 'admin')");
        $stmt->execute([$admin_username, $hashed_password, $admin_email, $admin_first_name, $admin_last_name]);

        echo "Admin user created successfully!<br>";
        echo "Username: " . $admin_username . "<br>";
        echo "Password: " . $admin_password . "<br>";
    } else {
        echo "Admin user already exists!<br>";
        echo "Username: " . $admin_username . "<br>";
        echo "Password: " . $admin_password . "<br>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 