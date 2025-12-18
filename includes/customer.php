<?php
/**
 * Customer Management System
 * ISP Management System
 */

class Customer {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function createCustomer($data) {
        $query = "INSERT INTO customers (customer_code, first_name, last_name, email, phone, address, city, state, zip_code, country, status) 
                  VALUES (:customer_code, :first_name, :last_name, :email, :phone, :address, :city, :state, :zip_code, :country, :status)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':customer_code', $data['customer_code']);
        $stmt->bindParam(':first_name', $data['first_name']);
        $stmt->bindParam(':last_name', $data['last_name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':address', $data['address']);
        $stmt->bindParam(':city', $data['city']);
        $stmt->bindParam(':state', $data['state']);
        $stmt->bindParam(':zip_code', $data['zip_code']);
        $stmt->bindParam(':country', $data['country']);
        $stmt->bindParam(':status', $data['status']);
        
        return $stmt->execute();
    }
    
    public function updateCustomer($id, $data) {
        $query = "UPDATE customers SET 
                  first_name = :first_name, 
                  last_name = :last_name, 
                  email = :email, 
                  phone = :phone, 
                  address = :address, 
                  city = :city, 
                  state = :state, 
                  zip_code = :zip_code, 
                  country = :country, 
                  status = :status 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':first_name', $data['first_name']);
        $stmt->bindParam(':last_name', $data['last_name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':address', $data['address']);
        $stmt->bindParam(':city', $data['city']);
        $stmt->bindParam(':state', $data['state']);
        $stmt->bindParam(':zip_code', $data['zip_code']);
        $stmt->bindParam(':country', $data['country']);
        $stmt->bindParam(':status', $data['status']);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function deleteCustomer($id) {
        $query = "DELETE FROM customers WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getCustomer($id) {
        $query = "SELECT * FROM customers WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllCustomers($limit = null, $offset = 0, $search = '') {
        $query = "SELECT c.*, 
                  COUNT(s.id) as active_subscriptions,
                  (SELECT SUM(i.total_amount) FROM invoices i WHERE i.customer_id = c.id AND i.status = 'paid') as total_paid
                  FROM customers c 
                  LEFT JOIN subscriptions s ON c.id = s.customer_id AND s.status = 'active'
                  WHERE 1=1";
        
        $params = [];
        
        if(!empty($search)) {
            $query .= " AND (c.first_name LIKE :search OR c.last_name LIKE :search OR c.email LIKE :search OR c.customer_code LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        $query .= " GROUP BY c.id ORDER BY c.created_at DESC";
        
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
    
    public function getCustomerStats() {
        $query = "SELECT 
                  COUNT(*) as total_customers,
                  SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_customers,
                  SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_customers,
                  SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_customers
                  FROM customers";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function generateCustomerCode() {
        $query = "SELECT MAX(CAST(SUBSTRING(customer_code, 5) AS UNSIGNED)) as max_num FROM customers WHERE customer_code LIKE 'CUST%'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $nextNum = ($result['max_num'] ?? 0) + 1;
        
        return 'CUST' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }
    
    public function getCustomerSubscriptions($customerId) {
        $query = "SELECT s.*, p.name as package_name, p.price, p.speed_down, p.speed_up, p.billing_cycle
                  FROM subscriptions s 
                  JOIN packages p ON s.package_id = p.id 
                  WHERE s.customer_id = :customer_id 
                  ORDER BY s.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':customer_id', $customerId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCustomerInvoices($customerId) {
        $query = "SELECT * FROM invoices WHERE customer_id = :customer_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':customer_id', $customerId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
