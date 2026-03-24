#!/bin/bash
# Simple Safe Export for Production - XAMPP Compatible

DB_NAME="mymediqhmis"
EXPORT_FILE="mymediqhmis_production_ready_$(date +%Y%m%d_%H%M%S).sql"
XAMPP_MYSQLDUMP="/Applications/XAMPP/xamppfiles/bin/mysqldump"

echo "🏥 MyMediQ HMIS - Production Database Export (XAMPP Compatible)"
echo "================================================================"
echo "Database: $DB_NAME"
echo "Export file: $EXPORT_FILE"
echo ""

# Simple, reliable export without problematic options
echo "📤 Exporting database..."
$XAMPP_MYSQLDUMP \
    --single-transaction \
    --routines \
    --triggers \
    --hex-blob \
    --default-character-set=utf8mb4 \
    --add-drop-table \
    --create-options \
    --disable-keys \
    --extended-insert \
    --quick \
    --set-charset \
    --comments \
    -u root \
    $DB_NAME > "$EXPORT_FILE"

if [ $? -eq 0 ]; then
    echo "✅ Database exported successfully!"
    
    # Clean up any problematic view placeholders
    echo "🔧 Cleaning up view placeholders..."
    
    # Remove empty CREATE TABLE statements for views
    sed -i.bak '/CREATE TABLE.*(\s*);$/d' "$EXPORT_FILE"
    
    # Remove backup file
    rm -f "${EXPORT_FILE}.bak"
    
    # Get file info
    FILE_SIZE=$(ls -lh "$EXPORT_FILE" | awk '{print $5}')
    LINE_COUNT=$(wc -l < "$EXPORT_FILE")
    
    echo "✅ Export cleaned and ready!"
    echo ""
    echo "🎉 SUCCESS! Your database is ready for production!"
    echo "📁 File: $EXPORT_FILE"
    echo "📊 Size: $FILE_SIZE"
    echo "📝 Lines: $LINE_COUNT"
    echo ""
    echo "🚀 PRODUCTION DEPLOYMENT STEPS:"
    echo "================================"
    echo ""
    echo "1. 📁 UPLOAD FILES:"
    echo "   - Upload $EXPORT_FILE to your server"
    echo "   - Upload your project files to /var/www/html/mymediqhmis/"
    echo ""
    echo "2. 🗄️  CREATE DATABASE:"
    echo "   CREATE DATABASE your_production_db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    echo ""
    echo "3. 📥 IMPORT DATABASE:"
    echo "   mysql -u your_username -p your_production_db_name < $EXPORT_FILE"
    echo ""
    echo "4. ⚙️  UPDATE CONFIG:"
    echo "   Edit config/database.php with production database credentials"
    echo ""
    echo "5. 🌐 CONFIGURE DOMAIN:"
    echo "   Set up hmis.bmcteachinghospital.com virtual host"
    echo ""
    echo "6. 🔒 SSL CERTIFICATE:"
    echo "   Install SSL for https://hmis.bmcteachinghospital.com"
    echo ""
    echo "✅ Your HMIS system will be production-ready!"
    
else
    echo "❌ Export failed"
    exit 1
fi