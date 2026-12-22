'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar toggle and backdrop
    const sidebar = document.getElementById('hdSidebar');
    const toggleBtn = document.getElementById('hdSidebarToggle');
    const backdrop = document.getElementById('hdSidebarBackdrop');
    if (sidebar && toggleBtn) {
        const closeSidebar = () => {
            sidebar.classList.remove('open');
            if (backdrop) {
                backdrop.classList.remove('show');
            }
        };
        toggleBtn.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');
            if (backdrop) {
                backdrop.classList.toggle('show', isOpen);
            }
        });
        if (backdrop) {
            backdrop.addEventListener('click', closeSidebar);
        }
    }

    // 2. Confirmation dialogs on forms/buttons with data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // 3. Loading state indicator on submit forms
    document.querySelectorAll('form.hd-loading-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                const spinner = document.createElement('span');
                spinner.className = 'spinner-border spinner-border-sm me-2';
                spinner.setAttribute('role', 'status');
                spinner.setAttribute('aria-hidden', 'true');
                btn.prepend(spinner);
            }
        });
    });

    // 4. Auto-show Bootstrap toasts
    document.querySelectorAll('.toast.hd-auto-toast').forEach((toastEl) => {
        if (window.bootstrap && window.bootstrap.Toast) {
            const toast = new window.bootstrap.Toast(toastEl, { delay: 5000 });
            toast.show();
        }
    });

    // 5. Auto-fill equipment name when selecting registered equipment on ticket form
    const eqSelect = document.getElementById('ticketEquipmentSelect');
    const eqNameInput = document.getElementById('ticketEquipmentName');
    if (eqSelect && eqNameInput) {
        eqSelect.addEventListener('change', () => {
            const selectedOption = eqSelect.options[eqSelect.selectedIndex];
            const eqName = selectedOption ? selectedOption.getAttribute('data-equipment-name') : '';
            if (eqName && eqNameInput.value.trim() === '') {
                eqNameInput.value = eqName;
            } else if (eqName) {
                eqNameInput.value = eqName;
            }
        });
    }

    // 6. Initialize Chart.js charts declaratively from data-chart-config JSON attributes
    if (window.Chart) {
        window.Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
        window.Chart.defaults.color = '#475569';
        if (window.Chart.defaults.plugins && window.Chart.defaults.plugins.tooltip) {
            window.Chart.defaults.plugins.tooltip.padding = 10;
            window.Chart.defaults.plugins.tooltip.cornerRadius = 8;
        }
        document.querySelectorAll('canvas[data-chart-config]').forEach((canvas) => {
            const raw = canvas.getAttribute('data-chart-config');
            if (!raw) {
                return;
            }
            try {
                const config = JSON.parse(raw);
                new window.Chart(canvas.getContext('2d'), config);
            } catch (err) {
                console.error('Chart initialization error:', err);
            }
        });
    }
});
