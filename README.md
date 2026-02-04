# MediaShare - File Sharing Platform

A complete file-sharing website similar to MediaFire with user authentication, folder management, and admin panel.

## Features

- ✅ User Registration (Email, Phone, Password)
- ✅ User Login/Logout
- ✅ **Admin Dashboard (username: admin, password: INEX@ammar2011)**
- ✅ **Folder System - Create, Rename, Delete Folders**
- ✅ **Organize Files in Folders**
- ✅ 5GB Storage Limit Per User
- ✅ File Upload (Drag & Drop + Click to Upload)
- ✅ Upload from URL/Link
- ✅ **Multiple File Upload Queue with Speed & Time Estimation**
- ✅ **Real-time Upload Speed Display (KB/s, MB/s)**
- ✅ **Estimated Time Remaining for Uploads**
- ✅ Choose Storage Type: Filesystem or Database
- ✅ File Download
- ✅ File Sharing with Direct Raw Links (No Login Required)
- ✅ File Rename
- ✅ File Delete
- ✅ Storage Statistics with Progress Bar
- ✅ Mobile-Responsive Design
- ✅ Notifications
- ✅ Secure Password Hashing
- ✅ Streaming Support for Media Files
- ✅ **Fixed HTTP 500 Error**
- ✅ Better Error Handling

## Installation Instructions

### 1. Upload Files
Upload all files to your web hosting server:
- config.php
- signup.php
- signin.php
- dashboard.php
- storage_settings.php
- **folder_operations.php** (NEW - folder management)
- upload.php
- upload_from_url.php
- file_operations.php
- share.php
- logout.php
- index.php
- **admin_login.php** (NEW - admin login)
- **admin_dashboard.php** (NEW - admin panel)
- **admin_logout.php** (NEW - admin logout)
- .htaccess

### 2. Create Uploads Directory
Create a folder named `uploads` in the same directory as your PHP files:
```
chmod 755 uploads
```

### 3. Database Setup
The database tables will be created automatically when you first access the site.

**NEW Database Credentials:**
- **Host:** sql310.inexteamhost.dpdns.org
- **Database:** inex_41072458_mediafireclaude
- **Username:** inex_41072458
- **Password:** INEX@ammar2011

### 4. File Permissions
Make sure the following have proper permissions:
```
chmod 644 *.php
chmod 644 .htaccess
chmod 644 .user.ini
chmod 755 uploads/
```

### 5. Upload Limits Configuration

**IMPORTANT:** The system supports files up to **500MB** per upload.

Two configuration files are provided:

**Option A: .htaccess (Recommended)**
- Already configured with 500MB limit
- Works on most Apache servers
- Upload and replace existing .htaccess

**Option B: .user.ini (Backup)**
- Use if .htaccess doesn't work
- Upload to website root
- Wait 5 minutes for changes to take effect

**Check Your Configuration:**
1. Upload `check_config.php` to your site
2. Access it in browser to see current PHP limits
3. **Delete it after checking** (security)

If both options fail, contact your hosting provider to increase:
- upload_max_filesize = 500M
- post_max_size = 500M

### 6. Access Your Site
Navigate to your website URL. You'll be redirected to the signin page. Click "Sign Up" to create your first account.

## Usage

### Admin Access
1. Go to `admin_login.php`
2. Username: `admin`
3. Password: `INEX@ammar2011`
4. View all users, files, and storage statistics
5. Admin account is auto-created on first database initialization

**Admin Dashboard Features:**
- Total users, files, and storage statistics
- View all user accounts with their storage usage
- View all uploaded files across all users
- See storage type preferences
- Monitor system usage

### Creating an Account
1. Go to signup.php
2. Enter your email, phone number, and password
3. Click "Sign Up"
4. You'll be redirected to login

### Folder Management (NEW)
1. Click "📁 New Folder" button on dashboard
2. Enter folder name and click "Create"
3. Click on folder to open it
4. Upload files inside folders
5. Create subfolders within folders
6. Rename folders with ✏️ button
7. Delete folders with 🗑️ button (deletes all contents)
8. Navigate folders like a file explorer

### Storage Settings
1. Login to your dashboard
2. Click "⚙️ Change" under Storage Type
3. Choose between **Filesystem** or **Database** storage:

**Filesystem Storage (Recommended):**
- ✓ Faster file access
- ✓ Better for large files
- ✓ Supports streaming
- ✓ Less database load
- ✗ Files in server folders

**Database Storage:**
- ✓ All data in one database
- ✓ Easier backups
- ✓ No permission issues
- ✗ Slower for large files
- ✗ Increases database size
- ✗ Not ideal for files over 10MB

4. Click "Save Storage Settings"

### Uploading Files

**Method 1: Upload from Computer**
1. Login to your account
2. Click the upload area or drag and drop multiple files
3. **See real-time upload progress with:**
   - Upload percentage (0-100%)
   - Current upload speed (KB/s or MB/s)
   - Estimated time remaining
4. Files upload one by one in a queue
5. Uploaded files appear in current folder

**Method 2: Upload from URL**
1. Paste any file URL in the "Paste file URL" field
2. Click "Upload URL"
3. File will be downloaded and added to your storage
4. Perfect for grabbing files from other websites

**Upload Queue Features:**
- Shows each file being uploaded
- Individual progress bar per file
- Real-time speed monitoring (e.g., "2.5 MB/s • 15s remaining")
- Status indicators: Waiting, Uploading, Success, Error
- Upload multiple files simultaneously (processed sequentially)

### Storage Limit
- Each user has **5GB** total storage
- Progress bar shows usage percentage
- Upload blocked when limit reached
- Delete files to free up space

### Managing Files
- **Share:** Click the 🔗 icon to get a direct raw link
- **Download:** Click the ⬇️ icon
- **Rename:** Click the ✏️ icon, enter new name, confirm
- **Delete:** Click the 🗑️ icon, confirm deletion

### Sharing Files
1. Click the 🔗 (Share) button on any file
2. Copy the generated link
3. Share with anyone - **no login required to access**
4. Link provides **direct raw file access** (perfect for embedding images, videos, etc.)
5. Supports **streaming** for media files

## File Structure

```
/
├── config.php                # Database configuration & functions
├── index.php                 # Redirects to signin
├── signup.php                # User registration page
├── signin.php                # User login page
├── dashboard.php             # Main file management dashboard (FIXED)
├── storage_settings.php      # Storage type selection
├── folder_operations.php     # Folder CRUD operations (NEW)
├── upload.php                # Handles file uploads
├── upload_from_url.php       # Handles URL uploads
├── file_operations.php       # Handles rename, delete, download
├── share.php                 # Public file sharing
├── logout.php                # User logout
├── admin_login.php           # Admin panel login (NEW)
├── admin_dashboard.php       # Admin dashboard (NEW)
├── admin_logout.php          # Admin logout (NEW)
├── .htaccess                 # Apache configuration
└── uploads/                  # Directory for uploaded files (filesystem mode)
```

## Database Tables

### users
- id (PRIMARY KEY)
- email (UNIQUE)
- phone
- password (hashed)
- storage_type (filesystem or database)
- **is_admin** (0 or 1) - NEW
- created_at

### folders (NEW)
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- folder_name
- parent_id (FOREIGN KEY - for subfolders)
- created_at

### files
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- **folder_id** (FOREIGN KEY - nullable) - NEW
- filename (stored name)
- original_filename (display name)
- file_size
- file_type
- file_data (LONGBLOB - for database storage)
- storage_type (filesystem or database)
- upload_date

## Security Features

- ✅ Password hashing with PHP's password_hash()
- ✅ SQL injection protection with prepared statements
- ✅ Session-based authentication
- ✅ CSRF protection through session validation
- ✅ File type validation
- ✅ User isolation (users can only access their own files)
- ✅ Protected config file via .htaccess

## Mobile Optimization

The entire interface is optimized for mobile devices with:
- Responsive layouts
- Touch-friendly buttons
- Optimized font sizes
- Mobile-specific CSS breakpoints
- Drag and drop support on mobile browsers

## Browser Support

- Chrome (recommended)
- Firefox
- Safari
- Edge
- Mobile browsers (iOS Safari, Chrome Mobile)

## New Features Explained

### Fixed HTTP 500 Error
- Resolved duplicate function definitions in dashboard.php
- Moved helper functions to proper location
- Dashboard now loads correctly without errors
- All PHP syntax errors fixed

### Fixed Filename Display
- **Problem:** Filenames with Arabic/Unicode characters showed as URL-encoded text (%D9%82...)
- **Solution:** Added urldecode() to properly display all characters
- Works with all languages: Arabic, Chinese, Japanese, etc.
- Filenames now display correctly in file lists

### Admin Dashboard
- Accessible at `admin_login.php`
- **Login:** username: `admin`, password: `INEX@ammar2011`
- **View All Users:** See every registered user with email, phone, files count, storage usage
- **View All Files:** Monitor all uploaded files across the system
- **Statistics:** Total users, total files, total storage used
- **User Details:** Storage type preferences, join dates
- Auto-created on first database initialization
- Secure admin-only access

### Folder System
- **Create Folders:** Organize files into folders and subfolders
- **Navigate:** Click folders to browse inside
- **Nested Structure:** Create folders within folders (unlimited depth)
- **Folder Operations:**
  - Create new folders with custom names
  - Rename folders
  - Delete folders (removes all contents)
- **Upload to Folders:** Files uploaded while in a folder stay in that folder
- **Database Cascading:** Deleting a folder automatically deletes all files and subfolders
- **Clean UI:** Folders shown above files with folder icons

### Upload Speed & Time Estimation
- **Real-time Speed:** Shows current upload speed (e.g., "2.5 MB/s")
- **Time Remaining:** Calculates and displays estimated time (e.g., "15s remaining")
- **Dynamic Updates:** Speed and time update during upload
- **Format Variations:**
  - B/s for slow uploads
  - KB/s for medium speeds
  - MB/s for fast uploads
  - Time shown in seconds (s), minutes (m), or hours (h)
- **Visible in Queue:** Each uploading file shows speed and time

### 5GB Storage Limit
- Every user gets 5GB of free storage
- Real-time storage usage shown on dashboard
- Visual progress bar indicating usage percentage
- Upload automatically blocked when limit reached
- Clear error message showing remaining space
- Delete old files to free up space

### Upload from URL
- Paste any direct file link to upload
- System downloads file and adds to your storage
- Works with images, videos, documents, etc.
- Counts towards your 5GB limit
- Perfect for importing files from other sites
- Example URLs:
  - Direct image: `https://example.com/image.jpg`
  - PDF file: `https://example.com/document.pdf`
  - Any direct download link

### Storage Type Selection
Users can choose how their files are stored:

**Filesystem Storage (Default & Recommended):**
- Files saved in `uploads/` folder on server
- Fast access and downloads
- Ideal for large files (videos, archives)
- Direct streaming support
- Better server performance
- Use this unless you have specific database needs

**Database Storage:**
- Files stored as binary data in MySQL
- Everything in one place
- Database backups include files
- Good for small files (<10MB)
- Increases database size significantly
- May hit hosting database limits

**When to use Database Storage:**
- Small files only (documents, images)
- Need atomic transactions
- Want centralized backups
- No file system access

**When to use Filesystem Storage:**
- Any large files (>10MB)
- Videos, audio, archives
- Need fast streaming
- Want better performance

### Upload Queue System
- Upload multiple files at once
- See which file is currently uploading
- Individual progress percentage for each file
- Status indicators (Waiting, Uploading, Success, Error)
- Files upload sequentially to ensure stability

### Direct File Sharing
- Each file gets a unique shareable link
- Links work without requiring login
- **Raw file access** - perfect for:
  - Embedding images in websites (`<img src="share_link">`)
  - Direct video/audio streaming
  - PDF viewing in browser
  - Direct downloads
- Supports HTTP range requests for media streaming
- Copy link with one click

### Example Use Cases
```html
<!-- Embed shared image -->
<img src="https://yoursite.com/share.php?id=123">

<!-- Direct video link -->
<video src="https://yoursite.com/share.php?id=456" controls></video>

<!-- Direct download link -->
<a href="https://yoursite.com/share.php?id=789">Download File</a>
```

## Troubleshooting

### HTTP 500 Error - FIXED ✅
The dashboard.php HTTP 500 error has been resolved. If you still see this error:
- Make sure you uploaded the latest dashboard.php
- Check PHP error logs for specific issues
- Ensure PHP version is 7.4 or higher
- Verify all files are uploaded correctly

### Upload Errors Fixed
This version includes comprehensive error handling:

**Common Upload Errors and Solutions:**

1. **"File exceeds upload_max_filesize"** or **"File exceeds server upload limit"**
   - **Solution 1:** Upload the new .htaccess file (already set to 500MB)
   - **Solution 2:** Upload .user.ini file and wait 5 minutes
   - **Solution 3:** Use check_config.php to verify your limits
   - **Solution 4:** Contact hosting provider to increase limits
   - **See:** UPLOAD_FIX_GUIDE.md for detailed steps

2. **Files over 500MB won't upload**
   - This is the maximum per-file limit
   - Split large files or compress them
   - Or contact hosting to increase limits further

2. **"Storage limit exceeded"**
   - You've reached your 5GB limit
   - Delete some files to free up space
   - Check storage usage on dashboard

3. **"Failed to write file to disk"**
   - Check `uploads/` folder permissions (should be 755)
   - Ensure sufficient disk space on server

4. **"Database insert failed"**
   - Check database connection in config.php
   - Verify database credentials
   - For database storage: may hit size limits

5. **URL Upload Fails**
   - Ensure URL is direct link to file
   - Some sites block direct downloads
   - Try downloading manually then uploading

### Upload not working?
- Check that the `uploads/` directory exists and has write permissions (755)
- Check PHP upload limits in .htaccess or php.ini

### Database connection error?
- Verify database credentials in config.php
- Ensure MySQL server is accessible
- Check if database exists

### Files not showing?
- Clear browser cache
- Check if you're logged in
- Verify files exist in database and uploads folder

## Customization

### Change Upload Limits
Edit `.htaccess`:
```
php_value upload_max_filesize 200M
php_value post_max_size 200M
```

### Change Color Theme
Edit the CSS `background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);` in each PHP file to your preferred gradient.

### Add File Type Restrictions
Edit `upload.php` to add file type validation.

## Support

For issues or questions, check:
1. File permissions
2. Database connection
3. PHP error logs
4. Browser console for JavaScript errors

## License

Free to use and modify for personal and commercial projects.
