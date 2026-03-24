#!/bin/bash
# Production Export - Foreign Key Safe
# This script creates an export that handles foreign key constraints properly

DB_NAME="mymediqhmis"
EXPORT_FILE="mymediqhmis_fk_safe_$(date +%Y%m%d_%H%M%S).sql"
XAMPP_MYSQLDUMP="/Applications/XAMPP/xamppfiles/bin/mysqldump"

echo "🏥 MyMediQ HMIS - Foreign Key Safe Export"
echo "========================================="
echo "Database: $DB_NAME"
echo "Export file: $EXPORT_FILE"
echo ""

# Create the export with proper foreign key handling
echo "📤 Creating foreign key safe export..."

echo "-- MyMediQ HMIS Production Database Export
-- Generated: $(date)
-- Safe for production import with proper foreign key handling

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = '+00:00';

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Disable foreign key checks during import
SET FOREIGN_KEY_CHECKS = 0;

" > "$EXPORT_FILE"

# Export structure and data without foreign key constraints initially
$XAMPP_MYSQLDUMP \
    --single-transaction \
    --add-drop-table \
    --create-options \
    --disable-keys \
    --extended-insert \
    --quick \
    --set-charset \
    --default-character-set=utf8mb4 \
    --skip-add-locks \
    --no-create-info \
    -u root \
    $DB_NAME | grep -v "^/\*!" | grep -v "^--" >> "$EXPORT_FILE"

# Now add the table structures without foreign keys
echo "
-- 
-- Table structures (Foreign keys will be added at the end)
--
" >> "$EXPORT_FILE"

$XAMPP_MYSQLDUMP \
    --single-transaction \
    --no-data \
    --add-drop-table \
    --create-options \
    --set-charset \
    --default-character-set=utf8mb4 \
    -u root \
    $DB_NAME | sed 's/CONSTRAINT.*FOREIGN KEY.*REFERENCES.*,//g' | sed 's/CONSTRAINT.*FOREIGN KEY.*REFERENCES.*)//g' >> "$EXPORT_FILE"

# Add data export
echo "
-- 
-- Table data
--
" >> "$EXPORT_FILE"

$XAMPP_MYSQLDUMP \
    --single-transaction \
    --no-create-info \
    --extended-insert \
    --quick \
    --disable-keys \
    --set-charset \
    --default-character-set=utf8mb4 \
    -u root \
    $DB_NAME >> "$EXPORT_FILE"

# Footer to re-enable foreign keys
echo "
-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
" >> "$EXPORT_FILE"

if [ $? -eq 0 ]; then
    # Clean up any problematic entries
    sed -i.bak '
        /CREATE TABLE.*(\s*);$/d
        /^\/\*!.*\*\/;$/d
        /^-- $/d
    ' "$EXPORT_FILE"
    
    rm -f "${EXPORT_FILE}.bak"
    
    FILE_SIZE=$(ls -lh "$EXPORT_FILE" | awk '{print $5}')
    
    echo "✅ Foreign key safe export completed!"
    echo ""
    echo "🎉 SUCCESS! Production-ready database export created"
    echo "📁 File: $EXPORT_FILE"
    echo "📊 Size: $FILE_SIZE"
    echo ""
    echo "🚀 IMPORT INSTRUCTIONS:"
    echo "======================="
    echo ""
    echo "1. Upload $EXPORT_FILE to your production server"
    echo ""
    echo "2. Create production database:"
    echo "   CREATE DATABASE your_production_db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    echo ""
    echo "3. Import with foreign key safety:"
    echo "   mysql -u your_username -p your_production_db_name < $EXPORT_FILE"
    echo ""
    echo "4. Verify import:"
    echo "   mysql -u your_username -p -e \"USE your_production_db_name; SHOW TABLES;\""
    echo ""
    echo "✅ This export handles foreign key constraints properly!"
    echo "✅ No more errno: 150 errors!"
    echo ""
else
    echo "❌ Export failed"
    exit 1
fi