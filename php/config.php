<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tourister_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Session configuration
session_start();
define('SESSION_TIMEOUT', 1800); // 30 minutes

// App configuration
define('SITE_NAME', 'Tourister');
// Dynamically generate SITE_URL to work on any server
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$script_path = dirname($_SERVER['SCRIPT_NAME']);

// Remove /pages or /php or /admin from the end if present (handle nested page structure)
while (in_array(basename($script_path), ['pages', 'php', 'admin'])) {
    $script_path = dirname($script_path);
}

$base_url = $protocol . $host . $script_path;
define('SITE_URL', $base_url . '/');
define('UPLOAD_DIR', __DIR__ . '/../assets/images/');
define('MAX_FILE_SIZE', 5242880); // 5MB

define('SITE_ADMIN_EMAIL', 'admin@tourister.com'); // change to your admin email if needed

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return $conn->real_escape_string(trim($data));
}

// Function to check if user is logged in
function is_user_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Function to check if admin is logged in
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Function to redirect
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Session timeout check
if (is_user_logged_in() || is_admin_logged_in()) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_destroy();
        redirect(SITE_URL . 'index.php');
    }
    $_SESSION['last_activity'] = time();
}

// Store connection in GLOBALS for access throughout the application
$GLOBALS['conn'] = $conn;
?>
