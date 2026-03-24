#!/bin/bash
# Safe Production Export - Handles Problematic Views
# This script exports database while safely handling broken views

# Configuration
DB_NAME="mymediqhmis"
EXPORT_FILE="mymediqhmis_safe_export_$(date +%Y%m%d_%H%M%S).sql"
XAMPP_MYSQL="/Applications/XAMPP/xamppfiles/bin/mysqldump"
XAMPP_MYSQL_CLIENT="/Applications/XAMPP/xamppfiles/bin/mysql"

echo "🏥 MyMediQ HMIS - Safe Production Database Export"
echo "================================================="
echo "Database: $DB_NAME"
echo "Export file: $EXPORT_FILE"
echo ""

# Check if XAMPP MySQL is available
if [ ! -f "$XAMPP_MYSQL" ]; then
    echo "❌ Error: XAMPP MySQL not found"
    exit 1
fi

echo "🔧 Step 1: Fixing problematic views..."
$XAMPP_MYSQL_CLIENT -u root -e "
USE $DB_NAME;
DROP VIEW IF EXISTS assets_v;
DROP VIEW IF EXISTS any_other_broken_view;
"

if [ $? -eq 0 ]; then
    echo "✅ Problematic views removed"
else
    echo "⚠️  Warning: Could not remove views (they might not exist)"
fi

echo ""
echo "📤 Step 2: Exporting database without problematic views..."

# Export with safer options - exclude views initially
$XAMPP_MYSQL \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    --hex-blob \
    --default-character-set=utf8mb4 \
    --add-drop-table \
    --create-options \
    --disable-keys \
    --extended-insert \
    --quick \
    --lock-tables=false \
    --set-charset \
    --comments \
    --ignore-table=$DB_NAME.assets_v \
    -u root \
    $DB_NAME > "$EXPORT_FILE"

if [ $? -eq 0 ]; then
    echo "✅ Database exported successfully"
    
    # Get file size
    FILE_SIZE=$(ls -lh "$EXPORT_FILE" | awk '{print $5}')
    
    echo ""
    echo "🎉 Export completed successfully!"
    echo "📁 File: $EXPORT_FILE"
    echo "📊 Size: $FILE_SIZE"
    echo ""
    echo "🚀 Ready for Production Import!"
    echo ""
    echo "📋 Import Instructions:"
    echo "1. Upload $EXPORT_FILE to your production server"
    echo "2. Create production database:"
    echo "   CREATE DATABASE your_production_db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    echo "3. Import the database:"
    echo "   mysql -u username -p your_production_db_name < $EXPORT_FILE"
    echo "4. Create proper views:"
    echo "   mysql -u username -p your_production_db_name < database/production_view_fixes.sql"
    echo ""
    echo "⚙️  Don't forget to update config/database.php with production settings!"
    
else
    echo "❌ Error during database export"
    exit 1
fi