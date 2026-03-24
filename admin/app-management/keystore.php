<?php
/**
 * Keystore Management Page
 * Create and manage signing keys for Android app
 */
require_once __DIR__ . '/../../includes/initial.php';
requirePermission('manage_settings');

$pageTitle = "Signing Key Management";

$keystorePath = __DIR__ . '/../../app/keystore/android.keystore';
$hasKeystore = file_exists($keystorePath);
$keystoreInfo = null;

if ($hasKeystore) {
    $keystoreInfo = [
        'created' => date('M d, Y H:i', filemtime($keystorePath)),
        'size' => round(filesize($keystorePath) / 1024, 2) . ' KB'
    ];
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Signing Key Management</h5>
                            <p class="text-sm mb-0 text-muted">Manage your Android app signing key (keystore)</p>
                        </div>
                        <a href="/admin/app-management/" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-2"></i>Back to App Management
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    
                    <!-- Warning Box -->
                    <div class="alert alert-warning mb-4">
                        <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Important Notice</h6>
                        <p class="mb-2 text-sm">
                            The signing key (keystore) is extremely important for your app:
                        </p>
                        <ul class="text-sm mb-0">
                            <li><strong>Keep it safe:</strong> If you lose your keystore, you won't be able to update your app on Play Store</li>
                            <li><strong>Keep it secret:</strong> Anyone with your keystore can sign apps as you</li>
                            <li><strong>Remember passwords:</strong> Store your keystore password and key password securely</li>
                            <li><strong>Backup regularly:</strong> Keep multiple backups in secure locations</li>
                        </ul>
                    </div>
                    
                    <div class="row">
                        <!-- Current Keystore Status -->
                        <div class="col-md-6">
                            <div class="card border h-100">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-key me-2"></i>Current Keystore</h6>
                                </div>
                                <div class="card-body">
                                    <?php if ($hasKeystore): ?>
                                    <div class="text-center mb-3">
                                        <i class="fas fa-key fa-4x text-success mb-3"></i>
                                        <h6 class="text-success">Keystore Found</h6>
                                    </div>
                                    
                                    <table class="table table-sm">
                                        <tr>
                                            <td class="text-muted">Location:</td>
                                            <td><code>android-app/android.keystore</code></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Created:</td>
                                            <td><?php echo $keystoreInfo['created']; ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Size:</td>
                                            <td><?php echo $keystoreInfo['size']; ?></td>
                                        </tr>
                                    </table>
                                    
                                    <div class="d-flex gap-2 mt-3">
                                        <a href="download-keystore.php" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-download me-2"></i>Download Backup
                                        </a>
                                        <button class="btn btn-outline-danger btn-sm" onclick="confirmDeleteKeystore()">
                                            <i class="fas fa-trash me-2"></i>Delete
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <div class="text-center">
                                        <i class="fas fa-key fa-4x text-muted mb-3"></i>
                                        <h6 class="text-muted">No Keystore Found</h6>
                                        <p class="text-sm text-muted">Create a new keystore or upload an existing one.</p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Create/Upload Keystore -->
                        <div class="col-md-6">
                            <div class="card border h-100">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-plus me-2"></i>Create New Keystore</h6>
                                </div>
                                <div class="card-body">
                                    <form id="createKeystoreForm">
                                        <div class="mb-3">
                                            <label class="form-label">Keystore Password</label>
                                            <input type="password" name="store_pass" class="form-control" 
                                                   minlength="6" required placeholder="At least 6 characters">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Key Alias</label>
                                            <input type="text" name="key_alias" class="form-control" 
                                                   value="bmcth-key" required placeholder="e.g., my-key-alias">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Key Password</label>
                                            <input type="password" name="key_pass" class="form-control" 
                                                   minlength="6" required placeholder="At least 6 characters">
                                        </div>
                                        
                                        <hr>
                                        <p class="text-sm text-muted mb-2">Certificate Information:</p>
                                        
                                        <div class="row">
                                            <div class="col-6 mb-2">
                                                <label class="form-label small">Your Name (CN)</label>
                                                <input type="text" name="cn" class="form-control form-control-sm" 
                                                       value="BMCTH" required>
                                            </div>
                                            <div class="col-6 mb-2">
                                                <label class="form-label small">Organization (O)</label>
                                                <input type="text" name="o" class="form-control form-control-sm" 
                                                       value="Birat Medical College">
                                            </div>
                                            <div class="col-6 mb-2">
                                                <label class="form-label small">City (L)</label>
                                                <input type="text" name="l" class="form-control form-control-sm" 
                                                       value="Biratnagar">
                                            </div>
                                            <div class="col-6 mb-2">
                                                <label class="form-label small">Country (C)</label>
                                                <input type="text" name="c" class="form-control form-control-sm" 
                                                       value="NP" maxlength="2">
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label small">Validity (years)</label>
                                            <input type="number" name="validity" class="form-control form-control-sm" 
                                                   value="25" min="1" max="100">
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary w-100" <?php echo $hasKeystore ? 'disabled' : ''; ?>>
                                            <i class="fas fa-plus me-2"></i>Create Keystore
                                        </button>
                                        
                                        <?php if ($hasKeystore): ?>
                                        <p class="text-sm text-danger mt-2 mb-0">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            Delete existing keystore first to create a new one
                                        </p>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Upload Existing Keystore -->
                    <div class="card border mt-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-upload me-2"></i>Upload Existing Keystore</h6>
                        </div>
                        <div class="card-body">
                            <form id="uploadKeystoreForm" enctype="multipart/form-data">
                                <div class="row align-items-end">
                                    <div class="col-md-6">
                                        <label class="form-label">Keystore File (.jks or .keystore)</label>
                                        <input type="file" name="keystore" class="form-control" accept=".jks,.keystore" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Keystore Password</label>
                                        <input type="password" name="store_pass" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-success w-100" <?php echo $hasKeystore ? 'disabled' : ''; ?>>
                                            <i class="fas fa-upload me-2"></i>Upload Keystore
                                        </button>
                                    </div>
                                </div>
                                
                                <?php if ($hasKeystore): ?>
                                <p class="text-sm text-danger mt-2 mb-0">
                                    <i class="fas fa-exclamation-circle me-1"></i>
                                    Delete existing keystore first to upload a different one
                                </p>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Keystore Info for Current Project -->
                    <?php if ($hasKeystore): ?>
                    <div class="card border mt-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Keystore Configuration</h6>
                        </div>
                        <div class="card-body">
                            <p class="text-sm text-muted">
                                To use this keystore for release builds, add the following to your 
                                <code>app/android/keystore.properties</code> file:
                            </p>
                            <pre class="bg-light p-3 rounded"><code>storeFile=../../android-app/android.keystore
storePassword=YOUR_KEYSTORE_PASSWORD
keyAlias=YOUR_KEY_ALIAS
keyPassword=YOUR_KEY_PASSWORD</code></pre>
                            
                            <p class="text-sm text-muted mt-3">
                                Or set up signing in <code>app/android/app/build.gradle</code>:
                            </p>
                            <pre class="bg-light p-3 rounded" style="font-size: 11px;"><code>android {
    signingConfigs {
        release {
            storeFile file('../../android-app/android.keystore')
            storePassword 'YOUR_KEYSTORE_PASSWORD'
            keyAlias 'YOUR_KEY_ALIAS'
            keyPassword 'YOUR_KEY_PASSWORD'
        }
    }
    buildTypes {
        release {
            signingConfig signingConfigs.release
        }
    }
}</code></pre>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('createKeystoreForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (this.querySelector('button[type="submit"]').disabled) return;
    
    const formData = new FormData(this);
    
    // Show loading
    const btn = this.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
    
    fetch('ajax/create-keystore.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        
        if (data.success) {
            showToast('Keystore created successfully!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message || 'Failed to create keystore', 'error');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        showToast('Request failed: ' + err.message, 'error');
    });
});

document.getElementById('uploadKeystoreForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (this.querySelector('button[type="submit"]').disabled) return;
    
    const formData = new FormData(this);
    
    const btn = this.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Uploading...';
    
    fetch('ajax/upload-keystore.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        
        if (data.success) {
            showToast('Keystore uploaded successfully!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast(data.message || 'Failed to upload keystore', 'error');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        showToast('Request failed: ' + err.message, 'error');
    });
});

function confirmDeleteKeystore() {
    if (confirm('Are you sure you want to delete the keystore?\n\nWARNING: If this is your only copy, you will not be able to update your app on Play Store!')) {
        if (confirm('This action cannot be undone. Are you absolutely sure?')) {
            deleteKeystore();
        }
    }
}

function deleteKeystore() {
    fetch('ajax/delete-keystore.php', {method: 'POST'})
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('Keystore deleted', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message || 'Failed to delete keystore', 'error');
        }
    });
}

function showToast(message, type) {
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
