<?php
require_once 'config.php';

class Review {
    private $conn;

    public function __construct($database) {
        $this->conn = $database;
    }

    // Add review
    public function add($destination_id, $user_id, $rating, $review_text) {
        if (empty($rating)) {
            return array('success' => false, 'message' => 'Rating is required');
        }

        if ($rating < 1 || $rating > 5) {
            return array('success' => false, 'message' => 'Rating must be between 1 and 5');
        }

        // Check if user already reviewed this destination
        $check_query = "SELECT id FROM reviews WHERE destination_id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($check_query);
        $stmt->bind_param("ii", $destination_id, $user_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            return array('success' => false, 'message' => 'You have already reviewed this destination');
        }
        $stmt->close();

        // Insert review
        $insert_query = "INSERT INTO reviews (destination_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($insert_query);
        $review_text = $review_text ?: ''; // Allow empty review text
        $stmt->bind_param("iiis", $destination_id, $user_id, $rating, $review_text);

        if ($stmt->execute()) {
            // Update destination rating
            $this->update_destination_rating($destination_id);
            return array('success' => true, 'message' => 'Review submitted successfully');
        } else {
            return array('success' => false, 'message' => 'Failed to submit review');
        }
        $stmt->close();
    }

    // Get reviews for destination
    public function get_by_destination($destination_id) {
        $query = "SELECT r.*, u.name, u.profile_image FROM reviews r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.destination_id = ? AND r.is_approved = TRUE 
                  ORDER BY r.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $destination_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get user review for destination
    public function get_user_review($destination_id, $user_id) {
        $query = "SELECT * FROM reviews WHERE destination_id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $destination_id, $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Update review
    public function update($review_id, $rating, $review_text) {
        $query = "UPDATE reviews SET rating = ?, review_text = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isi", $rating, $review_text, $review_id);

        if ($stmt->execute()) {
            // Get destination_id to update rating
            $dest_query = "SELECT destination_id FROM reviews WHERE id = ?";
            $dest_stmt = $this->conn->prepare($dest_query);
            $dest_stmt->bind_param("i", $review_id);
            $dest_stmt->execute();
            $dest_result = $dest_stmt->get_result()->fetch_assoc();
            $this->update_destination_rating($dest_result['destination_id']);
            return true;
        }
        return false;
    }

    // Delete review
    public function delete($review_id) {
        $dest_query = "SELECT destination_id FROM reviews WHERE id = ?";
        $dest_stmt = $this->conn->prepare($dest_query);
        $dest_stmt->bind_param("i", $review_id);
        $dest_stmt->execute();
        $dest_result = $dest_stmt->get_result()->fetch_assoc();

        $query = "DELETE FROM reviews WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $review_id);

        if ($stmt->execute()) {
            $this->update_destination_rating($dest_result['destination_id']);
            return true;
        }
        return false;
    }

    // Update destination average rating
    private function update_destination_rating($destination_id) {
        $query = "SELECT AVG(rating) as avg_rating FROM reviews WHERE destination_id = ? AND is_approved = TRUE";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $destination_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $avg_rating = $result['avg_rating'] ?: 0;

        $update_query = "UPDATE destinations SET rating = ? WHERE id = ?";
        $update_stmt = $this->conn->prepare($update_query);
        $update_stmt->bind_param("di", $avg_rating, $destination_id);
        $update_stmt->execute();
    }

    // Get all reviews (Admin)
    public function get_all() {
        $query = "SELECT r.*, u.name, d.name as destination_name FROM reviews r 
                  JOIN users u ON r.user_id = u.id 
                  JOIN destinations d ON r.destination_id = d.id 
                  ORDER BY r.created_at DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Approve review (Admin)
    public function approve($review_id) {
        $query = "UPDATE reviews SET is_approved = TRUE WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $review_id);
        return $stmt->execute();
    }

    // Delete review (Admin)
    public function delete_by_admin($review_id) {
        return $this->delete($review_id);
    }
}

$review = new Review($conn);
?>
