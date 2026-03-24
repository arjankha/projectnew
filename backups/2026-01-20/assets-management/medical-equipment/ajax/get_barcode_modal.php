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
    
    // Get equipment details
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name
        FROM equipments e
        LEFT JOIN departments d ON e.department = d.id
        WHERE e.id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        http_response_code(404);
        exit('Equipment not found');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    exit('Database error');
}
?>

<div class="barcode-container">
    <div class="equipment-info mb-4">
        <h6><strong><?php echo htmlspecialchars($equipment['name']); ?></strong></h6>
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>Unique ID:</strong> <?php echo htmlspecialchars($equipment['unique_id']); ?></p>
                <p class="mb-1"><strong>Department:</strong> <?php echo htmlspecialchars($equipment['department_name'] ?? 'N/A'); ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Company:</strong> <?php echo htmlspecialchars($equipment['company'] ?? 'N/A'); ?></p>
                <p class="mb-1"><strong>Model:</strong> <?php echo htmlspecialchars($equipment['model'] ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>
    
    <div class="barcode-display text-center">
        <div class="barcode-image-container mb-3">
            <img id="barcodeImage" 
                 src="ajax/generate_barcode.php?equipment_id=<?php echo $equipment_id; ?>&format=png&t=<?php echo time(); ?>" 
                 alt="Barcode for <?php echo htmlspecialchars($equipment['unique_id']); ?>"
                 class="img-fluid border p-2"
                 style="background: white; max-width: 350px;"
                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMzAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI2Y4ZjlmYSIvPjx0ZXh0IHg9IjE1MCIgeT0iNTAiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZmlsbD0iIzY2NiI+QmFyY29kZSBVbmF2YWlsYWJsZTwvdGV4dD48L3N2Zz4=';">
        </div>
        
        <div class="barcode-text mb-3">
            <code style="font-size: 1.2rem; font-weight: bold; background: #f8f9fa; padding: 0.5rem; border-radius: 4px;"><?php echo htmlspecialchars($equipment['unique_id']); ?></code>
        </div>
        
        <div class="barcode-actions">
            <button type="button" class="btn btn-primary btn-sm me-2" onclick="printBarcode(<?php echo $equipment_id; ?>, '<?php echo htmlspecialchars($equipment['unique_id']); ?>')">
                <i class="fas fa-print me-1"></i>Print Barcode
            </button>
            <button type="button" class="btn btn-success btn-sm me-2" onclick="downloadBarcode(<?php echo $equipment_id; ?>, '<?php echo htmlspecialchars($equipment['unique_id']); ?>')">
                <i class="fas fa-download me-1"></i>Download PNG
            </button>
            <button type="button" class="btn btn-info btn-sm" onclick="downloadBarcodeSVG(<?php echo $equipment_id; ?>, '<?php echo htmlspecialchars($equipment['unique_id']); ?>')">
                <i class="fas fa-vector-square me-1"></i>Download SVG
            </button>
        </div>
    </div>
</div>

<style>
.barcode-container {
    max-width: 600px;
    margin: 0 auto;
}

.barcode-image-container {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    border: 2px dashed #dee2e6;
    min-height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.equipment-info {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}

.barcode-actions .btn {
    margin: 0.25rem;
}

@media print {
    .barcode-actions, .equipment-info {
        display: none !important;
    }
    
    .barcode-display {
        text-align: center;
        margin: 2rem auto;
    }
    
    .barcode-image-container {
        background: white !important;
        border: none !important;
        padding: 0 !important;
    }
}

@media (max-width: 576px) {
    .barcode-actions {
        flex-direction: column;
    }
    
    .barcode-actions .btn {
        width: 100%;
        margin: 0.25rem 0;
    }
}
</style>

<script>
function printBarcode(equipmentId, uniqueId) {
    // Create a new window for printing
    const printWindow = window.open('', '_blank', 'width=500,height=400');
    const timestamp = new Date().getTime();
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Barcode - ${uniqueId}</title>
            <style>
                body { 
                    margin: 0; 
                    padding: 20px; 
                    text-align: center; 
                    font-family: Arial, sans-serif; 
                    background: white;
                }
                .barcode-print { 
                    margin: 20px auto; 
                    max-width: 400px;
                }
                .equipment-id { 
                    font-size: 16px; 
                    font-weight: bold; 
                    margin-top: 15px; 
                    font-family: 'Courier New', monospace; 
                    letter-spacing: 2px;
                }
                .barcode-img { 
                    max-width: 100%; 
                    height: auto; 
                    border: 1px solid #ddd;
                    padding: 10px;
                    background: white;
                }
                .print-header {
                    font-size: 18px;
                    font-weight: bold;
                    margin-bottom: 20px;
                    color: #333;
                }
                .print-buttons {
                    margin-top: 30px;
                }
                .print-btn {
                    padding: 10px 20px; 
                    margin: 0 10px;
                    border: none; 
                    border-radius: 5px; 
                    cursor: pointer;
                    font-size: 14px;
                }
                .btn-primary { background: #007bff; color: white; }
                .btn-secondary { background: #6c757d; color: white; }
                .btn-primary:hover { background: #0056b3; }
                .btn-secondary:hover { background: #545b62; }
                
                @media print {
                    .no-print { display: none !important; }
                    body { padding: 0; margin: 0; }
                    .barcode-print { margin: 0; }
                    .print-header { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="print-header no-print">Equipment Barcode</div>
            <div class="barcode-print">
                <img src="ajax/generate_barcode.php?equipment_id=${equipmentId}&format=png&t=${timestamp}" 
                     alt="Barcode" class="barcode-img"
                     onload="this.style.display='block';"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div style="display:none; padding: 20px; border: 1px solid #ddd; background: #f8f9fa;">
                    Barcode could not be loaded
                </div>
                <div class="equipment-id">${uniqueId}</div>
            </div>
            <div class="print-buttons no-print">
                <button onclick="window.print()" class="print-btn btn-primary">
                    <i class="fas fa-print"></i> Print
                </button>
                <button onclick="window.close()" class="print-btn btn-secondary">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
}

function downloadBarcode(equipmentId, uniqueId) {
    const timestamp = new Date().getTime();
    const link = document.createElement('a');
    link.href = `ajax/generate_barcode.php?equipment_id=${equipmentId}&format=png&t=${timestamp}`;
    link.download = `barcode_${uniqueId}.png`;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function downloadBarcodeSVG(equipmentId, uniqueId) {
    const timestamp = new Date().getTime();
    
    fetch(`ajax/generate_barcode.php?equipment_id=${equipmentId}&format=svg&t=${timestamp}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(svgContent => {
            const blob = new Blob([svgContent], { type: 'image/svg+xml' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `barcode_${uniqueId}.svg`;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(link.href);
        })
        .catch(error => {
            console.error('Error downloading SVG:', error);
            alert('Error downloading SVG barcode. Please try again.');
        });
}
</script>