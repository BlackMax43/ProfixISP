<?php
require_once 'includes/auth.php';
require_once 'includes/billing.php';
require_once 'includes/customer.php';
require_once 'includes/package.php';

$auth = new Auth();
$auth->requirePermission('reports');

$billing = new Billing();
$customer = new Customer();
$subscription = new Subscription();
$package = new Package();
$settings = $auth->getSettings();
$currentUser = $auth->getCurrentUser();

// Get date range
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month

// Get reports data
$revenueReport = $billing->getRevenueReport($startDate, $endDate);
$customerStats = $customer->getCustomerStats();
$subscriptionStats = $subscription->getSubscriptionStats();
$billingStats = $billing->getInvoiceStats();
$expiringSubscriptions = $subscription->getExpiringSubscriptions(30);

// Calculate totals
$totalRevenue = array_sum(array_column($revenueReport, 'daily_revenue'));
$totalPayments = array_sum(array_column($revenueReport, 'payment_count'));

// Get monthly revenue for chart
$monthlyRevenue = [];
for($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthStart = date('Y-m-01', strtotime($month));
    $monthEnd = date('Y-m-t', strtotime($month));
    
    $monthData = $billing->getRevenueReport($monthStart, $monthEnd);
    $monthlyRevenue[] = [
        'month' => date('M Y', strtotime($month)),
        'revenue' => array_sum(array_column($monthData, 'daily_revenue'))
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Pro-Fix Computer ISP Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="reports.php" class="active">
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
            <h1><i class="fas fa-chart-line"></i> Reports & Analytics</h1>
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
            <!-- Export and Date Filter -->
            <div class="filters" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div class="date-filter">
                    <form method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <label>From:</label>
                        <input type="date" name="start_date" value="<?php echo $startDate; ?>">
                        <label>To:</label>
                        <input type="date" name="end_date" value="<?php echo $endDate; ?>">
                        <button type="submit" class="btn">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </form>
                </div>
                <div class="export-buttons">
                    <a href="export_reports.php?type=revenue&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Revenue
                    </a>
                    <a href="export_reports.php?type=customers" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Customers
                    </a>
                    <a href="export_reports.php?type=subscriptions" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Subscriptions
                    </a>
                </div>
            </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-card-content">
                    <h3><?php echo $customerStats['total_customers']; ?></h3>
                    <p>Total Customers</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-wifi"></i>
                <div class="stat-card-content">
                    <h3><?php echo $subscriptionStats['active_subscriptions']; ?></h3>
                    <p>Active Subscriptions</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-dollar-sign"></i>
                <div class="stat-card-content">
                    <h3>₱<?php echo number_format($totalRevenue, 2); ?></h3>
                    <p>Total Revenue (Period)</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <div class="stat-card-content">
                    <h3><?php echo $billingStats['paid_invoices']; ?></h3>
                    <p>Paid Invoices</p>
                </div>
            </div>
        </div>
        
        <div class="charts-grid">
            <div class="chart-container">
                <h3>Monthly Revenue Trend</h3>
                <div style="position: relative; height: 250px; width: 100%;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
            <div class="chart-container">
                <h3>Customer Status Distribution</h3>
                <div style="position: relative; height: 250px; width: 100%;">
                    <canvas id="customerChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="reports-grid">
            <div class="report-container">
                <div class="report-header">
                    <h3><i class="fas fa-calendar-alt"></i> Daily Revenue Report</h3>
                </div>
                <div class="report-content">
                    <?php if(!empty($revenueReport)): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Payments</th>
                                    <th>Revenue</th>
                                    <th>Methods</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($revenueReport as $day): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($day['payment_date'])); ?></td>
                                    <td><?php echo $day['payment_count']; ?></td>
                                    <td class="amount">₱<?php echo number_format($day['daily_revenue'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($day['payment_methods']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="no-data">No revenue data for the selected period.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="report-container">
                <div class="report-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Expiring Subscriptions</h3>
                </div>
                <div class="report-content">
                    <?php if(!empty($expiringSubscriptions)): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Package</th>
                                    <th>Expiry Date</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($expiringSubscriptions as $sub): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($sub['package_name']); ?></td>
                                    <td class="expiry-warning"><?php echo date('M d, Y', strtotime($sub['end_date'])); ?></td>
                                    <td class="amount">₱<?php echo number_format($sub['price'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="no-data">No subscriptions expiring in the next 30 days.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="reports-grid">
            <div class="report-container">
                <div class="report-header">
                    <h3><i class="fas fa-file-invoice-dollar"></i> Invoice Status Summary</h3>
                </div>
                <div class="report-content">
                    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin: 0;">
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $billingStats['total_invoices']; ?></h3>
                            <p>Total Invoices</p>
                        </div>
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $billingStats['pending_invoices']; ?></h3>
                            <p>Pending</p>
                        </div>
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $billingStats['paid_invoices']; ?></h3>
                            <p>Paid</p>
                        </div>
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $billingStats['overdue_invoices']; ?></h3>
                            <p>Overdue</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="report-container">
                <div class="report-header">
                    <h3><i class="fas fa-users"></i> Customer Status Summary</h3>
                </div>
                <div class="report-content">
                    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin: 0;">
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $customerStats['total_customers']; ?></h3>
                            <p>Total Customers</p>
                        </div>
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $customerStats['active_customers']; ?></h3>
                            <p>Active</p>
                        </div>
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $customerStats['inactive_customers']; ?></h3>
                            <p>Inactive</p>
                        </div>
                        <div class="stat-card" style="margin: 0;">
                            <h3><?php echo $customerStats['suspended_customers']; ?></h3>
                            <p>Suspended</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>

    <script src="assets/js/dropdown.js"></script>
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

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            ThemeManager.init();

            // Update time every second
            updateTime();
            setInterval(updateTime, 1000);

            // Revenue Chart
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_column($monthlyRevenue, 'month')); ?>,
                    datasets: [{
                        label: 'Monthly Revenue',
                        data: <?php echo json_encode(array_column($monthlyRevenue, 'revenue')); ?>,
                        borderColor: '#ff4444',
                        backgroundColor: 'rgba(255, 68, 68, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: {
                                color: '#ffffff'
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: '#ffffff'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        },
                        y: {
                            ticks: {
                                color: '#ffffff',
                                callback: function(value) {
                                    return '₱' + value.toLocaleString();
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        }
                    }
                }
            });

            // Customer Status Chart
            const customerCtx = document.getElementById('customerChart').getContext('2d');
            new Chart(customerCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Active', 'Inactive', 'Suspended'],
                    datasets: [{
                        data: [
                            <?php echo $customerStats['active_customers']; ?>,
                            <?php echo $customerStats['inactive_customers']; ?>,
                            <?php echo $customerStats['suspended_customers']; ?>
                        ],
                        backgroundColor: [
                            'rgba(0, 255, 0, 0.6)',
                            'rgba(255, 255, 0, 0.6)',
                            'rgba(255, 0, 0, 0.6)'
                        ],
                        borderColor: [
                            '#00ff00',
                            '#ffff00',
                            '#ff0000'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: {
                                color: '#ffffff'
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
