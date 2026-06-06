<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'tourister_db';

// Create connection (without selecting database first)
$conn = new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read the database.sql file
$sql_file = __DIR__ . '/database.sql';
if (!file_exists($sql_file)) {
    die("database.sql file not found!");
}

$sql_content = file_get_contents($sql_file);

// Remove SQL comments (-- style)
$sql_content = preg_replace('/--.*$/m', '', $sql_content);
// Remove /* */ style comments
$sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);

// Split SQL statements and execute them
$statements = explode(';', $sql_content);

$executed = 0;
$errors = [];

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        if (!$conn->query($statement)) {
            $errors[] = $conn->error;
        } else {
            $executed++;
        }
    }
}

$conn->close();

// Now insert test data
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Insert admin user
$admin_password_hash = '$2y$10$pWrbsTEDTsYn/FmVLCwHBOtXXvj6AFPmmEj.dgUQbPd1qLuiw9Hpu'; // admin123
$admin_insert = "INSERT INTO admin (username, email, password, role, is_active) VALUES ('admin', 'admin@tourister.com', ?, 'superadmin', TRUE) ON DUPLICATE KEY UPDATE password=VALUES(password)";
$stmt = $conn->prepare($admin_insert);
$stmt->bind_param("s", $admin_password_hash);
$stmt->execute();
$stmt->close();

// Insert test users
$user1_password = 'test123'; // Use known password
$user1_password_hash = password_hash($user1_password, PASSWORD_BCRYPT);
$user1_insert = "INSERT INTO users (name, email, password, is_active) VALUES ('Test User 1', 'test1@gmail.com', ?, TRUE) ON DUPLICATE KEY UPDATE password=VALUES(password)";
$stmt = $conn->prepare($user1_insert);
$stmt->bind_param("s", $user1_password_hash);
$stmt->execute();
$stmt->close();

$user2_password = 'test456'; // Use known password
$user2_password_hash = password_hash($user2_password, PASSWORD_BCRYPT);
$user2_insert = "INSERT INTO users (name, email, password, is_active) VALUES ('Test User 2', 'test2@gmail.com', ?, TRUE) ON DUPLICATE KEY UPDATE password=VALUES(password)";
$stmt = $conn->prepare($user2_insert);
$stmt->bind_param("s", $user2_password_hash);
$stmt->execute();
$stmt->close();

$conn->close();

echo "<h2>Database Setup Completed!</h2>";
echo "<p>Executed: " . $executed . " SQL statements</p>";

if (count($errors) > 0) {
    echo "<h3>Warnings/Errors:</h3>";
    echo "<pre>";
    print_r($errors);
    echo "</pre>";
} else {
    echo "<p><strong>All tables created successfully!</strong></p>";
}

echo "<h3>Test Credentials:</h3>";
echo "<h4>Admin:</h4>";
echo "<p><strong>Email:</strong> admin@tourister.com<br><strong>Password:</strong> admin123</p>";
echo "<h4>Regular Users:</h4>";
echo "<p><strong>Email:</strong> test1@gmail.com<br><strong>Password:</strong> test123</p>";
echo "<p><strong>Email:</strong> test2@gmail.com<br><strong>Password:</strong> test456</p>";
?>
