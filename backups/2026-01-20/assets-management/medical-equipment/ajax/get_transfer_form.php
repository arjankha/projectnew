<?php
session_start();
require_once '../../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(403);
    exit('Unauthorized');
}

$equipment_id = $_GET['equipment_id'] ?? '';
if (empty($equipment_id)) {
    http_response_code(400);
    exit('Equipment ID required');
}

try {
    $pdo = getDatabaseConnection();
    
    // Get current equipment details
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as current_department, r.name as current_room
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        LEFT JOIN departments r ON e.room = r.id 
        WHERE e.id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        http_response_code(404);
        exit('Equipment not found');
    }
    
    // Get departments
    $stmt = $pdo->query("
        SELECT id, name 
        FROM departments 
        WHERE deleted_at IS NULL AND type = 'department' 
        ORDER BY name
    ");
    $departments = $stmt->fetchAll();
    
    // Get rooms
    $stmt = $pdo->query("
        SELECT id, name 
        FROM departments 
        WHERE deleted_at IS NULL AND type = 'room' 
        ORDER BY name
    ");
    $rooms = $stmt->fetchAll();
    
} catch (Exception $e) {
    http_response_code(500);
    exit('Database error');
}
?>

<form id="transferForm" method="POST" action="ajax/process_transfer.php">
    <input type="hidden" name="equipment_id" value="<?php echo $equipment_id; ?>">
    
    <div class="mb-3">
        <label class="form-label"><strong>Equipment:</strong></label>
        <div class="bg-light p-2 rounded">
            <strong><?php echo htmlspecialchars($equipment['name']); ?></strong>
            <br><small>ID: <?php echo htmlspecialchars($equipment['unique_id']); ?></small>
        </div>
    </div>
    
    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label"><strong>Current Location:</strong></label>
            <div class="bg-light p-2 rounded">
                <div>Department: <?php echo htmlspecialchars($equipment['current_department'] ?? 'N/A'); ?></div>
                <div>Room: <?php echo htmlspecialchars($equipment['current_room'] ?? 'N/A'); ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label"><strong>Transfer To:</strong></label>
        </div>
    </div>
    
    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label">New Department <span class="text-danger">*</span></label>
            <select name="to_department" class="form-select" required>
                <option value="">Select Department</option>
                <?php foreach ($departments as $dept): ?>
                <option value="<?php echo $dept['id']; ?>" <?php echo $dept['id'] == $equipment['department'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($dept['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">New Room</label>
            <select name="to_room" class="form-select">
                <option value="">Select Room</option>
                <?php foreach ($rooms as $room): ?>
                <option value="<?php echo $room['id']; ?>" <?php echo $room['id'] == $equipment['room'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($room['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Transfer Date <span class="text-danger">*</span></label>
        <input type="date" name="transfer_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Reason for Transfer <span class="text-danger">*</span></label>
        <textarea name="reason" class="form-control" rows="3" placeholder="Enter reason for equipment transfer..." required></textarea>
    </div>
    
    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label">Transferred By</label>
            <input type="text" name="transferred_by_name" class="form-control" placeholder="Enter name">
        </div>
        <div class="col-md-6">
            <label class="form-label">Contact Number</label>
            <input type="text" name="contact_number" class="form-control" placeholder="Enter contact number">
        </div>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Additional Notes</label>
        <textarea name="notes" class="form-control" rows="2" placeholder="Any additional notes..."></textarea>
    </div>
    
    <div class="d-flex justify-content-end">
        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-success">
            <i class="fas fa-exchange-alt me-2"></i>Transfer Equipment
        </button>
    </div>
</form>

<script>
$('#transferForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = $(this).find('button[type="submit"]');
    const originalText = submitBtn.html();
    
    submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...').prop('disabled', true);
    
    $.ajax({
        url: 'ajax/process_transfer.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#transferModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function() {
            alert('Error processing transfer. Please try again.');
        },
        complete: function() {
            submitBtn.html(originalText).prop('disabled', false);
        }
    });
});
</script>