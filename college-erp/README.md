# College ERP System

A comprehensive Enterprise Resource Planning (ERP) system designed specifically for educational institutions. This system provides a complete solution for managing all aspects of college administration, from student admissions to graduation.

## 🚀 Features

### Core Modules

- **Student Management**: Complete student lifecycle management from admission to graduation
- **Faculty Management**: Teacher and staff management with role-based access
- **Academic Management**: Courses, subjects, classes, and timetable management
- **Examination System**: Exam scheduling, result processing, and certificate generation
- **Attendance Management**: Real-time attendance tracking with biometric integration
- **Fee Management**: Comprehensive fee structure with online payment integration
- **Library Management**: Book inventory, issue/return tracking, and fine management
- **Hostel Management**: Room allocation, mess management, and visitor tracking
- **Transport Management**: Vehicle tracking, route management, and fee collection
- **Communication System**: Announcements, notifications, and messaging
- **HR Management**: Employee records, payroll, and leave management
- **Accounts Management**: Financial tracking, income/expense management
- **Reports & Analytics**: Comprehensive reporting with data visualization

### Technical Features

- **Responsive Design**: Mobile-first responsive interface
- **API Integration**: RESTful APIs for mobile app integration
- **Real-time Notifications**: WebSocket-based real-time updates
- **Multi-language Support**: Internationalization ready
- **Role-based Access Control**: Granular permissions system
- **Security Features**: CSRF protection, XSS prevention, SQL injection protection
- **Payment Gateway Integration**: Razorpay, PayTM, Stripe support
- **SMS Integration**: Twilio, MSG91, TextLocal support
- **Email Integration**: SMTP, Gmail API, SendGrid support
- **Biometric Integration**: Fingerprint and RFID attendance
- **Cloud Storage**: AWS S3, Google Drive integration
- **Backup & Recovery**: Automated backup with multiple storage options

## 📋 Requirements

### Server Requirements

- PHP >= 8.0
- MySQL >= 5.7 or MariaDB >= 10.3
- Apache/Nginx web server
- Composer (for PHP dependencies)
- Node.js >= 16.0 (for asset compilation)

### PHP Extensions

- PDO PHP Extension
- Mbstring PHP Extension
- OpenSSL PHP Extension
- GD PHP Extension
- cURL PHP Extension
- Zip PHP Extension
- JSON PHP Extension

### Optional Extensions

- Redis (for caching and sessions)
- Memcached (for caching)
- ImageMagick (for advanced image processing)

## 🛠️ Installation

### 1. Clone the Repository

```bash
git clone https://github.com/college-erp/erp-system.git
cd college-erp-system
```

### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 3. Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php scripts/deployment/generate_key.php

# Configure database and other settings in .env file
```

### 4. Database Setup

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE college_erp"

# Run migrations
php scripts/deployment/database_migrate.php

# Seed initial data
php scripts/deployment/database_seed.php
```

### 5. Set Permissions

```bash
chmod -R 755 storage/
chmod -R 755 public/uploads/
chmod -R 755 backups/
```

### 6. Build Assets

```bash
npm run build
```

### 7. Start Development Server

```bash
php -S localhost:8000 -t public
```

## 🔧 Configuration

### Database Configuration

Edit `config/database.php` or set environment variables:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=college_erp
DB_USERNAME=root
DB_PASSWORD=your_password
```

### Mail Configuration

```env
MAIL_DRIVER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
```

### Payment Gateway Configuration

```env
# Razorpay
RAZORPAY_KEY_ID=your_razorpay_key_id
RAZORPAY_KEY_SECRET=your_razorpay_key_secret

# Stripe
STRIPE_PUBLIC_KEY=your_stripe_public_key
STRIPE_SECRET_KEY=your_stripe_secret_key
```

### SMS Configuration

```env
# Twilio
TWILIO_SID=your_twilio_sid
TWILIO_TOKEN=your_twilio_token
TWILIO_FROM=your_twilio_phone_number
```

## 👥 Default Users

After seeding the database, you can login with these default accounts:

### Super Admin
- **Email**: admin@college.edu
- **Password**: password123

### Admin
- **Email**: admin@college.edu
- **Password**: password123

### Teacher
- **Email**: teacher@college.edu
- **Password**: password123

### Student
- **Email**: student@college.edu
- **Password**: password123

### Parent
- **Email**: parent@college.edu
- **Password**: password123

## 📱 Mobile App

The system includes mobile app support with dedicated APIs:

- **Student App**: Attendance, results, timetable, fees
- **Faculty App**: Class management, attendance marking, result entry
- **Parent App**: Child progress tracking, communication

## 🔐 Security Features

- **Authentication**: Multi-factor authentication support
- **Authorization**: Role-based access control with granular permissions
- **Data Protection**: Encryption at rest and in transit
- **Session Security**: Secure session management with fingerprinting
- **CSRF Protection**: Cross-site request forgery protection
- **XSS Prevention**: Cross-site scripting prevention
- **SQL Injection Protection**: Parameterized queries and input sanitization
- **Rate Limiting**: API rate limiting and brute force protection
- **Audit Trail**: Comprehensive activity logging

## 📊 Reporting

### Built-in Reports

- Student reports (academic progress, attendance, fees)
- Faculty reports (teaching load, attendance, performance)
- Financial reports (income, expenses, fee collection)
- Academic reports (course-wise analysis, semester results)
- Attendance reports (daily, monthly, semester-wise)
- Custom reports with filters and export options

### Export Formats

- PDF
- Excel (XLSX)
- CSV
- JSON
- XML

## 🔧 Maintenance

### Backup

```bash
# Manual backup
php scripts/maintenance/backup_database.php

# Automated backups are configured in config/backup.php
```

### Cache Management

```bash
# Clear all cache
php scripts/maintenance/clear_cache.php

# Clear specific cache
php scripts/maintenance/clear_cache.php --type=views
```

### Log Management

```bash
# Clean old logs
php scripts/maintenance/cleanup_logs.php

# View logs
tail -f storage/logs/application.log
```

## 🚀 Deployment

### Production Deployment

1. **Server Setup**
   ```bash
   # Update server
   sudo apt update && sudo apt upgrade -y
   
   # Install required packages
   sudo apt install apache2 mysql-server php8.0 php8.0-mysql php8.0-mbstring php8.0-xml php8.0-curl
   ```

2. **SSL Configuration**
   ```bash
   # Install Certbot
   sudo apt install certbot python3-certbot-apache
   
   # Obtain SSL certificate
   sudo certbot --apache -d yourdomain.com
   ```

3. **Environment Configuration**
   ```bash
   # Set production environment
   APP_ENV=production
   APP_DEBUG=false
   
   # Configure production database
   DB_HOST=your_production_host
   DB_NAME=your_production_database
   ```

### Docker Deployment

```bash
# Build and run with Docker
docker-compose up -d

# For production
docker-compose -f docker-compose.prod.yml up -d
```

## 🧪 Testing

```bash
# Run all tests
composer test

# Run specific test suite
./vendor/bin/phpunit tests/Unit/

# Run with coverage
composer test-coverage
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

### Development Guidelines

- Follow PSR-12 coding standards
- Write tests for new features
- Update documentation for API changes
- Use semantic versioning for releases

## 📞 Support

- **Documentation**: [docs.collegeerp.com](https://docs.collegeerp.com)
- **Issues**: [GitHub Issues](https://github.com/college-erp/erp-system/issues)
- **Email**: support@collegeerp.com
- **Community**: [Discord Server](https://discord.gg/collegeerp)

## 📄 License

This project is licensed under the MIT License - see the [LICENSE.md](LICENSE.md) file for details.

## 🙏 Acknowledgments

- Bootstrap team for the amazing CSS framework
- Chart.js for beautiful charts
- DataTables for powerful table functionality
- All open source contributors

## 📈 Roadmap

### Version 1.1
- [ ] Advanced analytics dashboard
- [ ] AI-powered insights
- [ ] Mobile app improvements
- [ ] Integration with more payment gateways

### Version 1.2
- [ ] Learning Management System integration
- [ ] Video conferencing integration
- [ ] Advanced reporting features
- [ ] Multi-tenant support

### Version 2.0
- [ ] Microservices architecture
- [ ] Machine learning features
- [ ] Advanced security features
- [ ] Cloud-native deployment

## 🔄 Version History

### v1.0.0 (2024-12-01)
- Initial release
- Core ERP functionality
- Student and faculty management
- Attendance and examination system
- Fee management with payment integration
- Library and hostel management
- Transport management
- Communication system
- Reporting and analytics

---

**Made with ❤️ for educational institutions worldwide**