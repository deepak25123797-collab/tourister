<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../php/config.php';
require_once '../php/destination.php';
require_once '../php/review.php';
require_once '../php/booking.php';

// Instantiate classes
$destination = new Destination($GLOBALS['conn']);
$review = new Review($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$dest_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$dest = $destination->get_by_id($dest_id);

if (!$dest) {
    redirect(SITE_URL . 'pages/destinations.php');
}

$images = $destination->get_images($dest_id);
$reviews = $review->get_by_destination($dest_id);
$user_review = null;
$is_favorite = false;
$booking = new Booking($GLOBALS['conn']);
$user_bookings = []; // Bookings for current user

if (is_user_logged_in()) {
    $user_review = $review->get_user_review($dest_id, $_SESSION['user_id']);
    require_once '../php/favourite.php';
    $is_favorite = $favourite->is_favourite($_SESSION['user_id'], $dest_id);
}

$error = '';
$success = '';

if (is_user_logged_in() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_review') {
        $rating = (int)$_POST['rating'];
        $review_text = sanitize($_POST['review_text']);
        $result = $review->add($dest_id, $_SESSION['user_id'], $rating, $review_text);
        if ($result['success']) {
            $success = $result['message'];
            header("Refresh: 2");
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($dest['name']); ?> - Tourister</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="appbar">
        <a href="<?php echo SITE_URL; ?>index.php" class="appbar-logo">
            <i class="fas fa-map"></i> Tourister
        </a>
        <div class="appbar-actions">
            <?php if (is_user_logged_in()): ?>
                <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="appbar-icon">
                    <i class="fas fa-heart"></i>
                </a>
                <a href="<?php echo SITE_URL; ?>pages/profile.php" class="appbar-icon">
                    <i class="fas fa-user"></i>
                </a>
            <?php endif; ?>
            <button class="menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>

    <div class="drawer">
        <div class="drawer-header">
            <button class="drawer-close"><i class="fas fa-times"></i></button>
            <?php if (is_user_logged_in()): ?>
                <div class="drawer-user-info">
                    <div class="drawer-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                    <div>
                        <div class="text-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <ul class="drawer-menu">
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>index.php" class="drawer-menu-link"><i class="fas fa-home"></i> Home</a></li>
            <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/destinations.php" class="drawer-menu-link"><i class="fas fa-compass"></i> All Destinations</a></li>
            <?php if (is_user_logged_in()): ?>
                <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/favorites.php" class="drawer-menu-link"><i class="fas fa-heart"></i> My Favorites</a></li>
                <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/dashboard.php" class="drawer-menu-link"><i class="fas fa-chart-bar"></i> Dashboard</a></li>
                <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/profile.php" class="drawer-menu-link"><i class="fas fa-user-cog"></i> Profile</a></li>
                <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>php/logout.php" class="drawer-menu-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            <?php else: ?>
                <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/login.php" class="drawer-menu-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <li class="drawer-menu-item"><a href="<?php echo SITE_URL; ?>pages/register.php" class="drawer-menu-link"><i class="fas fa-user-plus"></i> Register</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="overlay"></div>

    <div class="content-wrapper">
        <!-- Hero Image -->
        <div style="width: 100%; height: 280px; overflow: hidden; background-color: #f0f0f0;">
            <img src="../assets/images/<?php echo htmlspecialchars($dest['featured_image'] ?: 'placeholder.jpg'); ?>" 
                 alt="<?php echo htmlspecialchars($dest['name']); ?>"
                 style="width: 100%; height: 100%; object-fit: cover;">
        </div>

        <div class="container">
            <!-- Header Section -->
            <div style="padding-top: 16px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: start; gap: 12px; margin-bottom: 16px;">
                    <div>
                        <h1><?php echo htmlspecialchars($dest['name']); ?></h1>
                        <div style="color: var(--primary-color); font-size: 14px; margin-bottom: 8px;">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($dest['category_name']); ?>
                        </div>
                        <div style="color: #666; font-size: 14px; display: flex; align-items: center; gap: 4px;">
                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dest['location']); ?>
                        </div>
                    </div>
                    <?php if (is_user_logged_in()): ?>
                        <button id="favBtn" data-dest-id="<?php echo $dest_id; ?>" 
                                style="background: none; border: none; font-size: 28px; cursor: pointer; color: <?php echo $is_favorite ? 'var(--secondary-color)' : '#ccc'; ?>;">
                            <?php echo $is_favorite ? '♥' : '♡'; ?>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Info Cards -->
                <div class="grid grid-2" style="gap: 12px; margin-bottom: 24px;">
                    <div class="card" style="padding: 16px; text-align: center;">
                        <div style="font-size: 20px; font-weight: 600;">
                            <span class="star">★</span> <?php echo number_format($dest['rating'], 1); ?>
                        </div>
                        <div style="color: #666; font-size: 12px;"><?php echo count($reviews); ?> Reviews</div>
                    </div>
                    <div class="card" style="padding: 16px; text-align: center;">
                        <div style="font-size: 16px; font-weight: 600; color: var(--secondary-color);">
                            <?php require_once '../php/guide.php';
                            $guides_for_price = $guide->get_by_destination($dest_id);
                            $minPrice = null;
                            foreach ($guides_for_price as $gp) {
                                if ($gp['price'] !== null && $gp['price'] !== '') {
                                    $p = (float)$gp['price'];
                                    if ($minPrice === null || $p < $minPrice) $minPrice = $p;
                                }
                            }
                            echo $minPrice ? '$'.number_format($minPrice,2) : 'Contact for guide price'; ?>
                        </div>
                        <div style="color: #666; font-size: 12px;">Starting guide price</div>
                    </div>
                </div>

                <!-- Description -->
                <div class="card" style="margin-bottom: 24px;">
                    <div class="card-body">
                        <h3>About</h3>
                        <p><?php echo htmlspecialchars($dest['description']); ?></p>
                        
                        <h4 style="margin-top: 16px;">Contact Information</h4>
                        <div style="font-size: 14px; line-height: 1.8;">
                            <?php if ($dest['contact_email']): ?>
                                <div><i class="fas fa-envelope"></i> <a href="mailto:<?php echo htmlspecialchars($dest['contact_email']); ?>" style="color: var(--primary-color);"><?php echo htmlspecialchars($dest['contact_email']); ?></a></div>
                            <?php endif; ?>
                            <?php if ($dest['contact_phone']): ?>
                                <div><i class="fas fa-phone"></i> <a href="tel:<?php echo htmlspecialchars($dest['contact_phone']); ?>" style="color: var(--primary-color);"><?php echo htmlspecialchars($dest['contact_phone']); ?></a></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Choose Guide Section -->
                <?php require_once '../php/guide.php';
                $guides = $guide->get_by_destination($dest_id); ?>

                <div style="margin-bottom:24px;">
                    <h3>Choose a Guide</h3>
                    <?php if (count($guides) > 0): ?>
                        <div class="grid grid-2">
                            <?php foreach($guides as $g): 
                                $booking_status = null;
                                if (is_user_logged_in()) {
                                    $booking_status = $booking->get_by_email_and_guide($_SESSION['user_email'], $g['id']);
                                }
                            ?>
                                <div class="card" style="padding:12px;">
                                    <img src="../assets/images/<?php echo htmlspecialchars($g['photo'] ?: 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($g['name']); ?>" style="width:100%; height:120px; object-fit:cover; border-radius:6px; margin-bottom:8px;">
                                    <h4><?php echo htmlspecialchars($g['name']); ?></h4>
                                    <p style="font-size:12px; color:#666;"><strong>Languages:</strong> <?php echo htmlspecialchars($g['languages']); ?></p>
                                    <p style="font-size:14px; color:var(--secondary-color);"><?php echo $g['price'] ? '$'.number_format($g['price'],2) : 'Contact for price'; ?></p>
                                    <div style="display:flex; gap:8px; margin-top:8px;">
                                        <?php if ($booking_status): ?>
                                            <?php if ($booking_status['status'] === 'pending'): ?>
                                                <button class="btn btn-small" style="flex: 1; background: #FFA500; color: white; border: none; cursor: default; border-radius: 4px; padding: 8px 12px;">
                                                    <i class="fas fa-clock"></i> Pending
                                                </button>
                                                <button class="cancel-guide-btn btn btn-small btn-secondary" 
                                                    data-booking-id="<?php echo $booking_status['id']; ?>"
                                                    data-email="<?php echo htmlspecialchars($_SESSION['user_email']); ?>"
                                                    style="flex: 1;">
                                                    <i class="fas fa-times"></i> Cancel
                                                </button>
                                            <?php elseif ($booking_status['status'] === 'confirmed'): ?>
                                                <button class="btn btn-small" style="flex: 1; background: #28a745; color: white; border: none; cursor: default; border-radius: 4px; padding: 8px 12px;">
                                                    <i class="fas fa-check"></i> Hired
                                                </button>
                                                <button class="cancel-guide-btn btn btn-small btn-secondary" 
                                                    data-booking-id="<?php echo $booking_status['id']; ?>"
                                                    data-email="<?php echo htmlspecialchars($_SESSION['user_email']); ?>"
                                                    style="flex: 1;">
                                                    <i class="fas fa-times"></i> Cancel Hire
                                                </button>
                                            <?php else: ?>
                                                <button class="hire-btn btn btn-small btn-primary"
                                                    data-id="<?php echo $g['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($g['name']); ?>"
                                                    data-email="<?php echo htmlspecialchars($g['email']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($g['phone']); ?>"
                                                    data-price="<?php echo htmlspecialchars($g['price']); ?>"
                                                    data-languages="<?php echo htmlspecialchars($g['languages']); ?>"
                                                    data-bio="<?php echo htmlspecialchars($g['bio']); ?>"
                                                    data-photo="<?php echo htmlspecialchars($g['photo']); ?>"
                                                >Hire Guide</button>
                                            <?php endif; ?>
                                        <?php elseif (is_user_logged_in()): ?>
                                            <button class="hire-btn btn btn-small btn-primary"
                                                data-id="<?php echo $g['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($g['name']); ?>"
                                                data-email="<?php echo htmlspecialchars($g['email']); ?>"
                                                data-phone="<?php echo htmlspecialchars($g['phone']); ?>"
                                                data-price="<?php echo htmlspecialchars($g['price']); ?>"
                                                data-languages="<?php echo htmlspecialchars($g['languages']); ?>"
                                                data-bio="<?php echo htmlspecialchars($g['bio']); ?>"
                                                data-photo="<?php echo htmlspecialchars($g['photo']); ?>"
                                            >Hire Guide</button>
                                        <?php else: ?>
                                            <a href="<?php echo SITE_URL; ?>pages/login.php" class="btn btn-small btn-primary" style="flex: 1; text-align: center; text-decoration: none;">Login to Hire</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No guides found for this destination yet.</div>
                    <?php endif; ?>
                </div>

                <!-- Review Section -->
                <div style="margin-bottom: 24px;">
                    <h2>Reviews & Ratings</h2>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <!-- Add Review Form -->
                    <?php if (is_user_logged_in()): ?>
                        <div class="card" style="margin-bottom: 20px;">
                            <div class="card-body review-section">
                                <h4><?php echo $user_review ? 'Update Your Review' : 'Share Your Review'; ?></h4>
                                <form method="POST" data-no-validate>
                                    <input type="hidden" name="action" value="add_review">
                                    
                                    <div class="form-group">
                                        <label>Rating</label>
                                        <div style="display: flex; gap: 8px; margin-bottom: 12px;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="rating-input" data-value="<?php echo $i; ?>" style="font-size: 28px; cursor: pointer; color: <?php echo ($user_review && $user_review['rating'] >= $i) ? '#FFB400' : '#ddd'; ?>;">★</span>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" id="ratingValue" name="rating" value="<?php echo $user_review['rating'] ?? 0; ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="review_text">Your Review (Optional)</label>
                                        <textarea id="review_text" name="review_text" placeholder="Share your experience..." style="min-height: 100px;"></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                                        <i class="fas fa-paper-plane"></i> Submit Review
                                    </button>
                                </form>
                                <script>
                                (function(){
                                    // Rating star click handler for review form
                                    document.querySelectorAll('.review-section .rating-input').forEach(function(star, index) {
                                        star.addEventListener('click', function() {
                                            var rating = parseInt(this.getAttribute('data-value'));
                                            if (!rating) rating = index + 1;
                                            var form = this.closest('form');
                                            var ratingInput = form.querySelector('#ratingValue');
                                            if (ratingInput) {
                                                ratingInput.value = rating;
                                            }
                                            // Update star colors
                                            form.querySelectorAll('.rating-input').forEach(function(s, i) {
                                                s.style.color = i < rating ? '#FFB400' : '#ddd';
                                            });
                                        });
                                    });
                                    
                                    // Review form submission
                                    var reviewForms = document.querySelectorAll('.review-section form');
                                    reviewForms.forEach(function(form) {
                                        form.addEventListener('submit', function(e) {
                                            var ratingInput = form.querySelector('#ratingValue');
                                            if (!ratingInput || !ratingInput.value || ratingInput.value === '0') {
                                                e.preventDefault();
                                                alert('Please select a rating');
                                                return false;
                                            }
                                        });
                                    });
                                })();
                                </script>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <a href="<?php echo SITE_URL; ?>pages/login.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">Login</a> to share your review
                        </div>
                    <?php endif; ?>

                    <!-- Display Reviews -->
                    <?php if (count($reviews) > 0): ?>
                        <div style="margin-top: 20px;">
                            <h4><?php echo count($reviews); ?> Review<?php echo count($reviews) !== 1 ? 's' : ''; ?></h4>
                            <?php foreach ($reviews as $rev): 
                                $is_user_review = is_user_logged_in() && $rev['user_id'] == $_SESSION['user_id'];
                            ?>
                                <div class="review-item" id="review-<?php echo $rev['id']; ?>">
                                    <div class="review-header">
                                        <div class="review-avatar">
                                            <?php echo strtoupper(substr($rev['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="review-name"><?php echo htmlspecialchars($rev['name']); ?></div>
                                            <div class="review-date">
                                                <?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                                            </div>
                                        </div>
                                        <div class="review-rating">
                                            <span class="star">★</span> <?php echo $rev['rating']; ?>/5
                                            <?php if ($is_user_review): ?>
                                                <button class="delete-review-btn" data-review-id="<?php echo $rev['id']; ?>" style="margin-left: 12px; background: #dc3545; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px;">Delete</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="review-text">
                                        <?php echo htmlspecialchars($rev['review_text']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <script>
                        (function(){
                            document.querySelectorAll('.delete-review-btn').forEach(function(btn) {
                                btn.addEventListener('click', function(e) {
                                    e.preventDefault();
                                    if (!confirm('Are you sure you want to delete this review?')) return;
                                    
                                    var reviewId = this.getAttribute('data-review-id');
                                    var reviewElement = document.getElementById('review-' + reviewId);
                                    
                                    fetch('../php/api/delete_review.php', {
                                        method: 'POST',
                                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                        body: 'review_id=' + reviewId
                                    })
                                    .then(function(res) { return res.json(); })
                                    .then(function(data) {
                                        if (data.success) {
                                            reviewElement.style.opacity = '0';
                                            reviewElement.style.transition = 'opacity 0.3s ease';
                                            setTimeout(function() {
                                                reviewElement.remove();
                                                location.reload();
                                            }, 300);
                                        } else {
                                            alert(data.message || 'Failed to delete review');
                                        }
                                    })
                                    .catch(function(err) {
                                        alert('Error deleting review');
                                        console.error(err);
                                    });
                                });
                            });
                        })();
                        </script>
                    <?php else: ?>
                        <div class="alert alert-info">
                            No reviews yet. Be the first to share your experience!
                        </div>
                    <?php endif; ?>
                </div>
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
        <a href="<?php echo SITE_URL; ?>pages/search.php" class="nav-item">
            <i class="nav-item-icon fas fa-search"></i>
            <span class="nav-item-label">Search</span>
        </a>
        <?php if (is_user_logged_in()): ?>
            <a href="<?php echo SITE_URL; ?>pages/favorites.php" class="nav-item">
                <i class="nav-item-icon fas fa-heart"></i>
                <span class="nav-item-label">Favorites</span>
            </a>
            <a href="<?php echo SITE_URL; ?>pages/dashboard.php" class="nav-item">
                <i class="nav-item-icon fas fa-user"></i>
                <span class="nav-item-label">Profile</span>
            </a>
        <?php else: ?>
            <a href="<?php echo SITE_URL; ?>pages/login.php" class="nav-item">
                <i class="nav-item-icon fas fa-sign-in-alt"></i>
                <span class="nav-item-label">Login</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Guide Contact Modal -->
    <div id="guideContactModal" style="display:none; position:fixed; left:0; top:0; width:100%; height:100%; background: rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:9999;">
        <div style="background:#fff; max-width:420px; width:90%; margin:auto; padding:16px; border-radius:8px; position:relative;">
            <button id="closeGuideModal" style="position:absolute; right:8px; top:8px; border:none; background:none; font-size:18px; cursor:pointer;">&times;</button>
            <h3 id="guideModalName">Guide</h3>
            <div id="guideModalInfo" style="font-size:14px; color:#333; margin-bottom:12px;"></div>
            <div style="margin-bottom:8px;"><label for="guideMessage">Message (optional)</label><textarea id="guideMessage" style="width:100%; min-height:80px;"></textarea></div>
            <div style="display:flex; gap:8px;">
                <button id="sendGuideEmail" class="btn btn-primary" style="flex:1;">Send Email</button>
                <a id="callGuideLink" class="btn btn-secondary" style="flex:1; text-align:center; display:inline-block; padding:8px 12px;">Call</a>
            </div>
        </div>
    </div>

    <script>
    (function(){
        const modal = document.getElementById('guideContactModal');
        const closeBtn = document.getElementById('closeGuideModal');
        const modalName = document.getElementById('guideModalName');
        const modalInfo = document.getElementById('guideModalInfo');
        const sendBtn = document.getElementById('sendGuideEmail');
        const callLink = document.getElementById('callGuideLink');
        const msgInput = document.getElementById('guideMessage');

        document.querySelectorAll('.contact-btn').forEach(btn => {
            btn.addEventListener('click', function(){
                const name = this.getAttribute('data-name') || '';
                const email = this.getAttribute('data-email') || '';
                const phone = this.getAttribute('data-phone') || '';
                modalName.textContent = name;
                modalInfo.innerHTML = '';
                if (email) modalInfo.innerHTML += '<div><strong>Email:</strong> ' + email + '</div>';
                if (phone) modalInfo.innerHTML += '<div><strong>Phone:</strong> ' + phone + '</div>';
                sendBtn.dataset.email = email;
                callLink.href = phone ? 'tel:' + phone : 'javascript:void(0)';
                callLink.style.pointerEvents = phone ? 'auto' : 'none';
                callLink.style.opacity = phone ? '1' : '0.6';
                msgInput.value = '';
                modal.style.display = 'flex';
            });
        });

        closeBtn.addEventListener('click', function(){ modal.style.display = 'none'; });
        modal.addEventListener('click', function(e){ if (e.target === modal) modal.style.display = 'none'; });

        sendBtn.addEventListener('click', function(){
            const email = this.dataset.email;
            const message = msgInput.value || '';
            if (!email) {
                alert('No email available for this guide.');
                return;
            }
            const subject = encodeURIComponent('Booking enquiry for <?php echo addslashes($dest['name']); ?>');
            const body = encodeURIComponent(message);
            window.location.href = 'mailto:' + encodeURIComponent(email) + '?subject=' + subject + '&body=' + body;
        });
    })();
    </script>

    <script src="../assets/js/main.js"></script>

    <!-- Hire Guide Modal -->
    <div id="hireModal" style="display:none; position:fixed; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center;">
        <div style="background:#fff; padding:20px; border-radius:8px; max-width:480px; width:90%; position:relative;">
            <button id="hireModalClose" style="position:absolute; right:8px; top:8px; border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
            <div style="display:flex; gap:12px;">
                <img id="hireModalPhoto" src="../assets/images/placeholder.jpg" style="width:120px; height:120px; object-fit:cover; border-radius:6px;">
                <div>
                    <h3 id="hireModalName"></h3>
                    <p id="hireModalLanguages" style="color:#666; font-size:14px; margin:4px 0;"></p>
                    <p id="hireModalPrice" style="color:var(--secondary-color); font-weight:600; margin:4px 0;"></p>                    <p id="hireModalDestination" style="color:#333; font-size:14px; margin:4px 0;"></p>                </div>
            </div>
            <div style="margin-top:12px;">
                <p id="hireModalBio" style="margin:0 0 8px 0;"></p>
                <p style="margin:4px 0;"><strong>Email:</strong> <a id="hireModalEmail" href="#"></a></p>
                <p style="margin:4px 0;"><strong>Phone:</strong> <a id="hireModalPhone" href="#"></a></p>
            </div>
            <div style="margin-top:12px;">
                <form id="hireForm" data-no-validate style="display:flex; flex-direction:column; gap:8px;">
                    <input type="hidden" id="hireGuideId" name="guide_id">
                    <input type="hidden" id="hireDestId" name="destination_id" value="<?php echo $dest_id; ?>">
                    <input type="hidden" id="hireDestName" name="destination_name" value="<?php echo htmlspecialchars($dest['name']); ?>">
                    <input type="text" id="hireName" name="user_name" placeholder="Your name" value="<?php echo is_user_logged_in() ? htmlspecialchars($_SESSION['user_name']) : ''; ?>" required style="padding:8px;">
                    <input type="email" id="hireEmail" name="user_email" placeholder="Your email" value="<?php echo is_user_logged_in() ? htmlspecialchars($_SESSION['user_email']) : ''; ?>" required style="padding:8px;">
                    <textarea id="hireMessage" name="message" placeholder="Message / requirements" style="padding:8px; min-height:80px;"></textarea>
                    <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:8px;">
                        <button type="button" id="hireModalCloseBtn" class="btn btn-secondary">Close</button>
                        <button type="submit" id="hireSubmitBtn" class="btn btn-primary">Review & Send</button>
                    </div>
                    <div id="hireResult" style="margin-top:8px; display:none;"></div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function(){
            function showModal() { document.getElementById('hireModal').style.display = 'flex'; }
            function hideModal() { document.getElementById('hireModal').style.display = 'none'; }
            var currentGuideId = 0;
            
            // Handle hire button clicks
            document.addEventListener('click', function(e){
                var btn = e.target && e.target.closest ? e.target.closest('.hire-btn') : null;
                if (btn) {
                    var id = btn.dataset.id || '';
                    var name = btn.dataset.name || '';
                    var email = btn.dataset.email || '';
                    var phone = btn.dataset.phone || '';
                    var price = btn.dataset.price || '';
                    var languages = btn.dataset.languages || '';
                    var bio = btn.dataset.bio || '';
                    var photo = btn.dataset.photo || '';

                    currentGuideId = id;
                    document.getElementById('hireGuideId').value = id;
                    document.getElementById('hireModalName').textContent = name;
                    document.getElementById('hireModalLanguages').textContent = languages ? 'Languages: ' + languages : '';
                    document.getElementById('hireModalPrice').textContent = price ? ('$' + parseFloat(price).toFixed(2)) : 'Contact for price';
                    document.getElementById('hireModalBio').textContent = bio;
                    document.getElementById('hireModalDestination').textContent = 'Destination: ' + (document.getElementById('hireDestName').value || '');
                    var photoEl = document.getElementById('hireModalPhoto');
                    if (photoEl) photoEl.src = photo ? ('../assets/images/' + photo) : '../assets/images/placeholder.jpg';
                    var emailEl = document.getElementById('hireModalEmail');
                    if (emailEl) { emailEl.textContent = email || 'N/A'; emailEl.href = email ? ('mailto:' + email) : '#'; }
                    var phoneEl = document.getElementById('hireModalPhone');
                    if (phoneEl) { phoneEl.textContent = phone || 'N/A'; phoneEl.href = phone ? ('tel:' + phone) : '#'; }

                    // reset form
                    var hireForm = document.getElementById('hireForm'); 
                    if (hireForm) hireForm.reset();
                    var guideInput = document.getElementById('hireGuideId'); 
                    if (guideInput) guideInput.value = id;
                    
                    // Re-fill user info if logged in
                    var nameInput = document.getElementById('hireName');
                    var emailInput = document.getElementById('hireEmail');
                    if (nameInput && nameInput.value === '') {
                        // Let pre-filled values from PHP remain
                    }
                    
                    var resultEl = document.getElementById('hireResult'); 
                    if (resultEl) resultEl.style.display = 'none';

                    showModal();
                }
            });

            document.getElementById('hireModalClose').addEventListener('click', hideModal);
            document.getElementById('hireModalCloseBtn').addEventListener('click', hideModal);
            document.getElementById('hireModal').addEventListener('click', function(e){ if (e.target === this) hideModal(); });

            // Set up delegated listener for confirmation button
            document.addEventListener('click', function(e){
                var target = e.target || e.srcElement;
                if (!target) return;
                if (target.id === 'hireConfirmBtn' || (target.classList && target.classList.contains('hire-confirm-btn'))) {
                    var confirmBtn = target;
                    var confirmPanelNode = confirmBtn.closest ? confirmBtn.closest('#hireConfirmPanel') : document.getElementById('hireConfirmPanel');
                    var formEl = document.getElementById('hireForm');
                    if (!formEl) return;

                    // UI: disable button and show immediate feedback
                    confirmBtn.disabled = true;
                    var originalText = confirmBtn.textContent;
                    confirmBtn.textContent = 'Sending...';

                    // prepare data and send
                    var data = new FormData(formEl);
                    fetch('../php/api/hire_guide.php', { method: 'POST', body: data })
                    .then(function(res){
                        return res.text();
                    }).then(function(text){
                        var json;
                        try { json = JSON.parse(text); }
                        catch(e) { json = { success: false, message: 'Server error: ' + (text ? text.slice(0,500) : 'empty response') }; console.error('[hire] invalid JSON response', text); }

                        var result = document.getElementById('hireResult');
                        result.style.display = 'block';

                        if (json.success) {
                            result.style.color = 'green';
                            result.textContent = '✓ ' + (json.message || 'Booking created! Redirecting...');
                            formEl.reset();
                            if (confirmPanelNode) confirmPanelNode.remove();
                            formEl.style.display = '';
                            // Reload page to show updated booking status
                            setTimeout(function(){ location.reload(); }, 1500);
                        } else {
                            result.style.color = 'red';
                            result.textContent = json.message || 'Failed to submit';
                            confirmBtn.disabled = false; 
                            confirmBtn.textContent = originalText;
                        }
                    }).catch(function(err){
                        var result = document.getElementById('hireResult');
                        result.style.display = 'block';
                        result.style.color = 'red';
                        result.textContent = 'Network error: ' + err.message;
                        console.error('[hire] network error', err);
                        confirmBtn.disabled = false; 
                        confirmBtn.textContent = originalText;
                    });
                }
            });

            // submit booking form
            var hireFormEl = document.getElementById('hireForm');
            if (hireFormEl) {
                hireFormEl.addEventListener('submit', function(e){
                    e.preventDefault();
                    var form = e.target;
                    // gather values for confirmation
                    var guideName = document.getElementById('hireModalName').textContent || '';
                    var destName = document.getElementById('hireDestName').value || '';
                    var userName = form.querySelector('[name="user_name"]').value || '';
                    var userEmail = form.querySelector('[name="user_email"]').value || '';
                    var message = form.querySelector('[name="message"]').value || '';

                    // simple validation
                    if (!userName || !userEmail) {
                        var rr = document.getElementById('hireResult'); 
                        rr.style.display = 'block'; 
                        rr.style.color = 'red'; 
                        rr.textContent = 'Name and email are required.'; 
                        return;
                    }

                    // show confirmation panel
                    var confirmPanel = document.createElement('div');
                    confirmPanel.id = 'hireConfirmPanel';
                    confirmPanel.style.padding = '12px';
                    confirmPanel.style.border = '1px solid #eee';
                    confirmPanel.style.borderRadius = '6px';
                    confirmPanel.style.background = '#fafafa';
                    confirmPanel.innerHTML = '<h4 style="margin:0 0 8px 0;">Confirm hire request</h4>' +
                        '<p style="margin:4px 0;"><strong>Guide:</strong> ' + escapeHtml(guideName) + '</p>' +
                        '<p style="margin:4px 0;"><strong>Destination:</strong> ' + escapeHtml(destName) + '</p>' +
                        '<p style="margin:4px 0;"><strong>Name:</strong> ' + escapeHtml(userName) + '</p>' +
                        '<p style="margin:4px 0;"><strong>Email:</strong> ' + escapeHtml(userEmail) + '</p>' +
                        '<p style="margin:4px 0;"><strong>Message:</strong> ' + (message ? escapeHtml(message) : '—') + '</p>' +
                        '<div style="display:flex; gap:8px; justify-content:flex-end; margin-top:8px;">' +
                        '<button id="hireConfirmBack" type="button" class="btn btn-secondary">Back</button>' +
                        '<button id="hireConfirmBtn" type="button" class="btn btn-primary">Confirm & Send</button>' +
                        '</div>';

                    // hide form fields (but keep form element to reuse FormData on confirm)
                    form.style.display = 'none';
                    form.parentNode.insertBefore(confirmPanel, form.nextSibling);

                    document.getElementById('hireConfirmBack').addEventListener('click', function(){
                        // remove panel and show form
                        confirmPanel.remove();
                        form.style.display = '';
                    });
                });
            }

            // small helper to avoid HTML injection into confirmation panel
            function escapeHtml(str) {
                return String(str).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[m]; });
            }
        })();

        // Handle cancel guide booking
        document.addEventListener('click', function(e) {
            var btn = e.target && e.target.closest ? e.target.closest('.cancel-guide-btn') : null;
            if (btn) {
                if (!confirm('Are you sure you want to cancel this guide booking?')) {
                    return;
                }

                var bookingId = btn.dataset.bookingId || '';
                var email = btn.dataset.email || '';

                if (!bookingId || !email) {
                    alert('Missing booking information');
                    return;
                }

                btn.disabled = true;
                var originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';

                var data = new FormData();
                data.append('booking_id', bookingId);
                data.append('user_email', email);

                fetch('../php/api/cancel_guide_booking.php', { method: 'POST', body: data })
                    .then(function(res) {
                        return res.json();
                    })
                    .then(function(json) {
                        if (json.success) {
                            showNotification(json.message || 'Booking cancelled successfully', 'success');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showNotification(json.message || 'Failed to cancel booking', 'error');
                            btn.disabled = false;
                            btn.innerHTML = originalText;
                        }
                    })
                    .catch(function(err) {
                        showNotification('Network error: ' + err.message, 'error');
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            }
        });

        function showNotification(message, type) {
            var notifContainer = document.createElement('div');
            notifContainer.style.position = 'fixed';
            notifContainer.style.bottom = '20px';
            notifContainer.style.padding = '16px 20px';
            notifContainer.style.borderRadius = '4px';
            notifContainer.style.color = '#fff';
            notifContainer.style.zIndex = '9999';
            notifContainer.style.animation = 'slideUp 0.3s ease';
            notifContainer.style.marginLeft = 'auto';
            notifContainer.style.marginRight = 'auto';
            notifContainer.style.maxWidth = '400px';
            
            if (type === 'success') {
                notifContainer.style.background = '#28a745';
            } else {
                notifContainer.style.background = '#dc3545';
            }
            
            notifContainer.textContent = message;
            document.body.appendChild(notifContainer);
            
            setTimeout(() => {
                notifContainer.style.opacity = '0';
                notifContainer.style.transition = 'opacity 0.3s ease';
                setTimeout(() => {
                    notifContainer.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>
