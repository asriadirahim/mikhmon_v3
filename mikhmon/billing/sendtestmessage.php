<?php
/**
 * Send Test WhatsApp Message Page
 * Separate page for sending test messages
 */

// Include billing functions
if (!function_exists('send_whatsapp_message')) {
    include_once('./api/billing_functions.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test_message'])) {
    $phone = $_POST['test_phone'];
    $message = $_POST['test_message'];
    
    $result = send_whatsapp_message($phone, $message, 'test');
    if ($result['success']) {
        echo '<script>alert("Test message sent successfully!"); window.location="?billing=whatsapp-logs&session=' . $_GET['session'] . '";</script>';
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
                <h3><i class="fa fa-paper-plane"></i> Send Test WhatsApp Message</h3>
            </div>
            <div class="card-body">
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> 
                    <strong>Note:</strong> Make sure the WhatsApp service is running on port 3000 before sending messages.
                </div>

                <form method="POST">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Phone Number *</label>
                                <input type="text" name="test_phone" class="form-control" 
                                       placeholder="e.g., 1234567890" 
                                       value="<?php echo isset($_POST['test_phone']) ? htmlspecialchars($_POST['test_phone']) : ''; ?>" required>
                                <small class="form-text text-muted">Enter phone number without country code symbols (+, -, spaces)</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Message Type</label>
                                <select name="message_type" class="form-control">
                                    <option value="test">Test Message</option>
                                    <option value="notification">Notification</option>
                                    <option value="reminder">Reminder</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label>Message Content *</label>
                                <textarea name="test_message" class="form-control" rows="4" 
                                          placeholder="Enter your test message here..." required><?php echo isset($_POST['test_message']) ? htmlspecialchars($_POST['test_message']) : 'Hello! This is a test message from Mikhmon Billing System.'; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <button type="submit" name="send_test_message" class="btn btn-primary">
                                <i class="fa fa-paper-plane"></i> Send Test Message
                            </button>
                            <a href="?billing=whatsapp-logs&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to WhatsApp Logs
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>