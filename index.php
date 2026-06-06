<?php
require_once 'php/config.php';
require_once 'php/destination.php';
require_once 'php/category.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$category = new Category($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$destinations = $destination->get_all();
$categories = $category->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tourister - Explore Destinations</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- APPBAR -->
    <div class="appbar">
        <a href="index.php" class="appbar-logo">
            <img src="assets/images/logo.png" alt="Tourister Logo" style="height: 48px; width: auto;">
        </a>
        <div class="appbar-actions">
            <?php if (is_user_logged_in()): ?>
                <a href="pages/search.php" class="appbar-icon" title="Search">
                    <i class="fas fa-search"></i>
                </a>
                <a href="pages/favorites.php" class="appbar-icon" title="Favorites">
                    <i class="fas fa-heart"></i>
                </a>
                <a href="pages/profile.php" class="appbar-icon" title="Profile">
                    <i class="fas fa-user"></i>
                </a>
            <?php else: ?>
                <a href="pages/login.php" class="appbar-icon" title="Login">
                    <i class="fas fa-sign-in-alt"></i>
                </a>
            <?php endif; ?>
            <button class="menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>

    <!-- DRAWER/SIDEBAR -->
    <div class="drawer">
        <div class="drawer-header">
            <button class="drawer-close">
                <i class="fas fa-times"></i>
            </button>
            <?php if (is_user_logged_in()): ?>
                <div class="drawer-user-info">
                    <div class="drawer-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <div class="text-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <ul class="drawer-menu">
            <li class="drawer-menu-item">
                <a href="index.php" class="drawer-menu-link">
                    <i class="fas fa-home"></i> Home
                </a>
            </li>
            <li class="drawer-menu-item">
                <a href="pages/destinations.php" class="drawer-menu-link">
                    <i class="fas fa-compass"></i> All Destinations
                </a>
            </li>
            <li class="drawer-menu-item">
                <a href="pages/search.php" class="drawer-menu-link">
                    <i class="fas fa-search"></i> Search
                </a>
            </li>
            <?php if (is_user_logged_in()): ?>
                <li class="drawer-menu-item">
                    <a href="pages/favorites.php" class="drawer-menu-link">
                        <i class="fas fa-heart"></i> My Favorites
                    </a>
                </li>
                <li class="drawer-menu-item">
                    <a href="pages/dashboard.php" class="drawer-menu-link">
                        <i class="fas fa-chart-bar"></i> Dashboard
                    </a>
                </li>
                <li class="drawer-menu-item">
                    <a href="pages/profile.php" class="drawer-menu-link">
                        <i class="fas fa-user-cog"></i> Profile
                    </a>
                </li>
                <li class="drawer-menu-item">
                    <a href="pages/admin/login.php" class="drawer-menu-link">
                        <i class="fas fa-lock"></i> Admin Panel
                    </a>
                </li>
                <li class="drawer-menu-item">
                    <a href="php/logout.php" class="drawer-menu-link">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            <?php else: ?>
                <li class="drawer-menu-item">
                    <a href="pages/login.php" class="drawer-menu-link">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                </li>
                <li class="drawer-menu-item">
                    <a href="pages/register.php" class="drawer-menu-link">
                        <i class="fas fa-user-plus"></i> Register
                    </a>
                </li>
                <li class="drawer-menu-item">
                    <a href="pages/admin/login.php" class="drawer-menu-link">
                        <i class="fas fa-lock"></i> Admin Panel
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- OVERLAY -->
    <div class="overlay"></div>

    <!-- MAIN CONTENT -->
    <div class="content-wrapper">
        <div class="container">
            <!-- Hero Section -->
            <div style="padding: 24px 0; text-align: center;">
                <h1>Discover Amazing Destinations</h1>
                <p style="color: #666; margin-bottom: 20px;">Explore the world's most beautiful places and plan your next adventure</p>
                <a href="pages/search.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Start Exploring
                </a>
            </div>

            <!-- Featured Destinations -->
            <div style="margin-bottom: 24px;">
                <h2>Featured Destinations</h2>
                <div class="grid grid-2">
                    <?php foreach (array_slice($destinations, 0, 6) as $dest): ?>
                        <div class="card destination-card" onclick="window.location.href='pages/destination-detail.php?id=<?php echo $dest['id']; ?>'">
                            <img src="assets/images/<?php echo htmlspecialchars($dest['featured_image'] ?: 'placeholder.jpg'); ?>" 
                                 alt="<?php echo htmlspecialchars($dest['name']); ?>" 
                                 class="destination-image"
                                 onerror="this.src='assets/images/placeholder.jpg'">
                            <div class="destination-info">
                                <div class="destination-name"><?php echo htmlspecialchars($dest['name']); ?></div>
                                <div class="destination-category"><?php echo htmlspecialchars($dest['category_name']); ?></div>
                                <div class="destination-location">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dest['location']); ?>
                                </div>
                                <div style="margin-top: 8px; display: flex; justify-content: space-between; align-items: center;">
                                    <div class="rating">
                                        <span class="star">★</span>
                                        <span class="rating-value"><?php echo number_format($dest['rating'], 1); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Categories -->
            <div style="margin-bottom: 24px;">
                <h2>Browse by Category</h2>
                <div class="grid grid-2">
                    <?php foreach ($categories as $cat): ?>
                        <a href="pages/destinations.php?category=<?php echo $cat['id']; ?>" class="card" style="text-decoration: none; text-align: center; padding: 20px;">
                            <div style="font-size: 32px; margin-bottom: 8px;">
                                <?php 
                                    $icons = ['Beach' => '🏖️', 'Mountain' => '⛰️', 'Historical' => '🏛️', 'Adventure' => '🧗', 'Cultural' => '🎭'];
                                    echo isset($icons[$cat['name']]) ? $icons[$cat['name']] : '📍';
                                ?>
                            </div>
                            <h4><?php echo htmlspecialchars($cat['name']); ?></h4>
                            <p style="font-size: 12px; color: #666; margin: 0;"><?php echo htmlspecialchars($cat['description']); ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Call to Action -->
            <?php if (!is_user_logged_in()): ?>
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 32px 24px; text-align: center; margin-bottom: 24px; border-radius: 12px; box-shadow: 0 8px 25px rgba(102, 126, 234, 0.25);">
                    <h2 style="color: white; margin-bottom: 8px; font-size: 28px;">Join Tourister Today</h2>
                    <p style="font-size: 16px; color: rgba(255, 255, 255, 0.95); margin-bottom: 24px; line-height: 1.5;">Create an account to save favorites, share reviews, and plan your trips</p>
                    <div style="margin-top: 20px; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                        <a href="pages/register.php" class="btn" style="background-color: white; color: #667eea; font-weight: 700; padding: 12px 32px; text-decoration: none; transition: all 0.3s ease;">
                            <i class="fas fa-user-plus"></i> Register Now
                        </a>
                        <a href="pages/login.php" class="btn" style="background-color: transparent; border: 2px solid white; color: white; font-weight: 700; padding: 12px 32px; text-decoration: none; transition: all 0.3s ease;">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- BOTTOM NAVIGATION -->
    <div class="bottom-nav">
        <a href="index.php" class="nav-item active">
            <i class="nav-item-icon fas fa-home"></i>
            <span class="nav-item-label">Home</span>
        </a>
        <a href="pages/destinations.php" class="nav-item">
            <i class="nav-item-icon fas fa-compass"></i>
            <span class="nav-item-label">Explore</span>
        </a>
        <a href="pages/search.php" class="nav-item">
            <i class="nav-item-icon fas fa-search"></i>
            <span class="nav-item-label">Search</span>
        </a>
        <?php if (is_user_logged_in()): ?>
            <a href="pages/favorites.php" class="nav-item">
                <i class="nav-item-icon fas fa-heart"></i>
                <span class="nav-item-label">Favorites</span>
            </a>
            <a href="pages/dashboard.php" class="nav-item">
                <i class="nav-item-icon fas fa-user"></i>
                <span class="nav-item-label">Profile</span>
            </a>
        <?php else: ?>
            <a href="pages/login.php" class="nav-item">
                <i class="nav-item-icon fas fa-sign-in-alt"></i>
                <span class="nav-item-label">Login</span>
            </a>
        <?php endif; ?>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
