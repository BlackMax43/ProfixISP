<?php
// Debug script to show real errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test AJAX endpoint
if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
    header('Content-Type: application/json');

    try {
        require_once 'includes/auth.php';
        $auth = new Auth();

        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'delete_user':
                    $result = $auth->deleteUser($_POST['user_id']);
                    echo json_encode([
                        'success' => $result,
                        'message' => $result ? 'User deleted successfully!' : 'Failed to delete user.',
                        'user_id' => $_POST['user_id']
                    ]);
                    break;

                case 'test':
                    echo json_encode([
                        'success' => true,
                        'message' => 'AJAX test successful',
                        'post_data' => $_POST
                    ]);
                    break;

                default:
                    echo json_encode([
                        'success' => false,
                        'message' => 'Unknown action: ' . $_POST['action']
                    ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No action specified'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Exception: ' . $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
    }
    exit;
}

// Test page
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Page</title>
</head>
<body>
    <h1>Debug Information</h1>

    <h2>PHP Info</h2>
    <p>PHP Version: <?php echo phpversion(); ?></p>

    <h2>Session Info</h2>
    <pre><?php print_r($_SESSION); ?></pre>

    <h2>Test AJAX</h2>
    <button onclick="testAjax()">Test Basic AJAX</button>
    <button onclick="testDelete()">Test Delete AJAX</button>
    <button onclick="testUserManagement()">Test User Management AJAX</button>
    <div id="result"></div>

    <script>
        async function testAjax() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = 'Testing basic AJAX...';

            try {
                const response = await fetch('debug.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        ajax: '1',
                        action: 'test'
                    })
                });

                const result = await response.text();
                resultDiv.innerHTML = '<pre>' + result + '</pre>';
                console.log('Response:', response);
                console.log('Result:', result);

            } catch (error) {
                resultDiv.innerHTML = '<pre>Error: ' + error.message + '</pre>';
                console.error('Fetch error:', error);
            }
        }

        async function testDelete() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = 'Testing delete AJAX...';

            try {
                const response = await fetch('debug.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        ajax: '1',
                        action: 'delete_user',
                        user_id: '999'
                    })
                });

                const result = await response.text();
                resultDiv.innerHTML = '<pre>' + result + '</pre>';
                console.log('Delete Response:', response);
                console.log('Delete Result:', result);

            } catch (error) {
                resultDiv.innerHTML = '<pre>Error: ' + error.message + '</pre>';
                console.error('Delete fetch error:', error);
            }
        }

        async function testUserManagement() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = 'Testing user management AJAX...';

            try {
                const response = await fetch('user_management.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        ajax: '1',
                        action: 'delete_user',
                        user_id: '999'
                    })
                });

                const result = await response.text();
                resultDiv.innerHTML = '<pre>' + result + '</pre>';
                console.log('User Management Response:', response);
                console.log('User Management Result:', result);

            } catch (error) {
                resultDiv.innerHTML = '<pre>Error: ' + error.message + '</pre>';
                console.error('User management fetch error:', error);
            }
        }
    </script>
</body>
</html>