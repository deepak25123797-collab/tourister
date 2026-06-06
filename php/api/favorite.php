<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../favourite.php';

// Instantiate classes
$favourite = new Favourite($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (!is_user_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$action = $_POST['action'] ?? '';
$dest_id = $_POST['dest_id'] ?? 0;

if ($action === 'toggle' && $dest_id > 0) {
    $is_fav = $favourite->is_favourite($_SESSION['user_id'], $dest_id);
    
    if ($is_fav) {
        $favourite->remove($_SESSION['user_id'], $dest_id);
        echo json_encode([
            'success' => true,
            'message' => 'Removed from favorites',
            'is_favorite' => false
        ]);
    } else {
        $result = $favourite->add($_SESSION['user_id'], $dest_id);
        echo json_encode([
            'success' => true,
            'message' => 'Added to favorites',
            'is_favorite' => true
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
