<?php
require_once 'config.php';

class Category {
    private $conn;

    public function __construct($database) {
        $this->conn = $database;
    }

    // Get all categories
    public function get_all() {
        $query = "SELECT * FROM categories ORDER BY name";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get category by ID
    public function get_by_id($id) {
        $query = "SELECT * FROM categories WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Add category (Admin)
    public function add($name, $description) {
        if (empty($name)) {
            return array('success' => false, 'message' => 'Category name is required');
        }

        $query = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $name, $description);

        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Category added successfully');
        } else {
            return array('success' => false, 'message' => 'Category already exists or error occurred');
        }
    }

    // Update category (Admin)
    public function update($id, $name, $description) {
        $query = "UPDATE categories SET name = ?, description = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssi", $name, $description, $id);
        return $stmt->execute();
    }

    // Delete category (Admin)
    public function delete($id) {
        $query = "DELETE FROM categories WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Get category with destination count
    public function get_with_count() {
        $query = "SELECT c.*, COUNT(d.id) as destination_count FROM categories c 
                  LEFT JOIN destinations d ON c.id = d.category_id AND d.is_active = TRUE 
                  GROUP BY c.id ORDER BY c.name";
        $result = $this->conn->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}

$category = new Category($conn);
?>
