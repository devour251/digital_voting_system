<?php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get input data (handle both JSON and form data)
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }
        
        // Extract data
        $loginField = trim($input['login'] ?? $input['email'] ?? '');
        $password = $input['password'] ?? '';
        
        // Validation
        if (empty($loginField)) {
            echo json_encode(['success' => false, 'message' => 'Email or USN is required']);
            exit;
        }
        
        if (empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Password is required']);
            exit;
        }
        
        // Find user by email or USN
        $sql = "SELECT * FROM voter WHERE (voter_email = ? OR usn = ?) AND is_active = 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$loginField, $loginField]);
        $user = $stmt->fetch();
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Invalid email/USN or password']);
            exit;
        }
        
        // Verify password
        if (!password_verify($password, $user['voter_password'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid email/USN or password']);
            exit;
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['voter_id'];
        $_SESSION['user_name'] = $user['voter_name'];
        $_SESSION['user_email'] = $user['voter_email'];
        $_SESSION['usn'] = $user['usn'];
        $_SESSION['department'] = $user['department'];
        $_SESSION['user_type'] = 'voter';
        $_SESSION['login_time'] = time();
        
        // Return success
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'redirect' => 'dashboard.html',
            'user' => [
                'id' => $user['voter_id'],
                'name' => $user['voter_name'],
                'email' => $user['voter_email'],
                'usn' => $user['usn'],
                'department' => $user['department']
            ]
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Login error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
}
?>