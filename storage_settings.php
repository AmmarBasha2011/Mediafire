<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Get current storage type
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT storage_type FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$current_storage = $user['storage_type'];
$stmt->close();

// Handle storage type change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['storage_type'])) {
    $new_storage = $_POST['storage_type'];
    
    if ($new_storage === 'filesystem' || $new_storage === 'database') {
        $stmt = $conn->prepare("UPDATE users SET storage_type = ? WHERE id = ?");
        $stmt->bind_param("si", $new_storage, $user_id);
        
        if ($stmt->execute()) {
            $current_storage = $new_storage;
            $message = 'Storage type updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to update storage type';
            $message_type = 'error';
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storage Settings - MediaShare</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .card-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .card-subtitle {
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .storage-options {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .storage-option {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .storage-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .storage-option.active {
            border-color: #667eea;
            background: #f0f2ff;
        }
        
        .storage-option input[type="radio"] {
            display: none;
        }
        
        .option-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .radio-circle {
            width: 20px;
            height: 20px;
            border: 2px solid #ccc;
            border-radius: 50%;
            margin-right: 12px;
            position: relative;
        }
        
        .storage-option.active .radio-circle {
            border-color: #667eea;
        }
        
        .storage-option.active .radio-circle::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 10px;
            height: 10px;
            background: #667eea;
            border-radius: 50%;
        }
        
        .option-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        
        .option-icon {
            margin-left: auto;
            font-size: 24px;
        }
        
        .pros-cons {
            margin-top: 15px;
        }
        
        .pros, .cons {
            margin-bottom: 10px;
        }
        
        .section-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .pros .section-label {
            color: #4caf50;
        }
        
        .cons .section-label {
            color: #f44336;
        }
        
        .list-item {
            font-size: 13px;
            color: #666;
            margin-left: 20px;
            margin-bottom: 3px;
        }
        
        .list-item::before {
            content: '• ';
        }
        
        .save-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .save-btn:active {
            transform: scale(0.98);
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .card {
                padding: 20px;
            }
            
            .card-title {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">📁 MediaShare</div>
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h1 class="card-title">Storage Settings</h1>
            <p class="card-subtitle">Choose how you want to store your files</p>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="storage-options">
                    <label class="storage-option <?php echo $current_storage === 'filesystem' ? 'active' : ''; ?>" onclick="selectOption('filesystem')">
                        <input type="radio" name="storage_type" value="filesystem" <?php echo $current_storage === 'filesystem' ? 'checked' : ''; ?>>
                        <div class="option-header">
                            <div class="radio-circle"></div>
                            <div class="option-title">File System Storage</div>
                            <div class="option-icon">💾</div>
                        </div>
                        
                        <div class="pros-cons">
                            <div class="pros">
                                <div class="section-label">✓ Advantages:</div>
                                <div class="list-item">Faster file access and downloads</div>
                                <div class="list-item">Better for large files (videos, archives)</div>
                                <div class="list-item">Supports direct streaming</div>
                                <div class="list-item">Less database load</div>
                                <div class="list-item">Easier to backup files individually</div>
                            </div>
                            
                            <div class="cons">
                                <div class="section-label">✗ Disadvantages:</div>
                                <div class="list-item">Files stored in server folders</div>
                                <div class="list-item">Requires file system permissions</div>
                                <div class="list-item">May need separate backup strategy</div>
                            </div>
                        </div>
                    </label>
                    
                    <label class="storage-option <?php echo $current_storage === 'database' ? 'active' : ''; ?>" onclick="selectOption('database')">
                        <input type="radio" name="storage_type" value="database" <?php echo $current_storage === 'database' ? 'checked' : ''; ?>>
                        <div class="option-header">
                            <div class="radio-circle"></div>
                            <div class="option-title">Database Storage</div>
                            <div class="option-icon">🗄️</div>
                        </div>
                        
                        <div class="pros-cons">
                            <div class="pros">
                                <div class="section-label">✓ Advantages:</div>
                                <div class="list-item">All data in one place (database)</div>
                                <div class="list-item">Easier database backups include files</div>
                                <div class="list-item">No file permission issues</div>
                                <div class="list-item">Better for small files (documents, images)</div>
                                <div class="list-item">Atomic transactions (all or nothing)</div>
                            </div>
                            
                            <div class="cons">
                                <div class="section-label">✗ Disadvantages:</div>
                                <div class="list-item">Slower for large files</div>
                                <div class="list-item">Increases database size significantly</div>
                                <div class="list-item">May hit database size limits</div>
                                <div class="list-item">Higher server memory usage</div>
                                <div class="list-item">Not ideal for files over 10MB</div>
                            </div>
                        </div>
                    </label>
                </div>
                
                <button type="submit" class="save-btn">Save Storage Settings</button>
            </form>
        </div>
    </div>
    
    <script>
        function selectOption(type) {
            document.querySelectorAll('.storage-option').forEach(opt => {
                opt.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
            document.querySelector(`input[value="${type}"]`).checked = true;
        }
    </script>
</body>
</html>
