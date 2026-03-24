# 🔧 UPLOAD TROUBLESHOOTING & TESTING

## Problem Identified
The upload was failing because of **session authentication**. 

### ✅ Fixed Issues:
1. ✅ Improved session handling in `upload-image.php`
2. ✅ Improved session handling in `ajax/universal-media-library.php`  
3. ✅ Added proper JSON responses for auth errors
4. ✅ Better error messages

---

## 🧪 How to Test Upload

### Step 1: Check If You're Logged In

**Open this page:**
```
http://localhost/mymediqhmis/website-management/debug-upload-test.php
```

**What you'll see:**
- ✅ **Green card** = You're logged in → Upload will work
- ❌ **Red card** = You're NOT logged in → Upload will fail

### Step 2: Login (Choose One Method)

**Option A: Proper Login** (Recommended)
```
http://localhost/mymediqhmis/auth/login.php
```
Login with your real credentials.

**Option B: Fake Login** (Testing Only)
On the debug page, click **"Fake Login (Test Only)"** button.  
This creates a temporary test session.

⚠️ **DELETE these files after testing:**
- `debug-fake-login.php`
- `debug-upload-test.php`

### Step 3: Test Upload

After logging in, the debug page will:
- Show your session details (User ID, Session ID)
- Enable the upload form
- Show detailed logs of what happens during upload
- Display success/error with full details

---

## 📋 Testing Checklist

```
□ Visit debug-upload-test.php
□ Confirm you're logged in (green status)
□ Select a folder from dropdown
□ Choose an image file (JPG/PNG/GIF/WebP under 5MB)
□ Click "Test Upload"
□ Watch the debug log in real-time
□ Verify image was uploaded successfully
□ Check if image appears in /uploads/{folder}/
```

---

## 🎯 Test in Real Academics Editor

After upload works in debug page:

1. **Open:** `http://localhost/mymediqhmis/website-management/academics-editor.php`
2. **Click:** Any "Choose Image" button (Hero, Welcome, Dean's Message)
3. **Modal Opens:** Should show all existing images
4. **Click:** "Upload New Image" button
5. **Select folder:** Choose destination folder
6. **Choose file:** Pick an image
7. **Click Upload:** Watch progress bar
8. **Success:** Image appears in grid instantly

---

## 🐛 If Upload Still Fails

### Check Console Errors
1. Open browser DevTools (F12)
2. Go to Console tab
3. Try upload again
4. Look for red error messages
5. Share the error with me

### Check Network Tab
1. Open DevTools → Network tab
2. Try upload
3. Find "upload-image.php" request
4. Click on it → Check:
   - Status Code (should be 200)
   - Response tab (shows JSON)
   - Preview tab (shows success: true/false)

### Verify Files Were Created
```bash
ls -lah /Applications/XAMPP/xamppfiles/htdocs/mymediqhmis/uploads/pages/
```
Should show newly uploaded files with timestamps.

---

## 📝 Current Upload Settings

- **Allowed Types:** JPEG, PNG, GIF, WebP
- **Max Size:** 5 MB
- **Upload Path:** `/uploads/{folder}/`
- **Filename Format:** `{prefix}_{timestamp}_{unique_id}.{ext}`
- **Authentication:** Required (session-based)

---

## 🔐 Session Requirements

Upload will **ONLY work** if:
```php
$_SESSION['user_id']  // Must exist and not be empty
```

If you get "Not authenticated" error:
1. Clear browser cookies
2. Login again properly
3. Or use the fake login for testing

---

## ✅ Expected Success Response

```json
{
  "success": true,
  "url": "/mymediqhmis/uploads/pages/page_1738905234_abc123.jpg",
  "filename": "page_1738905234_abc123.jpg",
  "size": 245678,
  "type": "image/jpeg"
}
```

## ❌ Expected Error Responses

**Not Logged In:**
```json
{
  "success": false,
  "message": "Not authenticated. Please log in first."
}
```

**Invalid File Type:**
```json
{
  "success": false,
  "message": "Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed."
}
```

**File Too Large:**
```json
{
  "success": false,
  "message": "File too large. Maximum size is 5MB."
}
```

---

## 📞 Need Help?

Share with me:
1. Screenshot of debug-upload-test.php (session status section)
2. Console errors (F12 → Console tab)
3. Network response (F12 → Network tab → upload-image.php)
