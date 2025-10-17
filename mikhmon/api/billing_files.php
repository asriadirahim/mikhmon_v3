<?php
/**
 * File-based Billing Management System
 * Uses JSON files instead of MySQL database
 */

require_once '../include/config.php';
require_once 'whatsapp.php';

class FileBillingManager {
    private $data_dir;
    
    public function __construct() {
        $this->data_dir = '../billing/data/';
        if (!is_dir($this->data_dir)) {
            mkdir($this->data_dir, 0755, true);
        }
    }
    
    /**
     * Customer Management
     */
    
    public function addCustomer($data) {
        $customers = $this->loadCustomers();
        $customer_id = $this->generateId();
        
        $customer = [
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
        ];
        
        $customers[] = $customer;
        $this->saveCustomers($customers);
        
        // Send welcome message if phone number provided
        if (!empty($data['phone']) && !empty($data['mikrotik_username'])) {
            $password = $this->getMikrotikPassword($data['mikrotik_username']);
            sendWelcomeMessage(
                $data['phone'], 
                $data['name'], 
                $data['mikrotik_username'], 
                $password ?: 'Please contact admin',
                $customer_id
            );
        }
        
        return ['success' => true, 'customer_id' => $customer_id];
    }
    
    public function updateCustomer($customer_id, $data) {
        $customers = $this->loadCustomers();
        
        foreach ($customers as &$customer) {
            if ($customer['id'] == $customer_id) {
                $customer['name'] = $data['name'];
                $customer['email'] = isset($data['email']) ? $data['email'] : '';
                $customer['phone'] = isset($data['phone']) ? $data['phone'] : '';
                $customer['address'] = isset($data['address']) ? $data['address'] : '';
                $customer['package_name'] = isset($data['package_name']) ? $data['package_name'] : '';
                $customer['monthly_fee'] = floatval(isset($data['monthly_fee']) ? $data['monthly_fee'] : 0);
                $customer['status'] = isset($data['status']) ? $data['status'] : 'active';
                $customer['updated_at'] = date('Y-m-d H:i:s');
                
                $this->saveCustomers($customers);
                return true;
            }
        }
        
        return false;
    }
    
    public function getCustomers($search = '', $status = 'all') {
        $customers = $this->loadCustomers();
        
        if (!empty($search)) {
            $customers = array_filter($customers, function($customer) use ($search) {
                return stripos($customer['name'], $search) !== false ||
                       stripos($customer['phone'], $search) !== false ||
                       stripos($customer['email'], $search) !== false ||
                       stripos($customer['mikrotik_username'], $search) !== false;
            });
        }
        
        if ($status !== 'all') {
            $customers = array_filter($customers, function($customer) use ($status) {
                return $customer['status'] === $status;
            });
        }
        
        return array_values($customers);
    }
    
    public function getCustomer($customer_id) {
        $customers = $this->loadCustomers();
        
        foreach ($customers as $customer) {
            if ($customer['id'] == $customer_id) {
                return $customer;
            }
        }
        
        return null;
    }
    
    /**
     * Invoice Management
     */
    
    public function generateInvoice($customer_id, $period_month, $period_year) {
        $customer = $this->getCustomer($customer_id);
        if (!$customer) {
            return ['success' => false, 'error' => 'Customer not found'];
        }
        
        $invoices = $this->loadInvoices();
        
        // Check if invoice already exists for this period
        foreach ($invoices as $invoice) {
            if ($invoice['customer_id'] == $customer_id && 
                $invoice['period_month'] == $period_month && 
                $invoice['period_year'] == $period_year) {
                return ['success' => false, 'error' => 'Invoice already exists for this period'];
            }
        }
        
        $invoice_id = $this->generateId();
        $invoice_number = $this->generateInvoiceNumber();
        $due_date = date('Y-m-d', strtotime('+7 days'));
        
        $invoice = [
            'id' => $invoice_id,
            'customer_id' => $customer_id,
            'invoice_number' => $invoice_number,
            'amount' => $customer['monthly_fee'],
            'due_date' => $due_date,
            'period_month' => $period_month,
            'period_year' => $period_year,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'paid_at' => null
        ];
        
        $invoices[] = $invoice;
        $this->saveInvoices($invoices);
        
        // Send billing reminder via WhatsApp
        if (!empty($customer['phone'])) {
            sendBillingReminder(
                $customer['phone'], 
                $customer['name'], 
                $customer['monthly_fee'], 
                $due_date, 
                $customer_id
            );
        }
        
        return ['success' => true, 'invoice_id' => $invoice_id, 'invoice_number' => $invoice_number];
    }
    
    public function getInvoices($customer_id = null, $status = 'all') {
        $invoices = $this->loadInvoices();
        $customers = $this->loadCustomers();
        
        // Add customer details to invoices
        foreach ($invoices as &$invoice) {
            foreach ($customers as $customer) {
                if ($customer['id'] == $invoice['customer_id']) {
                    $invoice['customer_name'] = $customer['name'];
                    $invoice['phone'] = $customer['phone'];
                    $invoice['email'] = $customer['email'];
                    break;
                }
            }
        }
        
        if ($customer_id) {
            $invoices = array_filter($invoices, function($invoice) use ($customer_id) {
                return $invoice['customer_id'] == $customer_id;
            });
        }
        
        if ($status !== 'all') {
            $invoices = array_filter($invoices, function($invoice) use ($status) {
                return $invoice['status'] === $status;
            });
        }
        
        return array_values($invoices);
    }
    
    public function getOverdueInvoices() {
        $invoices = $this->loadInvoices();
        $customers = $this->loadCustomers();
        $overdue = [];
        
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
     * Payment Management
     */
    
    public function recordPayment($invoice_id, $amount, $payment_method, $notes = '') {
        $invoices = $this->loadInvoices();
        $customers = $this->loadCustomers();
        $payments = $this->loadPayments();
        
        $invoice = null;
        foreach ($invoices as &$inv) {
            if ($inv['id'] == $invoice_id) {
                $invoice = &$inv;
                break;
            }
        }
        
        if (!$invoice) {
            return ['success' => false, 'error' => 'Invoice not found'];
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
        $payment_id = $this->generateId();
        $payment = [
            'id' => $payment_id,
            'invoice_id' => $invoice_id,
            'amount' => floatval($amount),
            'payment_method' => $payment_method,
            'notes' => $notes,
            'payment_date' => date('Y-m-d H:i:s')
        ];
        
        $payments[] = $payment;
        $this->savePayments($payments);
        
        // Update invoice status
        $invoice['status'] = 'paid';
        $invoice['paid_at'] = date('Y-m-d H:i:s');
        $this->saveInvoices($invoices);
        
        // Send payment confirmation via WhatsApp
        if ($customer && !empty($customer['phone'])) {
            sendPaymentConfirmation(
                $customer['phone'], 
                $customer['name'], 
                $amount, 
                $invoice['invoice_number'], 
                $customer['id']
            );
        }
        
        return ['success' => true, 'payment_id' => $payment_id];
    }
    
    /**
     * Automated Operations
     */
    
    public function sendOverdueNotifications() {
        $overdue = $this->getOverdueInvoices();
        $sent = 0;
        
        foreach ($overdue as $invoice) {
            if (!empty($invoice['phone'])) {
                global $whatsapp;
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
        
        return ['success' => true, 'notifications_sent' => $sent, 'total_overdue' => count($overdue)];
    }
    
    public function generateMonthlyInvoices($month = null, $year = null) {
        if (!$month) $month = date('n');
        if (!$year) $year = date('Y');
        
        $customers = $this->getCustomers('', 'active');
        $generated = 0;
        $errors = [];
        
        foreach ($customers as $customer) {
            $result = $this->generateInvoice($customer['id'], $month, $year);
            if ($result['success']) {
                $generated++;
            } else {
                $errors[] = $customer['name'] . ': ' . $result['error'];
            }
        }
        
        return [
            'success' => true, 
            'invoices_generated' => $generated, 
            'total_customers' => count($customers),
            'errors' => $errors
        ];
    }
    
    /**
     * File Management Methods
     */
    
    private function loadCustomers() {
        $file = $this->data_dir . 'customers.json';
        if (file_exists($file)) {
            $content = file_get_contents($file);
            return json_decode($content, true) ?: [];
        }
        return [];
    }
    
    private function saveCustomers($customers) {
        $file = $this->data_dir . 'customers.json';
        file_put_contents($file, json_encode($customers, JSON_PRETTY_PRINT));
    }
    
    private function loadInvoices() {
        $file = $this->data_dir . 'invoices.json';
        if (file_exists($file)) {
            $content = file_get_contents($file);
            return json_decode($content, true) ?: [];
        }
        return [];
    }
    
    private function saveInvoices($invoices) {
        $file = $this->data_dir . 'invoices.json';
        file_put_contents($file, json_encode($invoices, JSON_PRETTY_PRINT));
    }
    
    private function loadPayments() {
        $file = $this->data_dir . 'payments.json';
        if (file_exists($file)) {
            $content = file_get_contents($file);
            return json_decode($content, true) ?: [];
        }
        return [];
    }
    
    private function savePayments($payments) {
        $file = $this->data_dir . 'payments.json';
        file_put_contents($file, json_encode($payments, JSON_PRETTY_PRINT));
    }
    
    private function generateId() {
        return uniqid() . rand(1000, 9999);
    }
    
    private function generateInvoiceNumber() {
        return 'INV-' . date('Ym') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
    
    private function getMikrotikPassword($username) {
        // This would integrate with your existing MikroTik connection
        // Return the password or null if not found
        return null; // Placeholder
    }
}

// Global instance
$billing = new FileBillingManager();
?>