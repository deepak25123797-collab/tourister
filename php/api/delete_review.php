<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../review.php';

// Instantiate classes
$review = new Review($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!is_user_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please login to delete reviews']);
    exit;
}

$review_id = isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0;
if (!$review_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid review ID']);
    exit;
}

// Check if review belongs to current user
$check_query = "SELECT user_id FROM reviews WHERE id = ?";
$stmt = $GLOBALS['conn']->prepare($check_query);
$stmt->bind_param("i", $review_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result || $result['user_id'] != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'You can only delete your own reviews']);
    exit;
}

// Delete the review
if ($review->delete($review_id)) {
    echo json_encode(['success' => true, 'message' => 'Review deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete review']);
}
?>
