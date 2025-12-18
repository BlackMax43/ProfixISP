<?php
/**
 * Package and Subscription Management System
 * ISP Management System
 */

class Package {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function createPackage($data) {
        $query = "INSERT INTO packages (name, description, speed_down, speed_up, price, billing_cycle, is_active) 
                  VALUES (:name, :description, :speed_down, :speed_up, :price, :billing_cycle, :is_active)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':speed_down', $data['speed_down']);
        $stmt->bindParam(':speed_up', $data['speed_up']);
        $stmt->bindParam(':price', $data['price']);
        $stmt->bindParam(':billing_cycle', $data['billing_cycle']);
        $stmt->bindParam(':is_active', $data['is_active']);
        
        return $stmt->execute();
    }
    
    public function updatePackage($id, $data) {
        $query = "UPDATE packages SET 
                  name = :name, 
                  description = :description, 
                  speed_down = :speed_down, 
                  speed_up = :speed_up, 
                  price = :price, 
                  billing_cycle = :billing_cycle, 
                  is_active = :is_active 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':speed_down', $data['speed_down']);
        $stmt->bindParam(':speed_up', $data['speed_up']);
        $stmt->bindParam(':price', $data['price']);
        $stmt->bindParam(':billing_cycle', $data['billing_cycle']);
        $stmt->bindParam(':is_active', $data['is_active']);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function deletePackage($id) {
        $query = "DELETE FROM packages WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getPackage($id) {
        $query = "SELECT * FROM packages WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllPackages($activeOnly = false) {
        $query = "SELECT * FROM packages";
        
        if($activeOnly) {
            $query .= " WHERE is_active = 1";
        }
        
        $query .= " ORDER BY price ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getPackageStats() {
        $query = "SELECT 
                  COUNT(*) as total_packages,
                  SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_packages,
                  AVG(price) as average_price,
                  MIN(price) as min_price,
                  MAX(price) as max_price
                  FROM packages";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

class Subscription {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function createSubscription($customerId, $packageId, $startDate, $endDate = null, $autoRenew = true) {
        // If no end date provided, calculate based on package billing cycle
        if(!$endDate) {
            $package = $this->getPackage($packageId);
            if($package) {
                $billingCycle = $package['billing_cycle'];
                $endDate = date('Y-m-d', strtotime($startDate . " +1 $billingCycle"));
            }
        }
        
        $query = "INSERT INTO subscriptions (customer_id, package_id, start_date, end_date, status, auto_renew) 
                  VALUES (:customer_id, :package_id, :start_date, :end_date, 'active', :auto_renew)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':customer_id', $customerId);
        $stmt->bindParam(':package_id', $packageId);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->bindParam(':auto_renew', $autoRenew);
        
        return $stmt->execute();
    }
    
    public function updateSubscription($id, $data) {
        $query = "UPDATE subscriptions SET 
                  package_id = :package_id, 
                  start_date = :start_date, 
                  end_date = :end_date, 
                  status = :status, 
                  auto_renew = :auto_renew 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':package_id', $data['package_id']);
        $stmt->bindParam(':start_date', $data['start_date']);
        $stmt->bindParam(':end_date', $data['end_date']);
        $stmt->bindParam(':status', $data['status']);
        $stmt->bindParam(':auto_renew', $data['auto_renew']);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function cancelSubscription($id) {
        $query = "UPDATE subscriptions SET status = 'cancelled' WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function suspendSubscription($id) {
        $query = "UPDATE subscriptions SET status = 'suspended' WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function activateSubscription($id) {
        $query = "UPDATE subscriptions SET status = 'active' WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getSubscription($id) {
        $query = "SELECT s.*, c.first_name, c.last_name, c.email, c.phone, p.name as package_name, p.price, p.speed_down, p.speed_up, p.billing_cycle
                  FROM subscriptions s 
                  JOIN customers c ON s.customer_id = c.id 
                  JOIN packages p ON s.package_id = p.id 
                  WHERE s.id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllSubscriptions($limit = null, $offset = 0, $status = '', $customerId = null) {
        $query = "SELECT s.*, c.first_name, c.last_name, c.email, c.phone, c.customer_code,
                         p.name as package_name, p.price, p.speed_down, p.speed_up, p.billing_cycle
                  FROM subscriptions s 
                  JOIN customers c ON s.customer_id = c.id 
                  JOIN packages p ON s.package_id = p.id 
                  WHERE 1=1";
        
        $params = [];
        
        if(!empty($status)) {
            $query .= " AND s.status = :status";
            $params[':status'] = $status;
        }
        
        if($customerId) {
            $query .= " AND s.customer_id = :customer_id";
            $params[':customer_id'] = $customerId;
        }
        
        $query .= " ORDER BY s.created_at DESC";
        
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
    
    public function getSubscriptionStats() {
        $query = "SELECT 
                  COUNT(*) as total_subscriptions,
                  SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_subscriptions,
                  SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_subscriptions,
                  SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_subscriptions,
                  SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_subscriptions
                  FROM subscriptions";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getExpiringSubscriptions($days = 7) {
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
    
    public function updateExpiredSubscriptions() {
        $query = "UPDATE subscriptions SET status = 'expired' 
                  WHERE status = 'active' AND end_date < CURDATE()";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute();
    }
    
    public function getPackage($packageId) {
        $query = "SELECT * FROM packages WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $packageId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
