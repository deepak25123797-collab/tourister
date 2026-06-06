<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/destination.php';
require_once '../php/category.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$category = new Category($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (!is_user_logged_in()) {
    redirect(SITE_URL . 'pages/login.php');
}

$destinations = $destination->get_all();
$categories = $category->get_all();
$search_query = '';
$filtered_destinations = $destinations;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['category']) && !empty($_GET['category'])) {
        $category_id = (int)$_GET['category'];
        $filtered_destinations = $destination->filter_by_category($category_id);
    }
    
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search_query = sanitize($_GET['search']);
        $filtered_destinations = $destination->search($search_query);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Destinations - Tourister</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="appbar">
        <a href="<?php echo SITE_URL; ?>index.php" class="appbar-logo">
            <i class="fas fa-map"></i> Tourister
        </a>
        <div class="appbar-actions">
            <a href="<?php echo SITE_URL; ?>pages/search.php" class="appbar-icon">
                <i class="fas fa-search"></i>
            </a>
            <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="appbar-icon">
                <i class="fas fa-heart"></i>
            </a>
            <a href="<?php echo SITE_URL; ?>pages/profile.php" class="appbar-icon">
                <i class="fas fa-user"></i>
            </a>
            <button class="menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>

    <div class="drawer">
        <div class="drawer-header">
            <button class="drawer-close">
                <i class="fas fa-times"></i>
            </button>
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
            <h1 style="margin-top: 16px;">All Destinations</h1>

            <!-- Filter Section -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-body">
                    <div class="form-group">
                        <label>Filter by Category</label>
                        <select id="categoryFilter" style="margin-bottom: 8px;">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <?php if (count($filtered_destinations) > 0): ?>
                <div class="grid grid-2">
                    <?php foreach ($filtered_destinations as $dest): ?>
                        <div class="card destination-card" onclick="window.location.href='<?php echo SITE_URL; ?>pages/destination-detail.php?id=<?php echo $dest['id']; ?>'">
                            <div style="width: 100%; height: 180px; overflow: hidden; background-color: var(--light-color);">
                                <img src="<?php echo SITE_URL; ?>assets/images/<?php echo htmlspecialchars($dest['featured_image'] ?: 'placeholder.jpg'); ?>" 
                                     alt="<?php echo htmlspecialchars($dest['name']); ?>" 
                                     class="destination-image"
                                     loading="lazy"
                                     onerror="this.src='<?php echo SITE_URL; ?>assets/images/placeholder.jpg'">
                            </div>
                            <div class="destination-info">
                                <div>
                                    <div class="destination-name"><?php echo htmlspecialchars($dest['name']); ?></div>
                                    <div class="destination-category"><?php echo htmlspecialchars($dest['category_name']); ?></div>
                                    <div class="destination-location">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dest['location']); ?>
                                    </div>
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
            <?php else: ?>
                <div class="alert alert-info" style="text-align: center;">
                    No destinations found. <a href="destinations.php">View all</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="bottom-nav">
        <a href="<?php echo SITE_URL; ?>index.php" class="nav-item">
            <i class="nav-item-icon fas fa-home"></i>
            <span class="nav-item-label">Home</span>
        </a>
        <a href="<?php echo SITE_URL; ?>pages/destinations.php" class="nav-item active">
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
        <a href="<?php echo SITE_URL; ?>pages/dashboard.php" class="nav-item">
            <i class="nav-item-icon fas fa-user"></i>
            <span class="nav-item-label">Profile</span>
        </a>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        document.getElementById('categoryFilter').addEventListener('change', function() {
            if (this.value) {
                window.location.href = '?category=' + this.value;
            } else {
                window.location.href = 'destinations.php';
            }
        });
    </script>
</body>
</html>
