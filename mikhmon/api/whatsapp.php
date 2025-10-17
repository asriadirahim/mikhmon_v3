<?php
/**
 * WhatsApp API Bridge
 * Provides PHP functions to communicate with Node.js WhatsApp service
 */

class WhatsAppAPI {
    private $base_url;
    
    public function __construct($base_url = 'http://localhost:3000') {
        $this->base_url = $base_url;
    }
    
    /**
     * Check if WhatsApp service is running and ready
     */
    public function isReady() {
        $response = $this->makeRequest('GET', '/health');
        return $response && isset($response['whatsapp_ready']) && $response['whatsapp_ready'] === true;
    }
    
    /**
     * Send single WhatsApp message
     */
    public function sendMessage($phone, $message, $customer_id = null) {
        $data = [
            'phone' => $phone,
            'message' => $message,
            'customer_id' => $customer_id
        ];
        
        return $this->makeRequest('POST', '/send-message', $data);
    }
    
    /**
     * Send bulk WhatsApp messages
     */
    public function sendBulkMessages($messages) {
        $data = ['messages' => $messages];
        return $this->makeRequest('POST', '/send-bulk', $data);
    }
    
    /**
     * Get WhatsApp message logs
     */
    public function getLogs() {
        return $this->makeRequest('GET', '/logs');
    }
    
    /**
     * Send billing reminder
     */
    public function sendBillingReminder($customer_phone, $customer_name, $amount, $due_date, $customer_id = null) {
        $message = "📧 *Billing Reminder* 📧\n\n";
        $message .= "Dear *{$customer_name}*,\n\n";
        $message .= "This is a friendly reminder that your payment of *Rp " . number_format($amount, 0, ',', '.') . "* is due on *{$due_date}*.\n\n";
        $message .= "Please make your payment to avoid service interruption.\n\n";
        $message .= "Thank you for your business! 🙏";
        
        return $this->sendMessage($customer_phone, $message, $customer_id);
    }
    
    /**
     * Send payment confirmation
     */
    public function sendPaymentConfirmation($customer_phone, $customer_name, $amount, $invoice_number, $customer_id = null) {
        $message = "✅ *Payment Confirmed* ✅\n\n";
        $message .= "Dear *{$customer_name}*,\n\n";
        $message .= "We have received your payment of *Rp " . number_format($amount, 0, ',', '.') . "* for invoice #{$invoice_number}.\n\n";
        $message .= "Thank you for your prompt payment! 🎉\n\n";
        $message .= "Your service will continue uninterrupted.";
        
        return $this->sendMessage($customer_phone, $message, $customer_id);
    }
    
    /**
     * Send service suspension warning
     */
    public function sendSuspensionWarning($customer_phone, $customer_name, $days_overdue, $amount, $customer_id = null) {
        $message = "⚠️ *Service Warning* ⚠️\n\n";
        $message .= "Dear *{$customer_name}*,\n\n";
        $message .= "Your payment is now *{$days_overdue} days overdue*.\n\n";
        $message .= "Outstanding amount: *Rp " . number_format($amount, 0, ',', '.') . "*\n\n";
        $message .= "Please settle your payment immediately to avoid service suspension.\n\n";
        $message .= "Contact us if you need assistance. 📞";
        
        return $this->sendMessage($customer_phone, $message, $customer_id);
    }
    
    /**
     * Send welcome message for new customer
     */
    public function sendWelcomeMessage($customer_phone, $customer_name, $username, $password, $customer_id = null) {
        $message = "🎉 *Welcome to Our Internet Service* 🎉\n\n";
        $message .= "Dear *{$customer_name}*,\n\n";
        $message .= "Your internet account has been activated!\n\n";
        $message .= "📋 *Account Details:*\n";
        $message .= "• Username: *{$username}*\n";
        $message .= "• Password: *{$password}*\n\n";
        $message .= "Please keep this information safe and do not share with others.\n\n";
        $message .= "Welcome aboard! 🚀";
        
        return $this->sendMessage($customer_phone, $message, $customer_id);
    }
    
    /**
     * Make HTTP request to Node.js service
     */
    private function makeRequest($method, $endpoint, $data = null) {
        $url = $this->base_url . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        
        if ($method === 'POST' && $data) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_error($ch)) {
            curl_close($ch);
            return ['success' => false, 'error' => curl_error($ch)];
        }
        
        curl_close($ch);
        
        if ($http_code >= 200 && $http_code < 300) {
            return json_decode($response, true);
        } else {
            return ['success' => false, 'error' => 'HTTP ' . $http_code, 'response' => $response];
        }
    }
}

// Global instance for easy access
$whatsapp = new WhatsAppAPI();

/**
 * Helper functions for common WhatsApp operations
 */

function sendWhatsAppMessage($phone, $message, $customer_id = null) {
    global $whatsapp;
    return $whatsapp->sendMessage($phone, $message, $customer_id);
}

function sendBillingReminder($customer_phone, $customer_name, $amount, $due_date, $customer_id = null) {
    global $whatsapp;
    return $whatsapp->sendBillingReminder($customer_phone, $customer_name, $amount, $due_date, $customer_id);
}

function sendPaymentConfirmation($customer_phone, $customer_name, $amount, $invoice_number, $customer_id = null) {
    global $whatsapp;
    return $whatsapp->sendPaymentConfirmation($customer_phone, $customer_name, $amount, $invoice_number, $customer_id);
}

function sendWelcomeMessage($customer_phone, $customer_name, $username, $password, $customer_id = null) {
    global $whatsapp;
    return $whatsapp->sendWelcomeMessage($customer_phone, $customer_name, $username, $password, $customer_id);
}

function isWhatsAppReady() {
    global $whatsapp;
    return $whatsapp->isReady();
}
?>