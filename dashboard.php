<?php
require_once 'includes/auth.php';
require_once 'includes/billing.php';
require_once 'includes/customer.php';
require_once 'includes/package.php';

$auth = new Auth();
$auth->requireLogin();
$currentUser = $auth->getCurrentUser();

$billing = new Billing();
$customer = new Customer();
$subscription = new Subscription();
$package = new Package();

// Get dashboard statistics
$customerStats = $customer->getCustomerStats();
$billingStats = $billing->getInvoiceStats();
$subscriptionStats = $subscription->getSubscriptionStats();
$packageStats = $package->getPackageStats();

// Get recent activities
$recentInvoices = $billing->getAllInvoices(5, 0);
$expiringSubscriptions = $subscription->getExpiringSubscriptions(7);
$recentCustomers = $customer->getAllCustomers(5, 0);

// Calculate monthly revenue
$currentMonth = date('Y-m');
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$monthlyRevenue = $billing->getRevenueReport($monthStart, $monthEnd);
$currentMonthRevenue = array_sum(array_column($monthlyRevenue, 'daily_revenue'));

// Calculate growth (simplified)
$lastMonth = date('Y-m', strtotime('-1 month'));
$lastMonthStart = date('Y-m-01', strtotime($lastMonth));
$lastMonthEnd = date('Y-m-t', strtotime($lastMonth));
$lastMonthRevenue = $billing->getRevenueReport($lastMonthStart, $lastMonthEnd);
$lastMonthTotal = array_sum(array_column($lastMonthRevenue, 'daily_revenue'));

$revenueGrowth = $lastMonthTotal > 0 ? (($currentMonthRevenue - $lastMonthTotal) / $lastMonthTotal) * 100 : 0;

// Handle AJAX requests for real-time updates
if(isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');

    // Get fresh dashboard statistics
    $customerStats = $customer->getCustomerStats();
    $billingStats = $billing->getInvoiceStats();
    $subscriptionStats = $subscription->getSubscriptionStats();

    // Calculate monthly revenue again
    $currentMonth = date('Y-m');
    $monthStart = date('Y-m-01');
    $monthEnd = date('Y-m-t');
    $monthlyRevenue = $billing->getRevenueReport($monthStart, $monthEnd);
    $currentMonthRevenue = array_sum(array_column($monthlyRevenue, 'daily_revenue'));

    // Calculate growth again
    $lastMonth = date('Y-m', strtotime('-1 month'));
    $lastMonthStart = date('Y-m-01', strtotime($lastMonth));
    $lastMonthEnd = date('Y-m-t', strtotime($lastMonth));
    $lastMonthRevenue = $billing->getRevenueReport($lastMonthStart, $lastMonthEnd);
    $lastMonthTotal = array_sum(array_column($lastMonthRevenue, 'daily_revenue'));
    $revenueGrowth = $lastMonthTotal > 0 ? (($currentMonthRevenue - $lastMonthTotal) / $lastMonthTotal) * 100 : 0;

    echo json_encode([
        'success' => true,
        'customerStats' => $customerStats,
        'billingStats' => $billingStats,
        'subscriptionStats' => $subscriptionStats,
        'currentMonthRevenue' => number_format($currentMonthRevenue, 2),
        'revenueGrowth' => round($revenueGrowth, 1)
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Pro-Fix Computer ISP Management System</title>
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
                <a href="dashboard.php" class="active">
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
                <a href="packages.php">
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
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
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

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $customerStats['total_customers']; ?></h3>
                        <p>Total Clients</p>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-user-check"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $customerStats['active_customers']; ?></h3>
                        <p>Active Clients</p>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $billingStats['overdue_invoices']; ?></h3>
                        <p>Overdue Clients</p>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-dollar-sign"></i>
                    <div class="stat-card-content">
                        <h3>₱<?php echo number_format($currentMonthRevenue, 2); ?></h3>
                        <p>Revenue (30 days)</p>
                    </div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Payments -->
                <div class="content-card">
                    <div class="content-header">
                        <h3><i class="fas fa-clock"></i> Recent Payments</h3>
                    </div>
                    <div class="content-body">
                        <?php if(!empty($recentInvoices)): ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recentInvoices as $invoice): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']); ?></td>
                                        <td>₱<?php echo number_format($invoice['total_amount'], 2); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($invoice['created_at'] ?? $invoice['due_date'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="no-data">No recent payments.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Overdue Clients -->
                <div class="content-card">
                    <div class="content-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Overdue Clients</h3>
                    </div>
                    <div class="content-body">
                        <?php if(!empty($expiringSubscriptions)): ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Due Day</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($expiringSubscriptions as $sub): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']); ?></td>
                                        <td><?php echo date('M d', strtotime($sub['end_date'])); ?></td>
                                        <td><span style="color: #ff4444;">Overdue</span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="no-data">No overdue clients.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/dropdown.js"></script>
    <script>
        // Real-time clock update
        function updateClock() {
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

        // Mobile menu toggle
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('active');
        }

        // Refresh dashboard data every 30 seconds
        function refreshDashboardData() {
            fetch('dashboard.php?ajax=1', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update stats cards
                    document.querySelector('.stats-grid .stat-card:nth-child(1) h3').textContent = data.customerStats.total_customers;
                    document.querySelector('.stats-grid .stat-card:nth-child(2) h3').textContent = data.customerStats.active_customers;
                    document.querySelector('.stats-grid .stat-card:nth-child(3) h3').textContent = data.billingStats.overdue_invoices;
                    document.querySelector('.stats-grid .stat-card:nth-child(4) h3').textContent = '$' + data.currentMonthRevenue.toFixed(2);
                }
            })
            .catch(error => {
                console.log('Dashboard refresh error:', error);
            });
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const menuToggle = document.querySelector('.menu-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target)) {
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

        // Initialize real-time updates
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            ThemeManager.init();

            // Update clock every second
            updateClock();
            setInterval(updateClock, 1000);

            // Refresh dashboard data every 30 seconds
            setInterval(refreshDashboardData, 30000);

            // Initial refresh after 5 seconds
            setTimeout(refreshDashboardData, 5000);
        });
    </script>
</body>
</html>
