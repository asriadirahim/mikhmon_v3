<?php
/**
 * Edit Customer Page
 * Separate page for editing customers
 */

// Include billing functions
if (!function_exists('update_customer')) {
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_customer'])) {
    $result = update_customer($customer_id, $_POST);
    if ($result['success']) {
        echo '<script>alert("Customer updated successfully!"); window.location="?billing=customers&session=' . $_GET['session'] . '";</script>';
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
                <h3><i class="fa fa-edit"></i> Edit Customer</h3>
            </div>
            <div class="card-body">
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_id); ?>">
                    
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Name *</label>
                                <input type="text" name="name" class="form-control" 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($customer['name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($customer['email']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : htmlspecialchars($customer['phone']); ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <?php $status = isset($_POST['status']) ? $_POST['status'] : $customer['status']; ?>
                                    <option value="active" <?php echo ($status == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label>Address</label>
                                <textarea name="address" class="form-control" rows="3" placeholder="Enter customer address..."><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : htmlspecialchars($customer['address']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <button type="submit" name="update_customer" class="btn btn-primary">
                                <i class="fa fa-save"></i> Update Customer
                            </button>
                            <a href="?billing=customers&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Customers
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>