<?php
echo "PHP is working!<br>";
echo "Current user: " . (isset($_SESSION['username']) ? $_SESSION['username'] : 'Not logged in') . "<br>";
echo "User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'None') . "<br>";
echo "Role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : 'None') . "<br>";

// Test database connection
require_once 'config/database.php';
require_once 'includes/auth.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "Database connection: SUCCESS<br>";

    $auth = new Auth();
    $users = $auth->getAllUsers();
    echo "Users count: " . count($users) . "<br>";

    $settings = $auth->getSettings();
    echo "Settings: " . json_encode($settings) . "<br>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>