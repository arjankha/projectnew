# Database Import Fix Guide

## Problem
MySQL/MariaDB syntax error when importing database:
```
#1064 - You have an error in your SQL syntax near ')' at line 8
CREATE TABLE `assets_v` ( );
```

## Solutions

### Solution 1: Automated Fix (Recommended)
Use the fix script we created:
```bash
cd /path/to/your/project/database/
./fix_sql_import.sh your_export_file.sql
```

### Solution 2: Manual Text Editor Fix
1. Open your SQL export file in a text editor
2. Search for lines like:
   ```sql
   CREATE TABLE `assets_v` ( );
   CREATE TABLE `some_view_name` ( );
   ```
3. Delete these empty CREATE TABLE statements
4. Also remove these comment lines:
   ```sql
   -- Stand-in structure for view `view_name`
   -- (See below for the actual view)
   ```

### Solution 3: Import with Ignore Errors
Import using command line with error ignore:
```bash
mysql -u username -p database_name < export.sql --force
```

### Solution 4: Split Import Process
1. Import tables first (skip views)
2. Then import views separately

## Prevention for Future Exports
When exporting database:
1. **phpMyAdmin**: Uncheck "Create table" in Structure section for views
2. **Command line**: Use `--skip-add-drop-table --single-transaction` flags
3. **Export views separately**: 
   ```sql
   mysqldump -u username -p --routines --triggers --events --no-data --no-create-info database_name > views_only.sql
   ```

## Production Database Configuration
Update your production database.php:
```php
$db_config = [
    'host' => 'localhost', // or your server IP
    'dbname' => 'your_production_db_name',
    'username' => 'your_production_username',
    'password' => 'your_production_password',
    'charset' => 'utf8mb4'
];
```

## Verification
After successful import, verify views exist:
```sql
SHOW FULL TABLES WHERE Table_type = 'VIEW';
```