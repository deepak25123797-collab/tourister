<?php
require_once 'config.php';

class Booking {
    private $conn;
    private $lastError = '';

    public function __construct($database) {
        $this->conn = $database;
    }

    private function table_exists() {
        $res = $this->conn->query("SHOW TABLES LIKE 'bookings'");
        return ($res && $res->num_rows > 0);
    }

    private function ensure_table() {
        // If table exists, ensure the updated_at column exists too
        if ($this->table_exists()) {
            $colRes = $this->conn->query("SHOW COLUMNS FROM bookings LIKE 'updated_at'");
            if (!($colRes && $colRes->num_rows > 0)) {
                if (! $this->conn->query("ALTER TABLE bookings ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP")) {
                    $this->lastError = 'Failed to add updated_at column: ' . $this->conn->error;
                    return false;
                }
            }
            return true;
        }

        // Create table directly
        $create_sql = "CREATE TABLE IF NOT EXISTS bookings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            guide_id INT NOT NULL,
            destination_id INT NOT NULL,
            user_name VARCHAR(150) NOT NULL,
            user_email VARCHAR(150) NOT NULL,
            message TEXT,
            status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_guide (guide_id),
            INDEX idx_destination (destination_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        if (!$this->conn->query($create_sql)) {
            $this->lastError = 'Failed to create bookings table: ' . $this->conn->error;
            return false;
        }
        
        return $this->table_exists();
    }

    public function getLastError() {
        return $this->lastError;
    }

    public function add($guide_id, $destination_id, $user_name, $user_email, $message = null) {
        if (! $this->ensure_table()) return false;
        $query = "INSERT INTO bookings (guide_id, destination_id, user_name, user_email, message) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) { $this->lastError = $this->conn->error; return false; }
        $stmt->bind_param('iisss', $guide_id, $destination_id, $user_name, $user_email, $message);
        if ($stmt->execute()) return $this->conn->insert_id;
        $this->lastError = $stmt->error ?: $this->conn->error;
        return false;
    }

    public function get_all() {
        if (! $this->ensure_table()) return [];
        $query = "SELECT b.*, g.name as guide_name, d.name as destination_name FROM bookings b 
                  JOIN guides g ON b.guide_id = g.id 
                  JOIN destinations d ON b.destination_id = d.id 
                  ORDER BY b.created_at DESC";
        $res = $this->conn->query($query);
        if (! $res) { $this->lastError = $this->conn->error; return []; }
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function get($id) {
        if (! $this->ensure_table()) return null;
        $query = "SELECT b.*, g.name as guide_name, d.name as destination_name FROM bookings b 
                  JOIN guides g ON b.guide_id = g.id 
                  JOIN destinations d ON b.destination_id = d.id 
                  WHERE b.id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) { $this->lastError = $this->conn->error; return null; }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    public function update_status($id, $status) {
        if (! $this->ensure_table()) return false;
        $allowed = ['pending','confirmed','cancelled'];
        if (!in_array($status, $allowed)) return false;
        $query = "UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) { $this->lastError = $this->conn->error; return false; }
        $stmt->bind_param('si', $status, $id);
        if ($stmt->execute()) return true;
        $this->lastError = $stmt->error ?: $this->conn->error;
        return false;
    }

    public function get_by_guide_and_user($guide_id, $user_id) {
        if (! $this->ensure_table()) return null;
        $query = "SELECT b.*, g.name as guide_name, d.name as destination_name FROM bookings b 
                  JOIN guides g ON b.guide_id = g.id 
                  JOIN destinations d ON b.destination_id = d.id 
                  WHERE b.guide_id = ? AND b.user_id = ? 
                  ORDER BY b.created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) { $this->lastError = $this->conn->error; return null; }
        $stmt->bind_param('ii', $guide_id, $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    public function get_by_email_and_guide($email, $guide_id) {
        if (! $this->ensure_table()) return null;
        $query = "SELECT b.*, g.name as guide_name, d.name as destination_name FROM bookings b 
                  JOIN guides g ON b.guide_id = g.id 
                  JOIN destinations d ON b.destination_id = d.id 
                  WHERE b.user_email = ? AND b.guide_id = ? 
                  ORDER BY b.created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) { $this->lastError = $this->conn->error; return null; }
        $stmt->bind_param('si', $email, $guide_id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    public function delete($id) {
        if (! $this->ensure_table()) return false;
        $query = "DELETE FROM bookings WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) { $this->lastError = $this->conn->error; return false; }
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) return true;
        $this->lastError = $stmt->error ?: $this->conn->error;
        return false;
    }
}

$booking = new Booking($conn);
?>