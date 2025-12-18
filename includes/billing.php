<?php
/**
 * Billing and Invoice Management System
 * ISP Management System
 */

class Billing {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function createInvoice($customerId, $subscriptionId, $amount, $dueDate, $description = '', $autoPay = true) {
        $invoiceNumber = $this->generateInvoiceNumber();
        $taxRate = $this->getTaxRate();
        $taxAmount = $amount * ($taxRate / 100);
        $totalAmount = $amount + $taxAmount;

        // Set status based on autoPay parameter
        $status = $autoPay ? 'paid' : 'pending';

        $query = "INSERT INTO invoices (invoice_number, customer_id, subscription_id, amount, tax_amount, total_amount, due_date, status)
                  VALUES (:invoice_number, :customer_id, :subscription_id, :amount, :tax_amount, :total_amount, :due_date, :status)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':invoice_number', $invoiceNumber);
        $stmt->bindParam(':customer_id', $customerId);
        $stmt->bindParam(':subscription_id', $subscriptionId);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':tax_amount', $taxAmount);
        $stmt->bindParam(':total_amount', $totalAmount);
        $stmt->bindParam(':due_date', $dueDate);
        $stmt->bindParam(':status', $status);

        if($stmt->execute()) {
            $invoiceId = $this->db->lastInsertId();

            // If autoPay is true, create payment record and mark as paid
            if($autoPay) {
                $paymentQuery = "INSERT INTO payments (invoice_id, amount, payment_method, payment_date, notes, created_by)
                                VALUES (:invoice_id, :amount, :payment_method, :payment_date, :notes, :created_by)";

                $paymentStmt = $this->db->prepare($paymentQuery);
                $paymentStmt->bindParam(':invoice_id', $invoiceId);
                $paymentStmt->bindParam(':amount', $totalAmount);
                $paymentStmt->bindValue(':payment_method', 'auto');
                $paymentStmt->bindValue(':payment_date', date('Y-m-d H:i:s'));
                $paymentStmt->bindValue(':notes', 'Automatically paid on invoice creation');
                $paymentStmt->bindValue(':created_by', $_SESSION['user_id'] ?? 1);

                $paymentStmt->execute();
            }

            return $invoiceNumber;
        }

        return false;
    }
    
    public function updateInvoice($invoiceId, $amount, $dueDate) {
        $taxRate = $this->getTaxRate();
        $taxAmount = $amount * ($taxRate / 100);
        $totalAmount = $amount + $taxAmount;
        
        $query = "UPDATE invoices SET amount = :amount, tax_amount = :tax_amount, 
                  total_amount = :total_amount, due_date = :due_date 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':tax_amount', $taxAmount);
        $stmt->bindParam(':total_amount', $totalAmount);
        $stmt->bindParam(':due_date', $dueDate);
        $stmt->bindParam(':id', $invoiceId);
        
        return $stmt->execute();
    }
    
    public function markInvoiceAsPaid($invoiceId, $paymentMethod, $referenceNumber = '', $notes = '', $createdBy = null) {
        $invoice = $this->getInvoice($invoiceId);
        if(!$invoice) return false;
        
        // Create payment record
        $query = "INSERT INTO payments (invoice_id, amount, payment_method, reference_number, notes, created_by) 
                  VALUES (:invoice_id, :amount, :payment_method, :reference_number, :notes, :created_by)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':invoice_id', $invoiceId);
        $stmt->bindParam(':amount', $invoice['total_amount']);
        $stmt->bindParam(':payment_method', $paymentMethod);
        $stmt->bindParam(':reference_number', $referenceNumber);
        $stmt->bindParam(':notes', $notes);
        $stmt->bindParam(':created_by', $createdBy);
        
        if($stmt->execute()) {
            // Update invoice status
            $updateQuery = "UPDATE invoices SET status = 'paid' WHERE id = :id";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->bindParam(':id', $invoiceId);
            return $updateStmt->execute();
        }
        
        return false;
    }
    
    public function getInvoice($invoiceId) {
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
    
    public function getAllInvoices($limit = null, $offset = 0, $status = '', $customerId = null) {
        $query = "SELECT i.*, c.first_name, c.last_name, c.email, c.phone,
                         s.id as subscription_id, p.name as package_name
                  FROM invoices i 
                  JOIN customers c ON i.customer_id = c.id 
                  LEFT JOIN subscriptions s ON i.subscription_id = s.id 
                  LEFT JOIN packages p ON s.package_id = p.id 
                  WHERE 1=1";
        
        $params = [];
        
        if(!empty($status)) {
            $query .= " AND i.status = :status";
            $params[':status'] = $status;
        }
        
        if($customerId) {
            $query .= " AND i.customer_id = :customer_id";
            $params[':customer_id'] = $customerId;
        }
        
        $query .= " ORDER BY i.created_at DESC";
        
        if($limit) {
            $query .= " LIMIT :limit OFFSET :offset";
        }
        
        $stmt = $this->db->prepare($query);
        
        foreach($params as $key => $value) {
            if($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, (int)$value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        if($limit) {
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getInvoiceStats() {
        $query = "SELECT 
                  COUNT(*) as total_invoices,
                  SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_invoices,
                  SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_invoices,
                  SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_invoices,
                  SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END) as total_revenue,
                  SUM(CASE WHEN status = 'pending' THEN total_amount ELSE 0 END) as pending_amount,
                  SUM(CASE WHEN status = 'overdue' THEN total_amount ELSE 0 END) as overdue_amount
                  FROM invoices";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getPayments($invoiceId = null) {
        $query = "SELECT p.*, u.username as created_by_name, i.invoice_number, c.first_name, c.last_name
                  FROM payments p 
                  JOIN invoices i ON p.invoice_id = i.id 
                  JOIN customers c ON i.customer_id = c.id 
                  LEFT JOIN users u ON p.created_by = u.id";
        
        $params = [];
        
        if($invoiceId) {
            $query .= " WHERE p.invoice_id = :invoice_id";
            $params[':invoice_id'] = $invoiceId;
        }
        
        $query .= " ORDER BY p.payment_date DESC";
        
        $stmt = $this->db->prepare($query);
        
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function generateInvoiceNumber() {
        $query = "SELECT MAX(CAST(SUBSTRING(invoice_number, 5) AS UNSIGNED)) as max_num FROM invoices WHERE invoice_number LIKE 'INV-%'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $nextNum = ($result['max_num'] ?? 0) + 1;
        
        return 'INV-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }
    
    public function getTaxRate() {
        $query = "SELECT setting_value FROM settings WHERE setting_key = 'tax_rate'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (float)($result['setting_value'] ?? 0);
    }
    
    public function updateOverdueInvoices() {
        $query = "UPDATE invoices SET status = 'overdue' 
                  WHERE status = 'pending' AND due_date < CURDATE()";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute();
    }
    
    public function getRevenueReport($startDate, $endDate) {
        $query = "SELECT
                  DATE(p.payment_date) as payment_date,
                  COUNT(p.id) as payment_count,
                  SUM(p.amount) as daily_revenue,
                  GROUP_CONCAT(DISTINCT p.payment_method) as payment_methods
                  FROM payments p
                  WHERE DATE(p.payment_date) BETWEEN :start_date AND :end_date
                  GROUP BY DATE(p.payment_date)
                  ORDER BY payment_date DESC";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addPayment($customerId, $amount, $paymentMethod, $referenceNumber = '', $paymentDate, $notes = '', $createdBy = null) {
        // Create payment record without invoice
        $query = "INSERT INTO payments (customer_id, amount, payment_method, reference_number, payment_date, notes, created_by)
                  VALUES (:customer_id, :amount, :payment_method, :reference_number, :payment_date, :notes, :created_by)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':customer_id', $customerId);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':payment_method', $paymentMethod);
        $stmt->bindParam(':reference_number', $referenceNumber);
        $stmt->bindParam(':payment_date', $paymentDate);
        $stmt->bindParam(':notes', $notes);
        $stmt->bindParam(':created_by', $createdBy);

        return $stmt->execute();
    }
    
    public function getExpiringSubscriptions($days = 30) {
        $query = "SELECT s.*, c.first_name, c.last_name, c.email, c.phone, p.name as package_name, p.price
                  FROM subscriptions s 
                  JOIN customers c ON s.customer_id = c.id 
                  JOIN packages p ON s.package_id = p.id 
                  WHERE s.status = 'active' 
                  AND s.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
                  ORDER BY s.end_date ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
