<?php
require_once 'config.php';

class Destination {
    private $conn;

    public function __construct($database) {
        $this->conn = $database;
    }

    // Get all destinations
    public function get_all() {
        $query = "SELECT d.*, c.name as category_name FROM destinations d 
                  JOIN categories c ON d.category_id = c.id 
                  WHERE d.is_active = TRUE 
                  ORDER BY d.created_at DESC";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get destination by ID
    public function get_by_id($id) {
        $query = "SELECT d.*, c.name as category_name FROM destinations d 
                  JOIN categories c ON d.category_id = c.id 
                  WHERE d.id = ? AND d.is_active = TRUE";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Search destinations
    public function search($keyword) {
        $keyword = "%{$keyword}%";
        $query = "SELECT d.*, c.name as category_name FROM destinations d 
                  JOIN categories c ON d.category_id = c.id 
                  WHERE (d.name LIKE ? OR d.location LIKE ? OR d.description LIKE ?) 
                  AND d.is_active = TRUE 
                  ORDER BY d.name";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sss", $keyword, $keyword, $keyword);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Filter by category
    public function filter_by_category($category_id) {
        $query = "SELECT d.*, c.name as category_name FROM destinations d 
                  JOIN categories c ON d.category_id = c.id 
                  WHERE d.category_id = ? AND d.is_active = TRUE 
                  ORDER BY d.name";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get destination images
    public function get_images($destination_id) {
        $query = "SELECT * FROM destination_images WHERE destination_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $destination_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Add destination (Admin)
    public function add($name, $category_id, $description, $location, $contact_email, $contact_phone) {
        $query = "INSERT INTO destinations (name, category_id, description, location, contact_email, contact_phone) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sissss", $name, $category_id, $description, $location, $contact_email, $contact_phone);
        
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    // Update destination (Admin)
    public function update($id, $name, $category_id, $description, $location, $contact_email, $contact_phone) {
        $query = "UPDATE destinations SET name = ?, category_id = ?, description = ?, location = ?, 
                  contact_email = ?, contact_phone = ?, updated_at = NOW() 
                  WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("sissssi", $name, $category_id, $description, $location, $contact_email, $contact_phone, $id);
        return $stmt->execute();
    }

    // Delete destination (Admin)
    public function delete($id) {
        $query = "UPDATE destinations SET is_active = FALSE WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Update featured image
    public function update_featured_image($id, $image_path) {
        $query = "UPDATE destinations SET featured_image = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("si", $image_path, $id);
        return $stmt->execute();
    }

    // Add destination image to gallery
    public function add_image($destination_id, $image_path) {
        $query = "INSERT INTO destination_images (destination_id, image_path) VALUES (?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("is", $destination_id, $image_path);
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    // Delete destination image
    public function delete_image($image_id) {
        $query = "SELECT image_path FROM destination_images WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $image_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result) {
            // Delete from database
            $query = "DELETE FROM destination_images WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $image_id);
            $stmt->execute();
            return true;
        }
        return false;
    }
}

$destination = new Destination($conn);
?>
