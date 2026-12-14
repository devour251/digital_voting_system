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
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $department = $_POST['department'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate inputs
        if (empty($name) || empty($email) || empty($password)) {
            header('Location: signup.html?error=missing_fields');
            exit;
        }
        
        if ($password !== $confirm_password) {
            header('Location: signup.html?error=password_mismatch');
            exit;
        }
        
        // Check if user already exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM voter WHERE email = ?");
        $stmt->execute([$email]);
        $user_exists = $stmt->fetchColumn();
        
        if ($user_exists > 0) {
            header('Location: signup.html?error=user_exists');
            exit;
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO voter (name, email, phone, department, voter_password) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $department, $hashed_password]);
        
        // Registration successful
        header('Location: login.php?success=registered');
        exit;
    }
} catch(PDOException $e) {
    header('Location: signup.html?error=database');
    exit;
}

$conn = null;
?>