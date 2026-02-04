# Upload Error Fix Guide

## Problem: "File exceeds upload_max_filesize"

This error means your file is larger than the server's PHP upload limit.

## Solution Steps:

### Step 1: Upload Updated .htaccess
The .htaccess file has been updated with these limits:
- upload_max_filesize = 500M
- post_max_size = 500M
- max_execution_time = 600 seconds
- memory_limit = 256M

**Action:** Replace your current .htaccess file with the new one.

### Step 2: Try .user.ini (If Step 1 Doesn't Work)
Some hosting providers don't allow .htaccess to change PHP settings.

**Action:** Upload the .user.ini file to your website root directory.

**Wait 5 minutes** after uploading .user.ini for changes to take effect.

### Step 3: Check Your Configuration
1. Upload the `check_config.php` file to your website
2. Access it in your browser: `http://yoursite.com/check_config.php`
3. Search for these settings:
   - `upload_max_filesize` - Should be 500M or higher
   - `post_max_size` - Should be 500M or higher
   - `max_execution_time` - Should be 600 or higher
4. **Delete check_config.php after checking** (for security)

### Step 4: Contact Your Hosting Provider (If Steps 1-3 Don't Work)
If none of the above work, your hosting provider has hard limits.

**Tell them:**
"I need to increase my PHP upload limits to:
- upload_max_filesize = 500M
- post_max_size = 500M
- max_execution_time = 600"

## Current Upload Limits

After applying the fixes:
- **Maximum file size per upload:** 500MB
- **Total storage per user:** 5GB
- **Execution time:** 10 minutes per upload

## Alternative: Split Large Files

If you can't increase limits, you can:
1. Split large video files into smaller parts (under 100MB)
2. Use video compression tools to reduce file size
3. Consider using database storage for small files only

## Testing

After applying fixes:
1. Refresh your dashboard page (Ctrl+F5 or Cmd+Shift+R)
2. Try uploading a file larger than 100MB
3. Watch the upload progress with speed and time

## File Display Fix

**Problem:** Filenames showing as URL-encoded text (e.g., %D9%82%D8%B5...)

**Solution:** Already fixed in dashboard.php - filenames will now display correctly in Arabic or any language.

Just refresh your page to see the properly decoded filenames.

## Need Help?

If issues persist:
1. Check browser console for JavaScript errors (F12 → Console)
2. Check server error logs
3. Verify all files uploaded correctly
4. Make sure uploads/ folder has 755 permissions

## Quick Checklist

- [ ] Uploaded new .htaccess file
- [ ] Uploaded .user.ini file
- [ ] Waited 5 minutes
- [ ] Checked configuration with check_config.php
- [ ] Deleted check_config.php after checking
- [ ] Refreshed browser (Ctrl+F5)
- [ ] Tested upload with large file
- [ ] Verified filenames display correctly
