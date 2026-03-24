<?php
/**
 * App Management - Main Dashboard
 * Manage Android/iOS app settings, icons, splash screens
 */
require_once __DIR__ . '/../../includes/initial.php';
requirePermission('manage_settings');

$pdo = getDatabaseConnection();

// Get hospital settings for defaults
$hospitalSettings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_logo', 'accent_color', 'primary_color')");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $hospitalSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Table may not exist
}

// Default values from hospital settings
$defaultAppName = $hospitalSettings['hospital_name'] ?? APP_NAME;
$defaultServerUrl = BASE_URL . '/app/';
$defaultPrimaryColor = $hospitalSettings['primary_color'] ?? $hospitalSettings['accent_color'] ?? '#1b3062';

// Get current app settings from capacitor.config.json
$capacitorConfigPath = __DIR__ . '/../../app/capacitor.config.json';
$capacitorConfig = [];
if (file_exists($capacitorConfigPath)) {
    $capacitorConfig = json_decode(file_get_contents($capacitorConfigPath), true) ?? [];
}

// Get app settings from database (handle missing table gracefully)
$appSettings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'app_%'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $appSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Settings table may not exist - that's okay, use defaults
}

// Check if Android project exists
$androidProjectExists = is_dir(__DIR__ . '/../../app/android');

// Get last build info
$lastBuildTime = $appSettings['app_last_build_time'] ?? null;
$lastBuildStatus = $appSettings['app_last_build_status'] ?? 'never';

$pageTitle = "App Management";
// Note: initial.php handles the header/layout automatically
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">
                        <i class="bi bi-phone me-2"></i>App Management
                    </h1>
                    <p class="text-muted mb-0">Configure and build your mobile application</p>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($androidProjectExists): ?>
                    <a href="build.php" class="btn btn-success">
                        <i class="bi bi-hammer me-1"></i> Build APK
                    </a>
                    <?php endif; ?>
                    <a href="download.php" class="btn btn-primary <?= !$androidProjectExists ? 'disabled' : '' ?>">
                        <i class="bi bi-download me-1"></i> Download APK
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-android2 text-primary fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">Android Project</h6>
                            <span class="badge bg-<?= $androidProjectExists ? 'success' : 'warning' ?>">
                                <?= $androidProjectExists ? 'Ready' : 'Not Initialized' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-info bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-gear text-info fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">Last Build</h6>
                            <small class="text-muted">
                                <?= $lastBuildTime ? date('M d, Y H:i', strtotime($lastBuildTime)) : 'Never' ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-box-seam text-success fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">App Version</h6>
                            <span class="fw-semibold"><?= htmlspecialchars($appSettings['app_version'] ?? '1.0.0') ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-code-square text-warning fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">Build Code</h6>
                            <span class="fw-semibold"><?= htmlspecialchars($appSettings['app_version_code'] ?? '1') ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- App Configuration -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-sliders me-2"></i>App Configuration</h5>
                </div>
                <div class="card-body">
                    <form id="appConfigForm" action="ajax/save-config.php" method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">App Name</label>
                                <input type="text" name="app_name" class="form-control" 
                                       value="<?= htmlspecialchars($capacitorConfig['appName'] ?? $defaultAppName) ?>"
                                       placeholder="<?= htmlspecialchars($defaultAppName) ?>">
                                <small class="text-muted">Display name on device (from Hospital Settings)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">App ID (Package Name)</label>
                                <?php 
                                // Generate default app ID from hospital name
                                $defaultAppId = $capacitorConfig['appId'] ?? '';
                                if (empty($defaultAppId)) {
                                    $cleanName = preg_replace('/[^a-z0-9]/', '', strtolower($defaultAppName));
                                    $defaultAppId = 'app.mymediq.' . ($cleanName ?: 'hospital');
                                }
                                ?>
                                <input type="text" name="app_id" class="form-control" 
                                       value="<?= htmlspecialchars($defaultAppId) ?>"
                                       placeholder="app.mymediq.hospital" pattern="^[a-z][a-z0-9]*(\.[a-z][a-z0-9]*)+$">
                                <small class="text-muted">Unique package identifier (e.g., app.mymediq.bmcth)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Server URL</label>
                                <input type="url" name="server_url" class="form-control" 
                                       value="<?= htmlspecialchars($capacitorConfig['server']['url'] ?? $defaultServerUrl) ?>"
                                       placeholder="<?= htmlspecialchars($defaultServerUrl) ?>">
                                <small class="text-muted">Your production web app URL (auto-detected)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">App Version</label>
                                <div class="input-group">
                                    <input type="text" name="app_version" class="form-control" 
                                           value="<?= htmlspecialchars($appSettings['app_version'] ?? '1.0.0') ?>"
                                           placeholder="1.0.0" pattern="^\d+\.\d+\.\d+$">
                                    <input type="number" name="app_version_code" class="form-control" 
                                           value="<?= htmlspecialchars($appSettings['app_version_code'] ?? '1') ?>"
                                           placeholder="1" min="1" style="max-width: 80px;">
                                </div>
                                <small class="text-muted">Version name (1.0.0) and build number (increment for each release)</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Primary Color</label>
                                <div class="input-group">
                                    <input type="color" name="primary_color" class="form-control form-control-color" 
                                           value="<?= htmlspecialchars($capacitorConfig['android']['backgroundColor'] ?? $defaultPrimaryColor) ?>">
                                    <input type="text" class="form-control" 
                                           value="<?= htmlspecialchars($capacitorConfig['android']['backgroundColor'] ?? $defaultPrimaryColor) ?>"
                                           id="primaryColorText" readonly>
                                </div>
                                <small class="text-muted">Theme color (from Hospital Settings)</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Splash Duration (ms)</label>
                                <input type="number" name="splash_duration" class="form-control" 
                                       value="<?= htmlspecialchars($capacitorConfig['plugins']['SplashScreen']['launchShowDuration'] ?? 2000) ?>"
                                       min="500" max="10000" step="100">
                                <small class="text-muted">How long splash screen shows</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Status Bar Style</label>
                                <select name="status_bar_style" class="form-select">
                                    <option value="LIGHT" <?= ($capacitorConfig['plugins']['StatusBar']['style'] ?? 'LIGHT') === 'LIGHT' ? 'selected' : '' ?>>Light (white icons)</option>
                                    <option value="DARK" <?= ($capacitorConfig['plugins']['StatusBar']['style'] ?? '') === 'DARK' ? 'selected' : '' ?>>Dark (black icons)</option>
                                </select>
                                <small class="text-muted">Status bar icon color</small>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-end gap-2">
                            <button type="reset" class="btn btn-outline-secondary">Reset</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i> Save Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Native Features -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-cpu me-2"></i>Native Features</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enableCamera" 
                                       <?= file_exists(__DIR__ . '/../../app/node_modules/@capacitor/camera') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="enableCamera">
                                    <i class="bi bi-camera me-1"></i> Camera
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enableGeolocation"
                                       <?= file_exists(__DIR__ . '/../../app/node_modules/@capacitor/geolocation') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="enableGeolocation">
                                    <i class="bi bi-geo-alt me-1"></i> Location
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enablePushNotifications"
                                       <?= file_exists(__DIR__ . '/../../app/node_modules/@capacitor/push-notifications') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="enablePushNotifications">
                                    <i class="bi bi-bell me-1"></i> Push Notifications
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Changing native features requires rebuilding the app.
                    </div>
                </div>
            </div>
        </div>

        <!-- App Assets -->
        <div class="col-lg-4">
            <!-- App Icon -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-image me-2"></i>App Icon</h5>
                </div>
                <div class="card-body text-center">
                    <?php 
                    $iconPath = '/mymediq/app/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png';
                    $iconExists = file_exists(__DIR__ . '/../../app/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png');
                    ?>
                    <div class="mb-3">
                        <div class="icon-preview mx-auto" style="width: 96px; height: 96px; border-radius: 20px; overflow: hidden; background: #f0f0f0;">
                            <?php if ($iconExists): ?>
                            <img src="<?= $iconPath ?>?t=<?= time() ?>" alt="App Icon" class="img-fluid">
                            <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center h-100">
                                <i class="bi bi-image text-muted fs-1"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Upload a 512×512 PNG image.<br>
                        Will be auto-resized for all densities.
                    </p>
                    <form id="iconUploadForm" enctype="multipart/form-data">
                        <input type="file" name="app_icon" id="appIconInput" accept="image/png" class="d-none">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.getElementById('appIconInput').click()">
                            <i class="bi bi-upload me-1"></i> Upload Icon
                        </button>
                    </form>
                </div>
            </div>

            <!-- Splash Screen -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-display me-2"></i>Splash Screen</h5>
                </div>
                <div class="card-body text-center">
                    <?php 
                    $splashPath = '/mymediq/app/android/app/src/main/res/drawable/splash.png';
                    $splashExists = file_exists(__DIR__ . '/../../app/android/app/src/main/res/drawable/splash.png');
                    ?>
                    <div class="mb-3">
                        <div class="splash-preview mx-auto" style="width: 120px; height: 200px; border-radius: 12px; overflow: hidden; background: <?= htmlspecialchars($capacitorConfig['android']['backgroundColor'] ?? '#1b3062') ?>;">
                            <?php if ($splashExists): ?>
                            <div class="d-flex align-items-center justify-content-center h-100 p-3">
                                <img src="<?= $splashPath ?>?t=<?= time() ?>" alt="Splash" class="img-fluid" style="max-height: 120px;">
                            </div>
                            <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center h-100">
                                <i class="bi bi-phone text-white fs-1 opacity-50"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($splashExists): ?>
                    <p class="text-success small mb-3">
                        <i class="bi bi-check-circle me-1"></i>Splash screen configured<br>
                        <small class="text-muted">All densities available</small>
                    </p>
                    <?php else: ?>
                    <p class="text-muted small mb-3">
                        Upload splash screen logo.<br>
                        Transparent PNG recommended.
                    </p>
                    <?php endif; ?>
                    <form id="splashUploadForm" enctype="multipart/form-data">
                        <input type="file" name="splash_image" id="splashInput" accept="image/png" class="d-none">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.getElementById('splashInput').click()">
                            <i class="bi bi-upload me-1"></i> <?= $splashExists ? 'Replace Splash' : 'Upload Splash' ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="build.php?type=debug" class="btn btn-outline-secondary">
                            <i class="bi bi-bug me-1"></i> Build Debug APK
                        </a>
                        <a href="build.php?type=release" class="btn btn-outline-primary">
                            <i class="bi bi-box-seam me-1"></i> Build Release APK
                        </a>
                        <a href="keystore.php" class="btn btn-outline-warning">
                            <i class="bi bi-key me-1"></i> Manage Signing Key
                        </a>
                        <button type="button" class="btn btn-outline-danger" onclick="syncProject()">
                            <i class="bi bi-arrow-repeat me-1"></i> Sync Project
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Color picker sync
document.querySelector('input[name="primary_color"]').addEventListener('input', function() {
    document.getElementById('primaryColorText').value = this.value;
});

// Icon upload
document.getElementById('appIconInput').addEventListener('change', function() {
    if (this.files.length > 0) {
        const formData = new FormData();
        formData.append('app_icon', this.files[0]);
        
        fetch('ajax/upload-icon.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
});

// Splash upload
document.getElementById('splashInput').addEventListener('change', function() {
    if (this.files.length > 0) {
        const formData = new FormData();
        formData.append('splash_image', this.files[0]);
        
        fetch('ajax/upload-splash.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
});

// Config form
document.getElementById('appConfigForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch(this.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Configuration saved successfully!', 'success');
        } else {
            showToast('Error: ' + data.message, 'danger');
        }
    });
});

function syncProject() {
    if (!confirm('This will sync Capacitor project. Continue?')) return;
    
    fetch('ajax/sync-project.php', { method: 'POST' })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Project synced successfully!', 'success');
        } else {
            showToast('Error: ' + data.message, 'danger');
        }
    });
}

function showToast(message, type) {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} position-fixed top-0 end-0 m-3`;
    toast.style.zIndex = 9999;
    toast.innerHTML = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
</script>

<?php // Footer is handled by initial.php automatically ?>
