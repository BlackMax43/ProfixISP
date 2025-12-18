CREATE DATABASE IF NOT EXISTS isp_management;
CREATE USER IF NOT EXISTS 'isp_user'@'localhost' IDENTIFIED BY 'isp_secure_2024';
GRANT ALL PRIVILEGES ON isp_management.* TO 'isp_user'@'localhost';
FLUSH PRIVILEGES;
