<?php
require_once '../../php/config.php';

if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}

require_once '../../php/user.php';

// Instantiate classes
$user = new User($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($user->delete($id)) {
            $success = 'User deleted completely from the system';
        } else {
            $error = 'Failed to delete user';
        }
    }
    elseif ($_POST['action'] === 'toggle_status') {
        $id = (int)$_POST['id'];
        if ($user->toggle_status($id)) {
            $success = 'User status updated successfully';
        } else {
            $error = 'Failed to update user status';
        }
    }
}

$all_users = $user->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - Tourister</title>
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
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Users Management</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <i class="fas fa-users"></i> All Users (<?php echo count($all_users); ?>)
                </div>
                <div class="card-body" style="overflow-x: auto;">
                    <?php if (count($all_users) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Joined</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_users as $u): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($u['name']); ?></td>
                                        <td style="font-size: 12px;"><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><?php echo htmlspecialchars($u['phone'] ?? 'N/A'); ?></td>
                                        <td style="font-size: 12px;"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                                        <td>
                                            <span class="badge <?php echo $u['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo $u['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="btn btn-small <?php echo $u['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                                    <i class="fas <?php echo $u['is_active'] ? 'fa-ban' : 'fa-check'; ?>"></i> <?php echo $u['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Are you sure? This will permanently delete this user and all their data (reviews, favorites, bookings).');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No users found.</p>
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
        <a href="reviews.php" class="nav-item">
            <i class="nav-item-icon fas fa-comments"></i>
            <span class="nav-item-label">Reviews</span>
        </a>
        <a href="users.php" class="nav-item active">
            <i class="nav-item-icon fas fa-users"></i>
            <span class="nav-item-label">Users</span>
        </a>
    </div>

    <script src="../../assets/js/main.js"></script>
</body>
</html>
