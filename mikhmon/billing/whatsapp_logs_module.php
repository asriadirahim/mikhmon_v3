<?php
/**
 * WhatsApp Logs Module
 * This file contains only the content that gets included by main index.php
 */

// Include billing functions if not already loaded
if (!function_exists('get_whatsapp_logs')) {
    include_once('api/billing_functions.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form submissions are now handled on separate pages
}

// Get WhatsApp logs
$logs = get_whatsapp_logs();

// Check WhatsApp service status
$whatsapp_status = 'Unknown';
$status_color = 'secondary';
$connection = @fsockopen('localhost', 3000, $errno, $errstr, 1);
if ($connection) {
    $whatsapp_status = 'Running';
    $status_color = 'success';
    fclose($connection);
} else {
    $whatsapp_status = 'Stopped';
    $status_color = 'danger';
}
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-whatsapp"></i> WhatsApp Integration Logs</h3>
            </div>
            <div class="card-body">
                
                <!-- Service Status -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-<?php echo $status_color; ?>"><i class="fa fa-cog"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">WhatsApp Service</span>
                                <span class="info-box-number"><?php echo $whatsapp_status; ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-blue"><i class="fa fa-envelope"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Messages</span>
                                <span class="info-box-number"><?php echo count($logs); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-green"><i class="fa fa-check"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Success Rate</span>
                                <span class="info-box-number">
                                    <?php 
                                    $success_count = 0;
                                    foreach ($logs as $log) {
                                        if ($log['status'] === 'sent') $success_count++;
                                    }
                                    $success_rate = count($logs) > 0 ? round(($success_count / count($logs)) * 100, 1) : 0;
                                    echo $success_rate . '%';
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-sm-12">
                        <button type="button" class="btn btn-primary" onclick="showWhatsAppTestModal()">
                            <i class="fa fa-paper-plane"></i> Send Test Message
                        </button>
                        <button type="button" class="btn btn-warning" onclick="showClearLogsModal()">
                            <i class="fa fa-trash"></i> Clear Logs
                        </button>
                        <?php if ($whatsapp_status === 'Stopped'): ?>
                            <div class="alert alert-warning" style="margin-top: 10px;">
                                <i class="fa fa-exclamation-triangle"></i> 
                                WhatsApp service is not running. Start it by running: <code>node whatsapp-service/server.js</code>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Logs Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Phone</th>
                                <th>Message</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Error</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($logs)): ?>
                                <?php 
                                // Sort logs by timestamp descending (newest first)
                                usort($logs, function($a, $b) {
                                    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
                                });
                                ?>
                                <?php foreach (array_slice($logs, 0, 100) as $log): // Show last 100 logs ?>
                                    <tr>
                                        <td><?php echo date('Y-m-d H:i:s', strtotime($log['timestamp'])); ?></td>
                                        <td><?php echo htmlspecialchars($log['phone']); ?></td>
                                        <td>
                                            <span title="<?php echo htmlspecialchars($log['message']); ?>">
                                                <?php echo htmlspecialchars(substr($log['message'], 0, 50)) . (strlen($log['message']) > 50 ? '...' : ''); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">
                                                <?php echo ucfirst($log['type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo ($log['status'] === 'sent') ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($log['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($log['error'])): ?>
                                                <span class="text-danger" title="<?php echo htmlspecialchars($log['error']); ?>">
                                                    <?php echo htmlspecialchars(substr($log['error'], 0, 30)) . (strlen($log['error']) > 30 ? '...' : ''); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No WhatsApp logs found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (count($logs) > 100): ?>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> 
                        Showing the latest 100 logs out of <?php echo count($logs); ?> total logs.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- WhatsApp Test Message Modal -->
<div class="modal-window" id="whatsappTestModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Send Test WhatsApp Message</h5>
            <a href="#" class="modal-close" onclick="hideModal('whatsappTestModal')">&times;</a>
        </div>
        <div class="modal-body">
            <form action="?billing=sendtestmessage&session=<?php echo $_GET['session']; ?>" method="post">
                <div class="form-group">
                    <label for="test_phone">Phone Number:</label>
                    <input type="text" class="form-control" id="test_phone" name="phone" 
                           placeholder="Enter phone number (e.g., 6281234567890)" required>
                    <small class="text-muted">Enter in international format without + sign</small>
                </div>
                <div class="form-group">
                    <label for="test_message">Message:</label>
                    <textarea class="form-control" id="test_message" name="message" rows="4" 
                              placeholder="Enter your test message" required>Hello! This is a test message from Mikhmon Billing System.</textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-default" onclick="hideModal('whatsappTestModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-paper-plane"></i> Send Test Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Clear WhatsApp Logs Modal -->
<div class="modal-window" id="clearLogsModal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Clear WhatsApp Logs</h5>
            <a href="#" class="modal-close" onclick="hideModal('clearLogsModal')">&times;</a>
        </div>
        <div class="modal-body">
            <div class="alert alert-warning">
                <i class="fa fa-exclamation-triangle"></i>
                <strong>Warning:</strong> This action will permanently delete all WhatsApp logs.
                This cannot be undone.
            </div>
            <p>Are you sure you want to clear all WhatsApp logs?</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-default" onclick="hideModal('clearLogsModal')">Cancel</button>
                <a href="?billing=clearwhatsapplogs&session=<?php echo $_GET['session']; ?>" class="btn btn-danger">
                    <i class="fa fa-trash"></i> Clear All Logs
                </a>
            </div>
        </div>
    </div>
</div>