<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../booking.php';

// Instantiate classes
$booking = new Booking($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!is_user_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$guide_id = isset($_GET['guide_id']) ? (int)$_GET['guide_id'] : 0;
if (!$guide_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid guide ID']);
    exit;
}

$booking = new Booking($GLOBALS['conn']);
$booking_status = $booking->get_by_email_and_guide($_SESSION['user_email'], $guide_id);

if ($booking_status) {
    echo json_encode([
        'success' => true, 
        'has_booking' => true,
        'status' => $booking_status['status'],
        'booking_id' => $booking_status['id']
    ]);
} else {
    echo json_encode([
        'success' => true,
        'has_booking' => false,
        'status' => null
    ]);
}
?>
