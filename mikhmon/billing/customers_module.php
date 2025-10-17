<?php
/**
 * Customer Management Module
 * This file contains only the content that gets included by main index.php
 */

// Include billing functions if not already loaded
if (!function_exists('get_customers')) {
    include_once('./api/billing_functions.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_customer'])) {
        $result = add_customer($_POST);
        if ($result['success']) {
            echo '<div class="alert alert-success">Customer added successfully!</div>';
        } else {
            echo '<div class="alert alert-danger">Error: ' . $result['message'] . '</div>';
        }
    } elseif (isset($_POST['update_customer'])) {
        $result = update_customer($_POST['customer_id'], $_POST);
        if ($result['success']) {
            echo '<div class="alert alert-success">Customer updated successfully!</div>';
        } else {
            echo '<div class="alert alert-danger">Error: ' . $result['message'] . '</div>';
        }
    } elseif (isset($_POST['delete_customer'])) {
        $customer_id = $_POST['customer_id'];
        $result = delete_customer($customer_id);
        if ($result['success']) {
            echo '<div class="alert alert-success">Customer deleted successfully!</div>';
        } else {
            echo '<div class="alert alert-danger">Error: ' . $result['message'] . '</div>';
        }
    }
}

// Get customers list
$customers = get_customers();
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-users"></i> Customer Management</h3>
            </div>
            <div class="card-body">
                
                <!-- Add Customer Button -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <button type="button" class="btn btn-success" onclick="showAddCustomerModal()">
                            <i class="fa fa-user-plus"></i> Add Customer
                        </button>
                    </div>
                </div>

                <!-- Customers Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($customers)): ?>
                                <?php foreach ($customers as $customer): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($customer['id']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['address']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo ($customer['status'] === 'active') ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($customer['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($customer['created_at'])); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" 
                                                    data-id="<?php echo $customer['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($customer['name']); ?>"
                                                    data-email="<?php echo htmlspecialchars(isset($customer['email']) ? $customer['email'] : ''); ?>"
                                                    data-phone="<?php echo htmlspecialchars(isset($customer['phone']) ? $customer['phone'] : ''); ?>"
                                                    data-address="<?php echo htmlspecialchars(isset($customer['address']) ? $customer['address'] : ''); ?>"
                                                    data-status="<?php echo $customer['status']; ?>"
                                                    onclick="editCustomer(this)">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="showDeleteCustomerModal('<?php echo $customer['id']; ?>')">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No customers found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Modal (Custom Style) -->
<div id="addCustomerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; width: 90%; max-width: 500px; max-height: 80%; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
            <h3><i class="fa fa-user-plus"></i> Add New Customer</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" id="addCustomerForm">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Name *</label>
                <input type="text" name="name" class="form-control" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Email</label>
                <input type="email" name="email" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Phone</label>
                <input type="text" name="phone" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Address</label>
                <textarea name="address" class="form-control" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; resize: vertical;"></textarea>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Status</label>
                <select name="status" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div style="text-align: right; border-top: 1px solid #ddd; padding-top: 15px;">
                <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="submit" name="add_customer" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                    <i class="fa fa-save"></i> Add Customer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Customer Modal (Custom Style) -->
<div id="editCustomerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; width: 90%; max-width: 500px; max-height: 80%; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
            <h3><i class="fa fa-edit"></i> Edit Customer</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" id="editCustomerForm">
            <input type="hidden" name="customer_id" id="edit_customer_id">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Name *</label>
                <input type="text" name="name" id="edit_name" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Email</label>
                <input type="email" name="email" id="edit_email" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Phone</label>
                <input type="text" name="phone" id="edit_phone" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Address</label>
                <textarea name="address" id="edit_address" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; resize: vertical;"></textarea>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Status</label>
                <select name="status" id="edit_status" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div style="text-align: right; border-top: 1px solid #ddd; padding-top: 15px;">
                <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="submit" name="update_customer" style="background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                    <i class="fa fa-save"></i> Update Customer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Customer Modal (Custom Style) -->
<div id="deleteCustomerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; width: 90%; max-width: 400px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
            <h3><i class="fa fa-trash"></i> Confirm Delete</h3>
            <button type="button" onclick="closeAllModals()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" id="deleteCustomerForm">
            <input type="hidden" name="customer_id" id="delete_customer_id">
            <div style="margin-bottom: 20px;">
                <p style="margin-bottom: 10px;"><strong>Are you sure you want to delete this customer?</strong></p>
                <p style="color: #6c757d; margin-bottom: 0;">This action cannot be undone.</p>
            </div>
            <div style="text-align: right; border-top: 1px solid #ddd; padding-top: 15px;">
                <button type="button" onclick="closeAllModals()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 3px; margin-right: 10px; cursor: pointer;">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="submit" name="delete_customer" style="background: #dc3545; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer;">
                    <i class="fa fa-trash"></i> Yes, Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Clean modal functions
function showAddCustomerModal() {
    var modal = document.getElementById('addCustomerModal');
    if (modal) {
        modal.style.display = 'block';
    }
}

function showEditCustomerModal(id, name, email, phone, address, status) {
    var modal = document.getElementById('editCustomerModal');
    if (modal) {
        document.getElementById('edit_customer_id').value = id;
        document.getElementById('edit_name').value = name || '';
        document.getElementById('edit_email').value = email || '';
        document.getElementById('edit_phone').value = phone || '';
        document.getElementById('edit_address').value = address || '';
        document.getElementById('edit_status').value = status || 'active';
        modal.style.display = 'block';
    }
}

function editCustomer(button) {
    var id = button.getAttribute('data-id');
    var name = button.getAttribute('data-name');
    var email = button.getAttribute('data-email');
    var phone = button.getAttribute('data-phone');
    var address = button.getAttribute('data-address');
    var status = button.getAttribute('data-status');
    
    showEditCustomerModal(id, name, email, phone, address, status);
}

function showDeleteCustomerModal(customerId) {
    var modal = document.getElementById('deleteCustomerModal');
    if (modal) {
        document.getElementById('delete_customer_id').value = customerId;
        modal.style.display = 'block';
    }
}

function closeAllModals() {
    var modals = document.querySelectorAll('[id$="Modal"]');
    for (var i = 0; i < modals.length; i++) {
        modals[i].style.display = 'none';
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
</script>