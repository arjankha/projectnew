<?php
/**
 * Patient App - Emergency SOS
 * Quick ambulance call, emergency contacts, location sharing
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

// Check if logged in (optional for SOS - can be used by anyone)
$isLoggedIn = isset($_SESSION['patient_id']);
$patientId = $_SESSION['patient_id'] ?? null;
$patientName = $_SESSION['patient_name'] ?? '';
$patientPhone = '';

$pdo = getDatabaseConnection();

// Get patient phone if logged in
if ($patientId) {
    try {
        $stmt = $pdo->prepare("SELECT phone, COALESCE(full_name, CONCAT(first_name, ' ', last_name)) as name FROM patients WHERE id = ?");
        $stmt->execute([$patientId]);
        $patient = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($patient) {
            $patientPhone = $patient['phone'] ?? '';
            $patientName = $patient['name'] ?? $patientName;
        }
    } catch (PDOException $e) {
        error_log('SOS patient fetch error: ' . $e->getMessage());
    }
}

// Get emergency contacts
$emergencyContacts = [];
try {
    $stmt = $pdo->query("
        SELECT id, name, phone, type, description 
        FROM emergency_contacts 
        WHERE is_active = 1 
        ORDER BY display_order, type, name
    ");
    $emergencyContacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Emergency contacts error: ' . $e->getMessage());
}

// Hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalPhone = getSetting('hospital_phone', '');
$primaryColor = getSetting('primary_color', '#0f477c');

$pageTitle = "Emergency SOS";
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body class="sos-page">
    <!-- SOS Header -->
    <header class="sos-header">
        <a href="dashboard.php" class="back-btn">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Emergency SOS</h1>
        <div style="width: 40px;"></div>
    </header>

    <main class="sos-content">
        <!-- Main SOS Button -->
        <div class="sos-main-section">
            <div class="sos-button-container">
                <button class="sos-button" id="sosButton" onclick="triggerSOS()">
                    <div class="sos-pulse"></div>
                    <div class="sos-pulse delay"></div>
                    <div class="sos-icon">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <span class="sos-text">SOS</span>
                </button>
                <p class="sos-instruction">Tap for Emergency Ambulance</p>
            </div>

            <!-- Location Status -->
            <div class="location-status" id="locationStatus">
                <i class="bi bi-geo-alt"></i>
                <span id="locationText">Tap to get your location</span>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="tel:<?= htmlspecialchars($hospitalPhone ?: '102') ?>" class="quick-action-btn hospital">
                <i class="bi bi-hospital"></i>
                <span>Hospital</span>
            </a>
            <a href="tel:100" class="quick-action-btn police">
                <i class="bi bi-shield-fill"></i>
                <span>Police</span>
            </a>
            <a href="tel:101" class="quick-action-btn fire">
                <i class="bi bi-fire"></i>
                <span>Fire</span>
            </a>
            <a href="tel:102" class="quick-action-btn ambulance">
                <i class="bi bi-truck"></i>
                <span>Ambulance</span>
            </a>
        </div>

        <!-- Emergency Contacts -->
        <?php if (!empty($emergencyContacts)): ?>
        <div class="emergency-contacts-section">
            <h3>Emergency Contacts</h3>
            <div class="contacts-list">
                <?php foreach ($emergencyContacts as $contact): ?>
                <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="contact-item">
                    <div class="contact-icon <?= htmlspecialchars($contact['type']) ?>">
                        <?php
                        $icons = [
                            'ambulance' => 'bi-truck',
                            'police' => 'bi-shield-fill',
                            'fire' => 'bi-fire',
                            'hospital' => 'bi-hospital',
                            'helpline' => 'bi-telephone-fill',
                            'other' => 'bi-telephone-fill'
                        ];
                        ?>
                        <i class="bi <?= $icons[$contact['type']] ?? 'bi-telephone-fill' ?>"></i>
                    </div>
                    <div class="contact-info">
                        <span class="contact-name"><?= htmlspecialchars($contact['name']) ?></span>
                        <span class="contact-phone"><?= htmlspecialchars($contact['phone']) ?></span>
                        <?php if ($contact['description']): ?>
                        <span class="contact-desc"><?= htmlspecialchars($contact['description']) ?></span>
                        <?php endif; ?>
                    </div>
                    <i class="bi bi-telephone-outbound-fill call-icon"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent SOS Requests (if logged in) -->
        <?php if ($isLoggedIn): ?>
        <div class="recent-sos-section" id="recentSosSection" style="display: none;">
            <h3>Recent Requests</h3>
            <div class="recent-list" id="recentSosList"></div>
        </div>
        <?php endif; ?>
        
        <!-- Powered By Footer -->
        <div class="powered-by light" style="margin-top: 30px;">
            Powered by <strong>MyMediQ HMIS</strong>
        </div>
    </main>

    <!-- SOS Confirmation Modal -->
    <div class="sos-modal" id="sosModal">
        <div class="sos-modal-content">
            <div class="sos-modal-icon sending" id="modalIcon">
                <i class="bi bi-send-fill"></i>
            </div>
            <h2 id="modalTitle">Sending SOS...</h2>
            <p id="modalMessage">Please wait while we connect you to emergency services</p>
            
            <div class="sos-form" id="sosForm" style="display: none;">
                <div class="form-group">
                    <label>Your Name</label>
                    <input type="text" id="sosName" value="<?= htmlspecialchars($patientName) ?>" placeholder="Enter your name">
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" id="sosPhone" value="<?= htmlspecialchars($patientPhone) ?>" placeholder="Enter phone number" required pattern="[0-9]{10}" maxlength="10" title="Please enter a valid 10-digit mobile number">
                </div>
                <div class="form-group">
                    <label>Description (optional)</label>
                    <textarea id="sosDescription" placeholder="Describe the emergency..." rows="2"></textarea>
                </div>
                <button class="confirm-sos-btn" onclick="confirmSOS()">
                    <i class="bi bi-send-fill"></i> Send SOS Request
                </button>
            </div>
            
            <div class="sos-success" id="sosSuccess" style="display: none;">
                <p class="success-msg">Help is on the way!</p>
                <p class="sos-id">Request ID: <span id="sosIdDisplay"></span></p>
                <button class="close-modal-btn" onclick="closeSosModal()">OK</button>
            </div>
            
            <button class="cancel-sos-btn" id="cancelBtn" onclick="closeSosModal()">Cancel</button>
        </div>
    </div>

    <!-- External CSS from pages/sos.css -->
    <link rel="stylesheet" href="../css/pages/sos.css">

    <script>
        let currentLocation = null;
        
        // Get location on page load
        document.addEventListener('DOMContentLoaded', function() {
            getLocation();
            <?php if ($isLoggedIn): ?>
            loadRecentSOS();
            <?php endif; ?>
        });
        
        // Get user's location
        function getLocation() {
            const statusEl = document.getElementById('locationStatus');
            const textEl = document.getElementById('locationText');
            
            if (!navigator.geolocation) {
                textEl.textContent = 'Location not supported';
                return;
            }
            
            textEl.textContent = 'Getting location...';
            
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    currentLocation = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    textEl.textContent = 'Location captured ✓';
                    statusEl.classList.add('active');
                    
                    // Try to get address
                    reverseGeocode(currentLocation.lat, currentLocation.lng);
                },
                (error) => {
                    textEl.textContent = 'Tap to retry location';
                    statusEl.onclick = getLocation;
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }
        
        // Reverse geocode to get address
        function reverseGeocode(lat, lng) {
            // Using OpenStreetMap Nominatim (free, no API key needed)
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(r => r.json())
                .then(data => {
                    if (data.display_name) {
                        currentLocation.address = data.display_name;
                    }
                })
                .catch(e => console.log('Geocode error:', e));
        }
        
        // Trigger SOS
        function triggerSOS() {
            const modal = document.getElementById('sosModal');
            const form = document.getElementById('sosForm');
            const cancelBtn = document.getElementById('cancelBtn');
            
            modal.classList.add('active');
            
            // Show form after brief delay
            setTimeout(() => {
                document.getElementById('modalTitle').textContent = 'Emergency Details';
                document.getElementById('modalMessage').textContent = 'Fill in your details to send SOS';
                document.getElementById('modalIcon').style.display = 'none';
                form.style.display = 'block';
                cancelBtn.style.display = 'block';
            }, 500);
        }
        
        // Confirm and send SOS
        function confirmSOS() {
            const name = document.getElementById('sosName').value;
            const phone = document.getElementById('sosPhone').value;
            const description = document.getElementById('sosDescription').value;
            
            if (!phone) {
                alert('Phone number is required');
                return;
            }
            
            // Show sending state
            document.getElementById('sosForm').style.display = 'none';
            document.getElementById('cancelBtn').style.display = 'none';
            document.getElementById('modalIcon').style.display = 'flex';
            document.getElementById('modalTitle').textContent = 'Sending SOS...';
            document.getElementById('modalMessage').textContent = 'Contacting emergency services';
            
            // Send SOS request
            fetch('../api/v1/sos', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    caller_name: name,
                    caller_phone: phone,
                    description: description,
                    location_lat: currentLocation?.lat,
                    location_lng: currentLocation?.lng,
                    location_address: currentLocation?.address
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // Show success
                    document.getElementById('modalIcon').className = 'sos-modal-icon success';
                    document.getElementById('modalIcon').innerHTML = '<i class="bi bi-check-lg"></i>';
                    document.getElementById('modalIcon').style.animation = 'none';
                    document.getElementById('modalTitle').textContent = 'SOS Sent!';
                    document.getElementById('modalMessage').style.display = 'none';
                    document.getElementById('sosIdDisplay').textContent = '#' + data.data.sos_id;
                    document.getElementById('sosSuccess').style.display = 'block';
                } else {
                    alert(data.message || 'Failed to send SOS');
                    closeSosModal();
                }
            })
            .catch(err => {
                alert('Network error. Please call emergency services directly.');
                closeSosModal();
            });
        }
        
        // Close modal
        function closeSosModal() {
            const modal = document.getElementById('sosModal');
            modal.classList.remove('active');
            
            // Reset modal state
            setTimeout(() => {
                document.getElementById('sosForm').style.display = 'none';
                document.getElementById('sosSuccess').style.display = 'none';
                document.getElementById('cancelBtn').style.display = 'block';
                document.getElementById('modalIcon').className = 'sos-modal-icon sending';
                document.getElementById('modalIcon').innerHTML = '<i class="bi bi-send-fill"></i>';
                document.getElementById('modalIcon').style.display = 'flex';
                document.getElementById('modalIcon').style.animation = '';
                document.getElementById('modalTitle').textContent = 'Sending SOS...';
                document.getElementById('modalMessage').textContent = 'Please wait while we connect you to emergency services';
                document.getElementById('modalMessage').style.display = 'block';
            }, 300);
            
            // Reload recent SOS
            <?php if ($isLoggedIn): ?>
            loadRecentSOS();
            <?php endif; ?>
        }
        
        // Load recent SOS requests
        function loadRecentSOS() {
            fetch('../api/v1/sos')
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.data && data.data.length > 0) {
                        const section = document.getElementById('recentSosSection');
                        const list = document.getElementById('recentSosList');
                        
                        list.innerHTML = data.data.map(sos => `
                            <div class="recent-item">
                                <div>
                                    <div style="color: white; font-weight: 500;">#${sos.id}</div>
                                    <div style="color: rgba(255,255,255,0.5); font-size: 0.8rem;">
                                        ${new Date(sos.created_at).toLocaleDateString()}
                                    </div>
                                </div>
                                <span class="status ${sos.status}">${sos.status}</span>
                            </div>
                        `).join('');
                        
                        section.style.display = 'block';
                    }
                })
                .catch(e => console.log('Recent SOS error:', e));
        }
    </script>
</body>
</html>
