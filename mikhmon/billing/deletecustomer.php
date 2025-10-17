<?php
/**
 * Delete Customer Page
 * Separate page for deleting customers
 */

// Include billing functions
if (!function_exists('delete_customer')) {
    include_once('./api/billing_functions.php');
}

// Get customer ID
$customer_id = isset($_GET['customer_id']) ? $_GET['customer_id'] : '';
if (empty($customer_id)) {
    echo '<script>alert("Customer ID is required"); window.location="?billing=customers&session=' . $_GET['session'] . '";</script>';
    exit;
}

// Get customer data
$customers = get_customers();
$customer = null;
foreach ($customers as $c) {
    if ($c['id'] == $customer_id) {
        $customer = $c;
        break;
    }
}

if (!$customer) {
    echo '<script>alert("Customer not found"); window.location="?billing=customers&session=' . $_GET['session'] . '";</script>';
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    $result = delete_customer($customer_id);
    if ($result['success']) {
        echo '<script>alert("Customer deleted successfully!"); window.location="?billing=customers&session=' . $_GET['session'] . '";</script>';
        exit;
    } else {
        $error = $result['message'];
    }
}
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-trash"></i> Delete Customer</h3>
            </div>
            <div class="card-body">
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="alert alert-warning">
                    <i class="fa fa-warning"></i> <strong>Warning!</strong> This action cannot be undone.
                </div>

                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5>Customer Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-sm-6">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($customer['name']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($customer['email']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer['phone']); ?></p>
                            </div>
                            <div class="col-sm-6">
                                <p><strong>Status:</strong> 
                                    <span class="badge badge-<?php echo ($customer['status'] === 'active') ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($customer['status']); ?>
                                    </span>
                                </p>
                                <p><strong>Created:</strong> <?php echo date('Y-m-d H:i', strtotime($customer['created_at'])); ?></p>
                                <p><strong>Address:</strong> <?php echo htmlspecialchars($customer['address']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_id); ?>">
                    
                    <div class="row">
                        <div class="col-sm-12">
                            <p class="text-danger"><strong>Are you sure you want to delete this customer?</strong></p>
                            
                            <button type="submit" name="delete_customer" class="btn btn-danger">
                                <i class="fa fa-trash"></i> Yes, Delete Customer
                            </button>
                            <a href="?billing=customers&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                                <i class="fa fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>