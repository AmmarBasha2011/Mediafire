<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's storage type
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT storage_type FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$storage_type = $user['storage_type'] ?? 'filesystem';
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['url'])) {
    $url = trim($_POST['url']);
    
    // Validate URL
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid URL']);
        exit();
    }
    
    try {
        // Set stream context options
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 60,
                'user_agent' => 'MediaShare/1.0',
                'follow_location' => true,
                'max_redirects' => 5
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);
        
        // Get file contents
        $file_data = @file_get_contents($url, false, $context);
        
        if ($file_data === false) {
            throw new Exception('Failed to download file from URL');
        }
        
        $file_size = strlen($file_data);
        
        if ($file_size <= 0) {
            throw new Exception('Downloaded file is empty');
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
        
        // Get filename from URL
        $path_parts = parse_url($url, PHP_URL_PATH);
        $original_filename = basename($path_parts);
        
        // If no filename in URL, generate one
        if (empty($original_filename) || strpos($original_filename, '.') === false) {
            $original_filename = 'downloaded_file_' . time();
        }
        
        // Try to detect file type from headers
        $file_type = 'application/octet-stream';
        if (isset($http_response_header)) {
            foreach ($http_response_header as $header) {
                if (stripos($header, 'Content-Type:') !== false) {
                    $file_type = trim(substr($header, strpos($header, ':') + 1));
                    break;
                }
            }
        }
        
        // Generate unique filename
        $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);
        $unique_filename = uniqid() . '_' . time() . ($file_extension ? '.' . $file_extension : '');
        $folder_id = isset($_POST['folder_id']) ? intval($_POST['folder_id']) : null;
        
        if ($storage_type === 'database') {
            // Store in database
            $stmt = $conn->prepare("INSERT INTO files (user_id, folder_id, filename, original_filename, file_size, file_type, file_data, storage_type) VALUES (?, ?, ?, ?, ?, ?, ?, 'database')");
            $stmt->bind_param("iississ", $user_id, $folder_id, $unique_filename, $original_filename, $file_size, $file_type, $file_data);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'File downloaded and saved to database']);
            } else {
                throw new Exception('Database insert failed');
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
            
            if (file_put_contents($upload_path, $file_data) !== false) {
                $stmt = $conn->prepare("INSERT INTO files (user_id, folder_id, filename, original_filename, file_size, file_type, storage_type) VALUES (?, ?, ?, ?, ?, ?, 'filesystem')");
                $stmt->bind_param("iissss", $user_id, $folder_id, $unique_filename, $original_filename, $file_size, $file_type);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'File downloaded and saved successfully']);
                } else {
                    if (file_exists($upload_path)) {
                        unlink($upload_path);
                    }
                    throw new Exception('Database insert failed');
                }
                $stmt->close();
            } else {
                throw new Exception('Failed to save file');
            }
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No URL provided']);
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
