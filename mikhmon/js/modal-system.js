/**
 * Mikhmon Custom Modal System
 * Uses existing Mikhmon UI modal classes with enhanced JavaScript functionality
 */

console.log('Modal system loaded');

// Modal Management Functions
function showModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
        modal.style.opacity = '1';
        modal.style.pointerEvents = 'auto';
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
    }
}

function hideModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        modal.style.opacity = '0';
        modal.style.pointerEvents = 'none';
        document.body.style.overflow = 'auto'; // Restore scrolling
    }
}

function closeAllModals() {
    var modals = document.querySelectorAll('.modal-window');
    for (var i = 0; i < modals.length; i++) {
        modals[i].style.display = 'none';
        modals[i].style.opacity = '0';
        modals[i].style.pointerEvents = 'none';
    }
    document.body.style.overflow = 'auto';
}

// Auto-close modal when clicking outside
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal-window')) {
        closeAllModals();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeAllModals();
    }
});

// Billing Modal Functions
function showAddCustomerModal() {
    // Reset form if it exists
    var form = document.getElementById('addCustomerForm');
    if (form) {
        form.reset();
    }
    showModal('addCustomerModal');
}

function showEditCustomerModal(customerId, name, email, phone, address, status) {
    document.getElementById('edit_customer_id').value = customerId;
    document.getElementById('edit_name').value = name || '';
    document.getElementById('edit_email').value = email || '';
    document.getElementById('edit_phone').value = phone || '';
    document.getElementById('edit_address').value = address || '';
    document.getElementById('edit_status').value = status || 'active';
    
    showModal('editCustomerModal');
}

function showDeleteCustomerModal(customerId) {
    document.getElementById('delete_customer_id').value = customerId;
    showModal('deleteCustomerModal');
}

function showAddInvoiceModal() {
    // Reset form
    document.getElementById('addInvoiceForm').reset();
    showModal('addInvoiceModal');
}

function showRecordPaymentModal(invoiceId) {
    document.getElementById('payment_invoice_id').value = invoiceId;
    // Load invoice details if available
    if (typeof window.invoicesData !== 'undefined') {
        var invoices = window.invoicesData;
        var invoice = invoices.find(function(inv) { return inv.id === invoiceId; });
        if (invoice) {
            document.getElementById('invoice_info').innerHTML = 
                'Invoice #' + invoice.invoice_number + ' - Amount: $' + invoice.amount;
        }
    }
    showModal('recordPaymentModal');
}

function showWhatsAppTestModal() {
    // Reset form
    document.getElementById('whatsappTestForm').reset();
    showModal('whatsappTestModal');
}

function showClearLogsModal() {
    showModal('clearLogsModal');
}

// Form submission handlers
function submitCustomerForm(action) {
    var form = document.getElementById(action + 'CustomerForm');
    if (form && form.checkValidity()) {
        form.submit();
    } else {
        alert('Please fill in all required fields');
    }
}

function submitInvoiceForm() {
    var form = document.getElementById('addInvoiceForm');
    if (form && form.checkValidity()) {
        form.submit();
    } else {
        alert('Please fill in all required fields');
    }
}

function submitPaymentForm() {
    var form = document.getElementById('recordPaymentForm');
    if (form && form.checkValidity()) {
        form.submit();
    } else {
        alert('Please fill in all required fields');
    }
}

function submitWhatsAppTest() {
    var form = document.getElementById('whatsappTestForm');
    if (form && form.checkValidity()) {
        form.submit();
    } else {
        alert('Please fill in all required fields');
    }
}

// Initialize modals when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Close all modals on page load
    closeAllModals();
    
    // Add click handlers to all modal close buttons
    var closeButtons = document.querySelectorAll('.modal-close');
    for (var i = 0; i < closeButtons.length; i++) {
        closeButtons[i].addEventListener('click', function(e) {
            e.preventDefault();
            closeAllModals();
        });
    }
});