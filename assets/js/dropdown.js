// Custom Dropdown JavaScript
class CustomDropdown {
    constructor(selectElement) {
        this.select = selectElement;
        this.wrapper = null;
        this.dropdown = null;
        this.selectedValue = null;
        this.init();
    }

    init() {
        // Create wrapper
        this.wrapper = document.createElement('div');
        this.wrapper.className = 'select-wrapper';
        this.select.parentNode.insertBefore(this.wrapper, this.select);
        this.wrapper.appendChild(this.select);

        // Create custom select trigger
        this.trigger = document.createElement('div');
        this.trigger.className = 'custom-select';
        this.trigger.innerHTML = `
            <span class="selected-text">${this.select.options[this.select.selectedIndex]?.text || 'Select option'}</span>
            <svg class="dropdown-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6,9 12,15 18,9"></polyline>
            </svg>
        `;
        this.wrapper.appendChild(this.trigger);

        // Create dropdown
        this.dropdown = document.createElement('div');
        this.dropdown.className = 'select-dropdown';

        // Add options
        Array.from(this.select.options).forEach(option => {
            const optionElement = document.createElement('div');
            optionElement.className = 'select-option';
            optionElement.textContent = option.text;
            optionElement.dataset.value = option.value;

            if (option.selected) {
                optionElement.classList.add('selected');
                this.selectedValue = option.value;
            }

            optionElement.addEventListener('click', () => this.selectOption(optionElement));
            this.dropdown.appendChild(optionElement);
        });

        this.wrapper.appendChild(this.dropdown);

        // Hide original select
        this.select.style.display = 'none';

        // Event listeners
        this.trigger.addEventListener('click', () => this.toggleDropdown());
        document.addEventListener('click', (e) => this.handleOutsideClick(e));
    }

    toggleDropdown() {
        const isOpen = this.dropdown.classList.contains('show');

        // Close all other dropdowns
        document.querySelectorAll('.select-dropdown.show').forEach(dropdown => {
            if (dropdown !== this.dropdown) {
                dropdown.classList.remove('show');
            }
        });

        // Toggle current dropdown
        this.dropdown.classList.toggle('show');

        // Update arrow rotation
        const arrow = this.trigger.querySelector('.dropdown-arrow');
        if (arrow) {
            arrow.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
        }
    }

    selectOption(optionElement) {
        const value = optionElement.dataset.value;
        const text = optionElement.textContent;

        // Update selected option
        this.dropdown.querySelectorAll('.select-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        optionElement.classList.add('selected');

        // Update trigger text
        const selectedText = this.trigger.querySelector('.selected-text');
        if (selectedText) {
            selectedText.textContent = text;
        }

        // Update original select
        this.select.value = value;
        this.selectedValue = value;

        // Trigger change event
        this.select.dispatchEvent(new Event('change', { bubbles: true }));

        // Close dropdown
        this.dropdown.classList.remove('show');
        const arrow = this.trigger.querySelector('.dropdown-arrow');
        if (arrow) {
            arrow.style.transform = 'rotate(0deg)';
        }
    }

    handleOutsideClick(event) {
        if (!this.wrapper.contains(event.target)) {
            this.dropdown.classList.remove('show');
            const arrow = this.trigger.querySelector('.dropdown-arrow');
            if (arrow) {
                arrow.style.transform = 'rotate(0deg)';
            }
        }
    }

    // Method to programmatically set value
    setValue(value) {
        const option = this.dropdown.querySelector(`[data-value="${value}"]`);
        if (option) {
            this.selectOption(option);
        }
    }

    // Method to get current value
    getValue() {
        return this.selectedValue;
    }
}

// Initialize all select elements with custom dropdown
document.addEventListener('DOMContentLoaded', function() {
    // Convert all select elements to custom dropdowns
    const selects = document.querySelectorAll('select');
    selects.forEach(select => {
        if (!select.closest('.select-wrapper')) {
            new CustomDropdown(select);
        }
    });
});

// Function to reinitialize dropdowns (useful after AJAX content loads)
function reinitializeDropdowns() {
    const selects = document.querySelectorAll('select:not(.select-hidden)');
    selects.forEach(select => {
        if (!select.closest('.select-wrapper')) {
            new CustomDropdown(select);
        }
    });
}