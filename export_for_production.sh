#!/bin/bash
# Production-Ready Database Export Script for MyMediQ HMIS
# This script creates a clean export without problematic view placeholders

# Configuration
DB_NAME="mymediqhmis"
EXPORT_FILE="mymediqhmis_production_export_$(date +%Y%m%d_%H%M%S).sql"
XAMPP_MYSQL="/Applications/XAMPP/xamppfiles/bin/mysqldump"
XAMPP_MYSQL_CLIENT="/Applications/XAMPP/xamppfiles/bin/mysql"

echo "🏥 MyMediQ HMIS - Production Database Export"
echo "=============================================="
echo "Database: $DB_NAME"
echo "Export file: $EXPORT_FILE"
echo ""

# Check if XAMPP MySQL is available
if [ ! -f "$XAMPP_MYSQL" ]; then
    echo "❌ Error: XAMPP MySQL not found at $XAMPP_MYSQL"
    echo "Please ensure XAMPP is installed and running"
    exit 1
fi

# Test database connection
echo "🔍 Testing database connection..."
if ! $XAMPP_MYSQL_CLIENT -u root -e "USE $DB_NAME;" 2>/dev/null; then
    echo "❌ Error: Cannot connect to database '$DB_NAME'"
    echo "Please ensure:"
    echo "  - XAMPP MySQL is running"
    echo "  - Database '$DB_NAME' exists"
    echo "  - MySQL credentials are correct"
    exit 1
fi

echo "✅ Database connection successful"
echo ""

# Export database structure and data (but handle views properly)
echo "📤 Exporting database structure and data..."
$XAMPP_MYSQL \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    --hex-blob \
    --default-character-set=utf8mb4 \
    --add-drop-database \
    --add-drop-table \
    --create-options \
    --disable-keys \
    --extended-insert \
    --quick \
    --lock-tables=false \
    --set-charset \
    --comments \
    -u root \
    $DB_NAME > "$EXPORT_FILE"

if [ $? -eq 0 ]; then
    echo "✅ Database structure and data exported successfully"
else
    echo "❌ Error during database export"
    exit 1
fi

# Fix problematic view placeholders
echo "🔧 Fixing view placeholders for production compatibility..."
sed -i.bak '
    # Remove empty CREATE TABLE statements for views
    /^CREATE TABLE.*`.*_v`.*(\s*);$/d
    /^CREATE TABLE.*`.*_view`.*(\s*);$/d
    # Remove stand-in structure comments
    /^-- Stand-in structure for view/d
    /^-- (See below for the actual view)/d
    # Remove extra comment lines
    /^--$/{ N; /^--\n--$/d; }
' "$EXPORT_FILE"

# Remove backup file
rm -f "${EXPORT_FILE}.bak"

# Get file size
FILE_SIZE=$(ls -lh "$EXPORT_FILE" | awk '{print $5}')

echo "✅ View placeholders fixed"
echo ""
echo "🎉 Export completed successfully!"
echo "📁 File: $EXPORT_FILE"
echo "📊 Size: $FILE_SIZE"
echo ""
echo "📋 Next Steps for Production Import:"
echo "1. Upload this SQL file to your production server"
echo "2. Create production database: CREATE DATABASE your_production_db_name;"
echo "3. Import: mysql -u username -p your_production_db_name < $EXPORT_FILE"
echo "4. Run: mysql -u username -p your_production_db_name < database/production_view_fixes.sql"
echo ""
echo "🔒 Don't forget to:"
echo "- Update config/database.php with production credentials"
echo "- Configure SSL certificate for https://hmis.bmcteachinghospital.com"
echo "- Test all functionality after import"