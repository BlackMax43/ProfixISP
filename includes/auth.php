<?php
/**
 * Authentication and Authorization System
 * ISP Management System
 */

session_start();

class Auth {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function login($username, $password) {
        $query = "SELECT u.*, r.name as role_name, r.permissions as role_permissions, u.permissions as user_permissions
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.username = :username AND u.is_active = 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role_name'];
                $permissions = json_decode($user['user_permissions'], true);
                if(!$permissions) {
                $permissions = json_decode($user['role_permissions'], true);
                }
                $_SESSION['permissions'] = $permissions;
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                
                return true;
            }
        }
        return false;
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function hasPermission($module, $action = 'read') {
        if(!$this->isLoggedIn()) {
            return false;
        }

        $permissions = $_SESSION['permissions'];

        if($_SESSION['role'] === 'admin') {
            return true;
        }

        if(!isset($permissions[$module])) {
            return false;
        }

        $modulePermissions = $permissions[$module];

        if($modulePermissions === 'all') {
            return true;
        }

        if(is_array($modulePermissions)) {
            return in_array($action, $modulePermissions);
        }

        if($modulePermissions === 'read' && $action === 'read') {
            return true;
        }

        return false;
    }
    
    public function requireLogin() {
        if(!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    public function requirePermission($module, $action = 'read') {
        $this->requireLogin();
        
        if(!$this->hasPermission($module, $action)) {
            header('Location: unauthorized.php');
            exit();
        }
    }
    
    public function getCurrentUser() {
        if(!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'permissions' => $_SESSION['permissions'],
            'first_name' => $_SESSION['first_name'],
            'last_name' => $_SESSION['last_name']
        ];
    }
    
    public function createUser($username, $email, $password, $firstName, $lastName, $roleId, $permissions = []) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $query = "INSERT INTO users (username, email, password, first_name, last_name, role_id)
                  VALUES (:username, :email, :password, :first_name, :last_name, :role_id)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':first_name', $firstName);
        $stmt->bindParam(':last_name', $lastName);
        $stmt->bindParam(':role_id', $roleId);

        return $stmt->execute();
    }
    
    public function updateUser($userId, $username, $email, $firstName, $lastName, $roleId, $isActive = true, $permissions = []) {
        $query = "UPDATE users SET username = :username, email = :email,
                  first_name = :first_name, last_name = :last_name,
                  role_id = :role_id, is_active = :is_active
                  WHERE id = :id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':first_name', $firstName);
        $stmt->bindParam(':last_name', $lastName);
        $stmt->bindParam(':role_id', $roleId);
        $stmt->bindParam(':is_active', $isActive);
        $stmt->bindParam(':id', $userId);

        return $stmt->execute();
    }

    public function deleteUser($userId) {
        // Prevent deleting the current user
        if ($this->isLoggedIn() && $_SESSION['user_id'] == $userId) {
            return false;
        }

        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $userId);

        return $stmt->execute();
    }
    
    public function getAllUsers() {
        $query = "SELECT u.*, r.name as role_name, u.permissions as user_permissions
        FROM users u
        JOIN roles r ON u.role_id = r.id
        ORDER BY u.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllRoles() {
        $query = "SELECT * FROM roles ORDER BY name";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function createRole($name, $description, $permissions) {
        $query = "INSERT INTO roles (name, description, permissions)
                  VALUES (:name, :description, :permissions)";
         
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':permissions', json_encode($permissions));
         
        return $stmt->execute();
    }

    public function getSettings() {
        try {
            // Simple query to get any header_name setting
            $query = "SELECT setting_value FROM settings WHERE setting_key = 'header_name' LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $setting = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($setting) {
                return ['header_name' => $setting['setting_value']];
            }

            // Fallback to company_name
            $query2 = "SELECT setting_value FROM settings WHERE setting_key = 'company_name' LIMIT 1";
            $stmt2 = $this->db->prepare($query2);
            $stmt2->execute();
            $companySetting = $stmt2->fetch(PDO::FETCH_ASSOC);

            return ['header_name' => $companySetting ? $companySetting['setting_value'] : 'ISP Management System'];
        } catch (Exception $e) {
            // If database error, return default
            return ['header_name' => 'ISP Management System'];
        }
    }

    public function updateSettings($headerName) {
        try {
            $query = "INSERT INTO settings (setting_key, setting_value) VALUES ('header_name', :header_name)
                      ON DUPLICATE KEY UPDATE setting_value = :header_name";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':header_name', $headerName);

            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }
}
?>
