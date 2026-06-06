<?php
require_once '../../php/config.php';
require_once '../../php/auth.php';

// Check if already logged in
if (is_admin_logged_in()) {
    header("Location: " . SITE_URL . 'pages/admin/dashboard.php');
    exit();
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } else {
        // Use prepared statement to avoid SQL injection
        $query = "SELECT id, username, email, role, password, is_active FROM admin WHERE username = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            
            // Check if admin is active
            if ($admin['is_active'] != 1) {
                $error = 'Admin account is not active';
            } else {
                // Verify password using bcrypt
                if (password_verify($password, $admin['password'])) {
                    // Login successful
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_role'] = $admin['role'];
                    $_SESSION['last_activity'] = time();
                    
                    // Redirect to dashboard
                    header("Location: " . SITE_URL . 'pages/admin/dashboard.php');
                    exit();
                } else {
                    $error = 'Invalid password';
                }
            }
        } else {
            $error = 'Admin username not found';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Tourister</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; min-height: 100vh;">
    <div class="card" style="width: 100%; max-width: 400px; margin: 20px;">
        <div class="card-body">
            <div style="text-align: center; margin-bottom: 24px;">
                <img src="../../assets/images/logo.png" alt="Tourister Logo" style="height: 90px; width: auto; margin-bottom: 16px;">
                <h2 style="color: var(--primary-color);">Admin Panel</h2>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" onsubmit="return validateForm()">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="admin" value="<?php echo htmlspecialchars($username); ?>" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 14px;">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter password" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 14px;">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 16px; padding: 12px; font-size: 16px; cursor: pointer;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <hr style="margin: 16px 0;">

            <div style="text-align: center; font-size: 12px; color: #666;">
                <p>Default Admin:</p>
                <p><strong>Username:</strong> admin</p>
                <p><strong>Password:</strong> (check database)</p>
                <p style="margin-top: 12px; font-size: 11px; color: #999;">
                    <a href="../../index.php" style="color: var(--primary-color); text-decoration: none;">Back to Home</a>
                </p>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        function validateForm() {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username) {
                alert('Please enter username');
                return false;
            }
            if (!password) {
                alert('Please enter password');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
