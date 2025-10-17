<?php
/**
 * Billing Management System
 * Handles customers, invoices, and payments
 */

require_once '../include/config.php';
require_once 'whatsapp.php';

class BillingManager {
    private $db;
    
    public function __construct() {
        global $hostname, $username, $password, $database;
        $this->db = new mysqli($hostname, $username, $password, $database);
        
        if ($this->db->connect_error) {
            die("Connection failed: " . $this->db->connect_error);
        }
    }
    
    /**
     * Customer Management
     */
    
    public function addCustomer($data) {
        $stmt = $this->db->prepare("
            INSERT INTO billing_customers (
                name, email, phone, address, package_name, 
                monthly_fee, mikrotik_username, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())
        ");
        
        $stmt->bind_param("sssssds", 
            $data['name'], 
            $data['email'], 
            $data['phone'], 
            $data['address'], 
            $data['package_name'], 
            $data['monthly_fee'], 
            $data['mikrotik_username']
        );
        
        if ($stmt->execute()) {
            $customer_id = $this->db->insert_id;
            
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
        
        return ['success' => false, 'error' => $this->db->error];
    }
    
    public function updateCustomer($customer_id, $data) {
        $stmt = $this->db->prepare("
            UPDATE billing_customers SET 
                name = ?, email = ?, phone = ?, address = ?, 
                package_name = ?, monthly_fee = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->bind_param("sssssdsi", 
            $data['name'], 
            $data['email'], 
            $data['phone'], 
            $data['address'], 
            $data['package_name'], 
            $data['monthly_fee'], 
            $data['status'], 
            $customer_id
        );
        
        return $stmt->execute();
    }
    
    public function getCustomers($search = '', $status = 'all') {
        $sql = "SELECT * FROM billing_customers WHERE 1=1";
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $sql .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ? OR mikrotik_username LIKE ?)";
            $search_param = "%{$search}%";
            $params = array_fill(0, 4, $search_param);
            $types = 'ssss';
        }
        
        if ($status !== 'all') {
            $sql .= " AND status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        if (!empty($params)) {
            if (count($params) == 1) {
                $stmt->bind_param($types, $params[0]);
            } elseif (count($params) == 2) {
                $stmt->bind_param($types, $params[0], $params[1]);
            } elseif (count($params) == 3) {
                $stmt->bind_param($types, $params[0], $params[1], $params[2]);
            } elseif (count($params) == 4) {
                $stmt->bind_param($types, $params[0], $params[1], $params[2], $params[3]);
            } else {
                // Fallback for more parameters
                call_user_func_array(array($stmt, 'bind_param'), array_merge(array($types), array_values($params)));
            }
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getCustomer($customer_id) {
        $stmt = $this->db->prepare("SELECT * FROM billing_customers WHERE id = ?");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * Invoice Management
     */
    
    public function generateInvoice($customer_id, $period_month, $period_year) {
        $customer = $this->getCustomer($customer_id);
        if (!$customer) {
            return ['success' => false, 'error' => 'Customer not found'];
        }
        
        // Check if invoice already exists for this period
        $existing = $this->getInvoiceByPeriod($customer_id, $period_month, $period_year);
        if ($existing) {
            return ['success' => false, 'error' => 'Invoice already exists for this period'];
        }
        
        $invoice_number = $this->generateInvoiceNumber();
        $due_date = date('Y-m-d', strtotime('+7 days')); // 7 days from now
        
        $stmt = $this->db->prepare("
            INSERT INTO billing_invoices (
                customer_id, invoice_number, amount, due_date, 
                period_month, period_year, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $stmt->bind_param("isdsii", 
            $customer_id, 
            $invoice_number, 
            $customer['monthly_fee'], 
            $due_date, 
            $period_month, 
            $period_year
        );
        
        if ($stmt->execute()) {
            $invoice_id = $this->db->insert_id;
            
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
        
        return ['success' => false, 'error' => $this->db->error];
    }
    
    public function getInvoices($customer_id = null, $status = 'all') {
        $sql = "
            SELECT i.*, c.name as customer_name, c.phone, c.email 
            FROM billing_invoices i 
            JOIN billing_customers c ON i.customer_id = c.id 
            WHERE 1=1
        ";
        $params = [];
        $types = '';
        
        if ($customer_id) {
            $sql .= " AND i.customer_id = ?";
            $params[] = $customer_id;
            $types .= 'i';
        }
        
        if ($status !== 'all') {
            $sql .= " AND i.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        $sql .= " ORDER BY i.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        if (!empty($params)) {
            if (count($params) == 1) {
                $stmt->bind_param($types, $params[0]);
            } elseif (count($params) == 2) {
                $stmt->bind_param($types, $params[0], $params[1]);
            } else {
                // Fallback for more parameters
                call_user_func_array(array($stmt, 'bind_param'), array_merge(array($types), array_values($params)));
            }
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getOverdueInvoices() {
        $stmt = $this->db->prepare("
            SELECT i.*, c.name as customer_name, c.phone, c.email,
                   DATEDIFF(NOW(), i.due_date) as days_overdue
            FROM billing_invoices i 
            JOIN billing_customers c ON i.customer_id = c.id 
            WHERE i.status = 'pending' AND i.due_date < NOW()
            ORDER BY i.due_date ASC
        ");
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Payment Management
     */
    
    public function recordPayment($invoice_id, $amount, $payment_method, $notes = '') {
        // Get invoice details
        $stmt = $this->db->prepare("
            SELECT i.*, c.name as customer_name, c.phone 
            FROM billing_invoices i 
            JOIN billing_customers c ON i.customer_id = c.id 
            WHERE i.id = ?
        ");
        $stmt->bind_param("i", $invoice_id);
        $stmt->execute();
        $invoice = $stmt->get_result()->fetch_assoc();
        
        if (!$invoice) {
            return ['success' => false, 'error' => 'Invoice not found'];
        }
        
        // Record payment
        $stmt = $this->db->prepare("
            INSERT INTO billing_payments (
                invoice_id, amount, payment_method, notes, payment_date
            ) VALUES (?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param("idss", $invoice_id, $amount, $payment_method, $notes);
        
        if ($stmt->execute()) {
            // Update invoice status to paid
            $this->db->prepare("UPDATE billing_invoices SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$invoice_id]);
            
            // Send payment confirmation via WhatsApp
            if (!empty($invoice['phone'])) {
                sendPaymentConfirmation(
                    $invoice['phone'], 
                    $invoice['customer_name'], 
                    $amount, 
                    $invoice['invoice_number'], 
                    $invoice['customer_id']
                );
            }
            
            return ['success' => true, 'payment_id' => $this->db->insert_id];
        }
        
        return ['success' => false, 'error' => $this->db->error];
    }
    
    /**
     * Automated Operations
     */
    
    public function sendOverdueNotifications() {
        $overdue = $this->getOverdueInvoices();
        $sent = 0;
        
        foreach ($overdue as $invoice) {
            if (!empty($invoice['phone'])) {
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
     * Helper Methods
     */
    
    private function generateInvoiceNumber() {
        return 'INV-' . date('Ym') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
    
    private function getInvoiceByPeriod($customer_id, $month, $year) {
        $stmt = $this->db->prepare("
            SELECT * FROM billing_invoices 
            WHERE customer_id = ? AND period_month = ? AND period_year = ?
        ");
        $stmt->bind_param("iii", $customer_id, $month, $year);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    private function getMikrotikPassword($username) {
        // Connect to MikroTik and get user password
        // This would integrate with your existing MikroTik connection
        // Return the password or null if not found
        return null; // Placeholder
    }
}

// Global instance
$billing = new BillingManager();
?>