<?php
// QUICK SETUP - Creates everything you need instantly
session_start();

// Check if database config exists
if (!file_exists('config/database.php')) {
    die('ERROR: config/database.php is missing!');
}

require_once 'config/database.php';

$message = '';
$error = '';

try {
    $pdo = getDBConnection();
    $message .= "✅ Database connected successfully<br>";
    
    // Create test user
    $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE email = 'john.doe@uvce.edu'");
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO voter (email, name, usn, phone, semester, department, password_hash, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            'john.doe@uvce.edu',
            'John Doe', 
            '1UV19CS001',
            '9876543210',
            8,
            'CSE',
            password_hash('student123', PASSWORD_DEFAULT)
        ]);
        $message .= "✅ Test user created<br>";
    } else {
        $message .= "✅ Test user already exists<br>";
    }
    
    // Create test election
    $stmt = $pdo->prepare("SELECT election_id FROM election WHERE title = 'Student Council Election 2024'");
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO election (title, description, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, 'ongoing', 1)");
        $stmt->execute([
            'Student Council Election 2024',
            'Annual election for student council representatives',
            date('Y-m-d H:i:s', strtotime('-1 hour')),
            date('Y-m-d H:i:s', strtotime('+7 days'))
        ]);
        $electionId = $pdo->lastInsertId();
        $message .= "✅ Test election created (ID: $electionId)<br>";
        
        // Create candidates
        $candidates = [
            ['John Smith', 'Experienced leader'],
            ['Jane Doe', 'Fresh ideas'],
            ['Bob Wilson', 'Team player']
        ];
        
        foreach ($candidates as $candidate) {
            $stmt = $pdo->prepare("INSERT INTO candidate (election_id, candidate_name, candidate_description, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$electionId, $candidate[0], $candidate[1]]);
        }
        $message .= "✅ Test candidates created<br>";
    } else {
        $message .= "✅ Test election already exists<br>";
    }
    
    // Auto-login the test user
    if (isset($_GET['login'])) {
        $stmt = $pdo->prepare("SELECT * FROM voter WHERE email = 'john.doe@uvce.edu' AND is_active = 1");
        $stmt->execute();
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['voter_id'] = $user['voter_id'];
            $_SESSION['usn'] = $user['usn'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['logged_in'] = true;
            
            $message .= "✅ Auto-login successful!<br>";
            $message .= "<script>setTimeout(function(){ window.location.href='dashboard.html'; }, 2000);</script>";
        }
    }
    
} catch (Exception $e) {
    $error = "❌ Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quick Setup - UVCE Voting System</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f0f2f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .btn { display: inline-block; padding: 15px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 8px; margin: 10px; font-size: 16px; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #1e7e34; }
        h1 { text-align: center; color: #333; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Quick Setup Complete!</h1>
        
        <div class="success">
            <?php echo $message; ?>
        </div>
        
        <?php if ($error): ?>
        <div class="error">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="quick_setup.php?login=1" class="btn btn-success">🔑 LOGIN & GO TO DASHBOARD</a>
            <a href="dashboard.html" class="btn">📊 Go to Dashboard</a>
            <a href="login.html" class="btn">🔑 Login Page</a>
        </div>
        
        <div style="margin-top: 30px; padding: 20px; background: #e3f2fd; border-radius: 8px;">
            <h3>🔑 Test Login Credentials:</h3>
            <p><strong>Email:</strong> john.doe@uvce.edu</p>
            <p><strong>Password:</strong> student123</p>
        </div>
    </div>
</body>
</html>