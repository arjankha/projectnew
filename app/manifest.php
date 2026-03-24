<?php
/**
 * Dynamic PWA Manifest
 * Generates manifest.json with hospital settings
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalLogo = getSetting('hospital_logo', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Build the base URL dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$scriptPath = dirname($_SERVER['SCRIPT_NAME']); // Gets /mymediq/app
$basePath = rtrim($scriptPath, '/'); // Remove trailing slash - /mymediq/app
$rootPath = dirname($basePath); // Gets /mymediq
$baseUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . $rootPath;

// Determine icon paths - use hospital logo if available, otherwise use default icons
$icons = [];

// Check if hospital logo exists (path is relative to project root)
$logoFullPath = __DIR__ . '/../' . $hospitalLogo;

if ($hospitalLogo && file_exists($logoFullPath)) {
    // Use hospital logo for all icon sizes
    $logoUrl = $baseUrl . '/' . $hospitalLogo;
    $logoExt = strtolower(pathinfo($hospitalLogo, PATHINFO_EXTENSION));
    $mimeType = 'image/' . ($logoExt === 'jpg' ? 'jpeg' : $logoExt);
    
    $icons = [
        [
            "src" => $logoUrl,
            "sizes" => "any",
            "type" => $mimeType,
            "purpose" => "any"
        ],
        [
            "src" => $logoUrl,
            "sizes" => "192x192",
            "type" => $mimeType,
            "purpose" => "any maskable"
        ],
        [
            "src" => $logoUrl,
            "sizes" => "512x512",
            "type" => $mimeType,
            "purpose" => "any maskable"
        ]
    ];
} else {
    // Use default icons folder
    $iconSizes = [72, 96, 128, 144, 152, 192, 384, 512];
    foreach ($iconSizes as $size) {
        $icons[] = [
            "src" => "icons/icon-{$size}x{$size}.png",
            "sizes" => "{$size}x{$size}",
            "type" => "image/png",
            "purpose" => "maskable any"
        ];
    }
}

$manifest = [
    "name" => $hospitalDisplayName,
    "short_name" => strlen($hospitalDisplayName) > 12 ? substr($hospitalDisplayName, 0, 12) : $hospitalDisplayName,
    "description" => $hospitalDisplayName . " - Book appointments, view records, and manage your health",
    "start_url" => $basePath . "/auth/splash.php",
    "display" => "standalone",
    "display_override" => ["standalone", "minimal-ui"],
    "background_color" => "#ffffff",
    "theme_color" => $primaryColor,
    "orientation" => "portrait-primary",
    "icons" => $icons,
    "categories" => ["health", "medical"],
    "lang" => "en",
    "dir" => "ltr",
    "scope" => $basePath . "/",
    "id" => $basePath . "/",
    "screenshots" => [],
    "shortcuts" => [
        [
            "name" => "Book Appointment",
            "short_name" => "Book",
            "description" => "Book a new appointment",
            "url" => $basePath . "/patient/doctors.php",
            "icons" => [["src" => "icons/shortcut-appointment.png", "sizes" => "96x96"]]
        ],
        [
            "name" => "Medical Records",
            "short_name" => "Records",
            "description" => "View medical records",
            "url" => $basePath . "/patient/records.php",
            "icons" => [["src" => "icons/shortcut-records.png", "sizes" => "96x96"]]
        ]
    ],
    "handle_links" => "preferred",
    "launch_handler" => [
        "client_mode" => ["navigate-existing", "auto"]
    ],
    "edge_side_panel" => [
        "preferred_width" => 400
    ],
    "related_applications" => [
        [
            "platform" => "play",
            "url" => "https://play.google.com/store/apps/details?id=app.mymediq.bmcth",
            "id" => "app.mymediq.bmcth"
        ]
    ],
    "prefer_related_applications" => false
];

echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
