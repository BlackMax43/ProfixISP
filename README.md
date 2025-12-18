# ISP Management System

A comprehensive ISP management system built with Node.js, Express, MySQL, and EJS, featuring a dark-themed UI with red gradient accents, role-based authentication, and complete billing management.

## Features

### Core Functionality
- **Customer Management**: Add, edit, delete, and manage customer information
- **Billing & Invoicing**: Create invoices, record payments, track overdue accounts
- **Package Management**: Create and manage internet service packages
- **Subscription Management**: Handle customer subscriptions and renewals
- **Payment Tracking**: Record and track all payment methods and history
- **Reports & Analytics**: Revenue reports, customer statistics, subscription analytics
- **Email Notifications**: Automated reminders for overdue invoices and expiring subscriptions

### User Management
- **Role-Based Access Control**: Admin, Staff, and custom roles
- **Granular Permissions**: Control access to specific modules
- **User Authentication**: Secure login system with session management

### Modern UI/UX
- **Dark Theme**: Modern dark interface with red gradient accents
- **Responsive Design**: Mobile-friendly interface
- **Interactive Dashboard**: Real-time statistics and quick actions
- **Modern Components**: Cards, modals, tables, and forms

## System Requirements

- **Node.js**: 18+ (LTS recommended)
- **Database**: MySQL 5.7+ or MariaDB 10.3+
- **npm**: Latest version
- **OS**: Cross-platform (Windows, macOS, Linux)

## Installation

### 1. Download and Extract

```bash
# Download the system
wget https://github.com/your-repo/isp-management/archive/main.zip
unzip main.zip
mv isp-management-main /var/www/html/isp-management
cd /var/www/html/isp-management
```

### 2. Set Permissions

```bash
# Set proper permissions
sudo chown -R www-data:www-data /var/www/html/isp-management
sudo chmod -R 755 /var/www/html/isp-management
sudo chmod -R 777 logs/
```

### 3. Database Setup

```bash
# Login to MySQL
mysql -u root -p

# Create database and user
CREATE DATABASE isp_management;
CREATE USER 'isp_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON isp_management.* TO 'isp_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import database schema
mysql -u isp_user -p isp_management < database/schema.sql
```

### 4. Configure Database Connection

Edit `config/database.php`:

```php
private $host = 'localhost';
private $db_name = 'isp_management';
private $username = 'isp_user';
private $password = 'secure_password';
```

### 5. Configure Web Server

#### Apache Configuration

Create `/etc/apache2/sites-available/isp-management.conf`:

```apache
<VirtualHost *:80>
    ServerName isp-management.local
    DocumentRoot /var/www/html/isp-management
    
    <Directory /var/www/html/isp-management>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/isp-management_error.log
    CustomLog ${APACHE_LOG_DIR}/isp-management_access.log combined
</VirtualHost>
```

Enable the site:

```bash
sudo a2ensite isp-management
sudo a2enmod rewrite
sudo systemctl reload apache2
```

#### Nginx Configuration

Create `/etc/nginx/sites-available/isp-management`:

```nginx
server {
    listen 80;
    server_name isp-management.local;
    root /var/www/html/isp-management;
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

Enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/isp-management /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### 6. Set Up Cron Jobs

```bash
# Edit crontab
sudo crontab -e

# Add daily notification job (runs at 9 AM)
0 9 * * * /usr/bin/php /var/www/html/isp-management/cron_notifications.php

# Add monthly cleanup job (runs on 1st of each month)
0 2 1 * * /usr/bin/php /var/www/html/isp-management/cron_cleanup.php
```

### 7. Configure Email (Optional)

For email notifications to work, configure your system's mail settings:

```bash
# Install and configure Postfix
sudo apt update
sudo apt install postfix

# Or use a service like SendGrid, Mailgun, etc.
```

## Initial Setup

### 1. Access the System

Navigate to `http://isp-management.local` (or your server's IP address).

### 2. Default Login Credentials

- **Username**: `admin`
- **Password**: `admin123`

**⚠️ IMPORTANT**: Change the default password immediately after first login!

### 3. Configure Company Settings

1. Go to **Settings** (if available) or update the `settings` table directly
2. Update company information:
   - Company name
   - Address
   - Phone number
   - Email address
   - Tax rate

### 4. Create Staff Accounts

1. Go to **User Management** (Admin only)
2. Click **Add User**
3. Fill in user details
4. Assign appropriate role and permissions

## User Roles and Permissions

### Admin Role
- Full system access
- All modules: Create, Read, Update, Delete
- User management
- System settings

### Staff Role
- Limited access based on permissions
- Default: Read-only access to most modules
- Can be customized per user

### Custom Roles
- Create custom roles with specific permissions
- Granular control over module access
- Assign to individual users

## Module Permissions

| Module | Permissions |
|--------|-------------|
| Customers | Create, Read, Update, Delete |
| Billing | Create invoices, Record payments, View reports |
| Packages | Create, Read, Update, Delete |
| Subscriptions | Create, Read, Update, Cancel, Suspend |
| Reports | View revenue, customer, subscription reports |
| Users | Create, Read, Update, Delete (Admin only) |

## File Structure

```
isp-management/
├── config/
│   └── database.php          # Database configuration
├── database/
│   └── schema.sql           # Database schema
├── includes/
│   ├── auth.php            # Authentication system
│   ├── billing.php         # Billing management
│   ├── customer.php        # Customer management
│   ├── package.php         # Package management
│   └── email.php           # Email notifications
├── logs/                   # Log files directory
├── assets/                 # CSS, JS, images (if any)
├── cron_notifications.php  # Email notification cron job
├── dashboard.php           # Main dashboard
├── login.php              # Login page
├── logout.php             # Logout handler
├── customers.php          # Customer management
├── packages.php           # Package management
├── subscriptions.php     # Subscription management
├── billing.php           # Billing management
├── reports.php           # Reports and analytics
└── README.md            # This file
```

## Security Considerations

### 1. Change Default Credentials
- Change admin password immediately
- Use strong passwords for all accounts
- Enable two-factor authentication if possible

### 2. Database Security
- Use strong database passwords
- Limit database user privileges
- Regular database backups

### 3. File Permissions
```bash
# Set secure file permissions
sudo chmod 644 /var/www/html/isp-management/*.php
sudo chmod 755 /var/www/html/isp-management/
sudo chmod 777 /var/www/html/isp-management/logs/
```

### 4. SSL/HTTPS
- Enable SSL certificate for production
- Force HTTPS redirects
- Use secure session cookies

## Backup and Maintenance

### Database Backup
```bash
# Create backup script
cat > /usr/local/bin/backup-isp-db.sh << 'EOF'
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u isp_user -p'secure_password' isp_management > /backups/isp_management_$DATE.sql
gzip /backups/isp_management_$DATE.sql
find /backups -name "isp_management_*.sql.gz" -mtime +30 -delete
EOF

chmod +x /usr/local/bin/backup-isp-db.sh

# Add to crontab for daily backups
0 2 * * * /usr/local/bin/backup-isp-db.sh
```

### Log Rotation
```bash
# Configure logrotate
sudo cat > /etc/logrotate.d/isp-management << 'EOF'
/var/www/html/isp-management/logs/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}
EOF
```

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Verify MySQL service is running
   - Check database user permissions

2. **Permission Denied Errors**
   - Check file permissions
   - Ensure web server has read access
   - Verify directory ownership

3. **Email Notifications Not Working**
   - Check mail server configuration
   - Verify cron job is running
   - Check email templates in database

4. **Session Issues**
   - Check PHP session configuration
   - Verify session directory permissions
   - Clear browser cookies

### Log Files
- Application logs: `/var/www/html/isp-management/logs/`
- Web server logs: `/var/log/apache2/` or `/var/log/nginx/`
- PHP logs: `/var/log/php/`

## Support and Updates

### Getting Help
1. Check the troubleshooting section
2. Review log files for errors
3. Verify system requirements
4. Check database connectivity

### Updates
- Backup database before updates
- Test updates in staging environment
- Keep system and dependencies updated

## License

This project is open-source. Feel free to modify and distribute according to your needs.

## Contributing

Contributions are welcome! Please:
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

---

**Note**: This is a complete ISP management system. Make sure to customize it according to your specific business needs and security requirements.
