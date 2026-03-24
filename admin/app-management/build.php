<?php
/**
 * Build Management Page
 * Detailed APK building and signing options
 */
require_once __DIR__ . '/../../includes/initial.php';
requirePermission('manage_settings');

$pageTitle = "Build APK";

// Helper to get proper home directory
function getHomeDir() {
    $home = getenv('HOME');
    if (empty($home) || !is_dir($home)) {
        $home = posix_getpwuid(posix_getuid())['dir'] ?? '/Users/' . get_current_user();
    }
    return '/' . ltrim($home, '/ ');
}
$homeDir = getHomeDir();

$configPath = __DIR__ . '/../../app/capacitor.config.json';
$config = [];
if (file_exists($configPath)) {
    $config = json_decode(file_get_contents($configPath), true) ?? [];
}

$androidDir = __DIR__ . '/../../app/android';
$hasAndroidProject = is_dir($androidDir);

// Check for existing APKs
$debugApk = $androidDir . '/app/build/outputs/apk/debug/app-debug.apk';
$releaseApk = $androidDir . '/app/build/outputs/apk/release/app-release-unsigned.apk';
$signedApk = $androidDir . '/app/build/outputs/apk/release/app-release.apk';

// Check for keystore
$keystorePath = __DIR__ . '/../../app/keystore/android.keystore';
$hasKeystore = file_exists($keystorePath);
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Build APK</h5>
                            <p class="text-sm mb-0 text-muted">Build and sign Android APK files</p>
                        </div>
                        <a href="/admin/app-management/" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-2"></i>Back to App Management
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!$hasAndroidProject): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Android project not found. Please sync the project first from the App Management page.
                    </div>
                    <?php else: ?>
                    
                    <!-- Prerequisites Check -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card border">
                                <div class="card-body text-center p-3">
                                    <i class="fab fa-java fa-2x mb-2 <?php echo is_dir($homeDir . '/.bubblewrap/jdk21') || is_dir($homeDir . '/.bubblewrap/jdk') ? 'text-success' : 'text-danger'; ?>"></i>
                                    <h6 class="mb-1">JDK</h6>
                                    <span class="badge bg-<?php echo is_dir($homeDir . '/.bubblewrap/jdk21') || is_dir($homeDir . '/.bubblewrap/jdk') ? 'success' : 'danger'; ?>">
                                        <?php echo is_dir($homeDir . '/.bubblewrap/jdk21') ? 'JDK 21' : (is_dir($homeDir . '/.bubblewrap/jdk') ? 'JDK 17' : 'Not Found'); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card border">
                                <div class="card-body text-center p-3">
                                    <i class="fab fa-android fa-2x mb-2 <?php echo is_dir($homeDir . '/.bubblewrap/android_sdk') ? 'text-success' : 'text-danger'; ?>"></i>
                                    <h6 class="mb-1">Android SDK</h6>
                                    <span class="badge bg-<?php echo is_dir($homeDir . '/.bubblewrap/android_sdk') ? 'success' : 'danger'; ?>">
                                        <?php echo is_dir($homeDir . '/.bubblewrap/android_sdk') ? 'Installed' : 'Not Found'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card border">
                                <div class="card-body text-center p-3">
                                    <i class="fas fa-folder fa-2x mb-2 text-success"></i>
                                    <h6 class="mb-1">Android Project</h6>
                                    <span class="badge bg-success">Ready</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card border">
                                <div class="card-body text-center p-3">
                                    <i class="fas fa-key fa-2x mb-2 <?php echo $hasKeystore ? 'text-success' : 'text-warning'; ?>"></i>
                                    <h6 class="mb-1">Signing Key</h6>
                                    <span class="badge bg-<?php echo $hasKeystore ? 'success' : 'warning'; ?>">
                                        <?php echo $hasKeystore ? 'Found' : 'Not Found'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Build Options -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card border h-100">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-bug me-2"></i>Debug Build</h6>
                                </div>
                                <div class="card-body">
                                    <p class="text-sm text-muted">
                                        Debug builds are for testing purposes. They include debugging tools and are signed with a debug key.
                                    </p>
                                    <ul class="text-sm mb-3">
                                        <li>Faster build time</li>
                                        <li>Larger APK size</li>
                                        <li>Debug logging enabled</li>
                                        <li>Not for production</li>
                                    </ul>
                                    
                                    <?php if (file_exists($debugApk)): ?>
                                    <div class="alert alert-info py-2 mb-3">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            Last build: <?php echo date('M d, Y H:i', filemtime($debugApk)); ?>
                                            (<?php echo round(filesize($debugApk) / 1024 / 1024, 2); ?> MB)
                                        </small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-primary btn-build" data-type="debug">
                                            <i class="fas fa-hammer me-2"></i>Build Debug APK
                                        </button>
                                        <?php if (file_exists($debugApk)): ?>
                                        <a href="download-apk.php?type=debug" class="btn btn-outline-success">
                                            <i class="fas fa-download me-2"></i>Download
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card border h-100">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-rocket me-2"></i>Release Build</h6>
                                </div>
                                <div class="card-body">
                                    <p class="text-sm text-muted">
                                        Release builds are optimized for production. They require signing with a release key before distribution.
                                    </p>
                                    <ul class="text-sm mb-3">
                                        <li>Optimized & minified code</li>
                                        <li>Smaller APK size</li>
                                        <li>No debug logging</li>
                                        <li>Ready for Play Store</li>
                                    </ul>
                                    
                                    <?php if (file_exists($releaseApk) || file_exists($signedApk)): 
                                        $lastRelease = file_exists($signedApk) ? $signedApk : $releaseApk;
                                    ?>
                                    <div class="alert alert-info py-2 mb-3">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            Last build: <?php echo date('M d, Y H:i', filemtime($lastRelease)); ?>
                                            (<?php echo round(filesize($lastRelease) / 1024 / 1024, 2); ?> MB)
                                            <?php echo file_exists($signedApk) ? '<span class="badge bg-success ms-1">Signed</span>' : '<span class="badge bg-warning ms-1">Unsigned</span>'; ?>
                                        </small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex gap-2 flex-wrap">
                                        <button class="btn btn-success btn-build" data-type="release">
                                            <i class="fas fa-hammer me-2"></i>Build Release APK
                                        </button>
                                        <?php if (file_exists($releaseApk) || file_exists($signedApk)): ?>
                                        <a href="download-apk.php?type=release" class="btn btn-outline-success">
                                            <i class="fas fa-download me-2"></i>Download
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Build Output -->
                    <div class="card border mt-4" id="buildOutputCard" style="display: none;">
                        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="fas fa-terminal me-2"></i>Build Output</h6>
                            <button class="btn btn-sm btn-outline-light" onclick="clearOutput()">
                                <i class="fas fa-trash me-1"></i>Clear
                            </button>
                        </div>
                        <div class="card-body bg-dark p-0">
                            <pre id="buildOutput" class="m-0 p-3 text-success" style="max-height: 400px; overflow-y: auto; font-size: 12px; white-space: pre-wrap;"></pre>
                        </div>
                    </div>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Build Progress Modal -->
<div class="modal fade" id="buildProgressModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-5">
                <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"></div>
                <h5 id="buildStatus">Building APK...</h5>
                <p class="text-muted mb-0" id="buildMessage">This may take a few minutes. Please wait.</p>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-build').forEach(btn => {
    btn.addEventListener('click', function() {
        const buildType = this.dataset.type;
        buildAPK(buildType);
    });
});

function buildAPK(type) {
    const modal = new bootstrap.Modal(document.getElementById('buildProgressModal'));
    modal.show();
    
    document.getElementById('buildStatus').textContent = `Building ${type} APK...`;
    document.getElementById('buildMessage').textContent = 'This may take a few minutes. Please wait.';
    
    fetch('ajax/build-apk.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `build_type=${type}`
    })
    .then(res => res.json())
    .then(data => {
        modal.hide();
        
        if (data.success) {
            showToast('Build completed successfully!', 'success');
            
            // Show output
            document.getElementById('buildOutputCard').style.display = 'block';
            document.getElementById('buildOutput').textContent = data.output || 'Build completed.';
            
            // Reload page to show download button
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast(data.message || 'Build failed', 'error');
            
            if (data.output) {
                document.getElementById('buildOutputCard').style.display = 'block';
                document.getElementById('buildOutput').textContent = data.output;
            }
        }
    })
    .catch(err => {
        modal.hide();
        showToast('Build request failed: ' + err.message, 'error');
    });
}

function clearOutput() {
    document.getElementById('buildOutputCard').style.display = 'none';
    document.getElementById('buildOutput').textContent = '';
}

function showToast(message, type) {
    // Use your existing toast implementation or alert
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type === 'error' ? 'error' : 'success',
            title: message,
            showConfirmButton: false,
            timer: 3000
        });
    } else {
        alert(message);
    }
}
</script>

<?php // Footer is handled by initial.php automatically ?>
