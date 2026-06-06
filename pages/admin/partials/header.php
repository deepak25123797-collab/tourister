<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>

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
            <div class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? ''); ?></div>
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
