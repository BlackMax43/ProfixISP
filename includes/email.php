<?php
/**
 * Email Notification System
 * ISP Management System
 */

class EmailNotification {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function sendInvoiceReminder($invoiceId) {
        $invoice = $this->getInvoiceDetails($invoiceId);
        if(!$invoice || !$invoice['email']) {
            return false;
        }
        
        $template = $this->getEmailTemplate('invoice_reminder');
        if(!$template) {
            return false;
        }
        
        $subject = $this->replacePlaceholders($template['subject'], $invoice);
        $body = $this->replacePlaceholders($template['body'], $invoice);
        
        return $this->sendEmail($invoice['email'], $subject, $body);
    }
    
    public function sendPaymentConfirmation($invoiceId) {
        $invoice = $this->getInvoiceDetails($invoiceId);
        if(!$invoice || !$invoice['email']) {
            return false;
        }
        
        $template = $this->getEmailTemplate('payment_confirmation');
        if(!$template) {
            return false;
        }
        
        $subject = $this->replacePlaceholders($template['subject'], $invoice);
        $body = $this->replacePlaceholders($template['body'], $invoice);
        
        return $this->sendEmail($invoice['email'], $subject, $body);
    }
    
    public function sendSubscriptionExpiry($subscriptionId) {
        $subscription = $this->getSubscriptionDetails($subscriptionId);
        if(!$subscription || !$subscription['email']) {
            return false;
        }
        
        $template = $this->getEmailTemplate('subscription_expiry');
        if(!$template) {
            return false;
        }
        
        $subject = $this->replacePlaceholders($template['subject'], $subscription);
        $body = $this->replacePlaceholders($template['body'], $subscription);
        
        return $this->sendEmail($subscription['email'], $subject, $body);
    }
    
    public function sendBulkInvoiceReminders() {
        $overdueInvoices = $this->getOverdueInvoices();
        $sent = 0;
        
        foreach($overdueInvoices as $invoice) {
            if($this->sendInvoiceReminder($invoice['id'])) {
                $sent++;
            }
        }
        
        return $sent;
    }
    
    public function sendBulkSubscriptionExpiry() {
        $expiringSubscriptions = $this->getExpiringSubscriptions();
        $sent = 0;
        
        foreach($expiringSubscriptions as $subscription) {
            if($this->sendSubscriptionExpiry($subscription['id'])) {
                $sent++;
            }
        }
        
        return $sent;
    }
    
    private function getInvoiceDetails($invoiceId) {
        $query = "SELECT i.*, c.first_name, c.last_name, c.email, c.phone, c.address, c.city, c.state, c.zip_code, c.country,
                         s.id as subscription_id, p.name as package_name
                  FROM invoices i 
                  JOIN customers c ON i.customer_id = c.id 
                  LEFT JOIN subscriptions s ON i.subscription_id = s.id 
                  LEFT JOIN packages p ON s.package_id = p.id 
                  WHERE i.id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $invoiceId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getSubscriptionDetails($subscriptionId) {
        $query = "SELECT s.*, c.first_name, c.last_name, c.email, c.phone, p.name as package_name, p.price
                  FROM subscriptions s 
                  JOIN customers c ON s.customer_id = c.id 
                  JOIN packages p ON s.package_id = p.id 
                  WHERE s.id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $subscriptionId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getEmailTemplate($name) {
        $query = "SELECT * FROM email_templates WHERE name = :name AND is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function replacePlaceholders($text, $data) {
        $placeholders = [
            '{{customer_name}}' => $data['first_name'] . ' ' . $data['last_name'],
            '{{invoice_number}}' => $data['invoice_number'] ?? '',
            '{{amount}}' => isset($data['total_amount']) ? '$' . number_format($data['total_amount'], 2) : '',
            '{{due_date}}' => isset($data['due_date']) ? date('M d, Y', strtotime($data['due_date'])) : '',
            '{{package_name}}' => $data['package_name'] ?? '',
            '{{expiry_date}}' => isset($data['end_date']) ? date('M d, Y', strtotime($data['end_date'])) : '',
            '{{company_name}}' => $this->getSetting('company_name'),
            '{{company_address}}' => $this->getSetting('company_address'),
            '{{company_phone}}' => $this->getSetting('company_phone'),
            '{{company_email}}' => $this->getSetting('company_email')
        ];
        
        return str_replace(array_keys($placeholders), array_values($placeholders), $text);
    }
    
    private function getSetting($key) {
        $query = "SELECT setting_value FROM settings WHERE setting_key = :key";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':key', $key);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['setting_value'] : '';
    }
    
    private function sendEmail($to, $subject, $body) {
        // Basic email sending - you can replace this with PHPMailer or similar
        $headers = [
            'From: ' . $this->getSetting('company_email'),
            'Reply-To: ' . $this->getSetting('company_email'),
            'X-Mailer: PHP/' . phpversion(),
            'Content-Type: text/html; charset=UTF-8'
        ];
        
        $htmlBody = $this->wrapInHTML($body);
        
        return mail($to, $subject, $htmlBody, implode("\r\n", $headers));
    }
    
    private function wrapInHTML($body) {
        $companyName = $this->getSetting('company_name');
        $companyAddress = $this->getSetting('company_address');
        $companyPhone = $this->getSetting('company_phone');
        $companyEmail = $this->getSetting('company_email');
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .header { background: #ff4444; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .footer { background: #f4f4f4; padding: 20px; text-align: center; font-size: 0.9em; color: #666; }
                .amount { font-size: 1.2em; font-weight: bold; color: #ff4444; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>$companyName</h1>
            </div>
            <div class='content'>
                " . nl2br($body) . "
            </div>
            <div class='footer'>
                <p><strong>$companyName</strong><br>
                $companyAddress<br>
                Phone: $companyPhone | Email: $companyEmail</p>
            </div>
        </body>
        </html>";
    }
    
    private function getOverdueInvoices() {
        $query = "SELECT id FROM invoices WHERE status = 'overdue' AND due_date < CURDATE()";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getExpiringSubscriptions() {
        $query = "SELECT id FROM subscriptions 
                  WHERE status = 'active' 
                  AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateEmailTemplate($name, $subject, $body) {
        $query = "UPDATE email_templates SET subject = :subject, body = :body WHERE name = :name";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':body', $body);
        $stmt->bindParam(':name', $name);
        
        return $stmt->execute();
    }
    
    public function getAllEmailTemplates() {
        $query = "SELECT * FROM email_templates ORDER BY name";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
