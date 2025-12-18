<?php
require_once 'includes/auth.php';
require_once 'includes/billing.php';
require_once 'includes/customer.php';

$auth = new Auth();
$auth->requirePermission('billing');

$billing = new Billing();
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
            case 'create_invoice':
                $result = $billing->createInvoice(
                    $_POST['customer_id'],
                    $_POST['subscription_id'] ?? null,
                    $_POST['amount'],
                    $_POST['due_date'],
                    $_POST['description'] ?? '',
                    true // Auto-pay the invoice
                );

                if($result) {
                    $response = ['success' => true, 'message' => "Invoice created successfully! Invoice Number: $result"];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to create invoice.'];
                }
                break;

            case 'mark_paid':
                $result = $billing->markInvoiceAsPaid(
                    $_POST['invoice_id'],
                    $_POST['payment_method'],
                    $_POST['reference_number'] ?? '',
                    $_POST['notes'] ?? '',
                    $_SESSION['user_id']
                );

                if($result) {
                    $response = ['success' => true, 'message' => 'Payment recorded successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to record payment.'];
                }
                break;

            case 'add_payment':
                $result = $billing->addPayment(
                    $_POST['customer_id'],
                    $_POST['amount'],
                    $_POST['payment_method'],
                    $_POST['reference_number'] ?? '',
                    $_POST['payment_date'],
                    $_POST['notes'] ?? '',
                    $_SESSION['user_id']
                );

                if($result) {
                    $response = ['success' => true, 'message' => 'Payment added successfully!'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to add payment.'];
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
$invoices = $billing->getAllInvoices($limit, $offset, $status, $customerId ?: null);
$stats = $billing->getInvoiceStats();
$customers = $customer->getAllCustomers();

// Update overdue invoices
$billing->updateOverdueInvoices();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Management - Pro-Fix Computer ISP Management System</title>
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
                <a href="billing.php" class="active">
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
            <h1><i class="fas fa-file-invoice-dollar"></i> Billing Management</h1>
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

        <div class="action-buttons" style="display: flex; gap: 10px; margin-bottom: 20px;">
            <button onclick="openModal('createInvoiceModal')" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Invoice
            </button>
            <button onclick="openModal('addPaymentModal')" class="btn btn-success">
                <i class="fas fa-credit-card"></i> Add Payment
            </button>
            <a href="export_payments.php?status=<?php echo $status; ?>&customer_id=<?php echo $customerId; ?>" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export to Excel
            </a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-file-invoice"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['total_invoices']; ?></h3>
                    <p>Total Invoices</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['pending_invoices']; ?></h3>
                    <p>Pending Invoices</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="stat-card-content">
                    <h3><?php echo $stats['overdue_invoices']; ?></h3>
                    <p>Overdue Invoices</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-dollar-sign"></i>
                <div class="stat-card-content">
                    <h3>₱<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>
        
        <div class="filters">
            <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="paid" <?php echo $status == 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="overdue" <?php echo $status == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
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
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($invoices as $invoice): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                        <td><?php echo htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']); ?></td>
                        <td class="amount">₱<?php echo number_format($invoice['total_amount'], 2); ?></td>
                        <td><?php echo date('M d, Y', strtotime($invoice['due_date'])); ?></td>
                        <td><span class="status <?php echo $invoice['status']; ?>"><?php echo ucfirst($invoice['status']); ?></span></td>
                        <td>
                            <?php if($invoice['status'] == 'pending' || $invoice['status'] == 'overdue'): ?>
                                <button onclick="markAsPaid(<?php echo $invoice['id']; ?>)" class="btn btn-sm btn-success">
                                    <i class="fas fa-check"></i> Mark Paid
                                </button>
                            <?php endif; ?>
                            <a href="invoice_pdf.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                <i class="fas fa-file-pdf"></i> PDF
                            </a>
                            <a href="invoice_details.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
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

    <!-- Create Invoice Modal -->
    <div id="createInvoiceModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('createInvoiceModal')">&times;</span>
            <h2>Create New Invoice</h2>
            <form id="createInvoiceForm">
                <input type="hidden" name="action" value="create_invoice">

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
                    <label>Amount *</label>
                    <input type="number" name="amount" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label>Due Date *</label>
                    <input type="date" name="due_date" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" placeholder="Invoice description (optional)">
                </div>

                <button type="submit" class="btn">Create Invoice</button>
            </form>
        </div>
    </div>
    
    <!-- Mark as Paid Modal -->
    <div id="markPaidModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('markPaidModal')">&times;</span>
            <h2>Record Payment</h2>
            <form method="POST">
                <input type="hidden" name="action" value="mark_paid">
                <input type="hidden" name="invoice_id" id="payment_invoice_id">

                <div class="form-group">
                    <label>Payment Method *</label>
                    <select name="payment_method" required>
                        <option value="">Select Method</option>
                        <option value="cash">Cash</option>
                        <option value="check">Check</option>
                        <option value="credit_card">Credit Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="online">Online Payment</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Reference Number</label>
                    <input type="text" name="reference_number" placeholder="Check number, transaction ID, etc.">
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="3" placeholder="Additional notes about this payment"></textarea>
                </div>

                <button type="submit" class="btn">Record Payment</button>
            </form>
        </div>
    </div>

    <!-- Add Payment Modal -->
    <div id="addPaymentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addPaymentModal')">&times;</span>
            <h2>Add New Payment</h2>
            <form id="addPaymentForm">
                <input type="hidden" name="action" value="add_payment">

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
                    <label>Amount *</label>
                    <input type="number" name="amount" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label>Payment Method *</label>
                    <select name="payment_method" required>
                        <option value="">Select Method</option>
                        <option value="cash">Cash</option>
                        <option value="check">Check</option>
                        <option value="credit_card">Credit Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="online">Online Payment</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Reference Number</label>
                    <input type="text" name="reference_number" placeholder="Check number, transaction ID, etc.">
                </div>

                <div class="form-group">
                    <label>Payment Date *</label>
                    <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="3" placeholder="Additional notes about this payment"></textarea>
                </div>

                <button type="submit" class="btn">Add Payment</button>
            </form>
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

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function markAsPaid(invoiceId) {
            document.getElementById('payment_invoice_id').value = invoiceId;
            openModal('markPaidModal');
        }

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

            // Initialize AJAX forms
            initializeAjaxForms();
        });

        // AJAX Form Handling
        function initializeAjaxForms() {
            // Add Payment Form
            const addPaymentForm = document.getElementById('addPaymentForm');
            if(addPaymentForm) {
                addPaymentForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const formData = new FormData(this);
                    formData.append('ajax', '1');

                    fetch('billing.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if(data.success) {
                            showAlert('Payment added successfully!', 'success');
                            closeModal('addPaymentModal');
                            addPaymentForm.reset();
                            // Refresh page to show new payment
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showAlert('An error occurred while adding the payment.', 'error');
                    });
                });
            }

            // Create Invoice Form
            const createInvoiceForm = document.getElementById('createInvoiceForm');
            if(createInvoiceForm) {
                createInvoiceForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const formData = new FormData(this);
                    formData.append('ajax', '1');

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'billing.php', true);

                    xhr.onload = function() {
                        console.log('Invoice response status:', xhr.status);
                        console.log('Invoice response text:', xhr.responseText);

                        if (xhr.status >= 200 && xhr.status < 300) {
                            try {
                                const data = JSON.parse(xhr.responseText);
                                if(data.success) {
                                    showAlert(data.message, 'success');
                                    closeModal('createInvoiceModal');
                                    createInvoiceForm.reset();
                                    // Refresh page to show new invoice
                                    setTimeout(() => location.reload(), 1500);
                                } else {
                                    showAlert(data.message, 'error');
                                }
                            } catch (e) {
                                console.error('JSON parse error:', e);
                                showAlert('Invalid response from server. Server returned HTML instead of JSON.', 'error');
                            }
                        } else {
                            showAlert('Server error: ' + xhr.status, 'error');
                        }
                    };

                    xhr.onerror = function() {
                        showAlert('Network error occurred while creating invoice.', 'error');
                    };

                    xhr.timeout = 10000;
                    xhr.ontimeout = function() {
                        showAlert('Request timed out. Please try again.', 'error');
                    };

                    xhr.send(formData);
                });
            }
        }

        // Alert function
        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i> ${message}`;

            // Insert at top of content area
            const contentArea = document.querySelector('.content-area');
            contentArea.insertBefore(alertDiv, contentArea.firstChild);

            // Auto remove after 5 seconds
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
    </script>
</body>
</html>
