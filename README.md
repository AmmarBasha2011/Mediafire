# MediaShare - File Sharing Platform

A complete file-sharing website similar to MediaFire with user authentication and file management capabilities.

## Features

- ✅ User Registration (Email, Phone, Password)
- ✅ User Login/Logout
- ✅ **5GB Storage Limit Per User**
- ✅ File Upload (Drag & Drop + Click to Upload)
- ✅ **Upload from URL/Link**
- ✅ **Multiple File Upload Queue with Individual Progress**
- ✅ **Real-time Upload Percentage Display**
- ✅ **Choose Storage Type: Filesystem or Database**
- ✅ File Download
- ✅ **File Sharing with Direct Raw Links (No Login Required)**
- ✅ File Rename
- ✅ File Delete
- ✅ Storage Statistics with Progress Bar
- ✅ Mobile-Responsive Design
- ✅ Notifications
- ✅ Secure Password Hashing
- ✅ **Streaming Support for Media Files**
- ✅ **Better Error Handling**

## Installation Instructions

### 1. Upload Files
Upload all files to your web hosting server:
- config.php
- signup.php
- signin.php
- dashboard.php
- **storage_settings.php** (NEW - storage type selection)
- upload.php
- **upload_from_url.php** (NEW - upload from link)
- file_operations.php
- share.php
- logout.php
- index.php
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
chmod 755 uploads/
```

### 5. Access Your Site
Navigate to your website URL. You'll be redirected to the signin page. Click "Sign Up" to create your first account.

## Usage

### Creating an Account
1. Go to signup.php
2. Enter your email, phone number, and password
3. Click "Sign Up"
4. You'll be redirected to login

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
3. **See real-time upload progress for each file**
4. **Files upload one by one with percentage display**
5. Uploaded files appear in "My Files" section

**Method 2: Upload from URL** (NEW)
1. Paste any file URL in the "Paste file URL" field
2. Click "Upload URL"
3. File will be downloaded and added to your storage
4. Perfect for grabbing files from other websites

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
├── dashboard.php             # Main file management dashboard
├── storage_settings.php      # Storage type selection (NEW)
├── upload.php                # Handles file uploads
├── upload_from_url.php       # Handles URL uploads (NEW)
├── file_operations.php       # Handles rename, delete, download
├── share.php                 # Public file sharing
├── logout.php                # User logout
├── .htaccess                 # Apache configuration
└── uploads/                  # Directory for uploaded files (filesystem mode)
```

## Database Tables

### users
- id (PRIMARY KEY)
- email (UNIQUE)
- phone
- password (hashed)
- **storage_type** (filesystem or database) - NEW
- created_at

### files
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- filename (stored name)
- original_filename (display name)
- file_size
- file_type
- **file_data** (LONGBLOB - for database storage) - NEW
- **storage_type** (filesystem or database) - NEW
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

### Upload Errors Fixed
This version includes comprehensive error handling:

**Common Upload Errors and Solutions:**

1. **"File exceeds upload_max_filesize"**
   - Edit `.htaccess` and increase `upload_max_filesize`
   - Or contact your hosting provider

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
