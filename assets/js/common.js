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
    const timeElement = document.getElementById('liveTime');
    if (timeElement) {
        timeElement.textContent = timeString;
    }
}

// Modal functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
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
        sidebar &&
        !sidebar.contains(event.target) &&
        menuToggle &&
        !menuToggle.contains(event.target)) {
        sidebar.classList.remove('active');
    }
});

// Handle window resize
window.addEventListener('resize', function() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar && window.innerWidth > 768) {
        sidebar.classList.remove('active');
    }
});

// AJAX utility functions
class AjaxHandler {
    static showLoading(element) {
        if (typeof element === 'string') {
            element = document.querySelector(element);
        }
        if (element) {
            element.classList.add('loading');
        }
    }

    static hideLoading(element) {
        if (typeof element === 'string') {
            element = document.querySelector(element);
        }
        if (element) {
            element.classList.remove('loading');
        }
    }

    static showButtonLoading(button) {
        if (typeof button === 'string') {
            button = document.querySelector(button);
        }
        if (button) {
            button.disabled = true;
            button.classList.add('btn-loading');
        }
    }

    static hideButtonLoading(button) {
        if (typeof button === 'string') {
            button = document.querySelector(button);
        }
        if (button) {
            button.disabled = false;
            button.classList.remove('btn-loading');
        }
    }

    static showMessage(message, type = 'success', duration = 5000) {
        NotificationManager.show(message, type, duration);
    }

    static showFieldError(field, message) {
        FormValidator.showFieldError(field, message);
    }

    static clearFieldError(field) {
        FormValidator.clearFieldError(field);
    }

    static async post(url, data, options = {}) {
        const { showLoading = true, button = null } = options;

        try {
            if (showLoading && button) {
                this.showButtonLoading(button);
            }

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams(data)
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            return result;
        } catch (error) {
            console.error('AJAX Error:', error);
            this.showMessage('Network error occurred. Please try again.', 'error');
            throw error;
        } finally {
            if (showLoading && button) {
                this.hideButtonLoading(button);
            }
        }
    }

    static async get(url, params = {}, options = {}) {
        const { showLoading = true, element = null } = options;

        try {
            if (showLoading && element) {
                this.showLoading(element);
            }

            const urlObj = new URL(url, window.location.origin);
            Object.keys(params).forEach(key => {
                urlObj.searchParams.append(key, params[key]);
            });

            const response = await fetch(urlObj.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            return result;
        } catch (error) {
            console.error('AJAX Error:', error);
            this.showMessage('Network error occurred. Please try again.', 'error');
            throw error;
        } finally {
            if (showLoading && element) {
                this.hideLoading(element);
            }
        }
    }
}

// CRUD operations handler
class CRUDHandler {
    static async create(formData, endpoint, options = {}) {
        const { button = null, successMessage = 'Record created successfully!', errorMessage = 'Failed to create record.' } = options;

        try {
            // Add ajax parameter for PHP to recognize AJAX requests
            formData.ajax = '1';

            const result = await AjaxHandler.post(endpoint, formData, { button });

            if (result.success) {
                AjaxHandler.showMessage(result.message || successMessage, 'success');
                return result;
            } else {
                AjaxHandler.showMessage(result.message || errorMessage, 'error');

                // Handle field-specific errors
                if (result.fieldErrors) {
                    Object.keys(result.fieldErrors).forEach(fieldName => {
                        const field = document.querySelector(`[name="${fieldName}"]`);
                        if (field) {
                            AjaxHandler.showFieldError(field, result.fieldErrors[fieldName]);
                        }
                    });
                }

                return false;
            }
        } catch (error) {
            AjaxHandler.showMessage('A network error occurred while creating the record.', 'error');
            return false;
        }
    }

    static async update(formData, endpoint, options = {}) {
        const { button = null, successMessage = 'Record updated successfully!', errorMessage = 'Failed to update record.' } = options;

        try {
            // Add ajax parameter for PHP to recognize AJAX requests
            formData.ajax = '1';

            const result = await AjaxHandler.post(endpoint, formData, { button });

            if (result.success) {
                AjaxHandler.showMessage(result.message || successMessage, 'success');
                return result;
            } else {
                AjaxHandler.showMessage(result.message || errorMessage, 'error');

                // Handle field-specific errors
                if (result.fieldErrors) {
                    Object.keys(result.fieldErrors).forEach(fieldName => {
                        const field = document.querySelector(`[name="${fieldName}"]`);
                        if (field) {
                            AjaxHandler.showFieldError(field, result.fieldErrors[fieldName]);
                        }
                    });
                }

                return false;
            }
        } catch (error) {
            AjaxHandler.showMessage('A network error occurred while updating the record.', 'error');
            return false;
        }
    }

    static async delete(id, endpoint, options = {}) {
        const { confirmationMessage = 'Are you sure you want to delete this record?', successMessage = 'Record deleted successfully!', errorMessage = 'Failed to delete record.', action = 'delete' } = options;

        if (!confirm(confirmationMessage)) {
            return false;
        }

        try {
            const formData = {
                action: action,
                id: id,
                ajax: '1'
            };

            const result = await AjaxHandler.post(endpoint, formData);

            if (result.success) {
                AjaxHandler.showMessage(result.message || successMessage, 'success');
                return result;
            } else {
                AjaxHandler.showMessage(result.message || errorMessage, 'error');
                return false;
            }
        } catch (error) {
            AjaxHandler.showMessage('A network error occurred while deleting the record.', 'error');
            return false;
        }
    }

    static async load(endpoint, params = {}, options = {}) {
        const { element = null, successMessage = 'Data loaded successfully', errorMessage = 'Failed to load data' } = options;

        try {
            const result = await AjaxHandler.get(endpoint, params, { element });

            if (result.success) {
                if (successMessage) {
                    AjaxHandler.showMessage(result.message || successMessage, 'success');
                }
                return result;
            } else {
                AjaxHandler.showMessage(result.message || errorMessage, 'error');
                return false;
            }
        } catch (error) {
            AjaxHandler.showMessage('A network error occurred while loading data.', 'error');
            return false;
        }
    }
}

// Form validation utilities
class FormValidator {
    static validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    static validatePhone(phone) {
        const re = /^[\+]?[1-9][\d]{0,15}$/;
        return re.test(phone.replace(/[\s\-\(\)]/g, ''));
    }

    static validateRequired(value) {
        return value && value.trim().length > 0;
    }

    static validateMinLength(value, minLength) {
        return value && value.length >= minLength;
    }

    static validateMaxLength(value, maxLength) {
        return value && value.length <= maxLength;
    }

    static validateNumeric(value) {
        return !isNaN(value) && value !== '';
    }

    static validateDate(value) {
        const date = new Date(value);
        return !isNaN(date.getTime());
    }

    static validateFutureDate(value) {
        const date = new Date(value);
        const now = new Date();
        return date > now;
    }

    static validatePastDate(value) {
        const date = new Date(value);
        const now = new Date();
        return date < now;
    }

    static showFieldError(field, message) {
        // Clear any existing success state
        field.classList.remove('field-success');

        // Add error state
        field.classList.add('has-error');

        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.textContent = message;

        // Remove existing error
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }

        field.parentNode.appendChild(errorDiv);
    }

    static showFieldSuccess(field) {
        // Clear any existing error state
        field.classList.remove('has-error');

        // Add success state
        field.classList.add('field-success');

        // Remove any existing error message
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
    }

    static clearFieldError(field) {
        field.classList.remove('has-error', 'field-success');
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
    }

    static validateField(field, rules) {
        const value = field.value.trim();
        let isValid = true;
        let errorMessage = '';

        // Check required
        if (rules.required && !this.validateRequired(value)) {
            isValid = false;
            errorMessage = 'This field is required';
        }

        // Check email
        if (isValid && rules.email && value && !this.validateEmail(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address';
        }

        // Check phone
        if (isValid && rules.phone && value && !this.validatePhone(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid phone number';
        }

        // Check minimum length
        if (isValid && rules.minLength && value && !this.validateMinLength(value, rules.minLength)) {
            isValid = false;
            errorMessage = `Must be at least ${rules.minLength} characters long`;
        }

        // Check maximum length
        if (isValid && rules.maxLength && value && !this.validateMaxLength(value, rules.maxLength)) {
            isValid = false;
            errorMessage = `Must be no more than ${rules.maxLength} characters long`;
        }

        // Check numeric
        if (isValid && rules.numeric && value && !this.validateNumeric(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid number';
        }

        // Check date
        if (isValid && rules.date && value && !this.validateDate(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid date';
        }

        // Check future date
        if (isValid && rules.futureDate && value && !this.validateFutureDate(value)) {
            isValid = false;
            errorMessage = 'Date must be in the future';
        }

        // Check past date
        if (isValid && rules.pastDate && value && !this.validatePastDate(value)) {
            isValid = false;
            errorMessage = 'Date must be in the past';
        }

        // Custom validation function
        if (isValid && rules.custom && typeof rules.custom === 'function') {
            const customResult = rules.custom(value);
            if (customResult !== true) {
                isValid = false;
                errorMessage = customResult || 'Invalid value';
            }
        }

        if (isValid) {
            this.showFieldSuccess(field);
        } else {
            this.showFieldError(field, errorMessage);
        }

        return isValid;
    }
}

// Table management utilities
class TableManager {
    static sortTable(table, column, direction = 'asc') {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.rows);

        rows.sort((a, b) => {
            const aText = a.cells[column].textContent.trim();
            const bText = b.cells[column].textContent.trim();

            // Check if values are numbers
            const aNum = parseFloat(aText.replace(/[$,]/g, ''));
            const bNum = parseFloat(bText.replace(/[$,]/g, ''));

            if (!isNaN(aNum) && !isNaN(bNum)) {
                return direction === 'asc' ? aNum - bNum : bNum - aNum;
            }

            // String comparison
            return direction === 'asc'
                ? aText.localeCompare(bText)
                : bText.localeCompare(aText);
        });

        rows.forEach(row => tbody.appendChild(row));
    }

    static filterTable(table, searchTerm) {
        const rows = table.querySelectorAll('tbody tr');
        const term = searchTerm.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(term) ? '' : 'none';
        });
    }

    static paginateTable(table, page, perPage) {
        const rows = table.querySelectorAll('tbody tr');
        const start = (page - 1) * perPage;
        const end = start + perPage;

        rows.forEach((row, index) => {
            row.style.display = (index >= start && index < end) ? '' : 'none';
        });
    }
}

// Modal management utilities
class ModalManager {
    static open(modalId, data = {}) {
        const modal = document.getElementById(modalId);
        if (modal) {
            // Populate form data if provided
            Object.keys(data).forEach(key => {
                const element = modal.querySelector(`[name="${key}"]`);
                if (element) {
                    element.value = data[key];
                }
            });

            modal.style.display = 'block';
        }
    }

    static close(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
        }
    }

    static closeAll() {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.style.display = 'none';
        });
    }
}

// Form management utilities
class FormManager {
    static populateForm(form, data) {
        Object.keys(data).forEach(key => {
            const element = form.querySelector(`[name="${key}"]`);
            if (element) {
                if (element.type === 'checkbox') {
                    element.checked = data[key];
                } else {
                    element.value = data[key];
                }
            }
        });
    }

    static getFormData(form) {
        const formData = new FormData(form);
        const data = {};
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        return data;
    }

    static clearForm(form) {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            if (input.type === 'checkbox') {
                input.checked = false;
            } else {
                input.value = '';
            }
        });
    }

    static validateForm(form, rules = {}) {
        let isValid = true;
        const errors = {};

        Object.keys(rules).forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            const rule = rules[fieldName];

            if (field && rule) {
                const value = field.value.trim();

                if (rule.required && !value) {
                    errors[fieldName] = `${fieldName} is required`;
                    isValid = false;
                }

                if (value && rule.email && !FormValidator.validateEmail(value)) {
                    errors[fieldName] = 'Invalid email format';
                    isValid = false;
                }

                if (value && rule.phone && !FormValidator.validatePhone(value)) {
                    errors[fieldName] = 'Invalid phone number';
                    isValid = false;
                }

                if (value && rule.minLength && value.length < rule.minLength) {
                    errors[fieldName] = `${fieldName} must be at least ${rule.minLength} characters`;
                    isValid = false;
                }
            }
        });

        return { isValid, errors };
    }
}

// Notification system
class NotificationManager {
    static show(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${this.getIcon(type)}"></i>
                <span>${message}</span>
                <button class="notification-close" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Add to notifications container or body
        let container = document.querySelector('.notifications-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'notifications-container';
            document.body.appendChild(container);
        }

        container.appendChild(notification);

        // Auto remove after duration
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, duration);
    }

    static getIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
}

// Search and filter utilities
class SearchManager {
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    static createSearchHandler(tableSelector, searchInputSelector) {
        const table = document.querySelector(tableSelector);
        const searchInput = document.querySelector(searchInputSelector);

        if (!table || !searchInput) return;

        const debouncedSearch = this.debounce((term) => {
            TableManager.filterTable(table, term);
        }, 300);

        searchInput.addEventListener('input', (e) => {
            debouncedSearch(e.target.value);
        });
    }
}

// Page-specific functionality
class PageManager {
    static initDashboard() {
        // Real-time data refresh
        setInterval(() => {
            AjaxHandler.get(window.location.href + '?ajax=1')
                .then(data => {
                    if (data.success) {
                        // Update stats cards
                        const statCards = document.querySelectorAll('.stat-card h3');
                        if (statCards.length >= 4) {
                            statCards[0].textContent = data.customerStats.total_customers;
                            statCards[1].textContent = data.customerStats.active_customers;
                            statCards[2].textContent = data.billingStats.overdue_invoices;
                            statCards[3].textContent = '$' + data.currentMonthRevenue;
                        }
                    }
                })
                .catch(error => console.log('Dashboard refresh error:', error));
        }, 30000);
    }

    static initCustomers() {
        // Customer-specific functionality
        this.setupCustomerModals();
        this.setupCustomerValidation();
    }

    static initPackages() {
        // Package-specific functionality
        this.setupPackageModals();
        this.setupPackageValidation();
    }

    static setupCustomerModals() {
        // Setup customer modal functionality
        const addButtons = document.querySelectorAll('[data-modal="addCustomerModal"]');
        addButtons.forEach(button => {
            button.addEventListener('click', () => {
                ModalManager.open('addCustomerModal');
            });
        });
    }

    static setupCustomerValidation() {
        // Setup customer form validation
        const forms = document.querySelectorAll('form[action*="customer"]');
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                const validation = FormManager.validateForm(form, {
                    first_name: { required: true },
                    last_name: { required: true },
                    email: { email: true }
                });

                if (!validation.isValid) {
                    e.preventDefault();
                    Object.keys(validation.errors).forEach(field => {
                        const element = form.querySelector(`[name="${field}"]`);
                        if (element) {
                            FormValidator.showFieldError(element, validation.errors[field]);
                        }
                    });
                }
            });
        });
    }

    static setupPackageModals() {
        // Setup package modal functionality
        const addButtons = document.querySelectorAll('[data-modal="addPackageModal"]');
        addButtons.forEach(button => {
            button.addEventListener('click', () => {
                ModalManager.open('addPackageModal');
            });
        });
    }

    static setupPackageValidation() {
        // Setup package form validation
        const forms = document.querySelectorAll('form[action*="package"]');
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                const validation = FormManager.validateForm(form, {
                    name: { required: true },
                    speed_down: { required: true },
                    speed_up: { required: true },
                    price: { required: true }
                });

                if (!validation.isValid) {
                    e.preventDefault();
                    Object.keys(validation.errors).forEach(field => {
                        const element = form.querySelector(`[name="${field}"]`);
                        if (element) {
                            FormValidator.showFieldError(element, validation.errors[field]);
                        }
                    });
                }
            });
        });
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Update time every second
    updateTime();
    setInterval(updateTime, 1000);

    // Add smooth animations to cards
    const cards = document.querySelectorAll('.stat-card, .package-card, .user-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });

    // Initialize page-specific functionality
    const currentPage = window.location.pathname.split('/').pop().replace('.php', '');
    switch(currentPage) {
        case 'dashboard':
            PageManager.initDashboard();
            break;
        case 'customers':
            PageManager.initCustomers();
            break;
        case 'packages':
            PageManager.initPackages();
            break;
    }

    // Setup global modal close on outside click
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            ModalManager.closeAll();
        }
    });
});