<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];
$current_folder_id = isset($_GET['folder_id']) ? intval($_GET['folder_id']) : null;

// Get user's files and folders
$conn = getDBConnection();

// Get user's storage type
$stmt = $conn->prepare("SELECT storage_type FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$storage_type = ($user && isset($user['storage_type'])) ? $user['storage_type'] : 'filesystem';
$stmt->close();

// Get folders in current directory
if ($current_folder_id) {
    $stmt = $conn->prepare("SELECT id, name, created_at FROM folders WHERE user_id = ? AND parent_id = ? ORDER BY name ASC");
    $stmt->bind_param("ii", $user_id, $current_folder_id);
} else {
    $stmt = $conn->prepare("SELECT id, name, created_at FROM folders WHERE user_id = ? AND parent_id IS NULL ORDER BY name ASC");
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$result = $stmt->get_result();
$folders = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $folders[] = $row;
    }
}
$stmt->close();

// Get files in current directory
if ($current_folder_id) {
    $stmt = $conn->prepare("SELECT id, original_filename, file_size, file_type, upload_date FROM files WHERE user_id = ? AND folder_id = ? ORDER BY upload_date DESC");
    $stmt->bind_param("ii", $user_id, $current_folder_id);
} else {
    $stmt = $conn->prepare("SELECT id, original_filename, file_size, file_type, upload_date FROM files WHERE user_id = ? AND folder_id IS NULL ORDER BY upload_date DESC");
    $stmt->bind_param("i", $user_id);
}
if ($stmt->execute()) {
    $result = $stmt->get_result();
    $files = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }
    }
} else {
    $files = [];
}
$stmt->close();

// Get all user's files for storage calculation
$stmt = $conn->prepare("SELECT file_size FROM files WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$total_size = 0;
if ($stmt->execute()) {
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $total_size += $row['file_size'];
        }
    }
}
$stmt->close();

// Get breadcrumbs
$breadcrumbs = [];
$temp_folder_id = $current_folder_id;
while ($temp_folder_id) {
    $stmt = $conn->prepare("SELECT id, name, parent_id FROM folders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $temp_folder_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        array_unshift($breadcrumbs, $row);
        $temp_folder_id = $row['parent_id'];
    } else {
        $temp_folder_id = null;
    }
    $stmt->close();
}

$conn->close();


$storage_limit = 5368709120; // 5GB
$storage_percentage = ($total_size / $storage_limit) * 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MediaShare</title>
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-email {
            font-size: 14px;
            display: none;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .stat-label {
            color: #666;
            font-size: 13px;
            margin-bottom: 8px;
        }
        
        .stat-value {
            color: #333;
            font-size: 24px;
            font-weight: bold;
        }
        
        .upload-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }
        
        .upload-area {
            border: 2px dashed #667eea;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-area:hover {
            background: #f8f9ff;
        }
        
        .upload-area.drag-over {
            background: #f0f2ff;
            border-color: #764ba2;
        }
        
        .upload-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .upload-text {
            color: #666;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .upload-subtext {
            color: #999;
            font-size: 13px;
        }
        
        #fileInput {
            display: none;
        }
        
        .files-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 20px;
            color: #333;
            font-weight: 600;
        }

        .new-folder-btn {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .new-folder-btn:hover {
            background: #667eea;
            color: white;
        }

        .breadcrumbs {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .breadcrumb-item a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .breadcrumb-item a:hover {
            text-decoration: underline;
        }

        .breadcrumb-separator {
            color: #ccc;
        }
        
        .file-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.2s;
        }
        
        .file-item:hover {
            background: #e9ecef;
        }
        
        .file-icon {
            font-size: 32px;
            margin-right: 15px;
        }
        
        .file-info {
            flex: 1;
            min-width: 0;
        }
        
        .file-name {
            font-weight: 500;
            color: #333;
            margin-bottom: 4px;
            word-break: break-word;
        }
        
        .file-meta {
            font-size: 12px;
            color: #666;
        }
        
        .file-actions {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 20px;
            padding: 8px;
            border-radius: 6px;
            transition: background 0.2s;
        }
        
        .action-btn:hover {
            background: rgba(0, 0, 0, 0.05);
        }
        
        .share-modal-content {
            background: white;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
        }
        
        .share-link-container {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            margin: 15px 0;
            word-break: break-all;
            font-family: monospace;
            font-size: 13px;
            border: 1px solid #e0e0e0;
        }
        
        .copy-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .copy-btn:active {
            transform: scale(0.98);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .empty-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
        }
        
        .modal-title {
            font-size: 18px;
            margin-bottom: 15px;
            color: #333;
        }
        
        .modal-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            margin-bottom: 15px;
        }
        
        .modal-buttons {
            display: flex;
            gap: 10px;
        }
        
        .modal-btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .modal-btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .modal-btn-secondary {
            background: #e0e0e0;
            color: #333;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 2000;
            display: none;
            align-items: center;
            gap: 10px;
        }
        
        .notification.show {
            display: flex;
            animation: slideIn 0.3s;
        }
        
        .notification.success {
            border-left: 4px solid #4caf50;
        }
        
        .notification.error {
            border-left: 4px solid #f44336;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(400px);
            }
            to {
                transform: translateX(0);
            }
        }
        
        .upload-queue {
            margin-top: 20px;
            display: none;
        }
        
        .upload-queue.active {
            display: block;
        }
        
        .upload-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .upload-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        
        .upload-filename {
            font-weight: 500;
            color: #333;
            font-size: 14px;
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-right: 10px;
        }
        
        .upload-percentage {
            font-weight: 600;
            color: #667eea;
            font-size: 14px;
        }
        
        .upload-progress-bar {
            height: 6px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .upload-progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 0%;
            transition: width 0.3s;
        }
        
        .upload-status {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .upload-status.success {
            color: #4caf50;
        }
        
        .upload-status.error {
            color: #f44336;
        }
        
        @media (min-width: 768px) {
            .user-email {
                display: block;
            }
            
            .file-item {
                padding: 18px;
            }
        }
        
        @media (max-width: 480px) {
            .header {
                padding: 12px 15px;
            }
            
            .logo {
                font-size: 20px;
            }
            
            .container {
                margin: 15px auto;
                padding: 0 15px;
            }
            
            .upload-section, .files-section {
                padding: 20px 15px;
            }
            
            .upload-area {
                padding: 20px;
            }
            
            .upload-icon {
                font-size: 40px;
            }
            
            .file-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">📁 MediaShare</div>
            <div class="user-info">
                <span class="user-email"><?php echo htmlspecialchars($user_email); ?></span>
                <button class="logout-btn" onclick="logout()">Logout</button>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">Total Files</div>
                <div class="stat-value"><?php echo count($files); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Storage Used</div>
                <div class="stat-value"><?php echo formatBytes($total_size); ?></div>
                <div style="font-size: 12px; color: #666; margin-top: 5px;">
                    of <?php echo formatBytes($storage_limit); ?> (<?php echo number_format($storage_percentage, 1); ?>%)
                </div>
                <div style="height: 4px; background: #e0e0e0; border-radius: 2px; margin-top: 8px; overflow: hidden;">
                    <div style="height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: <?php echo min($storage_percentage, 100); ?>%;"></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Storage Type</div>
                <div class="stat-value" style="font-size: 16px;"><?php echo ucfirst($storage_type); ?></div>
                <a href="storage_settings.php" style="font-size: 12px; color: #667eea; text-decoration: none; display: block; margin-top: 8px;">⚙️ Change</a>
            </div>
        </div>
        
        <div class="upload-section">
            <div class="upload-area" id="uploadArea">
                <div class="upload-icon">📤</div>
                <div class="upload-text">Click to upload or drag and drop</div>
                <div class="upload-subtext">Any file type supported • Multiple files allowed</div>
            </div>
            
            <div style="text-align: center; margin: 15px 0; color: #999; font-size: 14px;">OR</div>
            
            <div style="display: flex; gap: 10px;">
                <input type="url" id="urlInput" placeholder="Paste file URL to upload from link" style="flex: 1; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px;">
                <button onclick="uploadFromURL()" style="padding: 12px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; white-space: nowrap;">Upload URL</button>
            </div>
            
            <div class="upload-queue" id="uploadQueue"></div>
            <input type="file" id="fileInput" multiple>
        </div>
        
        <div class="files-section">
            <div class="breadcrumbs">
                <div class="breadcrumb-item">
                    <a href="dashboard.php">My Files</a>
                </div>
                <?php foreach ($breadcrumbs as $crumb): ?>
                    <div class="breadcrumb-separator">/</div>
                    <div class="breadcrumb-item">
                        <a href="dashboard.php?folder_id=<?php echo $crumb['id']; ?>"><?php echo htmlspecialchars($crumb['name']); ?></a>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="section-header">
                <h2 class="section-title">
                    <?php
                        $display_name = 'Root Directory';
                        if ($current_folder_id && !empty($breadcrumbs)) {
                            $last_crumb = end($breadcrumbs);
                            $display_name = $last_crumb['name'];
                        }
                        echo htmlspecialchars($display_name);
                    ?>
                </h2>
                <button class="new-folder-btn" onclick="openNewFolderModal()">+ New Folder</button>
            </div>

            <div class="file-list" id="fileList">
                <?php if (empty($files) && empty($folders)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📂</div>
                        <div>No files or folders yet.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($folders as $folder): ?>
                        <div class="file-item folder-item" onclick="navigateToFolder(<?php echo $folder['id']; ?>)">
                            <div class="file-icon">📁</div>
                            <div class="file-info">
                                <div class="file-name"><?php echo htmlspecialchars($folder['name']); ?></div>
                                <div class="file-meta">
                                    Folder • <?php echo date('M j, Y', strtotime($folder['created_at'])); ?>
                                </div>
                            </div>
                            <div class="file-actions" onclick="event.stopPropagation()">
                                <button class="action-btn" onclick="deleteFolder(<?php echo $folder['id']; ?>)" title="Delete">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($files as $file): ?>
                        <div class="file-item" data-file-id="<?php echo $file['id']; ?>">
                            <div class="file-icon"><?php echo getFileIcon($file['file_type']); ?></div>
                            <div class="file-info">
                                <div class="file-name"><?php echo htmlspecialchars($file['original_filename']); ?></div>
                                <div class="file-meta">
                                    <?php echo formatBytes($file['file_size']); ?> • 
                                    <?php echo date('M j, Y', strtotime($file['upload_date'])); ?>
                                </div>
                            </div>
                            <div class="file-actions">
                                <button class="action-btn" onclick="shareFile(<?php echo $file['id']; ?>)" title="Share">🔗</button>
                                <button class="action-btn" onclick="downloadFile(<?php echo $file['id']; ?>)" title="Download">⬇️</button>
                                <button class="action-btn" onclick="renameFile(<?php echo $file['id']; ?>, '<?php echo htmlspecialchars($file['original_filename'], ENT_QUOTES); ?>')" title="Rename">✏️</button>
                                <button class="action-btn" onclick="deleteFile(<?php echo $file['id']; ?>)" title="Delete">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="modal" id="newFolderModal">
        <div class="modal-content">
            <h3 class="modal-title">New Folder</h3>
            <input type="text" class="modal-input" id="folderName" placeholder="Enter folder name">
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-secondary" onclick="closeNewFolderModal()">Cancel</button>
                <button class="modal-btn modal-btn-primary" onclick="confirmCreateFolder()">Create</button>
            </div>
        </div>
    </div>

    <div class="modal" id="renameModal">
        <div class="modal-content">
            <h3 class="modal-title">Rename File</h3>
            <input type="text" class="modal-input" id="newFileName" placeholder="Enter new name">
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-secondary" onclick="closeRenameModal()">Cancel</button>
                <button class="modal-btn modal-btn-primary" onclick="confirmRename()">Rename</button>
            </div>
        </div>
    </div>
    
    <div class="modal" id="shareModal">
        <div class="share-modal-content">
            <h3 class="modal-title">Share File</h3>
            <p style="color: #666; font-size: 14px; margin-bottom: 15px;">Copy this link to share your file. Anyone with this link can access the file directly.</p>
            <div class="share-link-container" id="shareLink"></div>
            <button class="copy-btn" onclick="copyShareLink()">📋 Copy Link</button>
            <div class="modal-buttons" style="margin-top: 15px;">
                <button class="modal-btn modal-btn-secondary" onclick="closeShareModal()">Close</button>
            </div>
        </div>
    </div>
    
    <div class="notification" id="notification">
        <span id="notificationText"></span>
    </div>
    
    <script>
        let currentFileId = null;
        let currentFolderId = <?php echo $current_folder_id ?? 'null'; ?>;
        let uploadQueue = [];
        let isUploading = false;
        
        // Upload functionality
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const uploadQueueDiv = document.getElementById('uploadQueue');
        
        uploadArea.addEventListener('click', () => fileInput.click());
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('drag-over');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('drag-over');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('drag-over');
            const files = e.dataTransfer.files;
            handleFiles(files);
        });
        
        fileInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
            fileInput.value = ''; // Reset input
        });
        
        function handleFiles(files) {
            for (let file of files) {
                addToQueue(file);
            }
            if (!isUploading) {
                processQueue();
            }
        }
        
        function addToQueue(file) {
            const id = Date.now() + Math.random();
            uploadQueue.push({
                id,
                file,
                progress: 0,
                status: 'waiting',
                startTime: null,
                loaded: 0,
                speed: 0,
                eta: 0
            });
            renderQueue();
        }
        
        function renderQueue() {
            if (uploadQueue.length === 0) {
                uploadQueueDiv.classList.remove('active');
                uploadQueueDiv.innerHTML = '';
                return;
            }
            
            uploadQueueDiv.classList.add('active');
            uploadQueueDiv.innerHTML = uploadQueue.map(item => `
                <div class="upload-item" data-id="${item.id}">
                    <div class="upload-item-header">
                        <div class="upload-filename">${escapeHtml(item.file.name)}</div>
                        <div class="upload-percentage">${item.progress}%</div>
                    </div>
                    <div class="upload-progress-bar">
                        <div class="upload-progress-fill" style="width: ${item.progress}%"></div>
                    </div>
                    <div class="upload-status ${item.status}">
                        ${getStatusText(item.status)}
                        ${item.status === 'uploading' ? ` • ${formatSpeed(item.speed)} • ${formatETA(item.eta)}` : ''}
                    </div>
                </div>
            `).join('');
        }

        function formatSpeed(bytesPerSecond) {
            if (bytesPerSecond === 0) return '0 B/s';
            return formatBytesJS(bytesPerSecond) + '/s';
        }

        function formatBytesJS(bytes, precision = 2) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const dm = precision < 0 ? 0 : precision;
            const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        function formatETA(seconds) {
            if (seconds === Infinity || isNaN(seconds)) return '--:--';
            if (seconds === 0) return '0s';

            if (seconds < 60) return Math.round(seconds) + 's';
            const mins = Math.floor(seconds / 60);
            const secs = Math.round(seconds % 60);
            return mins + 'm ' + secs + 's';
        }
        
        function getStatusText(status) {
            switch(status) {
                case 'waiting': return 'Waiting...';
                case 'uploading': return 'Uploading...';
                case 'success': return '✓ Uploaded successfully';
                case 'error': return '✗ Upload failed';
                default: return '';
            }
        }
        
        function processQueue() {
            if (uploadQueue.length === 0) {
                isUploading = false;
                return;
            }
            
            const item = uploadQueue.find(i => i.status === 'waiting');
            if (!item) {
                // All done, refresh after delay
                setTimeout(() => {
                    const allSuccess = uploadQueue.every(i => i.status === 'success');
                    if (allSuccess) {
                        location.reload();
                    }
                }, 1500);
                return;
            }
            
            isUploading = true;
            uploadFile(item);
        }
        
        function uploadFile(item) {
            const formData = new FormData();
            formData.append('file', item.file);
            if (currentFolderId) {
                formData.append('folder_id', currentFolderId);
            }
            
            item.status = 'uploading';
            item.startTime = Date.now();
            renderQueue();
            
            const xhr = new XMLHttpRequest();
            
            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable) {
                    const percentComplete = Math.round((e.loaded / e.total) * 100);
                    const timeElapsed = (Date.now() - item.startTime) / 1000;
                    const speed = timeElapsed > 0 ? e.loaded / timeElapsed : 0;
                    const remainingBytes = e.total - e.loaded;
                    const eta = speed > 0 ? remainingBytes / speed : 0;

                    item.progress = percentComplete;
                    item.speed = speed;
                    item.eta = eta;
                    item.loaded = e.loaded;

                    renderQueue();
                }
            });
            
            xhr.addEventListener('load', () => {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        item.status = 'success';
                        item.progress = 100;
                    } else {
                        item.status = 'error';
                    }
                } else {
                    item.status = 'error';
                }
                renderQueue();
                processQueue(); // Process next file
            });
            
            xhr.addEventListener('error', () => {
                item.status = 'error';
                renderQueue();
                processQueue();
            });
            
            xhr.open('POST', 'upload.php');
            xhr.send(formData);
        }
        
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
        
        function downloadFile(fileId) {
            window.location.href = 'file_operations.php?action=download&file_id=' + fileId;
        }
        
        function shareFile(fileId) {
            const shareLink = window.location.origin + window.location.pathname.replace('dashboard.php', '') + 'share.php?id=' + fileId;
            document.getElementById('shareLink').textContent = shareLink;
            document.getElementById('shareModal').classList.add('active');
        }
        
        function closeShareModal() {
            document.getElementById('shareModal').classList.remove('active');
        }
        
        function copyShareLink() {
            const shareLink = document.getElementById('shareLink').textContent;
            navigator.clipboard.writeText(shareLink).then(() => {
                showNotification('Link copied to clipboard!', 'success');
            }).catch(() => {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = shareLink;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showNotification('Link copied to clipboard!', 'success');
            });
        }
        
        function deleteFile(fileId) {
            if (confirm('Are you sure you want to delete this file?')) {
                fetch('file_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete&file_id=' + fileId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('File deleted successfully!', 'success');
                        document.querySelector(`[data-file-id="${fileId}"]`).remove();
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification('Delete failed: ' + data.message, 'error');
                    }
                });
            }
        }
        
        function renameFile(fileId, currentName) {
            currentFileId = fileId;
            document.getElementById('newFileName').value = currentName;
            document.getElementById('renameModal').classList.add('active');
        }
        
        function closeRenameModal() {
            document.getElementById('renameModal').classList.remove('active');
            currentFileId = null;
        }
        
        function confirmRename() {
            const newName = document.getElementById('newFileName').value.trim();
            if (!newName) {
                showNotification('Please enter a name', 'error');
                return;
            }
            
            fetch('file_operations.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=rename&file_id=' + currentFileId + '&new_name=' + encodeURIComponent(newName)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('File renamed successfully!', 'success');
                    closeRenameModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification('Rename failed: ' + data.message, 'error');
                }
            });
        }
        
        function showNotification(message, type) {
            const notification = document.getElementById('notification');
            const notificationText = document.getElementById('notificationText');
            
            notificationText.textContent = message;
            notification.className = 'notification show ' + type;
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }
        
        function logout() {
            window.location.href = 'logout.php';
        }

        function openNewFolderModal() {
            document.getElementById('newFolderModal').classList.add('active');
            document.getElementById('folderName').focus();
        }

        function closeNewFolderModal() {
            document.getElementById('newFolderModal').classList.remove('active');
            document.getElementById('folderName').value = '';
        }

        function confirmCreateFolder() {
            const name = document.getElementById('folderName').value.trim();
            if (!name) {
                showNotification('Please enter a folder name', 'error');
                return;
            }

            fetch('file_operations.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=create_folder&name=' + encodeURIComponent(name) +
                      (currentFolderId ? '&parent_id=' + currentFolderId : '')
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Folder created successfully!', 'success');
                    closeNewFolderModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification('Error: ' + data.message, 'error');
                }
            });
        }

        function navigateToFolder(id) {
            window.location.href = 'dashboard.php?folder_id=' + id;
        }

        function deleteFolder(id) {
            if (confirm('Are you sure you want to delete this folder and all its contents?')) {
                fetch('file_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete_folder&folder_id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Folder deleted successfully!', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification('Error: ' + data.message, 'error');
                    }
                });
            }
        }
        
        function uploadFromURL() {
            const urlInput = document.getElementById('urlInput');
            const url = urlInput.value.trim();
            
            if (!url) {
                showNotification('Please enter a URL', 'error');
                return;
            }
            
            if (!isValidURL(url)) {
                showNotification('Please enter a valid URL', 'error');
                return;
            }
            
            // Add to upload queue
            const id = Date.now() + Math.random();
            uploadQueue.push({ 
                id, 
                file: { name: 'Downloading from URL...' }, 
                progress: 0, 
                status: 'uploading',
                isURL: true,
                url: url
            });
            renderQueue();
            
            // Upload from URL
            let body = 'url=' + encodeURIComponent(url);
            if (currentFolderId) {
                body += '&folder_id=' + currentFolderId;
            }

            fetch('upload_from_url.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: body
            })
            .then(response => response.json())
            .then(data => {
                const item = uploadQueue.find(i => i.id === id);
                if (item) {
                    if (data.success) {
                        item.status = 'success';
                        item.progress = 100;
                        showNotification(data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        item.status = 'error';
                        showNotification(data.message, 'error');
                    }
                    renderQueue();
                }
            })
            .catch(error => {
                const item = uploadQueue.find(i => i.id === id);
                if (item) {
                    item.status = 'error';
                    renderQueue();
                }
                showNotification('Upload failed', 'error');
            });
            
            urlInput.value = '';
        }
        
        function isValidURL(string) {
            try {
                new URL(string);
                return true;
            } catch (_) {
                return false;
            }
        }
    </script>
</body>
</html>

<?php
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function getFileIcon($fileType) {
    if (strpos($fileType, 'image') !== false) return '🖼️';
    if (strpos($fileType, 'video') !== false) return '🎥';
    if (strpos($fileType, 'audio') !== false) return '🎵';
    if (strpos($fileType, 'pdf') !== false) return '📄';
    if (strpos($fileType, 'zip') !== false || strpos($fileType, 'rar') !== false) return '📦';
    if (strpos($fileType, 'text') !== false) return '📝';
    return '📄';
}
?>
