<?php
require_once '../../php/config.php';

if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}

require_once '../../php/destination.php';
require_once '../../php/category.php';
require_once '../../php/review.php';
require_once '../../php/user.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$category = new Category($GLOBALS['conn']);
$review = new Review($GLOBALS['conn']);
$user = new User($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

// Get statistics
$stats_query = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE is_active = TRUE) as total_users,
                    (SELECT COUNT(*) FROM destinations WHERE is_active = TRUE) as total_destinations,
                    (SELECT COUNT(*) FROM categories) as total_categories,
                    (SELECT COUNT(*) FROM reviews WHERE is_approved = TRUE) as total_reviews";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
$destinations = $destination->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Tourister</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-dashboard">
    <div class="appbar">
        <a href="../../index.php" class="appbar-logo">
            <img src="../../assets/images/logo.png" alt="Tourister Logo" style="height: 48px; width: auto;">
        </a>
        <div class="appbar-actions">
            <a href="../../php/logout.php" class="appbar-icon"><i class="fas fa-sign-out-alt"></i></a>
            <button class="menu-btn"><i class="fas fa-bars"></i></button>
        </div>
    </div>

    <div class="drawer">
        <div class="drawer-header">
            <button class="drawer-close"><i class="fas fa-times"></i></button>
            <div style="padding: 12px 0;">
                <div class="text-bold">Admin</div>
                <div class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></div>
            </div>
        </div>
        <ul class="drawer-menu">
            <li class="drawer-menu-item"><a href="dashboard.php" class="drawer-menu-link"><i class="fas fa-chart-bar"></i> Dashboard</a></li>
            <li class="drawer-menu-item"><a href="categories.php" class="drawer-menu-link"><i class="fas fa-list"></i> Categories</a></li>
            <li class="drawer-menu-item"><a href="destinations.php" class="drawer-menu-link"><i class="fas fa-map-pin"></i> Destinations</a></li>
            <li class="drawer-menu-item"><a href="reviews.php" class="drawer-menu-link"><i class="fas fa-comments"></i> Reviews</a></li>
            <li class="drawer-menu-item"><a href="bookings.php" class="drawer-menu-link"><i class="fas fa-calendar-check"></i> Bookings</a></li>
            <li class="drawer-menu-item"><a href="users.php" class="drawer-menu-link"><i class="fas fa-users"></i> Users</a></li>
            <li class="drawer-menu-item"><a href="../../php/logout.php" class="drawer-menu-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="overlay"></div>

    <div class="content-wrapper">
        <div class="container">
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Admin Dashboard</h1>

            <!-- Statistics Cards -->
            <div class="grid stats-grid" style="margin-bottom: 24px;">
                <div class="card stat-card stat-users">
                    <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                    <div class="stat-label"><i class="fas fa-users"></i> Total Users</div>
                </div>
                <div class="card stat-card stat-destinations">
                    <div class="stat-value"><?php echo $stats['total_destinations']; ?></div>
                    <div class="stat-label"><i class="fas fa-map-pin"></i> Destinations</div>
                </div>
                <div class="card stat-card stat-categories">
                    <div class="stat-value"><?php echo $stats['total_categories']; ?></div>
                    <div class="stat-label"><i class="fas fa-list"></i> Categories</div>
                </div>
                <div class="card stat-card stat-reviews">
                    <div class="stat-value"><?php echo $stats['total_reviews']; ?></div>
                    <div class="stat-label"><i class="fas fa-star"></i> Reviews</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid quick-grid" style="margin-bottom: 24px;">
                <a href="categories.php" class="card quick-card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-plus-circle quick-icon" style="margin-bottom: 8px; display: block;"></i>
                    <h4>Add Category</h4>
                </a>
                <a href="destinations.php" class="card quick-card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-plus-circle quick-icon" style="margin-bottom: 8px; display: block;"></i>
                    <h4>Add Destination</h4>
                </a>
                <a href="reviews.php" class="card quick-card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-comments quick-icon" style="margin-bottom: 8px; display: block;"></i>
                    <h4>Moderate Reviews</h4>
                </a>
                <a href="users.php" class="card quick-card" style="padding: 16px; text-decoration: none; color: inherit; text-align: center;">
                    <i class="fas fa-users quick-icon" style="margin-bottom: 8px; display: block;"></i>
                    <h4>Manage Users</h4>
                </a>
            </div>

            <!-- Available Destinations -->
            <div class="card">
                <div class="card-header">Available Destinations</div>
                <div class="card-body">
                    <?php if (empty($destinations)): ?>
                        <div class="text-muted">No destinations available.</div>
                    <?php else: ?>
                        <div class="grid admin-destinations-grid">
                            <?php foreach ($destinations as $d): ?>
                                <div class="card destination-card">
                                    <img src="<?php echo htmlspecialchars($d['featured_image'] ? '../../assets/images/' . $d['featured_image'] : '../../assets/images/placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($d['name']); ?>" class="destination-image">
                                    <div class="destination-info">
                                        <div>
                                            <div class="destination-name"><?php echo htmlspecialchars($d['name']); ?></div>
                                            <div class="destination-category"><?php echo htmlspecialchars($d['category_name']); ?></div>
                                            <div class="destination-location"><?php echo htmlspecialchars($d['location']); ?></div>
                                        </div>
                                        <div class="flex gap-8" style="align-items:center; margin-top:8px;">
                                            <!-- Destination ticket price removed from dashboard -->
                                            <div style="margin-left:auto; display:flex; gap:8px;">
                                                <a href="destinations.php?edit=<?php echo $d['id']; ?>" class="btn btn-outline btn-small">Edit</a>
                                                <a href="destinations.php?delete=<?php echo $d['id']; ?>" class="btn btn-danger btn-small" onclick="return confirm('Delete destination?');">Delete</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Management Links -->
            <div class="card">
                <div class="card-header">Management Tools</div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="categories.php" class="btn btn-primary" style="text-align: center;">
                            <i class="fas fa-list"></i> Categories Management
                        </a>
                        <a href="destinations.php" class="btn btn-primary" style="text-align: center;">
                            <i class="fas fa-map-pin"></i> Destinations Management
                        </a>
                        <a href="reviews.php" class="btn btn-primary" style="text-align: center;">
                            <i class="fas fa-comments"></i> Reviews Moderation
                        </a>
                        <a href="users.php" class="btn btn-primary" style="text-align: center;">
                            <i class="fas fa-users"></i> Users Management
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item active">
            <i class="nav-item-icon fas fa-chart-bar"></i>
            <span class="nav-item-label">Dashboard</span>
        </a>
        <a href="categories.php" class="nav-item">
            <i class="nav-item-icon fas fa-list"></i>
            <span class="nav-item-label">Categories</span>
        </a>
        <a href="destinations.php" class="nav-item">
            <i class="nav-item-icon fas fa-map-pin"></i>
            <span class="nav-item-label">Destinations</span>
        </a>
        <a href="reviews.php" class="nav-item">
            <i class="nav-item-icon fas fa-comments"></i>
            <span class="nav-item-label">Reviews</span>
        </a>
        <a href="users.php" class="nav-item">
            <i class="nav-item-icon fas fa-users"></i>
            <span class="nav-item-label">Users</span>
        </a>
    </div>

    <script src="../../assets/js/main.js"></script>
</body>
</html>
