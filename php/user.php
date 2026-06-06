<?php
require_once 'config.php';

class User {
    private $conn;

    public function __construct($database) {
        $this->conn = $database;
    }

    // Get user by ID
    public function get_by_id($id) {
        $query = "SELECT id, name, email, phone, address, profile_image, created_at FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Update user profile
    public function update_profile($id, $name, $phone, $address) {
        $query = "UPDATE users SET name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            return array('success' => false, 'message' => 'Prepare error: ' . $this->conn->error);
        }
        
        $stmt->bind_param("sssi", $name, $phone, $address, $id);
        
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            return array('success' => true, 'message' => 'Profile updated successfully');
        } else {
            return array('success' => false, 'message' => 'Failed to update profile: ' . $stmt->error);
        }
    }

    // Update password
    public function update_password($id, $current_password, $new_password, $confirm_password) {
        // Get current password hash
        $query = "SELECT password FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if (!password_verify($current_password, $result['password'])) {
            return array('success' => false, 'message' => 'Current password is incorrect');
        }

        if ($new_password !== $confirm_password) {
            return array('success' => false, 'message' => 'Passwords do not match');
        }

        if (strlen($new_password) < 6) {
            return array('success' => false, 'message' => 'Password must be at least 6 characters');
        }

        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $update_query = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = $this->conn->prepare($update_query);
        $update_stmt->bind_param("si", $hashed_password, $id);

        if ($update_stmt->execute()) {
            return array('success' => true, 'message' => 'Password updated successfully');
        }
        return array('success' => false, 'message' => 'Failed to update password');
    }

    // Upload profile image
    public function upload_profile_image($id, $file) {
        if (!isset($file['tmp_name']) || $file['error'] !== 0) {
            return array('success' => false, 'message' => 'No file uploaded');
        }

        $allowed_types = array('image/jpeg', 'image/png', 'image/gif');
        if (!in_array($file['type'], $allowed_types)) {
            return array('success' => false, 'message' => 'Invalid file type');
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            return array('success' => false, 'message' => 'File size too large');
        }

        $filename = 'profile_' . $id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $filepath = UPLOAD_DIR . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            $query = "UPDATE users SET profile_image = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("si", $filename, $id);
            $stmt->execute();
            return array('success' => true, 'message' => 'Profile image updated');
        }
        return array('success' => false, 'message' => 'Failed to upload image');
    }

    // Get all users (Admin)
    public function get_all() {
        $query = "SELECT id, name, email, phone, address, created_at, is_active FROM users ORDER BY created_at DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Delete user completely (Admin)
    public function delete($id) {
        // Get user email first
        $user_query = "SELECT email FROM users WHERE id = ?";
        $user_stmt = $this->conn->prepare($user_query);
        $user_stmt->bind_param("i", $id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result()->fetch_assoc();
        
        if ($user_result) {
            $user_email = $user_result['email'];
            
            // Delete all related records
            $this->conn->query("DELETE FROM reviews WHERE user_id = $id");
            $this->conn->query("DELETE FROM favourites WHERE user_id = $id");
            // Delete bookings by email (since bookings stores user_email, not user_id)
            $this->conn->query("DELETE FROM bookings WHERE user_email = '$user_email'");
        }
        
        // Then delete the user
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Toggle user active/inactive status (Admin)
    public function toggle_status($id) {
        $query = "UPDATE users SET is_active = NOT is_active WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Get user statistics
    public function get_statistics($id) {
        $stats = array();

        // Count reviews
        $review_query = "SELECT COUNT(*) as count FROM reviews WHERE user_id = ?";
        $stmt = $this->conn->prepare($review_query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stats['reviews'] = $stmt->get_result()->fetch_assoc()['count'];

        // Count favourites
        $fav_query = "SELECT COUNT(*) as count FROM favourites WHERE user_id = ?";
        $stmt = $this->conn->prepare($fav_query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stats['favourites'] = $stmt->get_result()->fetch_assoc()['count'];

        return $stats;
    }
}

$user = new User($conn);
?>
