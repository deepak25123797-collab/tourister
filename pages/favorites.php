<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/favourite.php';

// Instantiate classes
$favourite = new Favourite($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (!is_user_logged_in()) {
    redirect(SITE_URL . 'pages/login.php');
}

$favorites = $favourite->get_user_favourites($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - Tourister</title>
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
            <h1 style="margin-top: 16px; margin-bottom: 24px;">
                <i class="fas fa-heart" style="color: var(--secondary-color);"></i> My Favorites
            </h1>

            <?php if (count($favorites) > 0): ?>
                <div class="grid grid-2">
                    <?php foreach ($favorites as $dest): ?>
                        <div class="card destination-card" onclick="window.location.href='<?php echo SITE_URL; ?>pages/destination-detail.php?id=<?php echo $dest['id']; ?>'">
                            <img src="<?php echo SITE_URL; ?>assets/images/<?php echo htmlspecialchars($dest['featured_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($dest['name']); ?>" 
                                 class="destination-image"
                                 onerror="this.src='<?php echo SITE_URL; ?>assets/images/placeholder.jpg'">
                            <div class="destination-info">
                                <div class="destination-name"><?php echo htmlspecialchars($dest['name']); ?></div>
                                <div class="destination-category"><?php echo htmlspecialchars($dest['category_name']); ?></div>
                                <div class="destination-location">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dest['location']); ?>
                                </div>
                                <div style="margin-top: 8px; display: flex; justify-content: space-between;">
                                    <div class="rating">
                                        <span class="star">★</span>
                                        <span class="rating-value"><?php echo number_format($dest['rating'], 1); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card" style="padding: 40px; text-align: center;">
                    <i class="fas fa-heart-broken" style="font-size: 48px; color: #ddd; margin-bottom: 16px; display: block;"></i>
                    <h3>No Favorites Yet</h3>
                    <p style="color: #666; margin-bottom: 16px;">Start exploring and add destinations to your favorites!</p>
                    <a href="<?php echo SITE_URL; ?>pages/destinations.php" class="btn btn-primary">
                        <i class="fas fa-compass"></i> Explore Destinations
                    </a>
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
        <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="nav-item active">
            <i class="nav-item-icon fas fa-heart"></i>
            <span class="nav-item-label">Favorites</span>
        </a>
        <a href="<?php echo SITE_URL; ?>pages/dashboard.php" class="nav-item">
            <i class="nav-item-icon fas fa-user"></i>
            <span class="nav-item-label">Profile</span>
        </a>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
