<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requirePermission('users');

$message = '';
$error = '';

// Handle AJAX requests
if ((isset($_GET['ajax']) && $_GET['ajax'] == '1') || (isset($_POST['ajax']) && $_POST['ajax'] == '1')) {
    header('Content-Type: application/json');

    $response = ['success' => false, 'message' => 'Unknown action'];

    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_user':
                    $result = $auth->createUser(
                        $_POST['username'],
                        $_POST['email'],
                        $_POST['password'],
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['role_id']
                    );
                    $response = $result
                        ? ['success' => true, 'message' => 'User created successfully!']
                        : ['success' => false, 'message' => 'Failed to create user.'];
                    break;

                case 'update_user':
                    $result = $auth->updateUser(
                        $_POST['user_id'],
                        $_POST['username'],
                        $_POST['email'],
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['role_id'],
                        isset($_POST['is_active'])
                    );
                    $response = $result
                        ? ['success' => true, 'message' => 'User updated successfully!']
                        : ['success' => false, 'message' => 'Failed to update user.'];
                    break;

                case 'get_user':
                    $user = null;
                    $allUsers = $auth->getAllUsers();
                    foreach ($allUsers as $u) {
                        if ($u['id'] == $_POST['user_id']) {
                            $user = $u;
                            break;
                        }
                    }
                    $response = $user
                        ? ['success' => true, 'user' => $user]
                        : ['success' => false, 'message' => 'User not found.'];
                    break;

                case 'delete_user':
                    $result = $auth->deleteUser($_POST['user_id']);
                    $response = $result
                        ? ['success' => true, 'message' => 'User deleted successfully!']
                        : ['success' => false, 'message' => 'Failed to delete user.'];
                    break;
            }
        }
    } catch (Exception $e) {
        $response = ['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()];
    }

    echo json_encode($response);
    exit;
}

// Handle regular form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_user':
                    $result = $auth->createUser(
                        $_POST['username'],
                        $_POST['email'],
                        $_POST['password'],
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['role_id']
                    );
                    $message = $result ? 'User created successfully!' : 'Failed to create user.';
                    break;

                case 'update_user':
                    $result = $auth->updateUser(
                        $_POST['user_id'],
                        $_POST['username'],
                        $_POST['email'],
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['role_id'],
                        isset($_POST['is_active'])
                    );
                    $message = $result ? 'User updated successfully!' : 'Failed to update user.';
                    break;

                case 'delete_user':
                    $result = $auth->deleteUser($_POST['user_id']);
                    $message = $result ? 'User deleted successfully!' : 'Failed to delete user.';
                    break;
            }
        }
    } catch (Exception $e) {
        $error = 'An error occurred: ' . $e->getMessage();
    }
}

// Get data
$users = $auth->getAllUsers();
$roles = $auth->getAllRoles();
$settings = $auth->getSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo isset($settings['header_name']) ? htmlspecialchars($settings['header_name']) : 'Pro-Fix Computer ISP Management System'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-wifi"></i> <?php echo isset($settings['header_name']) ? htmlspecialchars($settings['header_name']) : 'ISP Management'; ?></h2>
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
                <a href="user_management.php" class="active">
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
            <h1><i class="fas fa-users-cog"></i> User Management</h1>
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
                    <span>Welcome, System Administrator</span>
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
                    <h3><?php echo count($users); ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-check"></i>
                <div class="stat-card-content">
                    <h3><?php echo count(array_filter($users, function($u) { return $u['is_active']; })); ?></h3>
                    <p>Active Users</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-shield"></i>
                <div class="stat-card-content">
                    <h3><?php echo count(array_filter($users, function($u) { return $u['role_name'] === 'admin'; })); ?></h3>
                    <p>Administrators</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-tie"></i>
                <div class="stat-card-content">
                    <h3><?php echo count(array_filter($users, function($u) { return $u['role_name'] === 'staff'; })); ?></h3>
                    <p>Staff Members</p>
                </div>
            </div>
        </div>

        <div class="search-bar">
            <button class="btn" onclick="openModal('addUserModal')" id="addUserBtn">
                <i class="fas fa-plus"></i> Add User
            </button>
        </div>

        <div class="users-grid">
            <?php foreach($users as $user): ?>
            <div class="user-card">
                <div class="user-header">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <h4><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                        <span class="user-role role-<?php echo $user['role_name']; ?>">
                            <?php echo ucfirst($user['role_name']); ?>
                        </span>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px;">
                    <span class="status <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                    <div class="user-actions">
                        <button onclick="editUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-edit">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="btn btn-sm btn-delete">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content modern-modal" style="max-height: 80vh; overflow-y: auto;">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-user-plus"></i>
                    <h2>Add New User</h2>
                </div>
                <span class="close" onclick="closeModal('addUserModal')">&times;</span>
            </div>

            <form method="POST" class="user-form">
                <input type="hidden" name="action" value="create_user">

                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3><i class="fas fa-id-card"></i> Basic Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> First Name *</label>
                            <input type="text" name="first_name" placeholder="Enter first name" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Last Name *</label>
                            <input type="text" name="last_name" placeholder="Enter last name" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-at"></i> Username *</label>
                            <input type="text" name="username" placeholder="Choose a username" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="email" placeholder="user@example.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password *</label>
                        <input type="password" name="password" placeholder="Create a secure password" required>
                    </div>
                </div>

                <!-- Role Section -->
                <div class="form-section">
                    <h3><i class="fas fa-shield-alt"></i> Role</h3>

                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> User Role *</label>
                        <select name="role_id" required>
                            <option value="">Select a role</option>
                            <?php foreach($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>">
                                    <?php echo htmlspecialchars($role['name'] . ' - ' . $role['description']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Create User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content modern-modal" style="max-height: 80vh; overflow-y: auto;">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-user-edit"></i>
                    <h2>Edit User</h2>
                </div>
                <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            </div>

            <form method="POST" class="user-form">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" value="">

                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3><i class="fas fa-id-card"></i> Basic Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> First Name *</label>
                            <input type="text" name="first_name" placeholder="Enter first name" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Last Name *</label>
                            <input type="text" name="last_name" placeholder="Enter last name" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-at"></i> Username *</label>
                            <input type="text" name="username" placeholder="Choose a username" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="email" placeholder="user@example.com" required>
                        </div>
                    </div>
                </div>

                <!-- Role Section -->
                <div class="form-section">
                    <h3><i class="fas fa-shield-alt"></i> Role</h3>

                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> User Role *</label>
                        <select name="role_id" required>
                            <option value="">Select a role</option>
                            <?php foreach($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>">
                                    <?php echo htmlspecialchars($role['name'] . ' - ' . $role['description']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" checked>
                            <span class="checkmark"></span>
                            <i class="fas fa-check-circle"></i> Active User
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/dropdown.js"></script>
    <script src="assets/js/common.js"></script>
    <script>
        // User Management
        class UserManager {
            static async createUser(formData) {
                formData.action = 'create_user';
                formData.ajax = '1';

                const response = await fetch('user_management.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(formData)
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const result = await response.json();

                if (result.success) {
                    AjaxHandler.showMessage(result.message, 'success');
                    ModalManager.close('addUserModal');
                    FormManager.clearForm(document.querySelector('#addUserModal form'));
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    AjaxHandler.showMessage(result.message, 'error');
                }
            }

            static async updateUser(formData) {
                formData.action = 'update_user';
                formData.ajax = '1';

                const response = await fetch('user_management.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(formData)
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const result = await response.json();

                if (result.success) {
                    AjaxHandler.showMessage(result.message, 'success');
                    ModalManager.close('editUserModal');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    AjaxHandler.showMessage(result.message, 'error');
                }
            }

            static async deleteUser(userId) {
                if (!confirm('Are you sure you want to delete this user?')) return;

                const response = await fetch('user_management.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'delete_user',
                        user_id: userId,
                        ajax: '1'
                    })
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const result = await response.json();

                if (result.success) {
                    AjaxHandler.showMessage(result.message, 'success');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    AjaxHandler.showMessage(result.message, 'error');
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
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                modal.classList.add('active');
                // Allow body scrolling but prevent background interaction
                document.body.style.overflow = 'auto';
                modal.style.overflow = 'auto';
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }

        async function editUser(id) {
            try {
                // Get user data via AJAX
                const response = await fetch('user_management.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'get_user',
                        user_id: id,
                        ajax: '1'
                    })
                });

                if (response.ok) {
                    const result = await response.json();
                    if (result.success && result.user) {
                        const user = result.user;

                        // Populate edit modal
                        document.querySelector('#editUserModal input[name="user_id"]').value = user.id;
                        document.querySelector('#editUserModal input[name="first_name"]').value = user.first_name;
                        document.querySelector('#editUserModal input[name="last_name"]').value = user.last_name;
                        document.querySelector('#editUserModal input[name="username"]').value = user.username;
                        document.querySelector('#editUserModal input[name="email"]').value = user.email;

                        // Set role
                        const roleSelect = document.querySelector('#editUserModal select[name="role_id"]');
                        if (roleSelect) {
                            roleSelect.value = user.role_id;
                        }

                        // Set active status
                        const activeCheckbox = document.querySelector('#editUserModal input[name="is_active"]');
                        if (activeCheckbox) {
                            activeCheckbox.checked = user.is_active == 1;
                        }

                        openModal('editUserModal');
                    } else {
                        AjaxHandler.showMessage('Failed to load user data.', 'error');
                    }
                } else {
                    AjaxHandler.showMessage('Network error occurred.', 'error');
                }
            } catch (error) {
                AjaxHandler.showMessage('Network error occurred.', 'error');
            }
        }

        async function deleteUser(id) {
            if (!confirm('Are you sure you want to delete this user?')) return;

            try {
                const response = await fetch('user_management.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'delete_user',
                        user_id: id,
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
                    AjaxHandler.showMessage('Network error occurred.', 'error');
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

        // Form submission handlers
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            ThemeManager.init();

            // Update time every second
            updateTime();
            setInterval(updateTime, 1000);

            // Handle add user form
            const addForm = document.querySelector('#addUserModal form');
            if (addForm) {
                addForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const formData = FormManager.getFormData(this);
                    formData.ajax = '1';

                    try {
                        const response = await fetch('user_management.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams(formData)
                        });

                        if (response.ok) {
                            const result = await response.json();
                            if (result.success) {
                                AjaxHandler.showMessage(result.message, 'success');
                                ModalManager.close('addUserModal');
                                FormManager.clearForm(addForm);
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                AjaxHandler.showMessage(result.message, 'error');
                            }
                        } else {
                            AjaxHandler.showMessage('Network error occurred.', 'error');
                        }
                    } catch (error) {
                        AjaxHandler.showMessage('Network error occurred.', 'error');
                    }
                });
            }

            // Handle edit user form
            const editForm = document.querySelector('#editUserModal form');
            if (editForm) {
                editForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const formData = FormManager.getFormData(this);
                    formData.ajax = '1';

                    try {
                        const response = await fetch('user_management.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams(formData)
                        });

                        if (response.ok) {
                            const result = await response.json();
                            if (result.success) {
                                AjaxHandler.showMessage(result.message, 'success');
                                ModalManager.close('editUserModal');
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                AjaxHandler.showMessage(result.message, 'error');
                            }
                        } else {
                            AjaxHandler.showMessage('Network error occurred.', 'error');
                        }
                    } catch (error) {
                        AjaxHandler.showMessage('Network error occurred.', 'error');
                    }
                });
            }

            // Add smooth animations
            const cards = document.querySelectorAll('.user-card, .stat-card');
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