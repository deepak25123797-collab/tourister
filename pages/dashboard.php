<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/user.php';
require_once '../php/review.php';

// Instantiate classes
$user = new User($GLOBALS['conn']);
$review = new Review($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (!is_user_logged_in()) {
    redirect(SITE_URL . 'pages/login.php');
}

$user_data = $user->get_by_id($_SESSION['user_id']);
$stats = $user->get_statistics($_SESSION['user_id']);

// Get user reviews
$user_reviews_query = "SELECT r.*, d.name as destination_name FROM reviews r 
                       JOIN destinations d ON r.destination_id = d.id 
                       WHERE r.user_id = ? 
                       ORDER BY r.created_at DESC 
                       LIMIT 5";
$stmt = $GLOBALS['conn']->prepare($user_reviews_query);
if (!$stmt) {
    die("Prepare failed: " . $GLOBALS['conn']->error);
}
$stmt->bind_param("i", $_SESSION['user_id']);
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}
$user_reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Tourister</title>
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
                    <div class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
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
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>

            <!-- Statistics -->
            <div class="grid grid-2" style="margin-bottom: 24px;">
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
                    <div style="font-size: 32px; font-weight: 600; margin-bottom: 4px;"><?php echo $stats['favourites']; ?></div>
                    <div style="font-size: 14px; opacity: 0.9;">
                        <i class="fas fa-heart"></i> Favorites
                    </div>
                </div>
                <div class="card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 20px; text-align: center;">
                    <div style="font-size: 32px; font-weight: 600; margin-bottom: 4px;"><?php echo $stats['reviews']; ?></div>
                    <div style="font-size: 14px; opacity: 0.9;">
                        <i class="fas fa-star"></i> Reviews
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="grid grid-2" style="margin-bottom: 24px;">
                <a href="<?php echo SITE_URL; ?>pages/destinations.php" class="card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-compass" style="font-size: 28px; color: var(--primary-color); margin-bottom: 8px; display: block;"></i>
                    <h4>Explore</h4>
                    <p style="color: #666; font-size: 12px;">Browse all destinations</p>
                </a>
                <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-heart" style="font-size: 28px; color: var(--secondary-color); margin-bottom: 8px; display: block;"></i>
                    <h4>Favorites</h4>
                    <p style="color: #666; font-size: 12px;">Your saved places</p>
                </a>
                <a href="<?php echo SITE_URL; ?>pages/search.php" class="card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-search" style="font-size: 28px; color: #FFC107; margin-bottom: 8px; display: block;"></i>
                    <h4>Search</h4>
                    <p style="color: #666; font-size: 12px;">Find destinations</p>
                </a>
                <a href="<?php echo SITE_URL; ?>pages/profile.php" class="card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-user-circle" style="font-size: 28px; color: #4CAF50; margin-bottom: 8px; display: block;"></i>
                    <h4>Profile</h4>
                    <p style="color: #666; font-size: 12px;">Edit your profile</p>
                </a>
            </div>

            <!-- Recent Reviews -->
            <?php if (count($user_reviews) > 0): ?>
                <div class="card" style="margin-bottom: 24px;">
                    <div class="card-header">
                        <i class="fas fa-star"></i> Your Recent Reviews
                    </div>
                    <div class="card-body">
                        <?php foreach ($user_reviews as $rev): ?>
                            <div style="padding-bottom: 12px; border-bottom: 1px solid var(--border-color); margin-bottom: 12px;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                                    <h4 style="margin: 0;"><?php echo htmlspecialchars($rev['destination_name']); ?></h4>
                                    <div style="font-weight: 600; color: var(--warning-color);">★ <?php echo $rev['rating']; ?>/5</div>
                                </div>
                                <p style="color: #666; font-size: 12px; margin-bottom: 8px;">
                                    <?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                                </p>
                                <p style="font-size: 13px;"><?php echo htmlspecialchars(substr($rev['review_text'], 0, 100)); ?>...</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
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
