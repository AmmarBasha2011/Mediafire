<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Delete file
if (isset($_POST['action']) && $_POST['action'] == 'delete' && isset($_POST['file_id'])) {
    $file_id = intval($_POST['file_id']);
    
    // Get file info
    $stmt = $conn->prepare("SELECT filename, storage_type FROM files WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $file = $result->fetch_assoc();
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM files WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $file_id, $user_id);
        
        if ($stmt->execute()) {
            // Delete physical file only if filesystem storage
            if ($file['storage_type'] === 'filesystem') {
                $filepath = 'uploads/' . $file['filename'];
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }
            echo json_encode(['success' => true, 'message' => 'File deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete file']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'File not found']);
    }
    
    $stmt->close();
}

// Rename file
elseif (isset($_POST['action']) && $_POST['action'] == 'rename' && isset($_POST['file_id']) && isset($_POST['new_name'])) {
    $file_id = intval($_POST['file_id']);
    $new_name = trim($_POST['new_name']);
    
    if (empty($new_name)) {
        echo json_encode(['success' => false, 'message' => 'Filename cannot be empty']);
        exit();
    }
    
    $stmt = $conn->prepare("UPDATE files SET original_filename = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sii", $new_name, $file_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'File renamed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to rename file']);
    }
    
    $stmt->close();
}

// Download file
elseif (isset($_GET['action']) && $_GET['action'] == 'download' && isset($_GET['file_id'])) {
    $file_id = intval($_GET['file_id']);
    
    $stmt = $conn->prepare("SELECT filename, original_filename, file_type, file_data, storage_type FROM files WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $file = $result->fetch_assoc();
        
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $file['file_type']);
        header('Content-Disposition: attachment; filename="' . $file['original_filename'] . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        
        if ($file['storage_type'] === 'database') {
            // Download from database
            header('Content-Length: ' . strlen($file['file_data']));
            echo $file['file_data'];
        } else {
            // Download from filesystem
            $filepath = 'uploads/' . $file['filename'];
            if (file_exists($filepath)) {
                header('Content-Length: ' . filesize($filepath));
                readfile($filepath);
            } else {
                echo 'File not found';
            }
        }
        exit();
    }
    
    echo 'File not found';
    $stmt->close();
}

else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

$conn->close();
?>
