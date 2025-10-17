<?php
/**
 * Add Invoice Page
 * Separate page for creating invoices
 */

// Include billing functions
if (!function_exists('get_customers')) {
    include_once('./api/billing_functions.php');
}

// Check if functions are loaded
if (!function_exists('get_customers')) {
    die('Error: Billing functions not loaded properly');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invoice'])) {
    $result = generate_invoice($_POST['customer_id'], $_POST['amount'], $_POST['description']);
    if ($result['success']) {
        echo '<script>alert("Invoice created successfully! Invoice #' . $result['invoice_number'] . '"); window.location="?billing=invoices&session=' . $_GET['session'] . '";</script>';
        exit;
    } else {
        $error = $result['message'];
    }
}

// Get customers
$customers = get_customers();
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-plus"></i> Create New Invoice</h3>
            </div>
            <div class="card-body">
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Customer *</label>
                                <select name="customer_id" class="form-control" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo $customer['id']; ?>" <?php echo (isset($_POST['customer_id']) && $_POST['customer_id'] == $customer['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($customer['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Amount *</label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0" 
                                       value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="4" placeholder="Enter invoice description..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <button type="submit" name="create_invoice" class="btn btn-success">
                                <i class="fa fa-save"></i> Create Invoice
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