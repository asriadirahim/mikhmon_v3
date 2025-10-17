<?php
/**
 * View Invoice Details Page
 * Separate page for viewing invoice details
 */

// Include billing functions
if (!function_exists('get_invoices')) {
    include_once('./api/billing_functions.php');
}

// Get invoice ID from URL
$invoice_id = isset($_GET['invoice_id']) ? $_GET['invoice_id'] : '';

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
                <h3><i class="fa fa-file-text-o"></i> Invoice Details</h3>
            </div>
            <div class="card-body">
                
                <!-- Invoice Header -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-6">
                        <h4>Invoice #<?php echo htmlspecialchars($invoice['invoice_number']); ?></h4>
                        <p class="text-muted">Created: <?php echo date('F d, Y', strtotime($invoice['created_at'])); ?></p>
                    </div>
                    <div class="col-sm-6 text-right">
                        <span class="badge badge-<?php echo ($invoice['status'] === 'paid') ? 'success' : (($invoice['status'] === 'partial') ? 'warning' : 'danger'); ?>" style="font-size: 14px; padding: 8px 12px;">
                            <?php echo ucfirst($invoice['status']); ?>
                        </span>
                        <br><br>
                        <strong>Due Date:</strong> <?php echo date('F d, Y', strtotime($invoice['due_date'])); ?>
                    </div>
                </div>

                <hr>

                <!-- Customer Information -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <h5><i class="fa fa-user"></i> Customer Information</h5>
                    </div>
                </div>
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td><?php echo htmlspecialchars($customer['name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td><?php echo htmlspecialchars($customer['email'] ?: 'N/A'); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-sm-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td><?php echo htmlspecialchars($customer['phone'] ?: 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Address:</strong></td>
                                <td><?php echo htmlspecialchars($customer['address'] ?: 'N/A'); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                <!-- Invoice Details -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <h5><i class="fa fa-file-text"></i> Invoice Details</h5>
                    </div>
                </div>
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <table class="table table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th>Description</th>
                                    <th width="150" class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php echo $invoice['description'] ? htmlspecialchars($invoice['description']) : 'No description provided'; ?></td>
                                    <td class="text-right">$<?php echo number_format($invoice['amount'], 2); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Payment Summary -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-6">
                        <h5><i class="fa fa-money"></i> Payment Summary</h5>
                    </div>
                    <div class="col-sm-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Invoice Total:</strong></td>
                                <td class="text-right">$<?php echo number_format($invoice['amount'], 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Amount Paid:</strong></td>
                                <td class="text-right text-success">$<?php echo number_format($invoice['paid_amount'], 2); ?></td>
                            </tr>
                            <tr class="border-top">
                                <td><strong>Balance Due:</strong></td>
                                <td class="text-right">
                                    <span class="<?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?> font-weight-bold">
                                        $<?php echo number_format($balance, 2); ?>
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-sm-12">
                        <?php if ($balance > 0): ?>
                            <a href="?billing=recordpayment&invoice_id=<?php echo $invoice_id; ?>&session=<?php echo $_GET['session']; ?>" class="btn btn-success">
                                <i class="fa fa-money"></i> Record Payment
                            </a>
                        <?php endif; ?>
                        <a href="?billing=invoices&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> Back to Invoices
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>