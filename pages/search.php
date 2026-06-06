<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/destination.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

if (!is_user_logged_in()) {
    redirect(SITE_URL . 'pages/login.php');
}

$search_query = '';
$results = array();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['q'])) {
    $search_query = sanitize($_GET['q']);
    $results = $destination->search($search_query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Destinations - Tourister</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="appbar">
        <a href="<?php echo SITE_URL; ?>index.php" class="appbar-logo">
            <i class="fas fa-map"></i> Tourister
        </a>
        <div class="appbar-actions">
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
            <h1 style="margin-top: 16px;">Search Destinations</h1>

            <form method="GET" id="searchForm" style="margin-bottom: 24px;">
                <div class="form-group">
                    <input type="text" id="searchInput" name="q" placeholder="Search by name, location, or description..." 
                           value="<?php echo htmlspecialchars($search_query); ?>" required style="padding: 12px; font-size: 16px;">
                </div>
            </form>

            <div id="searchResults">
                <?php if (!empty($search_query)): ?>
                    <?php if (count($results) > 0): ?>
                        <h2 style="margin-bottom: 16px;">Found <?php echo count($results); ?> result(s)</h2>
                        <div class="grid grid-2">
                            <?php foreach ($results as $dest): ?>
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
                                        <!-- Destination ticket price removed; see guides on detail page for pricing -->
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No destinations found for "<?php echo htmlspecialchars($search_query); ?>"
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Enter a search term to find destinations
                    </div>
                <?php endif; ?>
            </div>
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
        <a href="<?php echo SITE_URL; ?>pages/search.php" class="nav-item active">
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
</body>
</html>
