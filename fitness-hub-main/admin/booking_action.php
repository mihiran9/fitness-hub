<?php
require_once '../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Check if required parameters are present
if (!isset($_GET['id']) || !isset($_GET['action'])) {
    header("Location: bookings.php");
    exit();
}

$booking_id = $_GET['id'];
$action = $_GET['action'];

try {
    // Start transaction
    $pdo->beginTransaction();

    // Get current booking status
    $stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $current_status = $stmt->fetchColumn();

    if (!$current_status) {
        throw new Exception("Booking not found");
    }

    // Validate action
    if ($current_status !== 'booked') {
        throw new Exception("Can only modify bookings with 'booked' status");
    }

    // Update booking status
    $new_status = $action === 'complete' ? 'completed' : 'cancelled';
    $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $booking_id]);

    // If completing booking, update trainer's completed sessions
    if ($action === 'complete') {
        $stmt = $pdo->prepare("
            UPDATE trainer_profiles tp
            JOIN time_slots ts ON ts.trainer_id = tp.user_id
            JOIN bookings b ON b.time_slot_id = ts.id
            SET tp.completed_sessions = tp.completed_sessions + 1
            WHERE b.id = ?
        ");
        $stmt->execute([$booking_id]);
    }

    // If cancelling booking, handle payment refund if needed
    if ($action === 'cancel') {
        $stmt = $pdo->prepare("
            SELECT p.id, p.amount, p.status
            FROM payments p
            WHERE p.booking_id = ? AND p.status = 'completed'
        ");
        $stmt->execute([$booking_id]);
        $payment = $stmt->fetch();

        if ($payment) {
            // Create refund record
            $stmt = $pdo->prepare("
                INSERT INTO payments (
                    booking_id, amount, status, payment_type, 
                    payment_method, created_at
                ) VALUES (
                    ?, ?, 'completed', 'refund',
                    'system', NOW()
                )
            ");
            $stmt->execute([$booking_id, $payment['amount']]);
        }
    }

    // Commit transaction
    $pdo->commit();

    // Redirect back with success message
    header("Location: bookings.php?success=" . urlencode("Booking has been " . $new_status . " successfully"));
    exit();

} catch (Exception $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Redirect back with error message
    header("Location: bookings.php?error=" . urlencode($e->getMessage()));
    exit();
} 