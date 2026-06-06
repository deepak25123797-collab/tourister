<?php
require_once '../../php/config.php';

if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}

require_once '../../php/review.php';

// Instantiate classes
$review = new Review($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'approve') {
        $id = (int)$_POST['id'];
        if ($review->approve($id)) {
            $success = 'Review approved successfully';
        } else {
            $error = 'Failed to approve review';
        }
    }
    elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($review->delete_by_admin($id)) {
            $success = 'Review deleted successfully';
        } else {
            $error = 'Failed to delete review';
        }
    }
}

$all_reviews = $review->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews Moderation - Tourister</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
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
        </div>
        <ul class="drawer-menu">
            <li class="drawer-menu-item"><a href="dashboard.php" class="drawer-menu-link"><i class="fas fa-chart-bar"></i> Dashboard</a></li>
            <li class="drawer-menu-item"><a href="categories.php" class="drawer-menu-link"><i class="fas fa-list"></i> Categories</a></li>
            <li class="drawer-menu-item"><a href="destinations.php" class="drawer-menu-link"><i class="fas fa-map-pin"></i> Destinations</a></li>
            <li class="drawer-menu-item"><a href="reviews.php" class="drawer-menu-link"><i class="fas fa-comments"></i> Reviews</a></li>
            <li class="drawer-menu-item"><a href="users.php" class="drawer-menu-link"><i class="fas fa-users"></i> Users</a></li>
            <li class="drawer-menu-item"><a href="../../php/logout.php" class="drawer-menu-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="overlay"></div>

    <div class="content-wrapper">
        <div class="container">
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Reviews Moderation</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <i class="fas fa-comments"></i> All Reviews (<?php echo count($all_reviews); ?>)
                </div>
                <div class="card-body">
                    <?php if (count($all_reviews) > 0): ?>
                        <div style="display: flex; flex-direction: column; gap: 16px;">
                            <?php foreach ($all_reviews as $rev): ?>
                                <div class="card" style="padding: 16px; border-left: 4px solid var(--warning-color);">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                        <div>
                                            <h4 style="margin: 0 0 4px 0;">
                                                <i class="fas fa-star" style="color: #FFC107;"></i> 
                                                <?php echo htmlspecialchars($rev['destination_name']); ?>
                                            </h4>
                                            <p style="font-size: 12px; color: #666; margin: 0;">
                                                By <strong><?php echo htmlspecialchars($rev['name']); ?></strong> on <?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                                            </p>
                                        </div>
                                        <span style="font-weight: 600; color: #FFC107; font-size: 18px;">★ <?php echo $rev['rating']; ?>/5</span>
                                    </div>
                                    
                                    <p style="font-size: 14px; line-height: 1.5; color: #555; margin-bottom: 12px;">
                                        <?php echo htmlspecialchars($rev['review_text']); ?>
                                    </p>

                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <span class="badge" style="<?php echo $rev['is_approved'] ? 'background-color: #E8F5E9; color: #2E7D32;' : 'background-color: #FFF3E0; color: #E65100;'; ?>">
                                            <i class="fas fa-<?php echo $rev['is_approved'] ? 'check-circle' : 'hourglass'; ?>"></i>
                                            <?php echo $rev['is_approved'] ? 'Approved' : 'Pending'; ?>
                                        </span>

                                        <?php if (!$rev['is_approved']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="id" value="<?php echo $rev['id']; ?>">
                                                <button type="submit" class="btn btn-small btn-success">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $rev['id']; ?>">
                                            <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Delete this review?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No reviews found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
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
        <a href="reviews.php" class="nav-item active">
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
