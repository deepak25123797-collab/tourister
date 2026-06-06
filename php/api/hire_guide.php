<?php
header('Content-Type: application/json');
require_once '../config.php';

// Simple API to create a booking for a guide
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$guide_id = isset($_POST['guide_id']) ? (int)$_POST['guide_id'] : 0;
$destination_id = isset($_POST['destination_id']) ? (int)$_POST['destination_id'] : 0;
$user_name = isset($_POST['user_name']) ? sanitize($_POST['user_name']) : '';
$user_email = isset($_POST['user_email']) ? sanitize($_POST['user_email']) : '';
$message = isset($_POST['message']) ? sanitize($_POST['message']) : '';

if (!$guide_id || !$destination_id || !$user_name || !$user_email) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Simple validation
if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email']);
    exit;
}

// Ensure bookings table exists
$res = $conn->query("SHOW TABLES LIKE 'bookings'");
if (!($res && $res->num_rows > 0)) {
    // Create bookings table directly if it doesn't exist
    $create_table_sql = "CREATE TABLE IF NOT EXISTS bookings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        guide_id INT NOT NULL,
        destination_id INT NOT NULL,
        user_name VARCHAR(150) NOT NULL,
        user_email VARCHAR(150) NOT NULL,
        message TEXT,
        status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_guide (guide_id),
        INDEX idx_destination (destination_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!$conn->query($create_table_sql)) {
        $dbErr = $conn->error ?: 'unknown';
        echo json_encode(['success' => false, 'message' => 'Bookings table not available and creation failed: ' . $dbErr]);
        exit;
    }
}

require_once __DIR__ . '/../booking.php';
$bk = new Booking($conn);
$booking_id = $bk->add($guide_id, $destination_id, $user_name, $user_email, $message);
if ($booking_id === false) {
    $bkErr = $bk->getLastError();
    // Attempt fallback: create a simplified bookings table without FK constraints
    $fallback_sql = "CREATE TABLE IF NOT EXISTS bookings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        guide_id INT NOT NULL,
        destination_id INT NOT NULL,
        user_name VARCHAR(150) NOT NULL,
        user_email VARCHAR(150) NOT NULL,
        message TEXT,
        status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    if ($conn->query($fallback_sql)) {
        // try again
        $booking_id = $bk->add($guide_id, $destination_id, $user_name, $user_email, $message);
        if ($booking_id === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to create booking after fallback: ' . $bk->getLastError()]);
            exit;
        }
    } else {
        $dbErr = $conn->error ?: 'unknown';
        echo json_encode(['success' => false, 'message' => 'Bookings table not available and fallback creation failed: ' . $dbErr]);
        exit;
    }
}

$booking_id = (int)$booking_id;
// Send email to site admin if configured
if (defined('SITE_ADMIN_EMAIL') && filter_var(SITE_ADMIN_EMAIL, FILTER_VALIDATE_EMAIL)) {
    $subject = "New guide booking (#$booking_id)";
    $body = "A new booking has been created:\n\nBooking ID: $booking_id\nGuide ID: $guide_id\nDestination ID: $destination_id\nUser: $user_name <$user_email>\nMessage: $message\n\nVisit admin panel to manage bookings.";
    @mail(SITE_ADMIN_EMAIL, $subject, $body);
}

// Send email to guide if email exists
$gRes = $conn->query("SELECT email, name FROM guides WHERE id = " . intval($guide_id));
if ($gRes && $guideInfo = $gRes->fetch_assoc()) {
    if (!empty($guideInfo['email']) && filter_var($guideInfo['email'], FILTER_VALIDATE_EMAIL)) {
        $subject = "You have a new booking request (#$booking_id)";
        $body = "Hello " . $guideInfo['name'] . ",\n\nYou have received a new booking request:\n\nBooking ID: $booking_id\nDestination ID: $destination_id\nUser: $user_name <$user_email>\nMessage: $message\n\nPlease log in to the admin panel to confirm or decline.";
        @mail($guideInfo['email'], $subject, $body);
    }
}

echo json_encode(['success' => true, 'message' => 'Booking request submitted', 'booking_id' => $booking_id]);
?>