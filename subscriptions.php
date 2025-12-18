<?php
require_once 'includes/auth.php';
require_once 'includes/package.php';
require_once 'includes/customer.php';

$auth = new Auth();
$auth->requirePermission('packages');

$subscription = new Subscription();
$package = new Package();
$customer = new Customer();
$settings = $auth->getSettings();
$currentUser = $auth->getCurrentUser();
$message = '';
$error = '';

// Handle AJAX requests for real-time operations
if((isset($_GET['ajax']) && $_GET['ajax'] == '1') || (isset($_POST['ajax']) && $_POST['ajax'] == '1')) {
    header('Content-Type: application/json');

    if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
        $response = ['success' => false, 'message' => 'Unknown action'];

        switch($_POST['action']) {
            case 'add':
                $result = $subscription->createSubscription(
                    $_POST['customer_id'],
                    $_POST['package_id'],
                    $_POST['start_date'],
                    $_POST['end_date'] ?? null,
                    isset($_POST['auto_renew'])
                );

                if($result) {
                    $response = ['success' => true, 'message' => 'Subscription created successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to create subscription.'];
                }
                break;

            case 'update':
                $data = [
                    'package_id' => $_POST['package_id'],
                    'start_date' => $_POST['start_date'],
                    'end_date' => $_POST['end_date'],
                    'status' => $_POST['status'],
                    'auto_renew' => isset($_POST['auto_renew'])
                ];

                if($subscription->updateSubscription($_POST['subscription_id'], $data)) {
                    $response = ['success' => true, 'message' => 'Subscription updated successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to update subscription.'];
                }
                break;

            case 'cancel':
                if($subscription->cancelSubscription($_POST['id'])) {
                    $response = ['success' => true, 'message' => 'Subscription cancelled successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to cancel subscription.'];
                }
                break;

            case 'suspend':
                if($subscription->suspendSubscription($_POST['id'])) {
                    $response = ['success' => true, 'message' => 'Subscription suspended successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to suspend subscription.'];
                }
                break;

            case 'activate':
                if($subscription->activateSubscription($_POST['id'])) {
                    $response = ['success' => true, 'message' => 'Subscription activated successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to activate subscription.'];
                }
                break;

            // Package actions
            case 'add_package':
                $data = [
                    'name' => $_POST['name'],
                    'description' => $_POST['description'],
                    'speed_down' => $_POST['speed_down'],
                    'speed_up' => $_POST['speed_up'],
                    'price' => $_POST['price'],
                    'billing_cycle' => $_POST['billing_cycle'],
                    'is_active' => isset($_POST['is_active']) ? 1 : 0
                ];

                if($package->createPackage($data)) {
                    $response = ['success' => true, 'message' => 'Package added successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to add package.'];
                }
                break;

            case 'edit_package':
                $data = [
                    'name' => $_POST['name'],
                    'description' => $_POST['description'],
                    'speed_down' => $_POST['speed_down'],
                    'speed_up' => $_POST['speed_up'],
                    'price' => $_POST['price'],
                    'billing_cycle' => $_POST['billing_cycle'],
                    'is_active' => isset($_POST['is_active']) ? 1 : 0
                ];

                if($package->updatePackage($_POST['package_id'], $data)) {
                    $response = ['success' => true, 'message' => 'Package updated successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to update package.'];
                }
                break;

            case 'get_package':
                $pkg = $package->getPackage($_POST['package_id']);
                $response = $pkg
                    ? ['success' => true, 'package' => $pkg]
                    : ['success' => false, 'message' => 'Package not found.'];
                break;

            case 'delete_package':
                if($package->deletePackage($_POST['id'])) {
                    $response = ['success' => true, 'message' => 'Package deleted successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to delete package.'];
                }
                break;
        }

        echo json_encode($response);
        exit;
    }
}

// Get filter parameters
$status = $_GET['status'] ?? '';
$customerId = $_GET['customer_id'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;

// Get data
$subscriptions = $subscription->getAllSubscriptions($limit, $offset, $status, $customerId ?: null);
$stats = $subscription->getSubscriptionStats();
$customers = $customer->getAllCustomers();
$packages = $package->getAllPackages(true);

// Update expired subscriptions
$subscription->updateExpiredSubscriptions();

// Get subscription for editing
$editSubscription = null;
if(isset($_GET['edit']) && (!isset($_GET['tab']) || $_GET['tab'] != 'packages')) {
    $editSubscription = $subscription->getSubscription($_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management - Pro-Fix Computer ISP Management System</title>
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
                <a href="subscriptions.php" class="active">
                    <i class="fas fa-box"></i> Plans
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <h1><i class="fas fa-wifi"></i> Subscription Management</h1>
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

        <!-- Tab Navigation -->
        <div class="tab-navigation">
            <button class="tab-btn active" onclick="showTab('packages')">Packages</button>
            <button class="tab-btn" onclick="showTab('subscriptions')">Subscriptions</button>
        </div>

        <!-- Packages Tab -->
        <div id="packages-tab" class="tab-content active">
            <h2>Packages Management</h2>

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

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-box"></i>
                <div class="stat-card-content">
                    <h3><?php echo $package->getPackageStats()['total_packages']; ?></h3>
                    <p>Total Packages</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <div class="stat-card-content">
                    <h3><?php echo $package->getPackageStats()['active_packages']; ?></h3>
                    <p>Active Packages</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-tag"></i>
                <div class="stat-card-content">
                    <h3>₱<?php echo number_format($package->getPackageStats()['average_price'], 2); ?></h3>
                    <p>Average Price</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-crown"></i>
                <div class="stat-card-content">
                    <h3>₱<?php echo number_format($package->getPackageStats()['max_price'], 2); ?></h3>
                    <p>Highest Price</p>
                </div>
            </div>
        </div>

        <div class="packages-grid">
            <?php foreach($package->getAllPackages() as $pkg): ?>
            <div class="package-card">
                <div class="package-header">
                    <div>
                        <div class="package-name"><?php echo htmlspecialchars($pkg['name']); ?></div>
                        <div class="package-speed"><?php echo $pkg['speed_down']; ?> Mbps Down / <?php echo $pkg['speed_up']; ?> Mbps Up</div>
                    </div>
                    <div>
                        <span class="status <?php echo $pkg['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php echo $pkg['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                </div>

                <div class="package-price">₱<?php echo number_format($pkg['price'], 2); ?>/<?php echo $pkg['billing_cycle']; ?></div>

                <div class="package-description">
                    <?php echo htmlspecialchars($pkg['description']); ?>
                </div>

                <div class="package-actions">
                    <button onclick="editPackage(<?php echo $pkg['id']; ?>)" class="btn btn-sm btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button onclick="deletePackage(<?php echo $pkg['id']; ?>)" class="btn btn-sm btn-delete">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        </div>
        
        <!-- Subscriptions Tab -->
        <div id="subscriptions-tab" class="tab-content">
            <h2>Subscriptions Management</h2>

            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-list"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['total_subscriptions']; ?></h3>
                        <p>Total Subscriptions</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-wifi"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['active_subscriptions']; ?></h3>
                        <p>Active Subscriptions</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-times-circle"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['expired_subscriptions']; ?></h3>
                        <p>Expired Subscriptions</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-pause-circle"></i>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['suspended_subscriptions']; ?></h3>
                        <p>Suspended Subscriptions</p>
                    </div>
                </div>
            </div>
        
        <div class="filters">
            <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="expired" <?php echo $status == 'expired' ? 'selected' : ''; ?>>Expired</option>
                    <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="suspended" <?php echo $status == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                </select>
                
                <select name="customer_id">
                    <option value="">All Customers</option>
                    <?php foreach($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $customerId == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit" class="btn btn-sm">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </form>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Auto Renew</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($subscriptions as $sub): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']); ?><br>
                            <small><?php echo htmlspecialchars($sub['customer_code']); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($sub['package_name']); ?><br>
                            <small><?php echo $sub['speed_down']; ?>/<?php echo $sub['speed_up']; ?> Mbps</small>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($sub['start_date'])); ?></td>
                        <td>
                            <?php 
                            $endDate = strtotime($sub['end_date']);
                            $isExpiring = $endDate <= strtotime('+7 days');
                            ?>
                            <span <?php echo $isExpiring ? 'class="expiry-warning"' : ''; ?>>
                                <?php echo date('M d, Y', $endDate); ?>
                            </span>
                        </td>
                        <td><span class="status <?php echo $sub['status']; ?>"><?php echo ucfirst($sub['status']); ?></span></td>
                        <td><?php echo $sub['auto_renew'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <?php if($sub['status'] == 'active'): ?>
                                <button onclick="suspendSubscription(<?php echo $sub['id']; ?>)" class="btn btn-sm btn-warning">
                                    <i class="fas fa-pause"></i> Suspend
                                </button>
                                <button onclick="cancelSubscription(<?php echo $sub['id']; ?>)" class="btn btn-sm btn-danger">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            <?php elseif($sub['status'] == 'suspended'): ?>
                                <button onclick="activateSubscription(<?php echo $sub['id']; ?>)" class="btn btn-sm btn-success">
                                    <i class="fas fa-play"></i> Activate
                                </button>
                            <?php endif; ?>
                            <a href="?edit=<?php echo $sub['id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        </div>
        </div>
    </div>

    <!-- Add Subscription Modal -->
    <div id="addSubscriptionModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addSubscriptionModal')">&times;</span>
            <h2>Add New Subscription</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label>Customer *</label>
                    <select name="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach($customers as $c): ?>
                            <option value="<?php echo $c['id']; ?>">
                                <?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name'] . ' (' . $c['customer_code'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Package *</label>
                    <select name="package_id" required>
                        <option value="">Select Package</option>
                        <?php foreach($packages as $pkg): ?>
                            <option value="<?php echo $pkg['id']; ?>" data-price="<?php echo $pkg['price']; ?>" data-cycle="<?php echo $pkg['billing_cycle']; ?>">
                                <?php echo htmlspecialchars($pkg['name'] . ' - ₱' . $pkg['price'] . '/' . $pkg['billing_cycle']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" id="end_date">
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="auto_renew" id="auto_renew" checked>
                    <label for="auto_renew">Auto Renew</label>
                </div>
                
                <button type="submit" class="btn">Add Subscription</button>
            </form>
        </div>
    </div>
    
    <!-- Edit Subscription Modal -->
    <?php if($editSubscription): ?>
    <div id="editSubscriptionModal" class="modal" style="display: block;">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editSubscriptionModal')">&times;</span>
            <h2>Edit Subscription</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="subscription_id" value="<?php echo $editSubscription['id']; ?>">
                
                <div class="form-group">
                    <label>Customer</label>
                    <input type="text" value="<?php echo htmlspecialchars($editSubscription['first_name'] . ' ' . $editSubscription['last_name']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Package *</label>
                    <select name="package_id" required>
                        <?php foreach($packages as $pkg): ?>
                            <option value="<?php echo $pkg['id']; ?>" <?php echo $pkg['id'] == $editSubscription['package_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pkg['name'] . ' - ₱' . $pkg['price'] . '/' . $pkg['billing_cycle']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" value="<?php echo $editSubscription['start_date']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" value="<?php echo $editSubscription['end_date']; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" required>
                        <option value="active" <?php echo $editSubscription['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="expired" <?php echo $editSubscription['status'] == 'expired' ? 'selected' : ''; ?>>Expired</option>
                        <option value="cancelled" <?php echo $editSubscription['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="suspended" <?php echo $editSubscription['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="auto_renew" id="auto_renew_edit" <?php echo $editSubscription['auto_renew'] ? 'checked' : ''; ?>>
                    <label for="auto_renew_edit">Auto Renew</label>
                </div>
                
                <button type="submit" class="btn">Update Subscription</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Add Package Modal -->
    <div id="addPackageModal" class="modal">
        <div class="modal-content" style="max-height: 80vh; overflow-y: auto;">
            <span class="close" onclick="closeModal('addPackageModal')">&times;</span>
            <h2>Add New Package</h2>
            <form id="addPackageForm">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label>Package Name *</label>
                    <input type="text" name="name" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Download Speed (Mbps) *</label>
                        <input type="number" name="speed_down" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Upload Speed (Mbps) *</label>
                        <input type="number" name="speed_up" min="1" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Price *</label>
                        <input type="number" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Billing Cycle *</label>
                        <select name="billing_cycle" required>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_active" id="is_active" checked>
                    <label for="is_active">Active Package</label>
                </div>

                <button type="submit" class="btn">Add Package</button>
            </form>
        </div>
    </div>

    <!-- Edit Package Modal -->
    <div id="editPackageModal" class="modal">
        <div class="modal-content" style="max-height: 80vh; overflow-y: auto;">
            <span class="close" onclick="closeModal('editPackageModal')">&times;</span>
            <h2>Edit Package</h2>
            <form id="editPackageForm">
                <input type="hidden" name="action" value="edit_package">
                <input type="hidden" name="package_id" value="">

                <div class="form-group">
                    <label>Package Name *</label>
                    <input type="text" name="name" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Download Speed (Mbps) *</label>
                        <input type="number" name="speed_down" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Upload Speed (Mbps) *</label>
                        <input type="number" name="speed_up" min="1" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Price *</label>
                        <input type="number" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Billing Cycle *</label>
                        <select name="billing_cycle" required>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_active" id="is_active_edit" checked>
                    <label for="is_active_edit">Active Package</label>
                </div>

                <button type="submit" class="btn">Update Package</button>
            </form>
        </div>
    </div>

    <script src="assets/js/dropdown.js"></script>
    <script src="assets/js/common.js"></script>
    <script>
        // Tab management
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');

            // Update URL
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);
        }

        // Package-specific AJAX functions
        class PackageManager {
            static async addPackage(formData) {
                const submitBtn = document.querySelector('#addPackageForm button[type="submit"]');
                const result = await CRUDHandler.create(formData, 'subscriptions.php', {
                    button: submitBtn,
                    successMessage: 'Package added successfully!',
                    errorMessage: 'Failed to add package.'
                });

                if (result) {
                    ModalManager.close('addPackageModal');
                    FormManager.clearForm(document.getElementById('addPackageForm'));
                    // Refresh page to show new package
                    setTimeout(() => window.location.reload(), 1500);
                }
            }

            static async editPackage(formData) {
                // Use direct fetch instead of CRUDHandler
                try {
                    const response = await fetch('subscriptions.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            ...formData,
                            ajax: '1'
                        })
                    });

                    if (response.ok) {
                        const result = await response.json();
                        if (result.success) {
                            AjaxHandler.showMessage(result.message, 'success');
                            ModalManager.close('editPackageModal');
                            setTimeout(() => window.location.reload(), 1500);
                            return result;
                        } else {
                            AjaxHandler.showMessage(result.message, 'error');
                            return false;
                        }
                    } else {
                        AjaxHandler.showMessage('Server error occurred.', 'error');
                        return false;
                    }
                } catch (error) {
                    AjaxHandler.showMessage('Network error occurred.', 'error');
                    return false;
                }
            }

            static async deletePackage(id) {
                const result = await CRUDHandler.delete(id, 'subscriptions.php', {
                    confirmationMessage: 'Are you sure you want to delete this package?',
                    successMessage: 'Package deleted successfully!',
                    errorMessage: 'Failed to delete package.',
                    action: 'delete_package'
                });

                if (result) {
                    // Refresh page to show updated list
                    setTimeout(() => window.location.reload(), 1500);
                }
            }
        }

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

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function cancelSubscription(id) {
            if(confirm('Are you sure you want to cancel this subscription?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="subscription_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function suspendSubscription(id) {
            if(confirm('Are you sure you want to suspend this subscription?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="suspend">
                    <input type="hidden" name="subscription_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function activateSubscription(id) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="activate">
                <input type="hidden" name="subscription_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        async function editPackage(id) {
            try {
                // Get package data via AJAX
                const response = await fetch('subscriptions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'get_package',
                        package_id: id,
                        ajax: '1'
                    })
                });

                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.package) {
                        const pkg = result.package;

                        // Populate edit modal
                        document.querySelector('#editPackageModal input[name="package_id"]').value = pkg.id;
                        document.querySelector('#editPackageModal input[name="name"]').value = pkg.name;
                        document.querySelector('#editPackageModal textarea[name="description"]').value = pkg.description;
                        document.querySelector('#editPackageModal input[name="speed_down"]').value = pkg.speed_down;
                        document.querySelector('#editPackageModal input[name="speed_up"]').value = pkg.speed_up;
                        document.querySelector('#editPackageModal input[name="price"]').value = pkg.price;
                        document.querySelector('#editPackageModal select[name="billing_cycle"]').value = pkg.billing_cycle;

                        // Set active status
                        const activeCheckbox = document.querySelector('#editPackageModal input[name="is_active"]');
                        if (activeCheckbox) {
                            activeCheckbox.checked = pkg.is_active == 1;
                        }

                        openModal('editPackageModal');
                    } else {
                        AjaxHandler.showMessage('Failed to load package data.', 'error');
                    }
                } else {
                    AjaxHandler.showMessage('Network error occurred.', 'error');
                }
            } catch (error) {
                AjaxHandler.showMessage('Network error occurred.', 'error');
            }
        }

        async function deletePackage(id) {
            if (!confirm('Are you sure you want to delete this package?')) return;

            try {
                const response = await fetch('subscriptions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'delete_package',
                        id: id,
                        ajax: '1'
                    })
                });

                if (response.ok) {
                    const result = await response.json();
                    if (result.success) {
                        AjaxHandler.showMessage(result.message, 'success');
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        AjaxHandler.showMessage(result.message, 'error');
                    }
                } else {
                    AjaxHandler.showMessage('Server error occurred.', 'error');
                }
            } catch (error) {
                AjaxHandler.showMessage('Network error occurred.', 'error');
            }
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

        // Auto-calculate end date based on package billing cycle
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            ThemeManager.init();

            // Update time every second
            updateTime();
            setInterval(updateTime, 1000);

            // Handle add package form
            const addForm = document.getElementById('addPackageForm');
            if (addForm) {
                addForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    // Clear any previous errors
                    const inputs = this.querySelectorAll('input, select');
                    inputs.forEach(input => {
                        AjaxHandler.clearFieldError(input);
                    });

                    const formData = FormManager.getFormData(this);
                    const submitBtn = this.querySelector('button[type="submit"]');

                    // Show loading state
                    AjaxHandler.showButtonLoading(submitBtn);

                    try {
                        await PackageManager.addPackage(formData);
                    } catch (error) {
                        console.error('Form submission error:', error);
                    } finally {
                        AjaxHandler.hideButtonLoading(submitBtn);
                    }
                });
            }

            // Handle edit package form
            const editForm = document.getElementById('editPackageForm');
            if (editForm) {
                editForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    // Clear any previous errors
                    const inputs = this.querySelectorAll('input, select');
                    inputs.forEach(input => {
                        AjaxHandler.clearFieldError(input);
                    });

                    const formData = FormManager.getFormData(this);
                    const submitBtn = this.querySelector('button[type="submit"]');

                    // Show loading state
                    AjaxHandler.showButtonLoading(submitBtn);

                    try {
                        await PackageManager.editPackage(formData);
                    } catch (error) {
                        console.error('Form submission error:', error);
                    } finally {
                        AjaxHandler.hideButtonLoading(submitBtn);
                    }
                });
            }

            const packageSelect = document.querySelector('select[name="package_id"]');
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.getElementById('end_date');

            if(packageSelect && startDateInput && endDateInput) {
                packageSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const cycle = selectedOption.getAttribute('data-cycle');
                    const startDate = startDateInput.value;

                    if(startDate && cycle) {
                        const start = new Date(startDate);
                        let endDate;

                        switch(cycle) {
                            case 'monthly':
                                endDate = new Date(start.getTime() + 30 * 24 * 60 * 60 * 1000);
                                break;
                            case 'quarterly':
                                endDate = new Date(start.getTime() + 90 * 24 * 60 * 60 * 1000);
                                break;
                            case 'yearly':
                                endDate = new Date(start.getTime() + 365 * 24 * 60 * 60 * 1000);
                                break;
                        }

                        if(endDate) {
                            endDateInput.value = endDate.toISOString().split('T')[0];
                        }
                    }
                });
            }
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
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
    </script>
</body>
</html>
