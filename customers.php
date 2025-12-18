<?php
require_once 'includes/auth.php';
require_once 'includes/customer.php';

$auth = new Auth();
$auth->requirePermission('customers');

$customer = new Customer();
$settings = $auth->getSettings();
$currentUser = $auth->getCurrentUser();
$message = '';
$error = '';

// Handle AJAX requests for real-time operations
if(isset($_POST['ajax']) && $_POST['ajax'] == '1') {
    header('Content-Type: application/json');

    if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
        $response = ['success' => false, 'message' => 'Unknown action'];

        switch($_POST['action']) {
            case 'add':
                $data = [
                    'customer_code' => $customer->generateCustomerCode(),
                    'first_name' => $_POST['first_name'],
                    'last_name' => $_POST['last_name'],
                    'email' => $_POST['email'],
                    'phone' => $_POST['phone'],
                    'address' => $_POST['address'],
                    'city' => $_POST['city'],
                    'state' => $_POST['state'],
                    'zip_code' => $_POST['zip_code'],
                    'country' => $_POST['country'] ?? 'USA',
                    'status' => $_POST['status'] ?? 'active'
                ];

                if($customer->createCustomer($data)) {
                    $response = ['success' => true, 'message' => 'Customer added successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to add customer.'];
                }
                break;

            case 'edit':
                $data = [
                    'first_name' => $_POST['first_name'],
                    'last_name' => $_POST['last_name'],
                    'email' => $_POST['email'],
                    'phone' => $_POST['phone'],
                    'address' => $_POST['address'],
                    'city' => $_POST['city'],
                    'state' => $_POST['state'],
                    'zip_code' => $_POST['zip_code'],
                    'country' => $_POST['country'],
                    'status' => $_POST['status']
                ];

                if($customer->updateCustomer($_POST['customer_id'], $data)) {
                    $response = ['success' => true, 'message' => 'Customer updated successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to update customer.'];
                }
                break;

            case 'delete':
                if($customer->deleteCustomer($_POST['id'])) {
                    $response = ['success' => true, 'message' => 'Customer deleted successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to delete customer.'];
                }
                break;
        }

        echo json_encode($response);
        exit;
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;

// Get customers
$customers = $customer->getAllCustomers($limit, $offset, $search);
$stats = $customer->getCustomerStats();

// Get customer for editing
$editCustomer = null;
if(isset($_GET['edit'])) {
    $editCustomer = $customer->getCustomer($_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - ISP Management System</title>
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
                <a href="customers.php" class="active">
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
            <h1><i class="fas fa-users"></i> Customer Management</h1>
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

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['total_customers']; ?></h3>
                    <p>Total Customers</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-check"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['active_customers']; ?></h3>
                    <p>Active Customers</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-clock"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['inactive_customers']; ?></h3>
                    <p>Inactive Customers</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-times"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['suspended_customers']; ?></h3>
                    <p>Suspended Customers</p>
                </div>
            </div>
        </div>

        <div class="search-bar">
            <form method="GET" style="display: flex; gap: 10px; flex: 1;">
                <input type="text" name="search" placeholder="Search customers..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-sm">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
            <button class="btn" onclick="openModal('addCustomerModal')" id="addCustomerBtn">
                <i class="fas fa-plus"></i> Add Customer
            </button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Customer Code</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Subscriptions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($customers as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['customer_code']); ?></td>
                        <td><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><?php echo htmlspecialchars($c['phone']); ?></td>
                        <td><span class="status <?php echo $c['status']; ?>"><?php echo ucfirst($c['status']); ?></span></td>
                        <td><?php echo $c['active_subscriptions']; ?></td>
                        <td>
                            <a href="?edit=<?php echo $c['id']; ?>" class="btn btn-sm btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <button onclick="deleteCustomer(<?php echo $c['id']; ?>)" class="btn btn-sm btn-delete">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div id="addCustomerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addCustomerModal')">&times;</span>
            <h2>Add New Customer</h2>
            <form id="addCustomerForm">
                <input type="hidden" name="action" value="add">
    
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" required>
                    </div>
                </div>
    
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email">
                </div>
    
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone">
                </div>
    
                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address">
                </div>
    
                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state">
                    </div>
                </div>
    
                <div class="form-row">
                    <div class="form-group">
                        <label>ZIP Code</label>
                        <input type="text" name="zip_code">
                    </div>
                    <div class="form-group">
                        <label>Country</label>
                        <input type="text" name="country" value="USA">
                    </div>
                </div>
    
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
    
                <button type="submit" class="btn">Add Customer</button>
            </form>
        </div>
    </div>
    
    <!-- Edit Customer Modal -->
    <?php if($editCustomer): ?>
    <div id="editCustomerModal" class="modal" style="display: block;">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editCustomerModal')">&times;</span>
            <h2>Edit Customer</h2>
            <form id="editCustomerForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="customer_id" value="<?php echo $editCustomer['id']; ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($editCustomer['first_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($editCustomer['last_name']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($editCustomer['email']); ?>">
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($editCustomer['phone']); ?>">
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address" value="<?php echo htmlspecialchars($editCustomer['address']); ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($editCustomer['city']); ?>">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state" value="<?php echo htmlspecialchars($editCustomer['state']); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>ZIP Code</label>
                        <input type="text" name="zip_code" value="<?php echo htmlspecialchars($editCustomer['zip_code']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Country</label>
                        <input type="text" name="country" value="<?php echo htmlspecialchars($editCustomer['country']); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?php echo $editCustomer['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $editCustomer['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo $editCustomer['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>

                <button type="submit" class="btn">Update Customer</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="assets/js/dropdown.js"></script>
    <script>
        // Customer-specific AJAX functions
        class CustomerManager {
            static async addCustomer(formData) {
                try {
                    const response = await fetch('customers.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams(formData)
                    });

                    const result = await response.json();

                    if (result.success) {
                        AjaxHandler.showMessage(result.message || 'Customer added successfully!', 'success');
                        ModalManager.close('addCustomerModal');
                        FormManager.clearForm(document.getElementById('addCustomerForm'));
                        // Refresh page to show new customer
                        setTimeout(() => window.location.reload(), 1500);
                        return result;
                    } else {
                        AjaxHandler.showMessage(result.message || 'Failed to add customer.', 'error');
                        return false;
                    }
                } catch (error) {
                    console.error('Error adding customer:', error);
                    AjaxHandler.showMessage('An error occurred while adding the customer.', 'error');
                    return false;
                }
            }

            static async editCustomer(formData) {
                const submitBtn = document.querySelector('#editCustomerForm button[type="submit"]');
                const result = await CRUDHandler.update(formData, 'customers.php', {
                    button: submitBtn,
                    successMessage: 'Customer updated successfully!',
                    errorMessage: 'Failed to update customer.'
                });

                if (result) {
                    ModalManager.close('editCustomerModal');
                    // Refresh page to show updated customer
                    setTimeout(() => window.location.reload(), 1500);
                }
            }

            static async deleteCustomer(id) {
                const result = await CRUDHandler.delete(id, 'customers.php', {
                    confirmationMessage: 'Are you sure you want to delete this customer?',
                    successMessage: 'Customer deleted successfully!',
                    errorMessage: 'Failed to delete customer.'
                });

                if (result) {
                    // Refresh page to show updated list
                    setTimeout(() => window.location.reload(), 1500);
                }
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
            console.log('Opening modal:', modalId);
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                modal.classList.add('active');
                document.body.style.overflow = 'hidden'; // Prevent background scrolling
            } else {
                console.error('Modal not found:', modalId);
            }
        }

        function closeModal(modalId) {
            console.log('Closing modal:', modalId);
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('active');
                document.body.style.overflow = 'auto'; // Restore scrolling
            }
        }

        async function deleteCustomer(id) {
            await CustomerManager.deleteCustomer(id);
        }

        // Form submission handlers
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            ThemeManager.init();

            // Update time every second
            updateTime();
            setInterval(updateTime, 1000);

            // Handle add customer form
            const addForm = document.getElementById('addCustomerForm');
            if (addForm) {
                addForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    // Get form data
                    const formData = new FormData(this);
                    formData.append('ajax', '1');

                    // Show loading
                    const submitBtn = this.querySelector('button[type="submit"]');
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Adding...';

                    // Send request using XMLHttpRequest for better compatibility
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'customers.php', true);

                    xhr.onload = function() {
                        console.log('Response status:', xhr.status);
                        console.log('Response text:', xhr.responseText);

                        if (xhr.status >= 200 && xhr.status < 300) {
                            try {
                                const data = JSON.parse(xhr.responseText);
                                console.log('Parsed data:', data);
                                if(data.success) {
                                    alert('Customer added successfully!');
                                    closeModal('addCustomerModal');
                                    addForm.reset();
                                    location.reload();
                                } else {
                                    alert('Error: ' + (data.message || 'Failed to add customer'));
                                }
                            } catch (e) {
                                console.error('JSON parse error:', e);
                                alert('Invalid response from server. Server returned HTML instead of JSON. Please check if the server is running correctly.');
                            }
                        } else {
                            alert('Server error: ' + xhr.status + ' - ' + xhr.responseText);
                        }
                    };

                    xhr.onerror = function() {
                        alert('Network error. Please check your connection.');
                    };

                    xhr.ontimeout = function() {
                        alert('Request timed out. Please try again.');
                    };

                    xhr.timeout = 10000; // 10 second timeout

                    xhr.send(formData);
                });
            }

            // Handle edit customer form
            const editForm = document.getElementById('editCustomerForm');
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
                        await CustomerManager.editCustomer(formData);
                    } catch (error) {
                        console.error('Form submission error:', error);
                    } finally {
                        AjaxHandler.hideButtonLoading(submitBtn);
                    }
                });
            }

            // Setup search functionality
            SearchManager.createSearchHandler('table', 'input[name="search"]');

            // Add smooth animations
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Ensure modals are properly hidden initially
            ModalManager.closeAll();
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
    </script>
</body>
</html>
