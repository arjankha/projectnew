# Deployment Configuration Guide

## 🚀 Deploy MyMediQ to Any Server

This application is now **fully portable** and can be deployed to any server without changing any code!

---

## ✅ How It Works

### Dynamic Path Detection

The application automatically detects its location using:

```php
// config/config.php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$script_path = dirname($_SERVER['SCRIPT_NAME']);
define('BASE_URL', $protocol . '://' . $host . $base_path);
```

**This means**:
- ✅ Works in localhost: `http://localhost/mymediq`
- ✅ Works in root: `http://localhost/`
- ✅ Works in subdomain: `http://mymediq.example.com/`
- ✅ Works in subfolder: `http://example.com/hmis/`
- ✅ Works with HTTPS: `https://example.com/`

---

## 📦 Deployment Options

### Option 1: Deploy to Root Directory (Recommended)

**Server Path**: `/var/www/html/` or `/public_html/`

**Steps**:
1. Upload all files to server root
2. Update database credentials in `config/database.php`
3. Access: `http://yourdomain.com/`

**URLs Will Be**:
```
Homepage:      http://yourdomain.com/
Login:         http://yourdomain.com/auth/login
Doctors:       http://yourdomain.com/doctor/dr-name
Booking:       http://yourdomain.com/public/book-appointment
```

### Option 2: Deploy to Subfolder

**Server Path**: `/var/www/html/hmis/` or `/public_html/mediq/`

**Steps**:
1. Upload all files to subfolder
2. Update database credentials in `config/database.php`
3. Access: `http://yourdomain.com/hmis/`

**URLs Will Be**:
```
Homepage:      http://yourdomain.com/hmis/
Login:         http://yourdomain.com/hmis/auth/login
Doctors:       http://yourdomain.com/hmis/doctor/dr-name
Booking:       http://yourdomain.com/hmis/public/book-appointment
```

### Option 3: Deploy to Subdomain

**Server Setup**: Point subdomain to application folder

**Steps**:
1. Create subdomain: `mymediq.yourdomain.com`
2. Point document root to application folder
3. Upload all files
4. Update database credentials
5. Access: `http://mymediq.yourdomain.com/`

**URLs Will Be**:
```
Homepage:      http://mymediq.yourdomain.com/
Login:         http://mymediq.yourdomain.com/auth/login
Doctors:       http://mymediq.yourdomain.com/doctor/dr-name
Booking:       http://mymediq.yourdomain.com/public/book-appointment
```

---

## 🔧 Server Configuration

### Apache (.htaccess)

No changes needed! The `.htaccess` file is already configured to work anywhere:

```apache
RewriteEngine On
# RewriteBase is auto-detected - no hardcoded paths
```

### Nginx

If using Nginx, create this configuration:

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/html;
    index index.php index.html;

    # Doctor profile SEO URLs
    location ~ ^/doctor/([a-z0-9-]+)/?$ {
        try_files $uri /public/doctor-profile.php?slug=$1;
    }

    location ~ ^/doctors/([a-z0-9-]+)/?$ {
        try_files $uri /public/doctor-profile.php?slug=$1;
    }

    # PHP processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # Deny access to sensitive directories
    location ~ ^/(config|includes|logs|cache|database|vendor)/ {
        deny all;
    }

    # Static files
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

---

## 📊 Database Configuration

### Update Database Credentials

Edit `config/database.php`:

```php
$db_config = [
    'host' => 'localhost',          // Change to your DB host
    'dbname' => 'mymediqnew',       // Change to your DB name
    'username' => 'root',            // Change to your DB username
    'password' => '',                // Change to your DB password
    'charset' => 'utf8mb4'
];
```

### Import Database

```bash
# Via command line
mysql -u username -p database_name < mymediqnew.sql

# Or use phpMyAdmin
1. Open phpMyAdmin
2. Create new database
3. Import .sql file
```

---

## 🔐 Production Security Checklist

### 1. Enable HTTPS

**Let's Encrypt (Free SSL)**:
```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com
```

### 2. Update .htaccess for HTTPS

Uncomment these lines in `.htaccess`:

```apache
# Force HTTPS (uncomment in production)
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Strict Transport Security (uncomment in production)
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
```

### 3. Update File Permissions

```bash
# Set proper permissions
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;

# Make uploads writable
chmod 755 uploads/
chmod 755 cache/
chmod 755 logs/

# Protect sensitive files
chmod 600 config/database.php
```

### 4. Update robots.txt

Edit `robots.txt` to include your actual domain:

```txt
Sitemap: https://yourdomain.com/public/sitemap-doctors.xml.php
```

### 5. Configure PHP

Edit `php.ini` or `.htaccess`:

```ini
# Disable error display in production
display_errors = Off
log_errors = On
error_log = /path/to/logs/php_errors.log

# Upload limits
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 300

# Session security
session.cookie_httponly = 1
session.cookie_secure = 1  # If using HTTPS
session.use_only_cookies = 1
```

---

## 🧪 Testing After Deployment

### 1. Test Homepage
```bash
curl -I https://yourdomain.com/
# Should return: 200 OK or 302 redirect
```

### 2. Test Doctor Profile
```bash
curl -I https://yourdomain.com/doctor/dr-prashant-shah-cardiology
# Should return: 200 OK
```

### 3. Test Sitemap
```bash
curl https://yourdomain.com/public/sitemap-doctors.xml.php
# Should return XML with doctor URLs
```

### 4. Test Security Headers
```bash
curl -I https://yourdomain.com/
# Check for:
# - X-Content-Type-Options: nosniff
# - X-Frame-Options: SAMEORIGIN
# - Content-Security-Policy: ...
```

---

## 📝 Environment Variables (Optional)

For advanced deployments, you can use environment variables:

### Create `.env` file (root directory):
```env
APP_ENV=production
APP_DEBUG=false
APP_BASE_URL=https://yourdomain.com

DB_HOST=localhost
DB_NAME=mymediqnew
DB_USER=dbuser
DB_PASS=dbpassword

SESSION_TIMEOUT=3600
ENABLE_QUERY_LOGGING=false
```

### Load in `config/config.php`:
```php
// Load environment variables if .env exists
if (file_exists(ROOT_PATH . '/.env')) {
    $lines = file(ROOT_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}
```

---

## 🚀 Quick Deployment Script

### For cPanel Hosting:

1. **Compress Project**:
```bash
zip -r mymediq.zip . -x "*.git*" -x "node_modules/*" -x "cache/*" -x "logs/*"
```

2. **Upload via cPanel File Manager**

3. **Extract Files**

4. **Create Database** (cPanel → MySQL Databases)

5. **Import Database** (cPanel → phpMyAdmin)

6. **Update `config/database.php`** with new credentials

7. **Test**: `http://yourdomain.com/`

### For VPS/Dedicated Server:

```bash
# 1. Connect via SSH
ssh user@yourserver.com

# 2. Navigate to web directory
cd /var/www/html

# 3. Clone or upload project
git clone https://github.com/yourusername/mymediq.git .
# Or use SCP/SFTP to upload files

# 4. Set permissions
chmod -R 755 .
chmod 600 config/database.php

# 5. Create database
mysql -u root -p
CREATE DATABASE mymediqnew;
exit;

# 6. Import database
mysql -u root -p mymediqnew < database.sql

# 7. Update database config
nano config/database.php

# 8. Restart web server
sudo systemctl restart apache2
```

---

## 📋 Post-Deployment Checklist

- [ ] All files uploaded successfully
- [ ] Database imported and configured
- [ ] File permissions set correctly
- [ ] HTTPS/SSL enabled
- [ ] Homepage loads without errors
- [ ] Login works
- [ ] Doctor profiles accessible via slug URLs
- [ ] Sitemap generates correctly
- [ ] Security headers present
- [ ] Admin panel accessible
- [ ] Email configuration tested
- [ ] Backup system configured

---

## 🔄 Moving Between Servers

### From Localhost to Production:

**No code changes needed!** Just:

1. Export database from localhost
2. Upload files to production server
3. Import database on production
4. Update `config/database.php` credentials
5. Done! ✅

### From Subfolder to Root:

**No code changes needed!** Just:

1. Move files from `/subfolder/` to `/`
2. Update virtual host/document root
3. Done! ✅

### From HTTP to HTTPS:

**No code changes needed!** Just:

1. Install SSL certificate
2. Uncomment HTTPS redirect in `.htaccess`
3. Done! ✅

---

## 🆘 Troubleshooting

### Issue: 404 Error on Doctor Profiles

**Solution**: Enable mod_rewrite
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Issue: Database Connection Failed

**Solution**: Check credentials in `config/database.php`
```php
// Verify these match your server
'host' => 'localhost',
'dbname' => 'your_db_name',
'username' => 'your_db_user',
'password' => 'your_db_pass',
```

### Issue: Permission Denied Errors

**Solution**: Fix file permissions
```bash
chmod -R 755 /var/www/html/
chmod 777 uploads/ cache/ logs/
```

### Issue: Blank White Page

**Solution**: Check PHP error logs
```bash
tail -f /var/log/apache2/error.log
# Or
tail -f logs/php_errors.log
```

---

## 📞 Support

For deployment issues:
1. Check `/docs/` directory for detailed documentation
2. Review error logs in `/logs/` directory
3. Test with deployment checklist above

---

## ✨ Summary

Your MyMediQ HMIS is now **100% portable**:

✅ **No hardcoded paths** - Works anywhere  
✅ **Auto-detects location** - Smart configuration  
✅ **Works in root or subfolder** - Flexible deployment  
✅ **HTTPS ready** - SSL compatible  
✅ **Multi-server ready** - localhost → production seamless  

**Just upload, configure database, and go!** 🚀

---

**Last Updated**: December 9, 2025  
**Version**: 2.0  
**Status**: ✅ Production Ready & Portable
