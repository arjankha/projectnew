<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php 
    // Get favicon from database or use default
    $favicon = getSetting('hospital_favicon');
    if ($favicon && file_exists($_SERVER['DOCUMENT_ROOT'] . '/mymediqbnh/' . $favicon)) {
        $favicon_ext = pathinfo($favicon, PATHINFO_EXTENSION);
        $favicon_type = ($favicon_ext === 'ico') ? 'image/x-icon' : 'image/' . $favicon_ext;
        echo '<link rel="icon" href="' . url($favicon) . '" type="' . $favicon_type . '" />';
        echo '<link rel="shortcut icon" href="' . url($favicon) . '" type="' . $favicon_type . '" />';
    } else {
        echo '<link rel="icon" href="' . asset('img/mymediq/favicon.jpeg') . '" type="image/jpeg" />';
    }
    ?>

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["<?php echo asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- Core CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    
    <!-- Demo CSS (contains sidebar animations and functionality) -->
    <link rel="stylesheet" href="<?php echo asset('css/demo.css'); ?>" />
    
    <!-- Global admin styles for navbar and sidebar functionality -->
    <style>
        /* Ensure navbar dropdowns work properly */
        .navbar-nav .dropdown-menu {
            z-index: 1050;
        }
        
        /* Sidebar animations */
        .sidebar-collapsed .sidebar {
            margin-left: -250px;
        }
        
        .sidebar-show .sidebar {
            margin-left: 0;
        }
        
        /* Mobile sidebar overlay */
        @media (max-width: 991.98px) {
            .sidebar-show::before {
                content: '';
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 999;
            }
        }
        
        /* Ensure clickable elements have proper cursor */
        .navbar-nav a, .sidebar .nav-link {
            cursor: pointer;
        }
        
        /* Submenu indicator */
        .submenu-open > .nav-link .caret {
            transform: rotate(180deg);
        }
    </style>
    
    <!-- Select2 CSS for searchable dropdowns - STANDARDIZED -->
    <style>
        /* MyMediQ Standard Select2 Styling - Production Pattern */
        .select2-container--default .select2-dropdown {
            z-index: 9999;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }
        
        .select2-container {
            width: 100% !important;
        }
        
        /* Single Selection Styling - Matches Bootstrap form-control */
        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            background-color: #fff;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 12px;
            color: #495057;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
            right: 10px;
        }
        
        /* Search field styling */
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            padding: 6px 12px;
        }
        
        /* Results styling */
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #007bff;
            color: white;
        }
        
        /* Focus state */
        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        /* Multiple selection styling */
        .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }
        
        /* Placeholder styling */
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #6c757d;
        }
        
        /* Clear button */
        .select2-container--default .select2-selection--single .select2-selection__clear {
            color: #6c757d;
            cursor: pointer;
            float: right;
            font-weight: bold;
            margin-right: 20px;
        }
        
        /* Disabled state */
        .select2-container--default.select2-container--disabled .select2-selection--single {
            background-color: #e9ecef;
            color: #6c757d;
        }
        
        /* Ensure search is always visible - CRITICAL for searchability */
        .select2-search--dropdown {
            display: block !important;
        }
        
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da !important;
        }
    </style>
    
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>" />
        <?php endforeach; ?>
    <?php endif; ?>
</head>