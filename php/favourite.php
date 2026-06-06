<?php
require_once 'config.php';

class Favourite {
    private $conn;

    public function __construct($database) {
        $this->conn = $database;
    }

    // Add to favourites
    public function add($user_id, $destination_id) {
        $query = "INSERT INTO favourites (user_id, destination_id) VALUES (?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $user_id, $destination_id);
        
        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Added to favourites');
        } else {
            return array('success' => false, 'message' => 'Already in favourites');
        }
    }

    // Remove from favourites
    public function remove($user_id, $destination_id) {
        $query = "DELETE FROM favourites WHERE user_id = ? AND destination_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $user_id, $destination_id);
        return $stmt->execute();
    }

    // Get user favourites
    public function get_user_favourites($user_id) {
        $query = "SELECT d.*, c.name as category_name FROM destinations d 
                  JOIN categories c ON d.category_id = c.id 
                  JOIN favourites f ON d.id = f.destination_id 
                  WHERE f.user_id = ? AND d.is_active = TRUE 
                  ORDER BY f.added_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Check if destination is in favourites
    public function is_favourite($user_id, $destination_id) {
        $query = "SELECT id FROM favourites WHERE user_id = ? AND destination_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $user_id, $destination_id);
        $stmt->execute();
        $stmt->store_result();
        return $stmt->num_rows > 0;
    }

    // Get favourite count for user
    public function get_count($user_id) {
        $query = "SELECT COUNT(*) as count FROM favourites WHERE user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'];
    }
}

$favourite = new Favourite($conn);
?>
