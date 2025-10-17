<?php
/**
 * Mikhmon Billing Management System - API Functions
 * Compatible with PHP 5.4+ and follows Mikhmon's coding style
 * 
 * This file contains all billing-related functions including:
 * - Customer management
 * - Invoice generation and management
 * - Payment processing
 * - WhatsApp integration
 * 
 * @author Mikhmon Team
 * @version 3.0
 */

// Hide all errors for production
error_reporting(0);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'delete_customer':
            if (isset($_POST['customer_id'])) {
                $session = isset($_POST['session']) ? $_POST['session'] : (isset($_GET['session']) ? $_GET['session'] : '');
                $result = delete_customer($_POST['customer_id']);
                if ($result) {
                    header('Location: ../?billing=customers&session=' . $session . '&message=Customer deleted successfully');
                } else {
                    header('Location: ../?billing=customers&session=' . $session . '&error=Failed to delete customer');
                }
                exit;
            }
            break;
            
        case 'delete_invoice':
            if (isset($_POST['invoice_id'])) {
                $session = isset($_POST['session']) ? $_POST['session'] : (isset($_GET['session']) ? $_GET['session'] : '');
                $result = delete_invoice($_POST['invoice_id']);
                if ($result) {
                    header('Location: ../?billing=invoices&session=' . $session . '&message=Invoice deleted successfully');
                } else {
                    header('Location: ../?billing=invoices&session=' . $session . '&error=Failed to delete invoice');
                }
                exit;
            }
            break;
            
        case 'send_invoice':
            if (isset($_POST['invoice_id']) && isset($_POST['send_method']) && isset($_POST['recipient'])) {
                $session = isset($_POST['session']) ? $_POST['session'] : (isset($_GET['session']) ? $_GET['session'] : '');
                $result = send_invoice($_POST['invoice_id'], $_POST['send_method'], $_POST['recipient'], $_POST['message']);
                if ($result['success']) {
                    header('Location: ../?billing=invoices&session=' . $session . '&message=' . urlencode($result['message']));
                } else {
                    header('Location: ../?billing=invoices&session=' . $session . '&error=' . urlencode($result['message']));
                }
                exit;
            }
            break;
            
        case 'update_invoice':
            if (isset($_POST['invoice_id'])) {
                $session = isset($_POST['session']) ? $_POST['session'] : (isset($_GET['session']) ? $_GET['session'] : '');
                $data = array(
                    'customer_id' => $_POST['customer_id'],
                    'amount' => $_POST['amount'],
                    'due_date' => $_POST['due_date'],
                    'status' => $_POST['status'],
                    'description' => $_POST['description']
                );
                $result = update_invoice($_POST['invoice_id'], $data);
                if ($result['success']) {
                    header('Location: ../?billing=invoices&session=' . $session . '&message=' . urlencode($result['message']));
                } else {
                    header('Location: ../?billing=invoices&session=' . $session . '&error=' . urlencode($result['message']));
                }
                exit;
            }
            break;
            
        case 'add_invoice':
            if (isset($_POST['customer_id']) && isset($_POST['amount'])) {
                $session = isset($_POST['session']) ? $_POST['session'] : (isset($_GET['session']) ? $_GET['session'] : '');
                $result = generate_invoice($_POST['customer_id'], date('m'), date('Y'), $_POST['amount'], $_POST['description']);
                if ($result['success']) {
                    header('Location: ../?billing=invoices&session=' . $session . '&message=' . urlencode('Invoice created successfully! Invoice #' . $result['invoice_number']));
                } else {
                    header('Location: ../?billing=invoices&session=' . $session . '&error=' . urlencode($result['message']));
                }
                exit;
            }
            break;
            
        case 'record_payment':
            if (isset($_POST['invoice_id']) && isset($_POST['amount'])) {
                $session = isset($_POST['session']) ? $_POST['session'] : (isset($_GET['session']) ? $_GET['session'] : '');
                $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cash';
                $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
                $result = record_payment($_POST['invoice_id'], $_POST['amount'], $payment_method, $notes);
                if ($result['success']) {
                    header('Location: ../?billing=invoices&session=' . $session . '&message=' . urlencode($result['message']));
                } else {
                    header('Location: ../?billing=invoices&session=' . $session . '&error=' . urlencode($result['message']));
                }
                exit;
            }
            break;
    }
}

// Initialize data directory
$billing_data_dir = dirname(__FILE__) . '/../billing/data/';
if (!is_dir($billing_data_dir)) {
    mkdir($billing_data_dir, 0755, true);
}

/**
 * ==============================================
 * FILE MANAGEMENT FUNCTIONS
 * ==============================================
 */

/**
 * Load customers from JSON file
 * @return array Array of customers or empty array
 */
function load_customers() {
    global $billing_data_dir;
    $file = $billing_data_dir . 'customers.json';
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        return $data ? $data : array();
    }
    return array();
}

/**
 * Save customers to JSON file
 * @param array $customers Array of customer data
 * @return bool Success status
 */
function save_customers($customers) {
    global $billing_data_dir;
    $file = $billing_data_dir . 'customers.json';
    return file_put_contents($file, json_encode($customers, JSON_PRETTY_PRINT)) !== false;
}

/**
 * Load invoices from JSON file
 * @return array Array of invoices or empty array
 */
function load_invoices() {
    global $billing_data_dir;
    $file = $billing_data_dir . 'invoices.json';
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        return $data ? $data : array();
    }
    return array();
}

/**
 * Save invoices to JSON file
 * @param array $invoices Array of invoice data
 * @return bool Success status
 */
function save_invoices($invoices) {
    global $billing_data_dir;
    $file = $billing_data_dir . 'invoices.json';
    return file_put_contents($file, json_encode($invoices, JSON_PRETTY_PRINT)) !== false;
}

function load_payments() {
    global $billing_data_dir;
    $file = $billing_data_dir . 'payments.json';
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        return $data ? $data : array();
    }
    return array();
}

function save_payments($payments) {
    global $billing_data_dir;
    $file = $billing_data_dir . 'payments.json';
    file_put_contents($file, json_encode($payments, JSON_PRETTY_PRINT));
}

function generate_billing_id() {
    return uniqid() . rand(1000, 9999);
}

function generate_invoice_number() {
    return 'INV-' . date('Ym') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * ==============================================
 * CUSTOMER MANAGEMENT FUNCTIONS
 * ==============================================
 */

/**
 * Add new customer
 * @param array $data Customer data (name, email, phone, address, status)
 * @return array Success status and message
 */
function add_customer($data) {
    $customers = load_customers();
    $customer_id = generate_billing_id();
    
    $customer = array(
        'id' => $customer_id,
        'name' => $data['name'],
        'email' => isset($data['email']) ? $data['email'] : '',
        'phone' => isset($data['phone']) ? $data['phone'] : '',
        'address' => isset($data['address']) ? $data['address'] : '',
        'package_name' => isset($data['package_name']) ? $data['package_name'] : '',
        'monthly_fee' => floatval(isset($data['monthly_fee']) ? $data['monthly_fee'] : 0),
        'mikrotik_username' => isset($data['mikrotik_username']) ? $data['mikrotik_username'] : '',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    );
    
    $customers[] = $customer;
    save_customers($customers);
    
    // Send welcome message if phone number provided
    if (!empty($data['phone']) && !empty($data['mikrotik_username'])) {
        include_once('whatsapp.php');
        $password = get_mikrotik_password($data['mikrotik_username']);
        sendWelcomeMessage(
            $data['phone'], 
            $data['name'], 
            $data['mikrotik_username'], 
            $password ? $password : 'Please contact admin',
            $customer_id
        );
    }
    
    return array('success' => true, 'customer_id' => $customer_id);
}

function update_customer($customer_id, $data) {
    $customers = load_customers();
    
    for ($i = 0; $i < count($customers); $i++) {
        if ($customers[$i]['id'] == $customer_id) {
            $customers[$i]['name'] = $data['name'];
            $customers[$i]['email'] = isset($data['email']) ? $data['email'] : '';
            $customers[$i]['phone'] = isset($data['phone']) ? $data['phone'] : '';
            $customers[$i]['address'] = isset($data['address']) ? $data['address'] : '';
            $customers[$i]['package_name'] = isset($data['package_name']) ? $data['package_name'] : '';
            $customers[$i]['monthly_fee'] = floatval(isset($data['monthly_fee']) ? $data['monthly_fee'] : 0);
            $customers[$i]['status'] = isset($data['status']) ? $data['status'] : 'active';
            $customers[$i]['updated_at'] = date('Y-m-d H:i:s');
            
            save_customers($customers);
            return true;
        }
    }
    
    return false;
}

function get_customers($search = '', $status = 'all') {
    $customers = load_customers();
    $result = array();
    
    foreach ($customers as $customer) {
        $match_search = true;
        $match_status = true;
        
        if (!empty($search)) {
            $match_search = (
                stripos($customer['name'], $search) !== false ||
                stripos($customer['phone'], $search) !== false ||
                stripos($customer['email'], $search) !== false ||
                stripos($customer['mikrotik_username'], $search) !== false
            );
        }
        
        if ($status !== 'all') {
            $match_status = ($customer['status'] === $status);
        }
        
        if ($match_search && $match_status) {
            $result[] = $customer;
        }
    }
    
    return $result;
}

function get_customer($customer_id) {
    $customers = load_customers();
    
    foreach ($customers as $customer) {
        if ($customer['id'] == $customer_id) {
            return $customer;
        }
    }
    
    return null;
}

function delete_customer($customer_id) {
    try {
        $customers = load_customers();
        $updated_customers = array();
        $found = false;
        
        // Remove the customer with the specified ID
        foreach ($customers as $customer) {
            if ($customer['id'] != $customer_id) {
                $updated_customers[] = $customer;
            } else {
                $found = true;
            }
        }
        
        if (!$found) {
            return array('success' => false, 'message' => 'Customer not found');
        }
        
        // Save the updated customers list
        if (save_customers($updated_customers)) {
            return array('success' => true, 'message' => 'Customer deleted successfully');
        } else {
            return array('success' => false, 'message' => 'Failed to save changes');
        }
        
    } catch (Exception $e) {
        return array('success' => false, 'message' => 'Error deleting customer: ' . $e->getMessage());
    }
}

/**
 * Delete invoice
 * @param string $invoice_id Invoice ID to delete
 * @return array Result array with success status and message
 */
function delete_invoice($invoice_id) {
    try {
        $invoices = load_invoices();
        $updated_invoices = array();
        $found = false;
        
        // Remove the invoice with the specified ID
        foreach ($invoices as $invoice) {
            if ($invoice['id'] != $invoice_id) {
                $updated_invoices[] = $invoice;
            } else {
                $found = true;
            }
        }
        
        if (!$found) {
            return array('success' => false, 'message' => 'Invoice not found');
        }
        
        // Save the updated invoices list
        if (save_invoices($updated_invoices)) {
            return array('success' => true, 'message' => 'Invoice deleted successfully');
        } else {
            return array('success' => false, 'message' => 'Failed to save changes');
        }
        
    } catch (Exception $e) {
        return array('success' => false, 'message' => 'Error deleting invoice: ' . $e->getMessage());
    }
}

/**
 * Send invoice via WhatsApp, Email, or SMS
 * @param string $invoice_id Invoice ID to send
 * @param string $send_method Method to send (whatsapp, email, sms)
 * @param string $recipient Phone number or email address
 * @param string $message Optional custom message
 * @return array Result array with success status and message
 */
function send_invoice($invoice_id, $send_method, $recipient, $message = '') {
    try {
        $invoices = load_invoices();
        $invoice = null;
        
        // Find the invoice
        foreach ($invoices as $inv) {
            if ($inv['id'] == $invoice_id) {
                $invoice = $inv;
                break;
            }
        }
        
        if (!$invoice) {
            return array('success' => false, 'message' => 'Invoice not found');
        }
        
        // Prepare invoice content
        $invoice_content = generate_invoice_message($invoice, $message);
        
        // Send based on method
        switch ($send_method) {
            case 'whatsapp':
                $result = send_whatsapp_invoice($recipient, $invoice_content, $invoice);
                break;
            case 'email':
                $result = send_email_invoice($recipient, $invoice_content, $invoice);
                break;
            case 'sms':
                $result = send_sms_invoice($recipient, $invoice_content, $invoice);
                break;
            default:
                return array('success' => false, 'message' => 'Invalid send method');
        }
        
        // Log the sending attempt
        log_invoice_send($invoice_id, $send_method, $recipient, $result['success']);
        
        return $result;
        
    } catch (Exception $e) {
        return array('success' => false, 'message' => 'Error sending invoice: ' . $e->getMessage());
    }
}

/**
 * Generate invoice message content
 */
function generate_invoice_message($invoice, $custom_message = '') {
    $message = "*INVOICE NOTIFICATION*\n\n";
    $message .= "Invoice Number: #" . $invoice['invoice_number'] . "\n";
    $message .= "Customer: " . $invoice['customer_name'] . "\n";
    $message .= "Amount: Rp " . number_format($invoice['amount'], 0, ',', '.') . "\n";
    $message .= "Status: " . ucfirst($invoice['status']) . "\n";
    $message .= "Due Date: " . date('d M Y', strtotime($invoice['due_date'])) . "\n";
    
    if (!empty($invoice['description'])) {
        $message .= "Description: " . $invoice['description'] . "\n";
    }
    
    if (!empty($custom_message)) {
        $message .= "\n" . $custom_message . "\n";
    }
    
    $message .= "\nThank you for your business!";
    
    return $message;
}

/**
 * Send invoice via WhatsApp
 */
function send_whatsapp_invoice($phone, $message, $invoice) {
    // Use the existing WhatsApp service
    $whatsapp_url = 'http://localhost:3000/send-message';
    
    $data = array(
        'phone' => $phone,
        'message' => $message
    );
    
    $options = array(
        'http' => array(
            'header'  => "Content-type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data)
        )
    );
    
    $context = stream_context_create($options);
    $result = file_get_contents($whatsapp_url, false, $context);
    
    if ($result !== false) {
        $response = json_decode($result, true);
        if ($response && isset($response['success']) && $response['success']) {
            return array('success' => true, 'message' => 'Invoice sent via WhatsApp successfully');
        }
    }
    
    return array('success' => false, 'message' => 'Failed to send invoice via WhatsApp');
}

/**
 * Send invoice via Email (placeholder - requires email configuration)
 */
function send_email_invoice($email, $message, $invoice) {
    // This is a placeholder - you would need to configure email settings
    // For now, we'll just return a success message
    return array('success' => true, 'message' => 'Email sending feature coming soon');
}

/**
 * Send invoice via SMS (placeholder - requires SMS service)
 */
function send_sms_invoice($phone, $message, $invoice) {
    // This is a placeholder - you would need to configure SMS service
    // For now, we'll just return a success message
    return array('success' => true, 'message' => 'SMS sending feature coming soon');
}

/**
 * Log invoice sending attempts
 */
function log_invoice_send($invoice_id, $method, $recipient, $success) {
    global $billing_data_dir;
    $log_file = $billing_data_dir . 'invoice_send_log.json';
    
    $log_entry = array(
        'invoice_id' => $invoice_id,
        'method' => $method,
        'recipient' => $recipient,
        'success' => $success,
        'timestamp' => date('Y-m-d H:i:s')
    );
    
    $logs = array();
    if (file_exists($log_file)) {
        $content = file_get_contents($log_file);
        $logs = json_decode($content, true);
        if (!$logs) $logs = array();
    }
    
    $logs[] = $log_entry;
    
    // Keep only last 1000 entries
    if (count($logs) > 1000) {
        $logs = array_slice($logs, -1000);
    }
    
    file_put_contents($log_file, json_encode($logs, JSON_PRETTY_PRINT));
}

/**
 * Update invoice
 * @param string $invoice_id Invoice ID to update
 * @param array $data Updated invoice data
 * @return array Result array with success status and message
 */
function update_invoice($invoice_id, $data) {
    try {
        $invoices = load_invoices();
        $customers = load_customers();
        $updated = false;
        
        // Find and update the invoice
        for ($i = 0; $i < count($invoices); $i++) {
            if ($invoices[$i]['id'] == $invoice_id) {
                // Always update customer_id and customer_name if provided
                if (isset($data['customer_id']) && !empty($data['customer_id'])) {
                    $customer_found = false;
                    foreach ($customers as $customer) {
                        if ($customer['id'] == $data['customer_id']) {
                            $customer_found = true;
                            $invoices[$i]['customer_id'] = $data['customer_id'];
                            $invoices[$i]['customer_name'] = $customer['name'];
                            break;
                        }
                    }
                    if (!$customer_found) {
                        return array('success' => false, 'message' => 'Customer not found');
                    }
                }
                
                // Update other fields
                if (isset($data['amount']) && !empty($data['amount'])) {
                    $invoices[$i]['amount'] = floatval($data['amount']);
                }
                if (isset($data['due_date']) && !empty($data['due_date'])) {
                    // Ensure date format is correct
                    $due_date = date('Y-m-d', strtotime($data['due_date']));
                    $invoices[$i]['due_date'] = $due_date;
                }
                if (isset($data['status']) && !empty($data['status'])) {
                    $invoices[$i]['status'] = $data['status'];
                }
                if (isset($data['description'])) {
                    $invoices[$i]['description'] = $data['description'];
                }
                
                // Update modified timestamp
                $invoices[$i]['updated_at'] = date('Y-m-d H:i:s');
                
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            return array('success' => false, 'message' => 'Invoice not found');
        }
        
        // Save the updated invoices
        if (save_invoices($invoices)) {
            return array('success' => true, 'message' => 'Invoice updated successfully');
        } else {
            return array('success' => false, 'message' => 'Failed to save changes');
        }
        
    } catch (Exception $e) {
        return array('success' => false, 'message' => 'Error updating invoice: ' . $e->getMessage());
    }
}

/**
 * ==============================================
 * INVOICE MANAGEMENT FUNCTIONS
 * ==============================================
 */

/**
 * Generate new invoice for customer
 * @param string $customer_id Customer ID
 * @param int $period_month Month for billing period
 * @param int $period_year Year for billing period
 * @return array Success status, message, and invoice number
 */
function generate_invoice($customer_id, $period_month, $period_year, $amount = null, $description = null) {
    $customer = get_customer($customer_id);
    if (!$customer) {
        return array('success' => false, 'error' => 'Customer not found');
    }
    
    $invoices = load_invoices();
    
    // Check if invoice already exists for this period (only for recurring invoices)
    if (!$amount && !$description) {
        foreach ($invoices as $invoice) {
            if ($invoice['customer_id'] == $customer_id && 
                $invoice['period_month'] == $period_month && 
                $invoice['period_year'] == $period_year) {
                return array('success' => false, 'error' => 'Invoice already exists for this period');
            }
        }
    }
    
    $invoice_id = generate_billing_id();
    $invoice_number = generate_invoice_number();
    $due_date = date('Y-m-d', strtotime('+7 days'));
    
    // Use provided amount or default to customer's monthly fee
    $invoice_amount = $amount ? $amount : $customer['monthly_fee'];
    $invoice_description = $description ? $description : 'Monthly Service Fee';
    
    $invoice = array(
        'id' => $invoice_id,
        'customer_id' => $customer_id,
        'invoice_number' => $invoice_number,
        'amount' => $invoice_amount,
        'description' => $invoice_description,
        'due_date' => $due_date,
        'period_month' => $period_month,
        'period_year' => $period_year,
        'status' => 'pending',
        'created_at' => date('Y-m-d H:i:s'),
        'paid_at' => null
    );
    
    $invoices[] = $invoice;
    save_invoices($invoices);
    
    // Send billing reminder via WhatsApp
    if (!empty($customer['phone'])) {
        include_once('whatsapp.php');
        sendBillingReminder(
            $customer['phone'], 
            $customer['name'], 
            $invoice_amount, 
            $due_date, 
            $customer_id
        );
    }
    
    return array('success' => true, 'invoice_id' => $invoice_id, 'invoice_number' => $invoice_number);
}

function get_invoices($customer_id = null, $status = 'all') {
    $invoices = load_invoices();
    $customers = load_customers();
    $result = array();
    
    // Add customer details to invoices
    foreach ($invoices as $invoice) {
        $customer_found = false;
        foreach ($customers as $customer) {
            if ($customer['id'] == $invoice['customer_id']) {
                $invoice['customer_name'] = $customer['name'];
                $invoice['phone'] = $customer['phone'];
                $invoice['email'] = $customer['email'];
                $customer_found = true;
                break;
            }
        }
        
        // If customer not found, set default values
        if (!$customer_found) {
            $invoice['customer_name'] = 'Unknown Customer';
            $invoice['phone'] = '';
            $invoice['email'] = '';
        }
        
        $match_customer = true;
        $match_status = true;
        
        if ($customer_id) {
            $match_customer = ($invoice['customer_id'] == $customer_id);
        }
        
        if ($status !== 'all') {
            $match_status = ($invoice['status'] === $status);
        }
        
        if ($match_customer && $match_status) {
            $result[] = $invoice;
        }
    }
    
    return $result;
}

function get_overdue_invoices() {
    $invoices = load_invoices();
    $customers = load_customers();
    $overdue = array();
    
    foreach ($invoices as $invoice) {
        if ($invoice['status'] === 'pending' && strtotime($invoice['due_date']) < time()) {
            foreach ($customers as $customer) {
                if ($customer['id'] == $invoice['customer_id']) {
                    $invoice['customer_name'] = $customer['name'];
                    $invoice['phone'] = $customer['phone'];
                    $invoice['email'] = $customer['email'];
                    $invoice['days_overdue'] = ceil((time() - strtotime($invoice['due_date'])) / 86400);
                    break;
                }
            }
            $overdue[] = $invoice;
        }
    }
    
    return $overdue;
}

/**
 * ==============================================
 * PAYMENT MANAGEMENT FUNCTIONS
 * ==============================================
 */

/**
 * Record payment for an invoice
 * @param string $invoice_id Invoice ID
 * @param float $amount Payment amount
 * @param string $payment_method Payment method
 * @param string $notes Optional payment notes
 * @return array Success status and message
 */
function record_payment($invoice_id, $amount, $payment_method, $notes = '') {
    $invoices = load_invoices();
    $customers = load_customers();
    $payments = load_payments();
    
    $invoice = null;
    $invoice_index = -1;
    
    for ($i = 0; $i < count($invoices); $i++) {
        if ($invoices[$i]['id'] == $invoice_id) {
            $invoice = &$invoices[$i];
            $invoice_index = $i;
            break;
        }
    }
    
    if (!$invoice) {
        return array('success' => false, 'error' => 'Invoice not found');
    }
    
    // Find customer
    $customer = null;
    foreach ($customers as $cust) {
        if ($cust['id'] == $invoice['customer_id']) {
            $customer = $cust;
            break;
        }
    }
    
    // Record payment
    $payment_id = generate_billing_id();
    $payment = array(
        'id' => $payment_id,
        'invoice_id' => $invoice_id,
        'amount' => floatval($amount),
        'payment_method' => $payment_method,
        'notes' => $notes,
        'payment_date' => date('Y-m-d H:i:s')
    );
    
    $payments[] = $payment;
    save_payments($payments);
    
    // Update invoice status
    $invoices[$invoice_index]['status'] = 'paid';
    $invoices[$invoice_index]['paid_at'] = date('Y-m-d H:i:s');
    save_invoices($invoices);
    
    // Send payment confirmation via WhatsApp
    if ($customer && !empty($customer['phone'])) {
        include_once('whatsapp.php');
        sendPaymentConfirmation(
            $customer['phone'], 
            $customer['name'], 
            $amount, 
            $invoice['invoice_number'], 
            $customer['id']
        );
    }
    
    return array('success' => true, 'payment_id' => $payment_id);
}

/**
 * Automated Operations
 */

function send_overdue_notifications() {
    $overdue = get_overdue_invoices();
    $sent = 0;
    
    foreach ($overdue as $invoice) {
        if (!empty($invoice['phone'])) {
            include_once('whatsapp.php');
            global $whatsapp;
            if (isset($whatsapp)) {
                $result = $whatsapp->sendSuspensionWarning(
                    $invoice['phone'], 
                    $invoice['customer_name'], 
                    $invoice['days_overdue'], 
                    $invoice['amount'], 
                    $invoice['customer_id']
                );
                
                if ($result && $result['success']) {
                    $sent++;
                }
            }
        }
    }
    
    return array('success' => true, 'notifications_sent' => $sent, 'total_overdue' => count($overdue));
}

function generate_monthly_invoices($month = null, $year = null) {
    if (!$month) $month = date('n');
    if (!$year) $year = date('Y');
    
    $customers = get_customers('', 'active');
    $generated = 0;
    $errors = array();
    
    foreach ($customers as $customer) {
        $result = generate_invoice($customer['id'], $month, $year);
        if ($result['success']) {
            $generated++;
        } else {
            $errors[] = $customer['name'] . ': ' . $result['error'];
        }
    }
    
    return array(
        'success' => true, 
        'invoices_generated' => $generated, 
        'total_customers' => count($customers),
        'errors' => $errors
    );
}

/**
 * Helper Functions
 */

function get_mikrotik_password($username) {
    // This would integrate with your existing MikroTik connection
    // Return the password or null if not found
    return null; // Placeholder
}

/**
 * ==============================================
 * WHATSAPP INTEGRATION FUNCTIONS
 * ==============================================
 */

/**
 * Get WhatsApp message logs
 * @return array Array of log entries
 */

function get_whatsapp_logs() {
    global $billing_data_dir;
    $logs_file = $billing_data_dir . 'whatsapp_logs.json';
    
    if (!file_exists($logs_file)) {
        return array();
    }
    
    $json_data = file_get_contents($logs_file);
    $logs = json_decode($json_data, true);
    
    return $logs ? $logs : array();
}

function save_whatsapp_logs($logs) {
    global $billing_data_dir;
    $logs_file = $billing_data_dir . 'whatsapp_logs.json';
    
    $json_data = json_encode($logs, JSON_PRETTY_PRINT);
    return file_put_contents($logs_file, $json_data) !== false;
}

function add_whatsapp_log($phone, $message, $type = 'notification', $status = 'sent', $error = '') {
    $logs = get_whatsapp_logs();
    
    $log_entry = array(
        'id' => uniqid(),
        'timestamp' => date('Y-m-d H:i:s'),
        'phone' => $phone,
        'message' => $message,
        'type' => $type,
        'status' => $status,
        'error' => $error
    );
    
    $logs[] = $log_entry;
    
    return save_whatsapp_logs($logs);
}

function clear_whatsapp_logs() {
    global $billing_data_dir;
    $logs_file = $billing_data_dir . 'whatsapp_logs.json';
    
    if (file_exists($logs_file)) {
        if (unlink($logs_file)) {
            return array('success' => true, 'message' => 'WhatsApp logs cleared successfully');
        } else {
            return array('success' => false, 'message' => 'Failed to clear WhatsApp logs');
        }
    }
    
    return array('success' => true, 'message' => 'No logs to clear');
}

function send_whatsapp_message($phone, $message, $type = 'notification') {
    $whatsapp_api_url = 'http://localhost:3000/send-message';
    $data = array(
        'phone' => $phone,
        'message' => $message
    );
    
    $options = array(
        'http' => array(
            'header'  => "Content-type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
            'timeout' => 10
        )
    );
    
    $context = stream_context_create($options);
    $result_json = @file_get_contents($whatsapp_api_url, false, $context);
    
    if ($result_json !== false) {
        $result = json_decode($result_json, true);
        if ($result && isset($result['success']) && $result['success']) {
            // Log successful message
            add_whatsapp_log($phone, $message, $type, 'sent');
            return array('success' => true, 'message' => 'Message sent successfully');
        } else {
            $error_msg = isset($result['error']) ? $result['error'] : 'Unknown error';
            // Log failed message
            add_whatsapp_log($phone, $message, $type, 'failed', $error_msg);
            return array('success' => false, 'message' => $error_msg);
        }
    } else {
        $error_msg = 'Could not connect to WhatsApp service';
        // Log failed message
        add_whatsapp_log($phone, $message, $type, 'failed', $error_msg);
        return array('success' => false, 'message' => $error_msg);
    }
}

// Backward compatibility wrapper for class-style calls
class FileBillingManager {
    public function addCustomer($data) {
        return add_customer($data);
    }
    
    public function updateCustomer($customer_id, $data) {
        return update_customer($customer_id, $data);
    }
    
    public function getCustomers($search = '', $status = 'all') {
        return get_customers($search, $status);
    }
    
    public function getCustomer($customer_id) {
        return get_customer($customer_id);
    }
    
    public function generateInvoice($customer_id, $period_month, $period_year) {
        return generate_invoice($customer_id, $period_month, $period_year);
    }
    
    public function getInvoices($customer_id = null, $status = 'all') {
        return get_invoices($customer_id, $status);
    }
    
    public function getOverdueInvoices() {
        return get_overdue_invoices();
    }
    
    public function recordPayment($invoice_id, $amount, $payment_method, $notes = '') {
        return record_payment($invoice_id, $amount, $payment_method, $notes);
    }
    
    public function sendOverdueNotifications() {
        return send_overdue_notifications();
    }
    
    public function generateMonthlyInvoices($month = null, $year = null) {
        return generate_monthly_invoices($month, $year);
    }
}

// Global instance for backward compatibility
$billing = new FileBillingManager();
?>