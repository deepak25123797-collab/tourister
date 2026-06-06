<?php
require_once '../../php/config.php';

if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}

require_once '../../php/category.php';

// Instantiate classes
$category = new Category($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            $result = $category->add($name, $description);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
        elseif ($_POST['action'] === 'update') {
            $id = (int)$_POST['id'];
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            if ($category->update($id, $name, $description)) {
                $success = 'Category updated successfully';
            } else {
                $error = 'Failed to update category';
            }
        }
        elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['id'];
            if ($category->delete($id)) {
                $success = 'Category deleted successfully';
            } else {
                $error = 'Failed to delete category';
            }
        }
    }
}

$categories = $category->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management - Tourister</title>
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
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Categories Management</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <!-- Add Category Form -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <i class="fas fa-plus"></i> Add New Category
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="form-group">
                            <label for="name">Category Name</label>
                            <input type="text" id="name" name="name" required placeholder="e.g., Beach, Mountain">
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Brief description"></textarea>
                        </div>

                        <button type="submit" class="btn btn-success" style="width: 100%;">
                            <i class="fas fa-plus"></i> Add Category
                        </button>
                    </form>
                </div>
            </div>

            <!-- Categories List -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list"></i> All Categories (<?php echo count($categories); ?>)
                </div>
                <div class="card-body">
                    <?php if (count($categories) > 0): ?>
                        <div class="grid grid-2">
                            <?php foreach ($categories as $cat): ?>
                                <div class="card" style="padding: 16px; display: flex; flex-direction: column;">
                                    <h4 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($cat['name']); ?></h4>
                                    <p style="color: #666; font-size: 12px; margin: 0 0 16px 0; flex-grow: 1;"><?php echo htmlspecialchars($cat['description']); ?></p>
                                    <div style="display: flex; gap: 8px; margin-top: auto;">
                                        <button onclick="document.getElementById('editForm-<?php echo $cat['id']; ?>').style.display='block'" class="btn btn-small btn-primary" style="flex: 1;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                            <button type="submit" class="btn btn-small btn-secondary" style="width: 100%;" onclick="return confirm('Delete this category?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Edit Form (Hidden) -->
                                    <form method="POST" id="editForm-<?php echo $cat['id']; ?>" style="display: none; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                        
                                        <div class="form-group" style="margin-bottom: 8px;">
                                            <input type="text" name="name" required value="<?php echo htmlspecialchars($cat['name']); ?>" style="font-size: 13px;">
                                        </div>

                                        <div class="form-group" style="margin-bottom: 8px;">
                                            <textarea name="description" style="font-size: 13px; min-height: 60px;"><?php echo htmlspecialchars($cat['description']); ?></textarea>
                                        </div>

                                        <div style="display: flex; gap: 8px;">
                                            <button type="submit" class="btn btn-small btn-success" style="flex: 1;">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                            <button type="button" onclick="document.getElementById('editForm-<?php echo $cat['id']; ?>').style.display='none'" class="btn btn-small btn-outline" style="flex: 1;">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No categories found.</p>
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
        <a href="categories.php" class="nav-item active">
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
