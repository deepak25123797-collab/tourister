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
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $result = $auth->register($name, $email, $password, $confirm_password);
    if ($result['success']) {
        $success = $result['message'];
        // Redirect after 2 seconds
        header("Refresh: 2; url=" . SITE_URL . "pages/login.php");
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Tourister</title>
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
                <h1 style="text-align: center; margin-bottom: 24px;">Create Account</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <p style="text-align: center; color: #666; font-size: 14px;">Redirecting to login...</p>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" required placeholder="Your full name">
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required placeholder="your@email.com">
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required placeholder="At least 6 characters">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm password">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 16px;">
                            <i class="fas fa-user-plus"></i> Register
                        </button>
                    </form>

                    <div style="text-align: center; color: #666; font-size: 14px;">
                        Already have an account? 
                        <a href="<?php echo SITE_URL; ?>pages/login.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">Login here</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
