<?php
require_once 'config.php';

class Auth {
    private $conn;

    public function __construct($database) {
        $this->conn = $database;
    }

    // User Registration
    public function register($name, $email, $password, $confirm_password) {
        // Validation
        if (empty($name) || empty($email) || empty($password)) {
            return array('success' => false, 'message' => 'All fields are required');
        }

        if ($password !== $confirm_password) {
            return array('success' => false, 'message' => 'Passwords do not match');
        }

        if (strlen($password) < 6) {
            return array('success' => false, 'message' => 'Password must be at least 6 characters');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Invalid email format');
        }

        // Check if email already exists
        $check_query = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($check_query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            return array('success' => false, 'message' => 'Email already registered');
        }
        $stmt->close();

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $insert_query = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($insert_query);
        $stmt->bind_param("sss", $name, $email, $hashed_password);

        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Registration successful. Please login');
        } else {
            return array('success' => false, 'message' => 'Registration failed');
        }
        $stmt->close();
    }

    // User Login
    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            return array('success' => false, 'message' => 'Email and password are required');
        }

        $query = "SELECT id, name, email, password FROM users WHERE email = ? AND is_active = TRUE";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['last_activity'] = time();
                return array('success' => true, 'message' => 'Login successful');
            } else {
                return array('success' => false, 'message' => 'Invalid password');
            }
        } else {
            return array('success' => false, 'message' => 'User not found');
        }
        $stmt->close();
    }

    // Admin Login
    public function admin_login($username, $password) {
        if (empty($username) || empty($password)) {
            return array('success' => false, 'message' => 'Username and password are required');
        }

        $query = "SELECT id, username, email, role, password FROM admin WHERE username = ? AND is_active = TRUE";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['last_activity'] = time();
                return array('success' => true, 'message' => 'Login successful');
            } else {
                return array('success' => false, 'message' => 'Invalid password');
            }
        } else {
            return array('success' => false, 'message' => 'Admin not found');
        }
        $stmt->close();
    }

    // Logout
    public function logout() {
        session_destroy();
        return true;
    }
}

$auth = new Auth($conn);
?>
