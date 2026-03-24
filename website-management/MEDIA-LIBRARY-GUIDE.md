# Universal Media Library - Integration Guide

## What I Created

A **centralized, reusable media library system** that allows you to *browse ALL images* from the entire `/uploads/` directory structure without needing to upload duplicates.

## Files Created

1. **`ajax/universal-media-library.php`** - Backend API that recursively scans all upload folders
2. **`media-library-modal.php`** - Reusable modal component with complete UI and JavaScript

## Key Features

✅ **Browse ALL Images** - See images from all folders (hero, pages, sections, facilities, doctors, departments, etc.)  
✅ **Folder Browser** - Left sidebar shows folder structure with image counts  
✅ **Search & Sort** - Search by filename, sort by date/name/size  
✅ **Upload New** - Upload to any folder without leaving the modal  
✅ **Preview & Select** - Click image to select (blue border + checkmark), then insert  
✅ **Auto-Preview** - Selected image appears below input field automatically  
✅ **No Duplicates** - See all existing images before uploading  

## How to Use in ANY Page

### Step 1: Include the Modal Component

Add this line at the END of your PHP file (after closing `</form>` or before final `</div>`):

```php
<?php include __DIR__ . '/media-library-modal.php'; ?>
```

### Step 2: Add Button to Your Input Fields

Replace any image upload button with:

```html
<div class="input-group">
    <input type="text" name="your_field_name" id="your_field_name" class="form-control">
    <button type="button" class="btn btn-outline-primary" onclick="openUniversalMediaLibrary('your_field_name')">
        <i class="fas fa-images me-1"></i> Choose Image
    </button>
</div>
```

**Important:** The input field MUST have an `id` attribute matching its `name`.

### Step 3: Done! 

That's it. The function `openUniversalMediaLibrary('field_id')` is globally available once you include the modal.

## Example Integration

```php
<!-- In your form -->
<div class="col-12">
    <label>Background Image</label>
    <div class="input-group">
        <input type="text" name="hero_bg" id="hero_bg" class="form-control" 
               value="<?= $data['hero_bg'] ?>">
        <button type="button" class="btn btn-primary" 
                onclick="openUniversalMediaLibrary('hero_bg')">
            <i class="fas fa-images"></i> Choose
        </button>
    </div>
</div>

<!-- At end of file, before closing PHP tag -->
<?php include __DIR__ . '/media-library-modal.php'; ?>
```

## Pages Already Using It

✅ `academics-editor.php` - All 5 image fields now use the universal library

## Folders Scanned

The library automatically scans these folders:
- `/uploads/hero/`
- `/uploads/pages/`
- `/uploads/sections/`
- `/uploads/facilities/`
- `/uploads/testimonials/`
- `/uploads/news/`
- `/uploads/doctors/`
- `/uploads/departments/`
- `/uploads/buildings/`
- `/uploads/services/`
- And ALL other subfolders!

## Benefits

1. **No More Duplicates** - See all existing images before uploading
2. **Faster Workflow** - Browse 1000s of images instead of upload 100 times
3. **Centralized** - One component used everywhere = consistent UX
4. **Easy Maintenance** - Update one file, affects all pages
5. **Future Proof** - Add new folders, they appear automatically

## Customization

To add more upload folders in the upload dropdown, edit `media-library-modal.php` line ~28:

```html
<select name="folder" class="form-select form-select-sm mb-2">
    <option value="your_new_folder">Your New Folder</option>
</select>
```

The folder must exist in `/uploads/` directory.
