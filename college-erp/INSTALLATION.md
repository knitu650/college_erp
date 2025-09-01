# College ERP System - Installation Guide

## Quick Start

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer
- Node.js 16+ (optional, for asset compilation)

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   # If using git
   git clone <repository-url> college-erp
   cd college-erp
   
   # Or extract the downloaded files to your web directory
   ```

2. **Set Up Environment**
   ```bash
   # Copy environment configuration
   cp .env.example .env
   
   # Edit .env file with your database and other configurations
   nano .env
   ```

3. **Database Configuration**
   
   Edit the `.env` file with your database settings:
   ```env
   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=college_erp
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

4. **Create Database**
   ```sql
   CREATE DATABASE college_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Install Dependencies (Optional)**
   ```bash
   # If you have Composer installed
   composer install
   
   # If you have Node.js installed
   npm install
   npm run build
   ```

6. **Import Database Schema**
   ```bash
   # Method 1: Using MySQL command line
   mysql -u your_username -p college_erp < database/college_erp.sql
   
   # Method 2: Using PHP migration script
   php scripts/deployment/database_migrate.php
   ```

7. **Seed Initial Data**
   ```bash
   # Import seed data
   mysql -u your_username -p college_erp < database/seeds/UsersSeeder.sql
   mysql -u your_username -p college_erp < database/seeds/RolesSeeder.sql
   mysql -u your_username -p college_erp < database/seeds/PermissionsSeeder.sql
   ```

8. **Set Permissions**
   ```bash
   chmod -R 755 storage/
   chmod -R 755 public/uploads/
   chmod -R 755 backups/
   chown -R www-data:www-data storage/ public/uploads/ backups/
   ```

9. **Configure Web Server**

   **For Apache:**
   - Ensure mod_rewrite is enabled
   - Point document root to `public/` directory
   - The `.htaccess` file is already configured

   **For Nginx:**
   ```nginx
   server {
       listen 80;
       server_name your-domain.com;
       root /path/to/college-erp/public;
       index index.php;
       
       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }
       
       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
           fastcgi_index index.php;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           include fastcgi_params;
       }
   }
   ```

10. **Test Installation**
    - Visit your domain in a web browser
    - You should see the College ERP home page
    - Login with default credentials (see below)

## Default Login Credentials

**Super Admin:**
- Email: `superadmin@college.edu`
- Password: `password123`

**Admin:**
- Email: `admin@college.edu`
- Password: `password123`

**Student:**
- Email: `student1@college.edu`
- Password: `password123`

**Teacher:**
- Email: `teacher1@college.edu`
- Password: `password123`

⚠️ **Important:** Change these default passwords immediately after installation!

## Configuration

### Email Configuration
Edit `.env` file:
```env
MAIL_DRIVER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
```

### SMS Configuration
```env
SMS_DRIVER=twilio
TWILIO_SID=your_twilio_sid
TWILIO_TOKEN=your_twilio_token
TWILIO_FROM=your_phone_number
```

### Payment Gateway Configuration
```env
# Razorpay
RAZORPAY_KEY_ID=your_key_id
RAZORPAY_KEY_SECRET=your_key_secret

# Stripe
STRIPE_PUBLIC_KEY=your_public_key
STRIPE_SECRET_KEY=your_secret_key
```

## Docker Installation (Alternative)

1. **Using Docker Compose**
   ```bash
   cd college-erp
   docker-compose up -d
   ```

2. **Access the Application**
   - Web Interface: http://localhost:8000
   - Database Admin: http://localhost:8080 (phpMyAdmin)
   - Mail Testing: http://localhost:8025 (MailHog)

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Verify database credentials in `.env`
   - Ensure MySQL service is running
   - Check if database exists

2. **Permission Denied Errors**
   ```bash
   sudo chown -R www-data:www-data /path/to/college-erp
   sudo chmod -R 755 storage/ public/uploads/ backups/
   ```

3. **500 Internal Server Error**
   - Check Apache/Nginx error logs
   - Verify PHP extensions are installed
   - Ensure `.htaccess` is properly configured

4. **CSS/JS Not Loading**
   - Verify asset paths in configuration
   - Check web server configuration for static files
   - Run `npm run build` if using Node.js

### Log Files
- Application logs: `storage/logs/application.log`
- Error logs: `storage/logs/error.log`
- Web server logs: Check your server's log directory

### Support
- Email: support@college.edu
- Documentation: See `documentation/` folder
- GitHub Issues: [Project Repository]

## Production Deployment

### Security Checklist
- [ ] Change all default passwords
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Configure SSL certificate
- [ ] Set up regular backups
- [ ] Configure firewall rules
- [ ] Enable security headers
- [ ] Set up monitoring and alerts

### Performance Optimization
- [ ] Enable OPcache
- [ ] Configure Redis/Memcached for caching
- [ ] Optimize database queries
- [ ] Enable gzip compression
- [ ] Set up CDN for static assets
- [ ] Configure database connection pooling

### Backup Strategy
- [ ] Set up automated database backups
- [ ] Configure file system backups
- [ ] Test backup restoration process
- [ ] Store backups in secure location
- [ ] Document recovery procedures

## Updates and Maintenance

### Updating the System
1. Backup current installation
2. Download/pull latest version
3. Run database migrations
4. Clear caches
5. Test functionality

### Regular Maintenance
- Monitor log files
- Clean up old files
- Optimize database
- Update dependencies
- Review security settings

---

**Need Help?** Contact our support team or check the documentation in the `documentation/` folder.