<?php
/**
 * Clear WhatsApp Logs Page
 * Separate page for clearing logs
 */

// Include billing functions
if (!function_exists('clear_whatsapp_logs')) {
    include_once('./api/billing_functions.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    $result = clear_whatsapp_logs();
    if ($result['success']) {
        echo '<script>alert("WhatsApp logs cleared successfully!"); window.location="?billing=whatsapp-logs&session=' . $_GET['session'] . '";</script>';
        exit;
    } else {
        $error = $result['message'];
    }
}

// Get current log count
$logs = get_whatsapp_logs();
$log_count = count($logs);
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-trash"></i> Clear WhatsApp Logs</h3>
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

                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark">
                        <h5>Current Log Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="info-box">
                                    <span class="info-box-icon bg-blue"><i class="fa fa-envelope"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Total Messages</span>
                                        <span class="info-box-number"><?php echo $log_count; ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="info-box">
                                    <span class="info-box-icon bg-green"><i class="fa fa-check"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Successful</span>
                                        <span class="info-box-number">
                                            <?php 
                                            $success_count = 0;
                                            foreach ($logs as $log) {
                                                if ($log['status'] === 'sent') $success_count++;
                                            }
                                            echo $success_count;
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="info-box">
                                    <span class="info-box-icon bg-red"><i class="fa fa-times"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Failed</span>
                                        <span class="info-box-number">
                                            <?php echo $log_count - $success_count; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($log_count > 0): ?>
                    <form method="POST" style="margin-top: 20px;">
                        <div class="row">
                            <div class="col-sm-12">
                                <p class="text-warning"><strong>Are you sure you want to clear all <?php echo $log_count; ?> WhatsApp logs?</strong></p>
                                <p class="text-muted">This will permanently delete all message logs including successful and failed messages.</p>
                                
                                <button type="submit" name="clear_logs" class="btn btn-warning">
                                    <i class="fa fa-trash"></i> Yes, Clear All Logs (<?php echo $log_count; ?> entries)
                                </button>
                                <a href="?billing=whatsapp-logs&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                                    <i class="fa fa-times"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> No WhatsApp logs found to clear.
                    </div>
                    <a href="?billing=whatsapp-logs&session=<?php echo $_GET['session']; ?>" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Back to WhatsApp Logs
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>