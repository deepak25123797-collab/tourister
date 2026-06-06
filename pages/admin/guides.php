<?php
require_once '../../php/config.php';

if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}

require_once '../../php/guide.php';
require_once '../../php/destination.php';

// Instantiate classes
$guide = new Guide($GLOBALS['conn']);
$destination = new Destination($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Add guide
    if ($_POST['action'] === 'add') {
        $destination_id = (int)$_POST['destination_id'];
        $name = sanitize($_POST['name']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $languages = sanitize($_POST['languages']);
        $price = isset($_POST['price']) ? (float)$_POST['price'] : null;
        $bio = sanitize($_POST['bio']);
        $photo_filename = null;

        // Handle photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $file = $_FILES['photo'];
            $allowed = array('image/jpeg', 'image/png', 'image/gif');
            if (!in_array($file['type'], $allowed)) {
                $error = 'Invalid photo type. Use JPG/PNG/GIF.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = 'Photo too large (max 5MB).';
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $photo_filename = 'guide_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], '../../assets/images/' . $photo_filename)) {
                    $error = 'Failed to move uploaded photo.';
                }
            }
        }

        if (!$error) {
            $g_id = $guide->add($destination_id, $name, $phone, $email, $languages, $price, $bio, $photo_filename);
            if ($g_id) {
                $success = 'Guide added successfully';
            } else {
                $error = 'Failed to add guide';
                // cleanup photo if any
                if ($photo_filename && file_exists('../../assets/images/' . $photo_filename)) {
                    @unlink('../../assets/images/' . $photo_filename);
                }
            }
        }
    }

    // Edit guide
    elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $destination_id = (int)$_POST['destination_id'];
        $name = sanitize($_POST['name']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $languages = sanitize($_POST['languages']);
        $price = isset($_POST['price']) ? (float)$_POST['price'] : null;
        $bio = sanitize($_POST['bio']);

        $existing = $guide->get($id);
        $photo_filename = $existing['photo'] ?? null;

        // New photo?
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $file = $_FILES['photo'];
            $allowed = array('image/jpeg', 'image/png', 'image/gif');
            if (!in_array($file['type'], $allowed)) {
                $error = 'Invalid photo type. Use JPG/PNG/GIF.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = 'Photo too large (max 5MB).';
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = 'guide_' . $id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], '../../assets/images/' . $new_filename)) {
                    // remove old
                    if ($photo_filename && file_exists('../../assets/images/' . $photo_filename)) {
                        @unlink('../../assets/images/' . $photo_filename);
                    }
                    $photo_filename = $new_filename;
                } else {
                    $error = 'Failed to move uploaded photo.';
                }
            }
        }

        if (!$error) {
            if ($guide->update($id, $name, $phone, $email, $languages, $price, $bio, $photo_filename)) {
                $success = 'Guide updated successfully';
                // redirect to avoid resubmission
                redirect(SITE_URL . 'pages/admin/guides.php');
            } else {
                $error = 'Failed to update guide';
            }
        }
    }

    // Delete guide
    elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        $g = $guide->get($id);
        if ($g) {
            if ($guide->delete($id)) {
                // remove photo file if exists
                if ($g['photo'] && file_exists('../../assets/images/' . $g['photo'])) {
                    @unlink('../../assets/images/' . $g['photo']);
                }
                $success = 'Guide deleted';
            } else {
                $error = 'Failed to delete guide';
            }
        } else {
            $error = 'Guide not found';
        }
    }
}

$all_guides = $guide->get_all();
$destinations = $destination->get_all();

// Edit mode
$edit_guide = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_guide = $guide->get((int)$_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guides Management - Tourister</title>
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
            <li class="drawer-menu-item"><a href="guides.php" class="drawer-menu-link active"><i class="fas fa-user-tie"></i> Guides</a></li>
            <li class="drawer-menu-item"><a href="reviews.php" class="drawer-menu-link"><i class="fas fa-comments"></i> Reviews</a></li>
            <li class="drawer-menu-item"><a href="users.php" class="drawer-menu-link"><i class="fas fa-users"></i> Users</a></li>
            <li class="drawer-menu-item"><a href="../../php/logout.php" class="drawer-menu-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="overlay"></div>

    <div class="content-wrapper">
        <div class="container">
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Guides Management</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <!-- Add / Edit Guide Form -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-tie"></i> <?php echo $edit_guide ? 'Edit Guide' : 'Add New Guide'; ?>
                </div>
                <div class="card-body">
                    <?php if ($edit_guide): ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id" value="<?php echo $edit_guide['id']; ?>">
                            <input type="hidden" name="destination_id" value="<?php echo $edit_guide['destination_id']; ?>">

                            <div class="form-group">
                                <label for="name">Name</label>
                                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($edit_guide['name']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($edit_guide['phone']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($edit_guide['email']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="languages">Languages</label>
                                <input type="text" id="languages" name="languages" value="<?php echo htmlspecialchars($edit_guide['languages']); ?>" placeholder="Comma-separated">
                            </div>

                            <div class="form-group">
                                <label for="price">Price (optional)</label>
                                <input type="number" id="price" name="price" step="0.01" value="<?php echo htmlspecialchars($edit_guide['price']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="bio">Bio</label>
                                <textarea id="bio" name="bio"><?php echo htmlspecialchars($edit_guide['bio']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="photo">Photo (optional)</label>
                                <input type="file" id="photo" name="photo" accept="image/*">
                                <?php if ($edit_guide['photo']): ?>
                                    <div style="margin-top: 8px;"><img src="../../assets/images/<?php echo htmlspecialchars($edit_guide['photo']); ?>" style="width: 120px; height: 80px; object-fit: cover; border-radius: 4px;" alt="current"></div>
                                <?php endif; ?>
                            </div>

                            <div style="display: flex; gap: 8px; margin-top: 16px;">
                                <button type="submit" class="btn btn-primary" style="flex: 1;">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <a href="guides.php" class="btn btn-secondary" style="flex: 1; text-align: center; display: inline-block;">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="destination_id" value="">

                            <div class="form-group">
                                <label for="name">Name</label>
                                <input type="text" id="name" name="name" required placeholder="Guide Name">
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="text" id="phone" name="phone" placeholder="+1234567890">
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" placeholder="guide@example.com">
                            </div>

                            <div class="form-group">
                                <label for="languages">Languages</label>
                                <input type="text" id="languages" name="languages" placeholder="English, French">
                            </div>

                            <div class="form-group">
                                <label for="price">Price (optional)</label>
                                <input type="number" id="price" name="price" step="0.01" placeholder="0.00">
                            </div>

                            <div class="form-group">
                                <label for="bio">Bio</label>
                                <textarea id="bio" name="bio" placeholder="Short bio"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="photo">Photo</label>
                                <input type="file" id="photo" name="photo" accept="image/*">
                            </div>

                            <div style="display: flex; gap: 8px; margin-top: 16px;">
                                <button type="submit" class="btn btn-success" style="flex: 1;">
                                    <i class="fas fa-plus"></i> Add Guide
                                </button>
                                <a href="guides.php" class="btn btn-secondary" style="flex: 1; text-align: center; display: inline-block;">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Guides List -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-tie"></i> All Guides (<?php echo count($all_guides); ?>)
                </div>
                <div class="card-body">
                    <?php if (count($all_guides) > 0): ?>
                        <div class="grid grid-2">
                            <?php foreach ($all_guides as $g): ?>
                                <div class="card" style="padding: 12px;">
                                    <img src="../../assets/images/<?php echo htmlspecialchars($g['photo'] ?: 'placeholder.jpg'); ?>" 
                                         alt="<?php echo htmlspecialchars($g['name']); ?>" 
                                         style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px; margin-bottom: 8px;">
                                    <h4 style="margin-bottom: 4px;"><?php echo htmlspecialchars($g['name']); ?></h4>
                                    <p style="color: #666; font-size: 12px; margin: 4px 0;">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($g['destination_name']); ?>
                                    </p>
                                    <p style="color: #666; font-size: 12px; margin: 4px 0;">
                                        <strong>Languages:</strong> <?php echo htmlspecialchars($g['languages']); ?>
                                    </p>
                                    <p style="color: var(--secondary-color); font-weight: 600; margin: 4px 0;">
                                        <?php echo $g['price'] ? '$' . number_format($g['price'], 2) : ''; ?>
                                    </p>
                                    <div style="display: flex; gap: 6px; margin-top: 8px;">
                                        <a href="?edit=<?php echo $g['id']; ?>" class="btn btn-small btn-primary" style="flex: 1; font-size: 11px;">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                                            <button type="submit" class="btn btn-small btn-secondary" style="width: 100%; font-size: 11px;" onclick="return confirm('Delete this guide?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No guides found.</p>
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
        <a href="guides.php" class="nav-item active">
            <i class="nav-item-icon fas fa-user-tie"></i>
            <span class="nav-item-label">Guides</span>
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