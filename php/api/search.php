<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../destination.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$q = $_GET['q'] ?? '';

if (strlen($q) < 2) {
    echo json_encode(['success' => false, 'results' => []]);
    exit;
}

$results = $destination->search($q);
echo json_encode(['success' => true, 'results' => $results]);
?>
