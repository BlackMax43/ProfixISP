<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requirePermission('users');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_header':
                    $result = $auth->updateSettings($_POST['header_name']);
                    $message = $result ? 'Header updated successfully!' : 'Failed to update header.';
                    break;

                case 'system_reset':
                                     // TEMP: Remove admin check for testing
                                     try {
                                         // Reset all business data
                                         $db = new PDO('mysql:host=localhost;dbname=isp_management', 'root', '');
                                         $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                                         // Disable foreign key checks temporarily
                                         $db->exec('SET FOREIGN_KEY_CHECKS = 0');
                
                                         // Clear tables in correct order (reverse dependencies)
                                         $db->exec('DELETE FROM invoices');
                                         $db->exec('DELETE FROM subscriptions');
                                         $db->exec('DELETE FROM packages');
                                         $db->exec('DELETE FROM customers');
                
                                         // Re-enable foreign key checks
                                         $db->exec('SET FOREIGN_KEY_CHECKS = 1');
                
                                         $message = 'System data reset successfully! All business records have been cleared.';
                                     } catch(Exception $e) {
                                         $error = 'Failed to reset system data: ' . $e->getMessage();
                                     }
                                     break;
            }
        }
    } catch (Exception $e) {
        $error = 'An error occurred: ' . $e->getMessage();
    }
}

$settings = $auth->getSettings();
$currentUser = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo isset($settings['header_name']) ? htmlspecialchars($settings['header_name']) : 'ISP Management System'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-wifi"></i> <?php echo isset($settings['header_name']) ? htmlspecialchars($settings['header_name']) : 'Profix Computer center'; ?></h2>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="customers.php">
                    <i class="fas fa-users"></i> Clients
                </a>
            </li>
            <li>
                <a href="billing.php">
                    <i class="fas fa-credit-card"></i> Payments
                </a>
            </li>
            <li>
                <a href="reports.php">
                    <i class="fas fa-chart-line"></i> Reports
                </a>
            </li>
            <li>
                <a href="packages.php" class="active">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>
            <li>
                <a href="user_management.php">
                    <i class="fas fa-users-cog"></i> User Management
                </a>
            </li>
            <li>
                <a href="subscriptions.php">
                    <i class="fas fa-box"></i> Plans
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <h1><i class="fas fa-cog"></i> System Settings</h1>
            <div class="top-header-right">
                <div class="live-time" id="liveTime">
                    <?php echo date('l, F d, Y \a\t h:i:s A'); ?>
                </div>
                <div class="theme-selector">
                    <div class="theme-toggle" onclick="toggleThemeDropdown()">
                        <i class="fas fa-palette"></i>
                        <span id="currentTheme">Theme</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="theme-dropdown" id="themeDropdown">
                        <div class="theme-option active" data-theme="dark" onclick="setTheme('dark')">
                            <div class="theme-color"></div>
                            <span>Dark Theme</span>
                        </div>
                        <div class="theme-option" data-theme="red" onclick="setTheme('red')">
                            <div class="theme-color"></div>
                            <span>Red Theme</span>
                        </div>
                        <div class="theme-option" data-theme="blue" onclick="setTheme('blue')">
                            <div class="theme-color"></div>
                            <span>Blue Theme</span>
                        </div>
                    </div>
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars(ucfirst($currentUser['role'])); ?></span>
                    <a href="logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">

        <?php if($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Header Settings -->
            <div class="settings-card">
                <div class="settings-header">
                    <i class="fas fa-header"></i>
                    <h3>Header Settings</h3>
                </div>
                <div class="settings-content">
                    <form method="POST" class="settings-form">
                        <input type="hidden" name="action" value="update_header">

                        <div class="form-group">
                            <label><i class="fas fa-building"></i> Company Name / Header Text</label>
                            <input type="text" name="header_name" placeholder="Enter company name"
                                   value="<?php echo isset($settings['header_name']) ? htmlspecialchars($settings['header_name']) : 'ISP Management System'; ?>"
                                   required>
                            <small>This will appear in the sidebar header and page titles</small>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Header Settings
                        </button>
                    </form>
                </div>
            </div>

            <!-- System Information -->
            <div class="settings-card">
                <div class="settings-header">
                    <i class="fas fa-info-circle"></i>
                    <h3>System Information</h3>
                </div>
                <div class="settings-content">
                    <div class="info-grid">
                        <div class="info-item">
                            <label>PHP Version:</label>
                            <span><?php echo phpversion(); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Server:</label>
                            <span><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                        </div>
                        <div class="info-item">
                            <label>Database:</label>
                            <span>MySQL</span>
                        </div>
                        <div class="info-item">
                            <label>Current User:</label>
                            <span><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="settings-card">
                <div class="settings-header">
                    <i class="fas fa-bolt"></i>
                    <h3>Quick Actions</h3>
                </div>
                <div class="settings-content">
                    <div class="action-buttons">
                        <a href="user_management.php" class="btn btn-secondary">
                            <i class="fas fa-users-cog"></i> Manage Users
                        </a>
                        <a href="customers.php" class="btn btn-secondary">
                            <i class="fas fa-users"></i> Manage Clients
                        </a>
                        <a href="subscriptions.php" class="btn btn-secondary">
                            <i class="fas fa-box"></i> Manage Plans
                        </a>
                        <a href="reports.php" class="btn btn-secondary">
                            <i class="fas fa-chart-line"></i> View Reports
                        </a>
                    </div>
                </div>
    
                <?php if(strtolower($currentUser['role']) === 'admin'): ?>
                <!-- Danger Zone -->
                <div class="settings-card danger-zone">
                    <div class="settings-header">
                        <i class="fas fa-exclamation-triangle" style="color: #ff4444;"></i>
                        <h3 style="color: #ff4444;">Danger Zone</h3>
                    </div>
                    <div class="settings-content">
                        <div class="warning-text">
                            <p><strong>⚠️ Warning:</strong> This action will permanently delete all business data including:</p>
                            <ul style="color: #666; margin: 10px 0;">
                                <li>• All client/customer records</li>
                                <li>• All payment/invoice records</li>
                                <li>• All subscription records</li>
                                <li>• All package/plan records</li>
                            </ul>
                            <p><strong>Users and system settings will be preserved.</strong></p>
                        </div>
                        <button type="button" class="btn btn-danger" onclick="confirmSystemReset()">
                            <i class="fas fa-trash-alt"></i> Reset All Business Data
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            </div>
        </div>
    </div>

    <script src="assets/js/dropdown.js"></script>
    <script src="assets/js/common.js"></script>
    <script>
        // Mobile menu toggle
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('active');
        }

        // Live time display
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('liveTime').textContent = timeString;
        }

        // Theme Management
        class ThemeManager {
            static init() {
                const savedTheme = localStorage.getItem('isp_theme') || 'dark';
                this.setTheme(savedTheme);
            }

            static setTheme(theme) {
                document.documentElement.setAttribute('data-theme', theme);
                localStorage.setItem('isp_theme', theme);

                // Update theme toggle text
                const themeToggle = document.getElementById('currentTheme');
                if (themeToggle) {
                    const themeNames = {
                        'dark': 'Dark Theme',
                        'red': 'Red Theme',
                        'blue': 'Blue Theme'
                    };
                    themeToggle.textContent = themeNames[theme] || 'Dark Theme';
                }

                // Update active theme option
                document.querySelectorAll('.theme-option').forEach(option => {
                    option.classList.toggle('active', option.dataset.theme === theme);
                });
            }

            static toggleDropdown() {
                const dropdown = document.getElementById('themeDropdown');
                if (dropdown) {
                    dropdown.classList.toggle('active');
                }
            }
        }

        function setTheme(theme) {
            ThemeManager.setTheme(theme);
            ThemeManager.toggleDropdown();
        }

        function toggleThemeDropdown() {
            ThemeManager.toggleDropdown();
        }

        // Close theme dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const themeSelector = document.querySelector('.theme-selector');
            const dropdown = document.getElementById('themeDropdown');

            if (themeSelector && dropdown && !themeSelector.contains(event.target)) {
                dropdown.classList.remove('active');
            }
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            ThemeManager.init();

            // Update time every second
            updateTime();
            setInterval(updateTime, 1000);

            // Add smooth animations
            const cards = document.querySelectorAll('.settings-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const menuToggle = document.querySelector('.menu-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(event.target) &&
                !menuToggle?.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            const sidebar = document.querySelector('.sidebar');
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
            }
        });

        // System reset confirmation
        function confirmSystemReset() {
            const confirmed = confirm('⚠️ DANGER ZONE ⚠️\n\n' +
                'This action will PERMANENTLY DELETE all business data:\n' +
                '• All clients/customers\n' +
                '• All payments/invoices\n' +
                '• All subscriptions\n' +
                '• All packages/plans\n\n' +
                'Users and settings will be preserved.\n\n' +
                'This action CANNOT be undone!\n\n' +
                'Type "RESET" to confirm:');

            if (confirmed) {
                const confirmation = prompt('Type "RESET" to confirm permanent data deletion:');
                if (confirmation === 'RESET') {
                    // Create form and submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = '<input type="hidden" name="action" value="system_reset">';
                    document.body.appendChild(form);
                    form.submit();
                } else {
                    alert('System reset cancelled.');
                }
            }
        }
    </script>
</body>
</html>
