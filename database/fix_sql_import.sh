#!/bin/bash
# Fix SQL export for MariaDB/MySQL import
# This script removes problematic empty table structures for views

if [ $# -eq 0 ]; then
    echo "Usage: $0 <sql_file>"
    echo "Example: $0 database_export.sql"
    exit 1
fi

SQL_FILE=$1
BACKUP_FILE="${SQL_FILE}.backup"

# Create backup
cp "$SQL_FILE" "$BACKUP_FILE"
echo "Backup created: $BACKUP_FILE"

# Remove empty table structures that cause syntax errors
sed -i.tmp '
# Remove empty CREATE TABLE statements for views
/^CREATE TABLE.*(\s*);$/d
# Remove stand-in structure comments for views
/^-- Stand-in structure for view/d
/^-- (See below for the actual view)/d
/^-- $/d
' "$SQL_FILE"

# Clean up temporary file
rm -f "${SQL_FILE}.tmp"

echo "Fixed SQL file: $SQL_FILE"
echo "Removed empty view placeholders that cause syntax errors"