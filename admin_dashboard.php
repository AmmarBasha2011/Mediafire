<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

$conn = getDBConnection();

// Get total users
$result = $conn->query("SELECT COUNT(*) as total FROM users");
$total_users = ($result) ? $result->fetch_assoc()['total'] : 0;

// Get total files
$result = $conn->query("SELECT COUNT(*) as total, SUM(file_size) as total_size FROM files");
$file_stats = ($result) ? $result->fetch_assoc() : ['total' => 0, 'total_size' => 0];
$total_files = $file_stats['total'];
$total_size = $file_stats['total_size'] ?? 0;

// Get users list with their storage usage
$users = [];
$result = $conn->query("
    SELECT u.id, u.email, u.created_at, SUM(f.file_size) as storage_used, COUNT(f.id) as file_count
    FROM users u
    LEFT JOIN files f ON u.id = f.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Get files list
$files = [];
$result = $conn->query("
    SELECT f.*, u.email as user_email
    FROM files f
    JOIN users u ON f.user_id = u.id
    ORDER BY f.upload_date DESC
    LIMIT 100
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediaShare</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; color: #333; }
        .header { background: #333; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-label { color: #666; font-size: 14px; margin-bottom: 5px; }
        .stat-value { font-size: 28px; font-weight: bold; color: #667eea; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; }
        h2 { margin-bottom: 20px; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
        th { background: #fafafa; font-weight: 600; color: #666; }
        .logout-btn { color: #ff4d4d; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Admin Dashboard</h1>
        <a href="admin_login.php?action=logout" class="logout-btn">Logout</a>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?php echo $total_users; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Files</div>
                <div class="stat-value"><?php echo $total_files; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Storage Used</div>
                <div class="stat-value"><?php echo formatBytes($total_size); ?></div>
            </div>
        </div>

        <div class="section">
            <h2>Users Management</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Files</th>
                        <th>Storage Used</th>
                        <th>Joined Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo $user['file_count']; ?></td>
                        <td><?php echo formatBytes($user['storage_used'] ?? 0); ?></td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h2>Recent Files</h2>
            <table>
                <thead>
                    <tr>
                        <th>Filename</th>
                        <th>User</th>
                        <th>Size</th>
                        <th>Type</th>
                        <th>Upload Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($files as $file): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($file['original_filename']); ?></td>
                        <td><?php echo htmlspecialchars($file['user_email']); ?></td>
                        <td><?php echo formatBytes($file['file_size']); ?></td>
                        <td><?php echo htmlspecialchars($file['file_type']); ?></td>
                        <td><?php echo date('M j, Y H:i', strtotime($file['upload_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
