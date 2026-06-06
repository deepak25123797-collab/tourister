<?php
require_once '../../php/config.php';
if (!is_admin_logged_in()) {
    redirect(SITE_URL . 'pages/admin/login.php');
}
require_once '../../php/booking.php';

// Instantiate classes
$booking = new Booking($GLOBALS['conn']);
$conn = $GLOBALS['conn'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $id = (int)$_POST['id'];
        $status = $_POST['status'];
        if ($booking->update_status($id, $status)) {
            $success = 'Booking status updated';
            // Send notification to user and guide
            $b = $booking->get($id);
            if ($b) {
                $to = $b['user_email'];
                $sub = "Your booking (#{$b['id']}) status: {$b['status']}";
                $msg = "Hello {$b['user_name']},\n\nYour booking (ID: {$b['id']}) for guide {$b['guide_name']} at {$b['destination_name']} is now: {$status}.\n\nRegards";
                @mail($to, $sub, $msg);
                // notify guide
                $gRes = $conn->query("SELECT email, name FROM guides WHERE id = " . intval($b['guide_id']));
                if ($gRes) {
                    $g = $gRes->fetch_assoc();
                    if ($g && !empty($g['email'])) {
                        @mail($g['email'], "Booking #{$b['id']} status changed", "Hello {$g['name']},\n\nBooking ID: {$b['id']} status changed to: {$status}\n\nRegards");
                    }
                }
            }
        } else {
            $error = 'Failed to update status';
        }
    }
    elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($booking->delete($id)) {
            $success = 'Booking deleted';
        } else {
            $error = 'Failed to delete booking';
        }
    }
}

$all_bookings = $booking->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings - Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/partials/header.php'; ?>




            <div style="padding: 12px 0;">
                <div class="text-bold">Admin</div>
                <div class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars(
                    
                    
                    
                    
                    
                    
                    
                    
                    
                
                    
                    
                    
                    
                    
                    $_SESSION['admin_username'] ?? ''); ?></div>










    <div class="content-wrapper">
        <div class="container">
            <h1 style="margin-top: 16px;">Bookings</h1>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

            <?php 
            // Separate bookings by status
            $pending_bookings = array_filter($all_bookings, function($b) { return $b['status'] === 'pending'; });
            $confirmed_bookings = array_filter($all_bookings, function($b) { return $b['status'] === 'confirmed'; });
            $cancelled_bookings = array_filter($all_bookings, function($b) { return $b['status'] === 'cancelled'; });
            ?>

            <?php if (count($pending_bookings) > 0): ?>
                <div style="margin-bottom: 32px; padding: 16px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px;">
                    <h2 style="color: #856404; margin-top: 0;"><i class="fas fa-exclamation-circle"></i> Pending Bookings (<?php echo count($pending_bookings); ?>)</h2>
                    <table style="width:100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align:left; border-bottom:1px solid #ffc107;">
                                <th>ID</th>
                                <th>Guide</th>
                                <th>Destination</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Message</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; foreach ($pending_bookings as $b): ?>
                                <tr style="border-bottom:1px solid #ffc107;">
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($b['guide_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['destination_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['user_name']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($b['user_email']); ?>"><?php echo htmlspecialchars($b['user_email']); ?></a></td>
                                    <td title="<?php echo htmlspecialchars($b['message']); ?>" style="max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($b['message']); ?></td>
                                    <td><?php echo htmlspecialchars($b['created_at']); ?></td>
                                    <td style="display:flex; gap:6px;">
                                        <form method="POST" style="display:inline;"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?php echo $b['id']; ?>"><input type="hidden" name="status" value="confirmed"><button class="btn btn-small btn-primary">✓ Confirm</button></form>
                                        <form method="POST" style="display:inline;"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?php echo $b['id']; ?>"><input type="hidden" name="status" value="cancelled"><button class="btn btn-small btn-secondary">✕ Cancel</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (count($confirmed_bookings) > 0): ?>
                <div style="margin-bottom: 32px;">
                    <h2 style="color: #155724;">Confirmed Bookings (<?php echo count($confirmed_bookings); ?>)</h2>
                    <table style="width:100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align:left; border-bottom:1px solid #eee;">
                                <th>ID</th>
                                <th>Guide</th>
                                <th>Destination</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Message</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; foreach ($confirmed_bookings as $b): ?>
                                <tr style="border-bottom:1px solid #f3f3f3;">
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($b['guide_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['destination_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['user_name']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($b['user_email']); ?>"><?php echo htmlspecialchars($b['user_email']); ?></a></td>
                                    <td title="<?php echo htmlspecialchars($b['message']); ?>" style="max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($b['message']); ?></td>
                                    <td><?php echo htmlspecialchars($b['created_at']); ?></td>
                                    <td style="display:flex; gap:6px;">
                                        <form method="POST" style="display:inline;"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?php echo $b['id']; ?>"><input type="hidden" name="status" value="cancelled"><button class="btn btn-small btn-secondary">Cancel</button></form>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this booking?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $b['id']; ?>"><button class="btn btn-small" style="background:#eee;">Delete</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (count($cancelled_bookings) > 0): ?>
                <div style="margin-bottom: 32px;">
                    <h2 style="color: #721c24;">Cancelled Bookings (<?php echo count($cancelled_bookings); ?>)</h2>
                    <table style="width:100%; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align:left; border-bottom:1px solid #eee;">
                                <th>ID</th>
                                <th>Guide</th>
                                <th>Destination</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; foreach ($cancelled_bookings as $b): ?>
                                <tr style="border-bottom:1px solid #f3f3f3;">
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($b['guide_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['destination_name']); ?></td>
                                    <td><?php echo htmlspecialchars($b['user_name']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($b['user_email']); ?>"><?php echo htmlspecialchars($b['user_email']); ?></a></td>
                                    <td><?php echo htmlspecialchars($b['created_at']); ?></td>
                                    <td style="display:flex; gap:6px;">
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this booking?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $b['id']; ?>"><button class="btn btn-small" style="background:#eee;">Delete</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (count($all_bookings) === 0): ?>
                <p>No bookings yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>