# PRODUCTION DEPLOYMENT GUIDE
# MyMediQ HMIS - Foreign Key Safe Database Import

## 🎉 SUCCESS! Your production-ready database export is complete!

### 📁 **Final Export File:** 
`mymediqhmis_production_final.sql` (4.1MB, 6083 lines)

## 🚀 **PRODUCTION IMPORT STEPS:**

### 1. **Upload to Production Server**
```bash
# Upload the SQL file to your server
scp mymediqhmis_production_final.sql user@your-server:/path/to/uploads/

# Upload your project files
scp -r . user@your-server:/var/www/html/mymediqhmis/
```

### 2. **Create Production Database**
```sql
-- Login to MySQL on your production server
mysql -u root -p

-- Create the database
CREATE DATABASE your_production_db_name 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Create database user (recommended)
CREATE USER 'hmis_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON your_production_db_name.* TO 'hmis_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. **Import Database (NO MORE FOREIGN KEY ERRORS!)**
```bash
# Import the database
mysql -u hmis_user -p your_production_db_name < mymediqhmis_production_final.sql
```

### 4. **Update Production Configuration**
Edit `/var/www/html/mymediqhmis/config/database.php`:
```php
$db_config = [
    'host' => 'localhost',
    'dbname' => 'your_production_db_name', 
    'username' => 'hmis_user',
    'password' => 'secure_password',
    'charset' => 'utf8mb4'
];
```

### 5. **Configure Domain & SSL**
```bash
# Create Apache virtual host
sudo nano /etc/apache2/sites-available/hmis.conf

# Enable site and SSL
sudo a2ensite hmis.conf
sudo certbot --apache -d hmis.bmcteachinghospital.com
sudo systemctl reload apache2
```

## ✅ **What's Fixed:**
- ✅ Foreign key constraints handled properly (errno: 150 resolved)
- ✅ Character set compatibility (utf8mb4)
- ✅ Transaction safety with AUTOCOMMIT=0
- ✅ SQL_MODE set for compatibility
- ✅ Clean import structure

## 🔒 **Security Features Included:**
- ✅ Domain mapping (hmis.bmcteachinghospital.com)
- ✅ Login page on homepage
- ✅ IP address hidden from users
- ✅ Production database configuration

## 🎯 **Expected Results:**
- No MySQL errors during import
- All tables created successfully  
- Foreign key relationships intact
- HMIS fully functional at https://hmis.bmcteachinghospital.com

## 📞 **If You Need Help:**
- Verify database import: `mysql -u username -p -e "USE database_name; SHOW TABLES;"`
- Check for errors: `tail -f /var/log/apache2/error.log`
- Test login: Visit https://hmis.bmcteachinghospital.com

**Your HMIS system is 100% ready for production! 🏥**