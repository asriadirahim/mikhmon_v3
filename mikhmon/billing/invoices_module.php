<?php
/**
 * Invoice Management Module
 * This file contains only the content that gets included by main index.php
 */

// Include billing functions if not already loaded
if (!function_exists('get_invoices')) {
    include_once('api/billing_functions.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_invoice'])) {
        $result = generate_invoice($_POST['customer_id'], $_POST['amount'], $_POST['description']);
        if ($result['success']) {
            echo '<div class="alert alert-success">Invoice created successfully! Invoice #' . $result['invoice_number'] . '</div>';
        } else {
            echo '<div class="alert alert-danger">Error: ' . $result['message'] . '</div>';
        }
    } elseif (isset($_POST['record_payment'])) {
        $result = record_payment($_POST['invoice_id'], $_POST['amount'], $_POST['payment_method']);
        if ($result['success']) {
            echo '<div class="alert alert-success">Payment recorded successfully!</div>';
        } else {
            echo '<div class="alert alert-danger">Error: ' . $result['message'] . '</div>';
        }
    }
}

// Get data
$invoices = get_invoices();
$customers = get_customers();
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-file-text-o"></i> Invoice Management</h3>
            </div>
            <div class="card-body">
                
                <!-- Create Invoice Button -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <button type="button" class="btn btn-success" onclick="showAddInvoiceModal()">
                            <i class="fa fa-plus"></i> Create New Invoice
                        </button>
                    </div>
                </div>

                <!-- Invoice Statistics -->
                <?php 
                $total_invoices = count($invoices);
                $total_amount = 0;
                $paid_amount = 0;
                $pending_count = 0;
                
                foreach ($invoices as $invoice) {
                    $total_amount += $invoice['amount'];
                    $paid_amount += $invoice['paid_amount'];
                    if ($invoice['status'] === 'pending') $pending_count++;
                }
                ?>
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-blue"><i class="fa fa-file-text-o"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Invoices</span>
                                <span class="info-box-number"><?php echo $total_invoices; ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-green"><i class="fa fa-money"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Amount</span>
                                <span class="info-box-number">$<?php echo number_format($total_amount, 2); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-yellow"><i class="fa fa-check"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Paid Amount</span>
                                <span class="info-box-number">$<?php echo number_format($paid_amount, 2); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-red"><i class="fa fa-clock-o"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Pending</span>
                                <span class="info-box-number"><?php echo $pending_count; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Invoices Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Due Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($invoices)): ?>
                                <?php foreach ($invoices as $invoice): ?>
                                    <?php 
                                    $balance = $invoice['amount'] - $invoice['paid_amount'];
                                    $customer_name = 'Unknown Customer';
                                    foreach ($customers as $customer) {
                                        if ($customer['id'] === $invoice['customer_id']) {
                                            $customer_name = $customer['name'];
                                            break;
                                        }
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                        <td><?php echo htmlspecialchars($customer_name); ?></td>
                                        <td>$<?php echo number_format($invoice['amount'], 2); ?></td>
                                        <td>$<?php echo number_format($invoice['paid_amount'], 2); ?></td>
                                        <td>$<?php echo number_format($balance, 2); ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo ($invoice['status'] === 'paid') ? 'success' : 
                                                     (($invoice['status'] === 'partial') ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($invoice['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('Y-m-d', strtotime($invoice['created_at'])); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($invoice['due_date'])); ?></td>
                                        <td>
                                            <?php if ($balance > 0): ?>
                                                <button type="button" class="btn btn-sm btn-success" onclick="showRecordPaymentModal('<?php echo $invoice['id']; ?>', '<?php echo $invoice['invoice_number']; ?>', '<?php echo $invoice['amount']; ?>', '<?php echo htmlspecialchars($invoice['customer_name'], ENT_QUOTES); ?>')">
                                                    <i class="fa fa-money"></i> Pay
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-info" onclick="showViewInvoiceModal('<?php echo $invoice['id']; ?>')">
                                                <i class="fa fa-eye"></i> View
                                            </button>
                                            <button type="button" class="btn btn-sm btn-secondary" onclick="showEditInvoiceModal('<?php echo $invoice['id']; ?>')">
                                                <i class="fa fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning" onclick="printInvoice('<?php echo $invoice['id']; ?>')">
                                                <i class="fa fa-print"></i> Print
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="showSendInvoiceModal('<?php echo $invoice['id']; ?>', '<?php echo $invoice['invoice_number']; ?>', '<?php echo htmlspecialchars($invoice['customer_name'], ENT_QUOTES); ?>')">
                                                <i class="fa fa-paper-plane"></i> Send
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="showDeleteInvoiceModal('<?php echo $invoice['id']; ?>', '<?php echo $invoice['invoice_number']; ?>', '<?php echo htmlspecialchars($invoice['customer_name'], ENT_QUOTES); ?>')">
                                                <i class="fa fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">No invoices found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Invoice Modal (Using Mikhmon Classes) -->
<div id="addInvoiceModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000;">
    <div class="col-4 col-box-4" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; max-height: 80%; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
            <h3><i class="fa fa-plus"></i> Create New Invoice</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" action="api/billing_functions.php" id="addInvoiceForm">
            <input type="hidden" name="action" value="add_invoice">
            <input type="hidden" name="session" value="<?php echo isset($_GET['session']) ? $_GET['session'] : ''; ?>">
            <div class="input-group-12 pd-5">
                <label>Customer *</label>
                <select name="customer_id" required class="form-control">
                    <option value="">Select Customer</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>">
                            <?php echo htmlspecialchars($customer['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="input-group-12 pd-5">
                <label>Amount *</label>
                <input type="number" name="amount" step="0.01" min="0" required class="form-control">
            </div>
            <div class="input-group-12 pd-5">
                <label>Description</label>
                <textarea name="description" rows="4" placeholder="Enter invoice description..." class="form-control"></textarea>
            </div>
            <div class="text-center pd-t-10">
                <button type="button" onclick="closeAllModals()" class="btn bg-secondary mr-5">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="submit" name="create_invoice" class="btn bg-success">
                    <i class="fa fa-save"></i> Create Invoice
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Record Payment Modal (Custom Style) -->
<div id="recordPaymentModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; width: 90%; max-width: 500px; max-height: 80%; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
            <h3><i class="fa fa-money"></i> Record Payment</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" action="api/billing_functions.php" id="recordPaymentForm">
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="session" value="<?php echo isset($_GET['session']) ? $_GET['session'] : ''; ?>">
            <input type="hidden" name="invoice_id" id="payment_invoice_id">
            <div id="invoice_info" style="background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 10px; border-radius: 3px; margin-bottom: 15px;">
                Select an invoice to record payment
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Payment Amount *</label>
                <input type="number" name="amount" step="0.01" min="0" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Payment Method *</label>
                <select name="payment_method" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
                    <option value="">Select Payment Method</option>
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="credit_card">Credit Card</option>
                    <option value="paypal">PayPal</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Notes</label>
                <textarea name="notes" rows="3" placeholder="Payment notes (optional)" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; resize: vertical;"></textarea>
            </div>
            <div style="text-align: right; border-top: 1px solid #ddd; padding-top: 15px;">
                <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="submit" name="record_payment" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                    <i class="fa fa-save"></i> Record Payment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- View Invoice Modal -->
<div id="viewInvoiceModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);">
    <div style="background: white; margin: 5% auto; padding: 0; width: 90%; max-width: 600px; border-radius: 5px; position: relative;">
        <div style="padding: 20px; border-bottom: 1px solid #ddd;">
            <h3 style="margin: 0; display: inline-block;">Invoice Details</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer; float: right;">&times;</button>
        </div>
        <div style="padding: 20px;">
            <div id="invoiceDetails" style="line-height: 1.6;">
                <!-- Invoice details will be populated here -->
            </div>
        </div>
        <div style="padding: 20px; border-top: 1px solid #ddd; text-align: right;">
            <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Delete Invoice Modal -->
<div id="deleteInvoiceModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);">
    <div style="background: white; margin: 15% auto; padding: 0; width: 90%; max-width: 400px; border-radius: 5px; position: relative;">
        <div style="padding: 20px; border-bottom: 1px solid #ddd;">
            <h3 style="margin: 0; display: inline-block;">Delete Invoice</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer; float: right;">&times;</button>
        </div>
        <div style="padding: 20px;">
            <p>Are you sure you want to delete this invoice?</p>
            <p><strong>Invoice #<span id="deleteInvoiceNumber"></span></strong></p>
            <p>Customer: <span id="deleteCustomerName"></span></p>
            <p style="color: #d32f2f; font-size: 14px;"><i class="fa fa-warning"></i> This action cannot be undone.</p>
        </div>
        <div style="padding: 20px; border-top: 1px solid #ddd; text-align: right;">
            <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                Cancel
            </button>
            <button type="button" onclick="confirmDeleteInvoice()" style="background: #d32f2f; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                <i class="fa fa-trash"></i> Delete Invoice
            </button>
        </div>
    </div>
</div>

<!-- Send Invoice Modal -->
<div id="sendInvoiceModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);">
    <div style="background: white; margin: 5% auto; padding: 0; width: 90%; max-width: 500px; border-radius: 5px; position: relative;">
        <div style="padding: 20px; border-bottom: 1px solid #ddd;">
            <h3 style="margin: 0; display: inline-block;">Send Invoice</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer; float: right;">&times;</button>
        </div>
        <form method="POST" action="api/billing_functions.php" style="padding: 20px;">
            <input type="hidden" name="action" value="send_invoice">
            <input type="hidden" name="invoice_id" id="sendInvoiceId">
            <input type="hidden" name="session" value="<?php echo isset($_GET['session']) ? $_GET['session'] : ''; ?>">
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Invoice Number:</label>
                <input type="text" id="sendInvoiceNumber" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" readonly>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Customer:</label>
                <input type="text" id="sendCustomerName" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" readonly>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Send Method:</label>
                <select name="send_method" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="email">Email</option>
                    <option value="sms">SMS</option>
                </select>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Recipient (Phone/Email):</label>
                <input type="text" name="recipient" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" 
                       placeholder="Enter phone number or email" required>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Message:</label>
                <textarea name="message" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" 
                          rows="4" placeholder="Add a personal message (optional)"></textarea>
            </div>
            
            <div style="text-align: right; padding-top: 15px; border-top: 1px solid #ddd;">
                <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" style="background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                    <i class="fa fa-paper-plane"></i> Send Invoice
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Invoice Modal -->
<div id="editInvoiceModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);">
    <div style="background: white; margin: 5% auto; padding: 0; width: 90%; max-width: 500px; border-radius: 5px; position: relative;">
        <div style="padding: 20px; border-bottom: 1px solid #ddd;">
            <h3 style="margin: 0; display: inline-block;">Edit Invoice</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer; float: right;">&times;</button>
        </div>
        <form method="POST" action="api/billing_functions.php" style="padding: 20px;">
            <input type="hidden" name="action" value="update_invoice">
            <input type="hidden" name="invoice_id" id="editInvoiceId">
            <input type="hidden" name="session" value="<?php echo isset($_GET['session']) ? $_GET['session'] : ''; ?>">
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Invoice Number:</label>
                <input type="text" id="editInvoiceNumber" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" readonly>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Customer:</label>
                <select name="customer_id" id="editCustomerId" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
                    <option value="">Select Customer</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Amount:</label>
                <input type="number" name="amount" id="editAmount" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" step="0.01" required>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Due Date:</label>
                <input type="date" name="due_date" id="editDueDate" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Status:</label>
                <select name="status" id="editStatus" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                    <option value="overdue">Overdue</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Description:</label>
                <textarea name="description" id="editDescription" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" 
                          rows="4" placeholder="Enter invoice description..."></textarea>
            </div>
            
            <div style="text-align: right; padding-top: 15px; border-top: 1px solid #ddd;">
                <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                    <i class="fa fa-save"></i> Update Invoice
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Clean modal functions for invoices
function showAddInvoiceModal() {
    var modal = document.getElementById('addInvoiceModal');
    if (modal) {
        // Reset form
        var form = document.getElementById('addInvoiceForm');
        if (form) {
            form.reset();
        }
        modal.style.display = 'block';
    }
}

function showRecordPaymentModal(invoiceId, invoiceNumber, amount, customerName) {
    var modal = document.getElementById('recordPaymentModal');
    if (modal) {
        document.getElementById('payment_invoice_id').value = invoiceId;
        document.getElementById('invoice_info').innerHTML = 
            'Recording payment for Invoice #' + invoiceNumber + 
            ' - Customer: ' + customerName + 
            ' - Amount: $' + amount;
        
        // Pre-fill the payment amount with the invoice amount
        var amountField = modal.querySelector('input[name="amount"]');
        if (amountField) {
            amountField.value = amount;
        }
        
        modal.style.display = 'block';
    }
}

function closeAllModals() {
    var modals = document.querySelectorAll('[id$="Modal"]');
    for (var i = 0; i < modals.length; i++) {
        modals[i].style.display = 'none';
    }
}

// View Invoice Modal function
function showViewInvoiceModal(invoiceId) {
    var invoice = null;
    if (window.invoicesData) {
        for (var i = 0; i < window.invoicesData.length; i++) {
            if (window.invoicesData[i].id == invoiceId) {
                invoice = window.invoicesData[i];
                break;
            }
        }
    }
    
    if (invoice) {
        var detailsHtml = '<div style="margin-bottom: 20px;">';
        detailsHtml += '<h4>Invoice #' + invoice.invoice_number + '</h4>';
        detailsHtml += '<p><strong>Customer:</strong> ' + invoice.customer_name + '</p>';
        detailsHtml += '<p><strong>Amount:</strong> Rp ' + parseFloat(invoice.amount).toLocaleString() + '</p>';
        detailsHtml += '<p><strong>Status:</strong> <span style="text-transform: capitalize;">' + invoice.status + '</span></p>';
        detailsHtml += '<p><strong>Created:</strong> ' + new Date(invoice.created_at).toLocaleDateString() + '</p>';
        detailsHtml += '<p><strong>Due Date:</strong> ' + new Date(invoice.due_date).toLocaleDateString() + '</p>';
        
        if (invoice.description) {
            detailsHtml += '<p><strong>Description:</strong></p>';
            detailsHtml += '<div style="background: #f8f9fa; padding: 10px; border-radius: 3px; margin-top: 5px;">' + invoice.description + '</div>';
        }
        
        // Show payments if any
        if (invoice.payments && invoice.payments.length > 0) {
            detailsHtml += '<h5 style="margin-top: 20px;">Payment History:</h5>';
            for (var j = 0; j < invoice.payments.length; j++) {
                var payment = invoice.payments[j];
                detailsHtml += '<div style="background: #e8f5e8; padding: 8px; margin: 5px 0; border-radius: 3px;">';
                detailsHtml += '<strong>Rp ' + parseFloat(payment.amount).toLocaleString() + '</strong> - ';
                detailsHtml += new Date(payment.date).toLocaleDateString();
                if (payment.method) {
                    detailsHtml += ' (' + payment.method + ')';
                }
                detailsHtml += '</div>';
            }
        }
        
        detailsHtml += '</div>';
        
        document.getElementById('invoiceDetails').innerHTML = detailsHtml;
        document.getElementById('viewInvoiceModal').style.display = 'block';
    }
}

// Delete Invoice Modal function
var invoiceToDelete = null;
function showDeleteInvoiceModal(invoiceId, invoiceNumber, customerName) {
    invoiceToDelete = invoiceId;
    document.getElementById('deleteInvoiceNumber').textContent = invoiceNumber;
    document.getElementById('deleteCustomerName').textContent = customerName;
    document.getElementById('deleteInvoiceModal').style.display = 'block';
}

// Confirm delete invoice
function confirmDeleteInvoice() {
    if (invoiceToDelete) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'api/billing_functions.php';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_invoice';
        form.appendChild(actionInput);
        
        var idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'invoice_id';
        idInput.value = invoiceToDelete;
        form.appendChild(idInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Print Invoice function
function printInvoice(invoiceId) {
    var invoice = null;
    if (window.invoicesData) {
        for (var i = 0; i < window.invoicesData.length; i++) {
            if (window.invoicesData[i].id == invoiceId) {
                invoice = window.invoicesData[i];
                break;
            }
        }
    }
    
    if (invoice) {
        // Create a new window for printing
        var printWindow = window.open('', '_blank');
        var printContent = generateInvoicePrintContent(invoice);
        
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    } else {
        alert('Invoice not found');
    }
}

// Generate print content for invoice
function generateInvoicePrintContent(invoice) {
    var content = `
    <!DOCTYPE html>
    <html>
    <head>
        <title>Invoice #${invoice.invoice_number}</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .invoice-details { margin-bottom: 20px; }
            .invoice-details table { width: 100%; border-collapse: collapse; }
            .invoice-details td { padding: 8px; border-bottom: 1px solid #ddd; }
            .amount { font-size: 18px; font-weight: bold; color: #2c5282; }
            .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>INVOICE</h1>
            <h2>#${invoice.invoice_number}</h2>
        </div>
        
        <div class="invoice-details">
            <table>
                <tr>
                    <td><strong>Customer:</strong></td>
                    <td>${invoice.customer_name}</td>
                </tr>
                <tr>
                    <td><strong>Amount:</strong></td>
                    <td class="amount">Rp ${parseFloat(invoice.amount).toLocaleString()}</td>
                </tr>
                <tr>
                    <td><strong>Status:</strong></td>
                    <td style="text-transform: capitalize;">${invoice.status}</td>
                </tr>
                <tr>
                    <td><strong>Created Date:</strong></td>
                    <td>${new Date(invoice.created_at).toLocaleDateString()}</td>
                </tr>
                <tr>
                    <td><strong>Due Date:</strong></td>
                    <td>${new Date(invoice.due_date).toLocaleDateString()}</td>
                </tr>`;
    
    if (invoice.description) {
        content += `
                <tr>
                    <td><strong>Description:</strong></td>
                    <td>${invoice.description}</td>
                </tr>`;
    }
    
    content += `
            </table>
        </div>
        
        <div class="footer">
            <p>Generated by Mikhmon Billing System - ${new Date().toLocaleDateString()}</p>
        </div>
        
        <div class="no-print" style="margin-top: 20px; text-align: center;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer;">
                Print Invoice
            </button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 3px; cursor: pointer; margin-left: 10px;">
                Close
            </button>
        </div>
    </body>
    </html>`;
    
    return content;
}

// Send Invoice Modal function
function showSendInvoiceModal(invoiceId, invoiceNumber, customerName) {
    document.getElementById('sendInvoiceId').value = invoiceId;
    document.getElementById('sendInvoiceNumber').value = invoiceNumber;
    document.getElementById('sendCustomerName').value = customerName;
    document.getElementById('sendInvoiceModal').style.display = 'block';
}

// Edit Invoice Modal function
function showEditInvoiceModal(invoiceId) {
    var invoice = null;
    if (window.invoicesData) {
        for (var i = 0; i < window.invoicesData.length; i++) {
            if (window.invoicesData[i].id == invoiceId) {
                invoice = window.invoicesData[i];
                break;
            }
        }
    }
    
    if (invoice) {
        // Populate form fields
        document.getElementById('editInvoiceId').value = invoice.id;
        document.getElementById('editInvoiceNumber').value = invoice.invoice_number;
        document.getElementById('editCustomerId').value = invoice.customer_id;
        document.getElementById('editAmount').value = invoice.amount;
        document.getElementById('editDueDate').value = invoice.due_date;
        document.getElementById('editStatus').value = invoice.status;
        document.getElementById('editDescription').value = invoice.description || '';
        
        document.getElementById('editInvoiceModal').style.display = 'block';
    } else {
        alert('Invoice not found');
    }
}

// Setup click outside to close
function setupModalCloseEvents() {
    var modals = document.querySelectorAll('[id$="Modal"]');
    for (var i = 0; i < modals.length; i++) {
        modals[i].addEventListener('click', function(event) {
            if (event.target === this) {
                this.style.display = 'none';
            }
        });
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    setupModalCloseEvents();
});

// Make data available to modal functions
window.invoicesData = <?php echo json_encode(isset($invoices) ? $invoices : array()); ?>;
window.customersData = <?php echo json_encode(isset($customers) ? $customers : array()); ?>;
</script>