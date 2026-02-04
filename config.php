<?php
// Database configuration
define('DB_HOST', 'sql310.inexteamhost.dpdns.org');
define('DB_USER', 'inex_41072458');
define('DB_PASS', 'INEX@ammar2011');
define('DB_NAME', 'inex_41072458_mediafireclaude');

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Create tables if they don't exist
function initializeDatabase() {
    $conn = getDBConnection();
    
    // Users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) UNIQUE NOT NULL,
        phone VARCHAR(20) NOT NULL,
        password VARCHAR(255) NOT NULL,
        storage_type ENUM('filesystem', 'database') DEFAULT 'filesystem',
        is_admin TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Folders table (NEW)
    $sql = "CREATE TABLE IF NOT EXISTS folders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        folder_name VARCHAR(255) NOT NULL,
        parent_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES folders(id) ON DELETE CASCADE
    )";
    $conn->query($sql);
    
    // Files table
    $sql = "CREATE TABLE IF NOT EXISTS files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        folder_id INT NULL,
        filename VARCHAR(255) NOT NULL,
        original_filename VARCHAR(255) NOT NULL,
        file_size BIGINT NOT NULL,
        file_type VARCHAR(100),
        file_data LONGBLOB NULL,
        storage_type ENUM('filesystem', 'database') DEFAULT 'filesystem',
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (folder_id) REFERENCES folders(id) ON DELETE CASCADE
    )";
    $conn->query($sql);
    
    // Create admin user if doesn't exist
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = 'admin@mediashare.local'");
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $admin_email = 'admin@mediashare.local';
        $admin_phone = '+0000000000';
        $admin_password = password_hash('INEX@ammar2011', PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (email, phone, password, is_admin) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("sss", $admin_email, $admin_phone, $admin_password);
        $stmt->execute();
    }
    $stmt->close();
    
    $conn->close();
}

// Define storage limit (5GB in bytes)
define('STORAGE_LIMIT', 5368709120); // 5GB = 5 * 1024 * 1024 * 1024

// Get user's total storage usage
function getUserStorageUsage($user_id) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT SUM(file_size) as total FROM files WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $row['total'] ?? 0;
}

// Start session
session_start();

// Initialize database
initializeDatabase();
?>
