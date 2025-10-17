<?php
/**
 * Record Payment Page
 * Separate page for recording payments
 */

// Include billing functions
if (!function_exists('get_invoices')) {
    include_once('./api/billing_functions.php');
}

// Get invoice ID from URL
$invoice_id = isset($_GET['invoice_id']) ? $_GET['invoice_id'] : '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $result = record_payment($_POST['invoice_id'], $_POST['amount'], $_POST['payment_method']);
    if ($result['success']) {
        echo '<script>alert("Payment recorded successfully!"); window.location="?billing=invoices&session=' . $_GET['session'] . '";</script>';
        exit;
    } else {
        $error = $result['message'];
    }
}

// Get invoice details
$invoices = get_invoices();
$customers = get_customers();
$invoice = null;
$customer = null;

foreach ($invoices as $inv) {
    if ($inv['id'] == $invoice_id) {
        $invoice = $inv;
        break;
    }
}

if ($invoice) {
    foreach ($customers as $cust) {
        if ($cust['id'] == $invoice['customer_id']) {
            $customer = $cust;
            break;
        }
    }
}

if (!$invoice) {
    echo '<script>alert("Invoice not found!"); window.location="?billing=invoices&session=' . $_GET['session'] . '";</script>';
    exit;
}

$balance = $invoice['amount'] - $invoice['paid_amount'];
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-money"></i> Record Payment</h3>
            </div>
            <div class="card-body">
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Invoice Information -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <div class="alert alert-info">
                            <h4><i class="fa fa-info-circle"></i> Invoice Information</h4>
                            <div class="row">
                                <div class="col-sm-4">
                                    <strong>Invoice #:</strong> <?php echo htmlspecialchars($invoice['invoice_number']); ?>
                                </div>
                                <div class="col-sm-4">
                                    <strong>Customer:</strong> <?php echo htmlspecialchars($customer['name']); ?>
                                </div>
                                <div class="col-sm-4">
                                    <strong>Status:</strong> 
                                    <span class="badge badge-<?php echo ($invoice['status'] === 'paid') ? 'success' : (($invoice['status'] === 'partial') ? 'warning' : 'danger'); ?>">
                                        <?php echo ucfirst($invoice['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="row" style="margin-top: 10px;">
                                <div class="col-sm-4">
                                    <strong>Total Amount:</strong> $<?php echo number_format($invoice['amount'], 2); ?>
                                </div>
                                <div class="col-sm-4">
                                    <strong>Paid Amount:</strong> $<?php echo number_format($invoice['paid_amount'], 2); ?>
                                </div>
                                <div class="col-sm-4">
                                    <strong>Balance Due:</strong> 
                                    <span class="text-danger font-weight-bold">$<?php echo number_format($balance, 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="invoice_id" value="<?php echo htmlspecialchars($invoice_id); ?>">
                    
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Payment Amount *</label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0" max="<?php echo $balance; ?>" 
                                       value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : $balance; ?>" required>
                                <small class="form-text text-muted">Maximum amount: $<?php echo number_format($balance, 2); ?></small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Payment Method</label>
                                <select name="payment_method" class="form-control">
                                    <option value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                                    <option value="bank_transfer" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                    <option value="credit_card" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'credit_card') ? 'selected' : ''; ?>>Credit Card</option>
                                    <option value="check" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'check') ? 'selected' : ''; ?>>Check</option>
                                    <option value="other" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <button type="submit" name="record_payment" class="btn btn-success">
                                <i class="fa fa-save"></i> Record Payment
                            </button>
                            <a href="?billing=invoices&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Invoices
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>