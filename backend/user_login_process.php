<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "uvce_voting_system";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = $_POST['email'];
        $password = $_POST['password'];
        
        // Check user credentials
        $stmt = $conn->prepare("SELECT * FROM voter WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['voter_password'])) {
            // Login successful
            $_SESSION['logged_in'] = true;
            $_SESSION['voter_id'] = $user['id'];
            $_SESSION['voter_name'] = $user['name'];
            $_SESSION['voter_email'] = $user['email'];
            
            header('Location: dashboard.php');
            exit;
        } else {
            // Login failed
            header('Location: login.php?error=1');
            exit;
        }
    }
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}

$conn = null;
?>