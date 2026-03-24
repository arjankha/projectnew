# MyMediQ Layout System

## Overview
The MyMediQ layout system provides a standardized way to include sidebar, navbar, header, and footer components across all pages, eliminating code duplication and ensuring consistency.

## Layout Files Created

### 1. Main Layout (with authentication)
- **layout-start.php** - Includes header, sidebar, navbar, and authentication check
- **layout-end.php** - Includes footer and closing tags

### 2. Simple Layout (no authentication)
- **layout-simple-start.php** - Basic layout without sidebar/navbar (for login pages)
- **layout-simple-end.php** - Simple closing layout

## Usage Examples

### For Regular Admin Pages
```php
<?php
// Page configuration
$pageTitle = "Patient Management";
$additionalCSS = ['css/custom-page.css']; // Optional
$additionalJS = ['js/custom-script.js'];  // Optional
$inlineCSS = 'body { background: #f5f5f5; }'; // Optional
$inlineJS = 'console.log("Page loaded");';    // Optional

// Include layout start
include '../../includes/layout-start.php';
?>

<!-- Your page content here -->
<div class="page-header">
    <h3><?php echo $pageTitle; ?></h3>
</div>

<div class="row">
    <div class="col-12">
        <!-- Page content -->
    </div>
</div>

<?php include '../../includes/layout-end.php'; ?>
```

### For Login/Public Pages
```php
<?php
$pageTitle = "Login";
include '../../includes/layout-simple-start.php';
?>

<!-- Login form content -->
<div class="row justify-content-center">
    <div class="col-md-6">
        <!-- Login form -->
    </div>
</div>

<?php include '../../includes/layout-simple-end.php'; ?>
```

## Features

### Automatic Includes
- ✅ **Sidebar** - Navigation menu with permissions
- ✅ **Navbar** - Top navigation bar
- ✅ **Header** - Meta tags, CSS, fonts, icons
- ✅ **Footer** - Copyright and core JavaScript files

### Built-in Assets
- ✅ **Bootstrap 5** - UI framework
- ✅ **Font Awesome 6** - Icon library
- ✅ **Select2** - Searchable dropdowns (included by default)
- ✅ **jQuery** - JavaScript library
- ✅ **KaiAdmin** - Admin template assets

### Configuration Options
- **$pageTitle** - Sets the page title
- **$additionalCSS** - Array of additional CSS files
- **$additionalJS** - Array of additional JavaScript files
- **$inlineCSS** - Inline CSS styles
- **$inlineJS** - Inline JavaScript code
- **$skipAuthCheck** - Skip authentication (for public pages)

### Authentication
- Automatic session handling
- Login redirect for unauthenticated users
- User ID validation for permissions

## Migration Guide

### Before (Old Method)
```php
<?php
session_start();
require_once '../../config/config.php';

// Check authentication
if (!isset($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = "My Page";
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo $pageTitle; ?></title>
    <!-- Manual CSS includes -->
    <link href="bootstrap.min.css" rel="stylesheet">
    <link href="kaiadmin.min.css" rel="stylesheet">
    <!-- etc... -->
</head>
<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-panel">
            <?php include 'navbar.php'; ?>
            <div class="container">
                <!-- Content -->
            </div>
            <?php include 'footer.php'; ?>
        </div>
    </div>
    <!-- Manual JS includes -->
    <script src="jquery.min.js"></script>
    <script src="bootstrap.min.js"></script>
    <!-- etc... -->
</body>
</html>
```

### After (New Layout System)
```php
<?php
$pageTitle = "My Page";
include '../../includes/layout-start.php';
?>

<!-- Content -->

<?php include '../../includes/layout-end.php'; ?>
```

## Benefits

1. **🔥 Reduced Code**: 90% less boilerplate code
2. **⚡ Consistency**: All pages use same structure
3. **🛡️ Security**: Centralized authentication
4. **📱 Responsive**: Bootstrap 5 by default
5. **🔧 Maintainable**: One place to update global assets
6. **🎨 Flexible**: Easy to add page-specific CSS/JS
7. **🚀 Performance**: Optimized asset loading

## File Structure
```
includes/
├── layout-start.php          # Main layout header
├── layout-end.php            # Main layout footer  
├── layout-simple-start.php   # Simple layout header
├── layout-simple-end.php     # Simple layout footer
├── sidebar.php               # Navigation sidebar
├── navbar.php                # Top navigation
├── footer.php                # Page footer
└── header.php                # Legacy header (still available)
```

This system makes it mandatory to use the sidebar, navbar, header, and footer components while providing flexibility for page-specific customizations.