<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../php/config.php';

if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}

require_once '../../php/destination.php';
require_once '../../php/category.php';
require_once '../../php/review.php';
require_once '../../php/guide.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$category = new Category($GLOBALS['conn']);
$guide = new Guide($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$error = '';
$success = '';
if (isset($_GET['success'])) {
    if (isset($_GET['type']) && $_GET['type'] === 'add') {
        $success = 'Destination added successfully';
    } else {
        $success = 'Destination updated successfully';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Debug: Show that POST was received
    ?>
    <div style="background:#fff3cd; color:#856404; padding:12px; margin:12px; border-radius:4px; border:1px solid #ffc107;">
        <strong>DEBUG:</strong> POST received with action: <?php echo htmlspecialchars($_POST['action']); ?>
        <?php if (isset($_POST['id'])) echo " | ID: " . htmlspecialchars($_POST['id']); ?>
    </div>
    <?php
    
        if ($_POST['action'] === 'add') {
        $name = sanitize($_POST['name']);
        $category_id = (int)$_POST['category_id'];
        $description = sanitize($_POST['description']);
        $location = sanitize($_POST['location']);
        // Destination pricing removed from UI
        $contact_email = sanitize($_POST['contact_email']);
        $contact_phone = sanitize($_POST['contact_phone']);
        
        $dest_id = $destination->add($name, $category_id, $description, $location, $contact_email, $contact_phone);
        
        if ($dest_id) {
            // Handle image upload
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
                $file = $_FILES['featured_image'];
                $filename = 'dest_' . $dest_id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                if (move_uploaded_file($file['tmp_name'], '../../assets/images/' . $filename)) {
                    $destination->update_featured_image($dest_id, $filename);
                    // Also add to gallery images
                    $destination->add_image($dest_id, $filename);
                }
            }

            // Optional: create a guide inline when saving (Add Destination with guide fields)
            if (!empty($_POST['guide_name'])) {
                $g_name = sanitize($_POST['guide_name']);
                $g_phone = sanitize($_POST['guide_phone']);
                $g_email = sanitize($_POST['guide_email']);
                $g_languages = sanitize($_POST['guide_languages']);
                $g_price = isset($_POST['guide_price']) ? (float)$_POST['guide_price'] : null;
                $g_bio = sanitize($_POST['guide_bio']);
                $g_photo = null;

                // handle inline photo
                if (isset($_FILES['guide_photo_inline']) && $_FILES['guide_photo_inline']['error'] === 0) {
                    $file = $_FILES['guide_photo_inline'];
                    $allowed = array('image/jpeg','image/png','image/gif');
                    if (!in_array($file['type'], $allowed)) {
                        $error = 'Invalid guide photo type (inline). Use JPG/PNG/GIF.';
                    } elseif ($file['size'] > 5 * 1024 * 1024) {
                        $error = 'Guide photo too large (max 5MB).';
                    } else {
                        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                        try { $rand = bin2hex(random_bytes(4)); } catch (Exception $e) { $rand = uniqid(); }
                        $g_photo = 'guide_' . $dest_id . '_' . time() . '_' . $rand . '.' . $ext;
                        if (!move_uploaded_file($file['tmp_name'], '../../assets/images/' . $g_photo)) {
                            $error = 'Failed to move uploaded guide photo.';
                        }
                    }
                }

                if (!$error) {
                    $added = $guide->add($dest_id, $g_name, $g_phone, $g_email, $g_languages, $g_price, $g_bio, $g_photo);
                    if ($added) {
                        // Redirect back to edit view for the new destination
                        redirect(SITE_URL . 'pages/admin/destinations.php?edit=' . $dest_id . '&success=1&guide_added=1');
                    } else {
                        $error = 'Destination added but failed to add guide';
                        $gErr = method_exists($guide, 'getLastError') ? $guide->getLastError() : '';
                        if ($gErr) $error .= ': ' . $gErr;
                        elseif (!empty($conn->error)) $error .= ': ' . $conn->error;
                        if ($g_photo && file_exists('../../assets/images/' . $g_photo)) {
                            @unlink('../../assets/images/' . $g_photo);
                        }
                    }
                }
            }

            // No inline guide or it was added successfully
            if (!$error) {
                redirect(SITE_URL . 'pages/admin/destinations.php?success=1&type=add');
            }
        } else {
            $error = 'Failed to add destination';
        }
    }
    elseif ($_POST['action'] === 'edit') {
        // Edit existing destination
        $id = (int)$_POST['id'];
        $name = sanitize($_POST['name']);
        $category_id = (int)$_POST['category_id'];
        $description = sanitize($_POST['description']);
        $location = sanitize($_POST['location']);
        // Destination ticket price removed from UI
        $contact_email = sanitize($_POST['contact_email']);
        $contact_phone = sanitize($_POST['contact_phone']);

        // Debug: Log the update attempt
        error_log("Attempting to update destination ID: $id with name: $name");
        
        // Debug: Show edit details
        ?>
        <div style="background:#e8f5e9; color:#2e7d32; padding:12px; margin:12px; border-radius:4px; border:1px solid #4caf50;">
            <strong>DEBUG EDIT:</strong> Updating destination ID <?php echo $id; ?> with name: <?php echo htmlspecialchars($name); ?>
        </div>
        <?php
        $update_result = $destination->update($id, $name, $category_id, $description, $location, $contact_email, $contact_phone);
        
        if ($update_result === false) {
            $error = 'Failed to update destination: ' . $GLOBALS['conn']->error;
            error_log("Update failed: " . $GLOBALS['conn']->error);
            ?>
            <div style="background:#ffebee; color:#c62828; padding:12px; margin:12px; border-radius:4px; border:1px solid #f44336;">
                <strong>DEBUG ERROR:</strong> Update failed: <?php echo htmlspecialchars($GLOBALS['conn']->error); ?>
            </div>
            <?php
        } else {
            error_log("Update successful");
            ?>
            <div style="background:#e3f2fd; color:#1565c0; padding:12px; margin:12px; border-radius:4px; border:1px solid #2196f3;">
                <strong>DEBUG SUCCESS:</strong> Update returned TRUE for destination ID <?php echo $id; ?>
            </div>
            <?php
            
            // Handle image upload
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
                $file = $_FILES['featured_image'];
                $filename = 'dest_' . $id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                if (move_uploaded_file($file['tmp_name'], '../../assets/images/' . $filename)) {
                    $destination->update_featured_image($id, $filename);
                    // Also add to gallery images
                    $destination->add_image($id, $filename);
                }
            }

            // Optional: create a guide inline when saving (fill "Add Guide on Save" fields)
            if (!empty($_POST['guide_name'])) {
                $g_name = sanitize($_POST['guide_name']);
                $g_phone = sanitize($_POST['guide_phone']);
                $g_email = sanitize($_POST['guide_email']);
                $g_languages = sanitize($_POST['guide_languages']);
                $g_price = isset($_POST['guide_price']) ? (float)$_POST['guide_price'] : null;
                $g_bio = sanitize($_POST['guide_bio']);
                $g_photo = null;

                // handle inline photo
                if (isset($_FILES['guide_photo_inline']) && $_FILES['guide_photo_inline']['error'] === 0) {
                    $file = $_FILES['guide_photo_inline'];
                    $allowed = array('image/jpeg','image/png','image/gif');
                    if (!in_array($file['type'], $allowed)) {
                        $error = 'Invalid guide photo type (inline). Use JPG/PNG/GIF.';
                    } elseif ($file['size'] > 5 * 1024 * 1024) {
                        $error = 'Guide photo too large (max 5MB).';
                    } else {
                        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                        try { $rand = bin2hex(random_bytes(4)); } catch (Exception $e) { $rand = uniqid(); }
                        $g_photo = 'guide_' . $id . '_' . time() . '_' . $rand . '.' . $ext;
                        if (!move_uploaded_file($file['tmp_name'], '../../assets/images/' . $g_photo)) {
                            $error = 'Failed to move uploaded guide photo.';
                        }
                    }
                }

                if (!$error) {
                    $added = $guide->add($id, $g_name, $g_phone, $g_email, $g_languages, $g_price, $g_bio, $g_photo);
                    if ($added) {
                        // Success: redirect to list and exit edit mode
                        redirect(SITE_URL . 'pages/admin/destinations.php?success=1&guide_added=1');
                    } else {
                        $error = 'Destination updated but failed to add guide';
                        $gErr = method_exists($guide, 'getLastError') ? $guide->getLastError() : '';
                        if ($gErr) $error .= ': ' . $gErr;
                        elseif (!empty($GLOBALS['conn']->error)) $error .= ': ' . $GLOBALS['conn']->error;
                        // cleanup uploaded photo if any
                        if ($g_photo && file_exists('../../assets/images/' . $g_photo)) {
                            @unlink('../../assets/images/' . $g_photo);
                        }
                    }
                }
            }

            // No inline guide or it was added successfully; exit edit mode
            if (!$error) redirect(SITE_URL . 'pages/admin/destinations.php?success=1');
        }
    }
    elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($destination->delete($id)) {
            $success = 'Destination deleted successfully';
        } else {
            $error = 'Failed to delete destination';
        }
    }
    // Add guide for a destination
    elseif ($_POST['action'] === 'add_guide') {
        $destination_id = (int)$_POST['destination_id'];
        $name = sanitize($_POST['name']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $languages = sanitize($_POST['languages']);
        $price = isset($_POST['price']) ? (float)$_POST['price'] : null;
        $bio = sanitize($_POST['bio']);
        $photo_filename = null;

        // Basic validation
        if (empty($name)) {
            $error = 'Guide name is required.';
        }

        // Check guides table exists
        if (!$error) {
            $tbl = $conn->query("SHOW TABLES LIKE 'guides'");
            if (!$tbl || $tbl->num_rows === 0) {
                $error = "Guides table not found. Run scripts/create_guides_table.php to create it.";
            }
        }

        // Handle photo upload
        if (!$error && isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $file = $_FILES['photo'];
            $allowed = array('image/jpeg','image/png','image/gif');
            if (!in_array($file['type'], $allowed)) {
                $error = 'Invalid guide photo type. Use JPG/PNG/GIF.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = 'Guide photo too large (max 5MB).';
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                try {
                    $rand = bin2hex(random_bytes(4));
                } catch (Exception $e) {
                    $rand = uniqid();
                }
                $photo_filename = 'guide_' . time() . '_' . $rand . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], '../../assets/images/' . $photo_filename)) {
                    $error = 'Failed to move uploaded photo.';
                }
            }
        }

        if (!$error) {
            $g_id = $guide->add($destination_id, $name, $phone, $email, $languages, $price, $bio, $photo_filename);
            if ($g_id) {
                $success = 'Guide added successfully';
                redirect(SITE_URL . 'pages/admin/destinations.php?edit=' . $destination_id);
            } else {
                $error = 'Failed to add guide';
                // Provide DB error if available
                if (!empty($conn->error)) {
                    $error .= ': ' . $conn->error;
                }
                // cleanup photo if any
                if ($photo_filename && file_exists('../../assets/images/' . $photo_filename)) {
                    @unlink('../../assets/images/' . $photo_filename);
                }
            }
        }
    }
    // Delete guide
    elseif ($_POST['action'] === 'delete_guide') {
        $id = (int)$_POST['id'];
        $g = $guide->get($id);
        if ($g) {
            if ($guide->delete($id)) {
                if ($g['photo'] && file_exists('../../assets/images/' . $g['photo'])) {
                    @unlink('../../assets/images/' . $g['photo']);
                }
                $success = 'Guide deleted successfully';
            } else {
                $error = 'Failed to delete guide';
                if (!empty($conn->error)) $error .= ': ' . $conn->error;
            }
        } else {
            $error = 'Guide not found';
        }
    }
    // Delete destination featured image
    elseif ($_POST['action'] === 'delete_featured_image') {
        $destination_id = (int)$_POST['destination_id'];
        $dest_data = $destination->get_by_id($destination_id);
        
        if ($dest_data && $dest_data['featured_image']) {
            $featured_image = $dest_data['featured_image'];
            
            // Clear featured image in database
            if ($destination->update_featured_image($destination_id, NULL)) {
                // Delete file
                if (file_exists('../../assets/images/' . $featured_image)) {
                    @unlink('../../assets/images/' . $featured_image);
                }
                $success = 'Featured image deleted successfully';
            } else {
                $error = 'Failed to delete featured image';
            }
        } else {
            $error = 'No featured image to delete';
        }
        redirect(SITE_URL . 'pages/admin/destinations.php?edit=' . $destination_id);
    }
    // Add destination image
    elseif ($_POST['action'] === 'add_image') {
        $destination_id = (int)$_POST['destination_id'];
        
        if (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] === 0) {
            $file = $_FILES['gallery_image'];
            $allowed = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
            
            if (!in_array($file['type'], $allowed)) {
                $error = 'Invalid image type. Use JPG, PNG, GIF, or WebP.';
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $error = 'Image too large (max 10MB).';
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                try {
                    $rand = bin2hex(random_bytes(4));
                } catch (Exception $e) {
                    $rand = uniqid();
                }
                $filename = 'gallery_' . $destination_id . '_' . time() . '_' . $rand . '.' . $ext;
                
                if (move_uploaded_file($file['tmp_name'], '../../assets/images/' . $filename)) {
                    if ($destination->add_image($destination_id, $filename)) {
                        $success = 'Image uploaded successfully';
                        redirect(SITE_URL . 'pages/admin/destinations.php?edit=' . $destination_id);
                    } else {
                        $error = 'Failed to save image to database';
                        @unlink('../../assets/images/' . $filename);
                    }
                } else {
                    $error = 'Failed to upload image file';
                }
            }
        } else {
            $error = 'No image file selected';
        }
    }
    // Delete destination image
    elseif ($_POST['action'] === 'delete_image') {
        $image_id = (int)$_POST['image_id'];
        $destination_id = (int)$_POST['destination_id'];
        
        // Get image details
        $query = "SELECT image_path FROM destination_images WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $image_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $img = $result->fetch_assoc();
            
            // Delete from database
            if ($destination->delete_image($image_id)) {
                // Delete file
                if (file_exists('../../assets/images/' . $img['image_path'])) {
                    @unlink('../../assets/images/' . $img['image_path']);
                }
                $success = 'Image deleted successfully';
            } else {
                $error = 'Failed to delete image';
            }
        } else {
            $error = 'Image not found';
        }
        redirect(SITE_URL . 'pages/admin/destinations.php?edit=' . $destination_id);
    }
}

$all_destinations = $destination->get_all();
$categories = $category->get_all();

// Edit mode: load destination if requested
$edit_destination = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_destination = $destination->get_by_id($edit_id);
    if (!$edit_destination) {
        error_log("WARNING: Destination ID $edit_id not found");
    }
}

$guides = [];
if ($edit_destination) {
    $guides = $guide->get_by_destination($edit_destination['id']);
    error_log("Loaded " . count($guides) . " guides for destination " . $edit_destination['id']);
    if (count($guides) === 0) {
        error_log("DEBUG: No guides found for destination ID " . $edit_destination['id']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Destinations Management - Tourister</title>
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
            <h1 style="margin-top: 16px; margin-bottom: 24px;">Destinations Management</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if ($edit_destination): ?>
                <div style="background:#e3f2fd; padding:12px; margin-bottom:16px; border-radius:4px;">
                    <p style="margin:0; font-size:14px;"><strong>Editing:</strong> <?php echo htmlspecialchars($edit_destination['name']); ?> (ID: <?php echo $edit_destination['id']; ?>) | <strong>Guides Found:</strong> <?php echo count($guides); ?></p>
                </div>
            <?php endif; ?>

            <!-- Add / Edit Destination Form -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <i class="fas fa-plus"></i> <?php echo $edit_destination ? 'Edit Destination' : 'Add New Destination'; ?>
                </div>
                <div class="card-body">
                    <?php if ($edit_destination): ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id" value="<?php echo $edit_destination['id']; ?>">

                            <div class="form-group">
                                <label for="name">Destination Name</label>
                                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($edit_destination['name']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="category_id">Category</label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_destination['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" required><?php echo htmlspecialchars($edit_destination['description']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="location">Location</label>
                                <input type="text" id="location" name="location" required value="<?php echo htmlspecialchars($edit_destination['location']); ?>">
                            </div>

                            <!-- Destination ticket price removed; managed via guides now -->

                            <div class="form-group">
                                <label for="contact_email">Contact Email</label>
                                <input type="email" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($edit_destination['contact_email']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="contact_phone">Contact Phone</label>
                                <input type="tel" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($edit_destination['contact_phone']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="featured_image">Featured Image (optional)</label>
                                <input type="file" id="featured_image" name="featured_image" accept="image/*">
                                <?php if ($edit_destination['featured_image']): ?>
                                    <div style="margin-top:8px; display:flex; gap:8px; align-items:center;">
                                        <img src="../../assets/images/<?php echo htmlspecialchars($edit_destination['featured_image']); ?>" style="width:120px;height:80px;object-fit:cover;border-radius:4px;" alt="current">
                                        <button type="button" class="btn btn-small btn-danger" onclick="if(confirm('Delete featured image?')) { document.getElementById('delete_image_form').submit(); }" style="font-size:12px;"><i class="fas fa-trash"></i> Delete</button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Add Guide Inline on Save -->
                            <div class="card" style="margin-top:12px; padding:12px;">
                                <div style="font-weight:600; margin-bottom:8px;">Add Guide on Save (optional)</div>
                                <div class="form-group">
                                    <label for="guide_name">Name</label>
                                    <input type="text" id="guide_name" name="guide_name" placeholder="Guide Name">
                                </div>
                                <div class="form-group">
                                    <label for="guide_phone">Phone</label>
                                    <input type="text" id="guide_phone" name="guide_phone" placeholder="+1234567890">
                                </div>
                                <div class="form-group">
                                    <label for="guide_email">Email</label>
                                    <input type="email" id="guide_email" name="guide_email" placeholder="guide@example.com">
                                </div>
                                <div class="form-group">
                                    <label for="guide_languages">Languages</label>
                                    <input type="text" id="guide_languages" name="guide_languages" placeholder="English, French">
                                </div>
                                    <div class="form-group">
                                        <label for="guide_price">Price (optional)</label>
                                        <input type="number" id="guide_price" name="guide_price" step="0.01" placeholder="0.00">
                                    </div>
                                <div class="form-group">
                                    <label for="guide_bio">Bio</label>
                                    <textarea id="guide_bio" name="guide_bio" placeholder="Short bio"></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="guide_photo_inline">Photo (optional)</label>
                                    <input type="file" id="guide_photo_inline" name="guide_photo_inline" accept="image/*">
                                </div>
                            </div>

                            <div style="display:flex; gap:8px;">
                                <button type="submit" class="btn btn-primary" style="flex:1;" onclick="console.log('Save Changes button clicked'); return true;">Save Changes</button>
                                <a href="destinations.php" class="btn btn-secondary" style="flex:1; text-align:center; display:inline-block;">Cancel</a>
                            </div>
                        </form>

                        <!-- Hidden form for deleting featured image -->
                        <form id="delete_image_form" method="POST" style="display:none;">
                            <input type="hidden" name="action" value="delete_featured_image">
                            <input type="hidden" name="destination_id" value="<?php echo $edit_destination['id']; ?>">
                        </form>


                        <!-- Guides Management for this Destination -->
                        <div class="card" style="margin-top:16px;">
                            <div class="card-header"><i class="fas fa-user-tie"></i> Guides for this Destination</div>
                            <div class="card-body">
                                <!-- Removed separate Add Guide form. Use the inline "Add Guide on Save" inside the edit form. -->

                                <!-- Existing Guides -->
                                <?php if (count($guides) > 0): ?>
                                    <div class="grid grid-2">
                                        <?php foreach ($guides as $g): ?>
                                            <div class="card" style="padding:12px;">
                                                <img src="../../assets/images/<?php echo htmlspecialchars($g['photo'] ?: 'placeholder.jpg'); ?>" style="width:100%; height:100px; object-fit:cover; margin-bottom:8px;">
                                                <h4><?php echo htmlspecialchars($g['name']); ?></h4>
                                                <p style="font-size:12px; color:#666;"><strong>Languages:</strong> <?php echo htmlspecialchars($g['languages']); ?></p>
                                                <p style="color:var(--secondary-color);"><?php echo $g['price'] ? '$'.number_format($g['price'],2) : ''; ?></p>
                                                <div style="display:flex; gap:8px; margin-top:8px;">
                                                    <a href="guides.php?edit=<?php echo $g['id']; ?>" class="btn btn-small btn-primary" style="flex:1;">Edit</a>
                                                    <form method="POST" style="flex:1;"><input type="hidden" name="action" value="delete_guide"><input type="hidden" name="id" value="<?php echo $g['id']; ?>"><button type="submit" class="btn btn-small btn-secondary" onclick="return confirm('Delete this guide?');">Delete</button></form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p>No guides for this destination yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add">
                            
                            <div class="form-group">
                                <label for="name">Destination Name</label>
                                <input type="text" id="name" name="name" required placeholder="e.g., Pokhara Lakeside">
                            </div>

                            <div class="form-group">
                                <label for="category_id">Category</label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" required placeholder="Detailed description"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="location">Location</label>
                                <input type="text" id="location" name="location" required placeholder="City, Country">
                            </div>

                            <!-- Destination ticket price removed; pricing assigned to guides per destination -->

                            <div class="form-group">
                                <label for="contact_email">Contact Email</label>
                                <input type="email" id="contact_email" name="contact_email" placeholder="info@example.com">
                            </div>

                            <div class="form-group">
                                <label for="contact_phone">Contact Phone</label>
                                <input type="tel" id="contact_phone" name="contact_phone" placeholder="+1234567890">
                            </div>

                            <div class="form-group">
                                <label for="featured_image">Featured Image</label>
                                <input type="file" id="featured_image" name="featured_image" accept="image/*">
                            </div>

                            <!-- Add Guide Inline on Save (optional) -->
                            <div class="card" style="margin-top:12px; padding:12px;">
                                <div style="font-weight:600; margin-bottom:8px;">Add Guide on Save (optional)</div>
                                <div class="form-group">
                                    <label for="guide_name">Name</label>
                                    <input type="text" id="guide_name" name="guide_name" placeholder="Guide Name">
                                </div>
                                <div class="form-group">
                                    <label for="guide_phone">Phone</label>
                                    <input type="text" id="guide_phone" name="guide_phone" placeholder="+1234567890">
                                </div>
                                <div class="form-group">
                                    <label for="guide_email">Email</label>
                                    <input type="email" id="guide_email" name="guide_email" placeholder="guide@example.com">
                                </div>
                                <div class="form-group">
                                    <label for="guide_languages">Languages</label>
                                    <input type="text" id="guide_languages" name="guide_languages" placeholder="English, French">
                                </div>
                                <div class="form-group">
                                    <label for="guide_price">Price (optional)</label>
                                    <input type="number" id="guide_price" name="guide_price" step="0.01" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label for="guide_bio">Bio</label>
                                    <textarea id="guide_bio" name="guide_bio" placeholder="Short bio"></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="guide_photo_inline">Photo (optional)</label>
                                    <input type="file" id="guide_photo_inline" name="guide_photo_inline" accept="image/*">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success" style="width: 100%;">
                                <i class="fas fa-plus"></i> Add Destination
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Destinations List -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-map-pin"></i> All Destinations (<?php echo count($all_destinations); ?>)
                </div>
                <div class="card-body">
                    <?php if (count($all_destinations) > 0): ?>
                        <div class="grid grid-2">
                            <?php foreach ($all_destinations as $dest): ?>
                                <div class="card" style="padding: 12px;">
                                    <img src="../../assets/images/<?php echo htmlspecialchars($dest['featured_image'] ?: 'placeholder.jpg'); ?>" 
                                         alt="<?php echo htmlspecialchars($dest['name']); ?>" 
                                         style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px; margin-bottom: 8px;">
                                    <h4 style="margin-bottom: 4px;"><?php echo htmlspecialchars($dest['name']); ?></h4>
                                    <p style="color: #666; font-size: 12px; margin: 4px 0;">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dest['location']); ?>
                                    </p>
                                    <!-- Destination price removed from UI; guides carry pricing per destination -->
                                    <div style="display: flex; gap: 6px; margin-top: 8px;">
                                        <a href="?edit=<?php echo $dest['id']; ?>" class="btn btn-small btn-primary" style="flex: 1; font-size: 11px;">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $dest['id']; ?>">
                                            <button type="submit" class="btn btn-small btn-secondary" style="width: 100%; font-size: 11px;" onclick="return confirm('Delete this destination?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">No destinations found.</p>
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
        <a href="destinations.php" class="nav-item active">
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
