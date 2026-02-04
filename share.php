<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    die('Invalid link');
}

$file_id = intval($_GET['id']);

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT filename, original_filename, file_type, file_size, file_data, storage_type FROM files WHERE id = ?");
$stmt->bind_param("i", $file_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('File not found');
}

$file = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Set headers for direct file access
header('Content-Type: ' . $file['file_type']);
header('Content-Length: ' . $file['file_size']);
header('Content-Disposition: inline; filename="' . $file['original_filename'] . '"');
header('Accept-Ranges: bytes');

if ($file['storage_type'] === 'database') {
    // Serve from database
    echo $file['file_data'];
} else {
    // Serve from filesystem
    $filepath = 'uploads/' . $file['filename'];
    
    if (!file_exists($filepath)) {
        die('File not found on server');
    }
    
    // Support for partial content (streaming)
    if (isset($_SERVER['HTTP_RANGE'])) {
        $range = $_SERVER['HTTP_RANGE'];
        $range = str_replace('bytes=', '', $range);
        $range = explode('-', $range);
        $start = intval($range[0]);
        $end = isset($range[1]) && $range[1] ? intval($range[1]) : filesize($filepath) - 1;
        
        header('HTTP/1.1 206 Partial Content');
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . filesize($filepath));
        header('Content-Length: ' . ($end - $start + 1));
        
        $fp = fopen($filepath, 'rb');
        fseek($fp, $start);
        echo fread($fp, $end - $start + 1);
        fclose($fp);
    } else {
        readfile($filepath);
    }
}

exit();
?>
