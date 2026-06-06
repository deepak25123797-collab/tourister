<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/user.php';

// Instantiate classes
$user = new User($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (!is_user_logged_in()) {
    redirect(SITE_URL . 'pages/login.php');
}

$user_data = $user->get_by_id($_SESSION['user_id']);
if (!$user_data) {
    die("Error: User data not found");
}
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST received with action: " . ($_POST['action'] ?? 'none'));
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            $name = sanitize($_POST['name'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');
            $address = sanitize($_POST['address'] ?? '');
            
            if (empty($name)) {
                $error = "Name is required";
            } else {
                $result = $user->update_profile($_SESSION['user_id'], $name, $phone, $address);
                if ($result['success']) {
                    $success = $result['message'];
                    // Refresh user data
                    $user_data = $user->get_by_id($_SESSION['user_id']);
                } else {
                    $error = $result['message'];
                }
            }
        }
        elseif ($_POST['action'] === 'change_password') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $result = $user->update_password($_SESSION['user_id'], $current_password, $new_password, $confirm_password);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
        elseif ($_POST['action'] === 'upload_image' && isset($_FILES['profile_image'])) {
            $result = $user->upload_profile_image($_SESSION['user_id'], $_FILES['profile_image']);
            if ($result['success']) {
                $success = $result['message'];
                $user_data = $user->get_by_id($_SESSION['user_id']);
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Tourister</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="appbar">
        <a href="<?php echo SITE_URL; ?>index.php" class="appbar-logo">
            <i class="fas fa-map"></i> Tourister
        </a>
        <div class="appbar-actions">
            <a href="<?php echo SITE_URL; ?>pages/search.php" class="appbar-icon"><i class="fas fa-search"></i></a>
            <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="appbar-icon"><i class="fas fa-heart"></i></a>
            <a href="<?php echo SITE_URL; ?>pages/profile.php" class="appbar-icon"><i class="fas fa-user"></i></a>
            <button class="menu-btn"><i class="fas fa-bars"></i></button>
        </div>
    </div>

    <div class="drawer">
        <div class="drawer-header">
            <button class="drawer-close"><i class="fas fa-times"></i></button>
            <div class="drawer-user-info">
                <div class="drawer-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                <div>
                    <div class="text-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                </div>
            </div>
        </div>
        <ul class="drawer-menu">
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>index.php" class="drawer-menu-link"><i class="fas fa-home"></i> Home</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/destinations.php" class="drawer-menu-link"><i class="fas fa-compass"></i> All Destinations</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/search.php" class="drawer-menu-link"><i class="fas fa-search"></i> Search</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/favorites.php" class="drawer-menu-link"><i class="fas fa-heart"></i> My Favorites</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/dashboard.php" class="drawer-menu-link"><i class="fas fa-chart-bar"></i> Dashboard</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/profile.php" class="drawer-menu-link"><i class="fas fa-user-cog"></i> Profile</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>php/logout.php" class="drawer-menu-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="overlay"></div>

    <div class="content-wrapper">
        <div class="container">
            <h1 style="margin-top: 16px; margin-bottom: 24px;">My Profile</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <!-- Debug: Show if form was received -->
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <div class="alert alert-info">Form submitted. Action: <?php echo htmlspecialchars($_POST['action'] ?? 'none'); ?></div>
            <?php endif; ?>

            <!-- Profile Picture -->
            <div class="card" style="margin-bottom: 24px; text-align: center;">
                <div class="card-body">
                    <div style="margin-bottom: 16px;">
                        <?php if ($user_data['profile_image']): ?>
                            <img src="<?php echo SITE_URL; ?>assets/images/<?php echo htmlspecialchars($user_data['profile_image']); ?>" 
                                 alt="Profile" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 80px; height: 80px; border-radius: 50%; background-color: var(--primary-color); color: white; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 600; margin: 0 auto;">
                                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <form id="profileImageForm" method="POST" enctype="multipart/form-data" style="margin-bottom: 0;">
                        <input type="hidden" name="action" value="upload_image">
                        <div class="form-group" style="display:none;">
                            <input type="file" id="profileImageInput" name="profile_image" accept="image/*">
                        </div>
                        <button type="button" id="uploadPhotoBtn" class="btn btn-small btn-primary">
                            <i class="fas fa-upload"></i> Upload Photo
                        </button>
                    </form>
                </div>
            </div>

            <!-- Update Profile Form -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <i class="fas fa-user-edit"></i> Personal Information
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($user_data['name']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="email">Email (Read-only)</label>
                            <input type="email" id="email" disabled value="<?php echo htmlspecialchars($user_data['email']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($user_data['address'] ?? ''); ?>">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password Form -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <i class="fas fa-lock"></i> Change Password
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required placeholder="At least 6 characters">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-key"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- Account Info -->
            <!-- Logout Button -->
            <a href="<?php echo SITE_URL; ?>php/logout.php" class="btn btn-secondary" style="width: 100%; text-align: center;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="bottom-nav">
        <a href="<?php echo SITE_URL; ?>index.php" class="nav-item">
            <i class="nav-item-icon fas fa-home"></i>
            <span class="nav-item-label">Home</span>
        </a>
        <a href="<?php echo SITE_URL; ?>pages/destinations.php" class="nav-item">
            <i class="nav-item-icon fas fa-compass"></i>
            <span class="nav-item-label">Explore</span>
        </a>
        <a href="<?php echo SITE_URL; ?>pages/search.php" class="nav-item">
            <i class="nav-item-icon fas fa-search"></i>
            <span class="nav-item-label">Search</span>
        </a>
        <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="nav-item">
            <i class="nav-item-icon fas fa-heart"></i>
            <span class="nav-item-label">Favorites</span>
        </a>
        <a href="<?php echo SITE_URL; ?>pages/dashboard.php" class="nav-item active">
            <i class="nav-item-icon fas fa-user"></i>
            <span class="nav-item-label">Profile</span>
        </a>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
