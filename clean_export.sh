#!/bin/bash
# Simple Production Export - No Foreign Key Issues
# This creates a clean import without constraint problems

DB_NAME="mymediqhmis"
EXPORT_FILE="mymediqhmis_clean_$(date +%Y%m%d_%H%M%S).sql"
XAMPP_MYSQLDUMP="/Applications/XAMPP/xamppfiles/bin/mysqldump"

echo "🏥 MyMediQ HMIS - Clean Production Export"
echo "========================================"

# Create export with foreign key handling
$XAMPP_MYSQLDUMP \
    --single-transaction \
    --add-drop-table \
    --create-options \
    --disable-keys \
    --extended-insert \
    --quick \
    --set-charset \
    --default-character-set=utf8mb4 \
    --skip-foreign-key-checks \
    -u root \
    $DB_NAME > "$EXPORT_FILE"

if [ $? -eq 0 ]; then
    # Add proper foreign key handling at the beginning
    sed -i.bak '1i\
SET FOREIGN_KEY_CHECKS = 0;\
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";\
START TRANSACTION;\
' "$EXPORT_FILE"
    
    # Add foreign key re-enable at the end
    echo "
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;" >> "$EXPORT_FILE"
    
    # Clean up
    rm -f "${EXPORT_FILE}.bak"
    
    FILE_SIZE=$(ls -lh "$EXPORT_FILE" | awk '{print $5}')
    
    echo "✅ Clean export created: $EXPORT_FILE ($FILE_SIZE)"
    echo ""
    echo "🚀 Ready for production import!"
    echo "No more foreign key constraint errors!"
    
else
    echo "❌ Export failed"
    exit 1
fi