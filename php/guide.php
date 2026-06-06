<?php
require_once 'config.php';

class Guide {
    private $conn;
    private $lastError = '';

    public function __construct($database) {
        $this->conn = $database;
    }

    // Check if guides table exists
    private function table_exists() {
        $res = $this->conn->query("SHOW TABLES LIKE 'guides'");
        return ($res && $res->num_rows > 0);
    }

    // Get last error message
    public function getLastError() {
        return $this->lastError;
    }

    // Get all guides (for admin overview) 
    public function get_all() {
        if (! $this->table_exists()) return [];
        $query = "SELECT g.*, d.name as destination_name FROM guides g JOIN destinations d ON g.destination_id = d.id ORDER BY g.created_at DESC";
        $result = $this->conn->query($query);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Get guides for a destination
    public function get_by_destination($destination_id) {
        if (! $this->table_exists()) return [];
        $query = "SELECT * FROM guides WHERE destination_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $destination_id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Get single guide
    public function get($id) {
        if (! $this->table_exists()) return null;
        $query = "SELECT * FROM guides WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    // Add guide
    public function add($destination_id, $name, $phone = null, $email = null, $languages = null, $price = null, $bio = null, $photo = null) {
        if (! $this->table_exists()) {
            // Attempt to create the guides table automatically
            $create_sql = "CREATE TABLE IF NOT EXISTS guides (
                id INT PRIMARY KEY AUTO_INCREMENT,
                destination_id INT NOT NULL,
                name VARCHAR(150) NOT NULL,
                phone VARCHAR(50),
                email VARCHAR(150),
                languages VARCHAR(255),
                price DECIMAL(10,2),
                bio TEXT,
                photo VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            if ($this->conn->query($create_sql) !== TRUE) {
                $this->lastError = "Guides table not found and creation failed: " . $this->conn->error;
                return false;
            }
        }

        $query = "INSERT INTO guides (destination_id, name, phone, email, languages, price, bio, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        if (! $stmt) {
            $this->lastError = $this->conn->error;
            return false;
        }
        $stmt->bind_param("issssdss", $destination_id, $name, $phone, $email, $languages, $price, $bio, $photo);
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        $this->lastError = $stmt->error ?: $this->conn->error;
        return false;
    }

    // Update guide
    public function update($id, $name, $phone = null, $email = null, $languages = null, $price = null, $bio = null, $photo = null) {
        if (! $this->table_exists()) return false;
        $query = "UPDATE guides SET name = ?, phone = ?, email = ?, languages = ?, price = ?, bio = ?, photo = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssssdssi", $name, $phone, $email, $languages, $price, $bio, $photo, $id);
        return $stmt->execute();
    }

    // Delete guide
    public function delete($id) {
        if (! $this->table_exists()) return false;
        $query = "DELETE FROM guides WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}

$guide = new Guide($conn);
?>