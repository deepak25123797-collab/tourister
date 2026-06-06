<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/auth.php';

// Instantiate classes
$auth = new Auth($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (is_user_logged_in()) {
    redirect(SITE_URL . 'index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $result = $auth->login($email, $password);
        if ($result['success']) {
            // Debug: Check if session is set
            if (isset($_SESSION['user_id'])) {
                // Use both header redirect and JavaScript redirect for better compatibility
                header("Location: " . SITE_URL . "pages/dashboard.php");
                echo "<script>window.location.href='" . SITE_URL . "pages/dashboard.php';</script>";
                exit();
            } else {
                $error = "Session not created";
            }
        } else {
            $error = $result['message'];
        }
    } else {
        $error = "Email and password are required";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tourister</title>
    <?php if (isset($_SESSION['user_id'])): ?>
        <meta http-equiv="refresh" content="0; url=<?php echo SITE_URL; ?>pages/dashboard.php">
    <?php endif; ?>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="appbar">
        <a href="../index.php" class="appbar-logo">
            <i class="fas fa-map"></i> Tourister
        </a>
    </div>

    <div class="content-wrapper" style="display: flex; align-items: center; justify-content: center; padding: 40px 16px;">
        <div class="card" style="width: 100%; max-width: 400px;">
            <div class="card-body">
                <h1 style="text-align: center; margin-bottom: 24px;">Login to Tourister</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required placeholder="your@email.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 16px;">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <div style="text-align: center; color: #666; font-size: 14px;">
                    Don't have an account? 
                    <a href="<?php echo SITE_URL; ?>pages/register.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">Register here</a>
                </div>

                <hr style="margin: 16px 0;">

                <div style="text-align: center; font-size: 12px; color: #999;">
                    <p>Admin? <a href="<?php echo SITE_URL; ?>pages/admin/login.php" style="color: var(--primary-color); text-decoration: none;">Login here</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
