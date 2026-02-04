<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get folder_id if provided
$folder_id = isset($_POST['folder_id']) ? intval($_POST['folder_id']) : null;

// Get user's storage type
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT storage_type FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$storage_type = $user['storage_type'] ?? 'filesystem';
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds server upload limit (500MB). Please contact your hosting provider if this limit needs to be increased.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds the maximum allowed size',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder on server',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk. Check server permissions.',
            UPLOAD_ERR_EXTENSION => 'Upload stopped by server extension'
        ];
        
        $message = $error_messages[$file['error']] ?? 'Unknown upload error (code: ' . $file['error'] . ')';
        echo json_encode(['success' => false, 'message' => $message]);
        exit();
    }
    
    // Check file size
    $file_size = $file['size'];
    if ($file_size <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid file size']);
        exit();
    }
    
    // Check storage limit (5GB)
    $current_usage = getUserStorageUsage($user_id);
    if (($current_usage + $file_size) > STORAGE_LIMIT) {
        $remaining = STORAGE_LIMIT - $current_usage;
        echo json_encode([
            'success' => false, 
            'message' => 'Storage limit exceeded. You have ' . formatBytes($remaining) . ' remaining of 5GB'
        ]);
        exit();
    }
    
    // Get file info
    $original_filename = basename($file['name']);
    $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);
    $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $file_type = $file['type'];
    
    try {
        if ($storage_type === 'database') {
            // Store in database
            $file_data = file_get_contents($file['tmp_name']);
            
            if ($file_data === false) {
                throw new Exception('Failed to read uploaded file');
            }
            
            $stmt = $conn->prepare("INSERT INTO files (user_id, folder_id, filename, original_filename, file_size, file_type, file_data, storage_type) VALUES (?, ?, ?, ?, ?, ?, ?, 'database')");
            $null = null;
            if ($folder_id) {
                $stmt->bind_param("iississ", $user_id, $folder_id, $unique_filename, $original_filename, $file_size, $file_type, $file_data);
            } else {
                $stmt->bind_param("iississ", $user_id, $null, $unique_filename, $original_filename, $file_size, $file_type, $file_data);
            }
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'File uploaded to database']);
            } else {
                throw new Exception('Database insert failed: ' . $stmt->error);
            }
            $stmt->close();
            
        } else {
            // Store in filesystem
            $upload_dir = 'uploads/';
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    throw new Exception('Failed to create uploads directory');
                }
            }
            
            $upload_path = $upload_dir . $unique_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Save to database
                $stmt = $conn->prepare("INSERT INTO files (user_id, folder_id, filename, original_filename, file_size, file_type, storage_type) VALUES (?, ?, ?, ?, ?, ?, 'filesystem')");
                $null = null;
                if ($folder_id) {
                    $stmt->bind_param("iissis", $user_id, $folder_id, $unique_filename, $original_filename, $file_size, $file_type);
                } else {
                    $stmt->bind_param("iissis", $user_id, $null, $unique_filename, $original_filename, $file_size, $file_type);
                }
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'File uploaded successfully']);
                } else {
                    // Delete uploaded file if database insert fails
                    if (file_exists($upload_path)) {
                        unlink($upload_path);
                    }
                    throw new Exception('Database insert failed: ' . $stmt->error);
                }
                $stmt->close();
            } else {
                throw new Exception('Failed to move uploaded file');
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No file received']);
}

$conn->close();

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>
