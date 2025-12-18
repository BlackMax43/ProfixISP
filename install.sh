#!/bin/bash

# ISP Management System Installation Script
# For Ubuntu/Debian systems

set -e

echo "=========================================="
echo "ISP Management System Installation"
echo "=========================================="

# Check if running as root
if [[ $EUID -eq 0 ]]; then
   echo "This script should not be run as root for security reasons."
   echo "Please run as a regular user with sudo privileges."
   exit 1
fi

# Check if sudo is available
if ! command -v sudo &> /dev/null; then
    echo "sudo is required but not installed. Please install sudo first."
    exit 1
fi

echo "Step 1: Updating system packages..."
sudo apt update && sudo apt upgrade -y

echo "Step 2: Installing required packages..."
sudo apt install -y apache2 mysql-server php php-mysql php-curl php-json php-mbstring php-xml php-zip unzip wget

echo "Step 3: Starting and enabling services..."
sudo systemctl start apache2
sudo systemctl enable apache2
sudo systemctl start mysql
sudo systemctl enable mysql

echo "Step 4: Configuring Apache..."
sudo a2enmod rewrite
sudo systemctl reload apache2

echo "Step 5: Setting up database..."
echo "Please enter MySQL root password when prompted:"
read -s -p "MySQL root password: " MYSQL_ROOT_PASSWORD
echo

# Create database and user
mysql -u root -p$MYSQL_ROOT_PASSWORD << EOF
CREATE DATABASE IF NOT EXISTS isp_management;
CREATE USER IF NOT EXISTS 'isp_user'@'localhost' IDENTIFIED BY 'isp_secure_2024';
GRANT ALL PRIVILEGES ON isp_management.* TO 'isp_user'@'localhost';
FLUSH PRIVILEGES;
EOF

echo "Step 6: Importing database schema..."
mysql -u isp_user -pisp_secure_2024 isp_management < database/schema.sql

echo "Step 7: Setting up file permissions..."
sudo chown -R www-data:www-data /var/www/html/isp-management
sudo chmod -R 755 /var/www/html/isp-management
sudo mkdir -p /var/www/html/isp-management/logs
sudo chmod -R 777 /var/www/html/isp-management/logs

echo "Step 8: Configuring PHP..."
sudo sed -i 's/upload_max_filesize = 2M/upload_max_filesize = 10M/' /etc/php/*/apache2/php.ini
sudo sed -i 's/post_max_size = 8M/post_max_size = 10M/' /etc/php/*/apache2/php.ini
sudo systemctl reload apache2

echo "Step 9: Setting up cron jobs..."
# Add notification cron job
(crontab -l 2>/dev/null; echo "0 9 * * * /usr/bin/php /var/www/html/isp-management/cron_notifications.php") | crontab -

echo "Step 10: Creating backup directory..."
sudo mkdir -p /backups
sudo chown www-data:www-data /backups

echo "=========================================="
echo "Installation completed successfully!"
echo "=========================================="
echo ""
echo "Access your ISP Management System at:"
echo "http://localhost/isp-management"
echo ""
echo "Default login credentials:"
echo "Username: admin"
echo "Password: admin123"
echo ""
echo "⚠️  IMPORTANT: Change the default password immediately!"
echo ""
echo "Database credentials:"
echo "Host: localhost"
echo "Database: isp_management"
echo "Username: isp_user"
echo "Password: isp_secure_2024"
echo ""
echo "Next steps:"
echo "1. Access the system and change default password"
echo "2. Configure company settings"
echo "3. Create staff accounts"
echo "4. Set up SSL certificate for production use"
echo ""
echo "For support and documentation, see README.md"
