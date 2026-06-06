<?php
header('Content-Type: application/json');
require_once '../config.php';

// Simple API to cancel a guide booking
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$user_email = isset($_POST['user_email']) ? sanitize($_POST['user_email']) : '';

if (!$booking_id || !$user_email) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

require_once __DIR__ . '/../booking.php';
$bk = new Booking($conn);

// Get booking details to verify ownership
$booking = $bk->get($booking_id);
if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit;
}

// Verify the user email matches
if ($booking['user_email'] !== $user_email) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Verify booking is pending or confirmed
if ($booking['status'] !== 'pending' && $booking['status'] !== 'confirmed') {
    echo json_encode(['success' => false, 'message' => 'Can only cancel pending or confirmed bookings']);
    exit;
}

// Update booking status to cancelled
if ($bk->update_status($booking_id, 'cancelled')) {
    echo json_encode(['success' => true, 'message' => 'Guide booking cancelled successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to cancel booking: ' . $bk->getLastError()]);
}
?>
