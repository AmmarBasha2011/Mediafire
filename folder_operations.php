<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Create folder
if (isset($_POST['action']) && $_POST['action'] == 'create' && isset($_POST['folder_name'])) {
    $folder_name = trim($_POST['folder_name']);
    $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    
    if (empty($folder_name)) {
        echo json_encode(['success' => false, 'message' => 'Folder name cannot be empty']);
        exit();
    }
    
    // Check if folder already exists
    if ($parent_id) {
        $stmt = $conn->prepare("SELECT id FROM folders WHERE user_id = ? AND folder_name = ? AND parent_id = ?");
        $stmt->bind_param("isi", $user_id, $folder_name, $parent_id);
    } else {
        $stmt = $conn->prepare("SELECT id FROM folders WHERE user_id = ? AND folder_name = ? AND parent_id IS NULL");
        $stmt->bind_param("is", $user_id, $folder_name);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Folder already exists']);
        $stmt->close();
        exit();
    }
    $stmt->close();
    
    // Create folder
    if ($parent_id) {
        $stmt = $conn->prepare("INSERT INTO folders (user_id, folder_name, parent_id) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $user_id, $folder_name, $parent_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO folders (user_id, folder_name, parent_id) VALUES (?, ?, NULL)");
        $stmt->bind_param("is", $user_id, $folder_name);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Folder created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create folder']);
    }
    $stmt->close();
}

// Delete folder
elseif (isset($_POST['action']) && $_POST['action'] == 'delete' && isset($_POST['folder_id'])) {
    $folder_id = intval($_POST['folder_id']);
    
    // Check if folder belongs to user
    $stmt = $conn->prepare("SELECT id FROM folders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $folder_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Folder not found']);
        $stmt->close();
        exit();
    }
    $stmt->close();
    
    // Delete folder (CASCADE will delete files and subfolders)
    $stmt = $conn->prepare("DELETE FROM folders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $folder_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Folder deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete folder']);
    }
    $stmt->close();
}

// Rename folder
elseif (isset($_POST['action']) && $_POST['action'] == 'rename' && isset($_POST['folder_id']) && isset($_POST['new_name'])) {
    $folder_id = intval($_POST['folder_id']);
    $new_name = trim($_POST['new_name']);
    
    if (empty($new_name)) {
        echo json_encode(['success' => false, 'message' => 'Folder name cannot be empty']);
        exit();
    }
    
    $stmt = $conn->prepare("UPDATE folders SET folder_name = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sii", $new_name, $folder_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Folder renamed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to rename folder']);
    }
    $stmt->close();
}

// Get folders
elseif (isset($_GET['action']) && $_GET['action'] == 'list') {
    $parent_id = isset($_GET['parent_id']) ? intval($_GET['parent_id']) : null;
    
    if ($parent_id) {
        $stmt = $conn->prepare("SELECT id, folder_name, created_at FROM folders WHERE user_id = ? AND parent_id = ? ORDER BY folder_name");
        $stmt->bind_param("ii", $user_id, $parent_id);
    } else {
        $stmt = $conn->prepare("SELECT id, folder_name, created_at FROM folders WHERE user_id = ? AND parent_id IS NULL ORDER BY folder_name");
        $stmt->bind_param("i", $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $folders = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    echo json_encode(['success' => true, 'folders' => $folders]);
}

else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

$conn->close();
?>
