<?php
// Complete System Diagnostic for UVCE Voting System
session_start();

// Include required files
require_once 'config/database.php';

function testDatabaseConnection() {
    try {
        $pdo = getDBConnection();
        echo "✅ Database connection successful<br>";
        return $pdo;
    } catch (Exception $e) {
        echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
        return false;
    }
}

function checkSessionStatus() {
    if (isset($_SESSION['voter_id'])) {
        echo "✅ User logged in: ID = " . $_SESSION['voter_id'] . "<br>";
        if (isset($_SESSION['usn'])) {
            echo "✅ USN: " . $_SESSION['usn'] . "<br>";
        }
        if (isset($_SESSION['name'])) {
            echo "✅ Name: " . $_SESSION['name'] . "<br>";
        }
        return true;
    } else {
        echo "❌ No user logged in<br>";
        return false;
    }
}

function checkTablesExist($pdo) {
    $tables = ['voter', 'election', 'candidate', 'votes'];
    $allExist = true;
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "✅ Table '$table' exists<br>";
            } else {
                echo "❌ Table '$table' missing<br>";
                $allExist = false;
            }
        } catch (Exception $e) {
            echo "❌ Error checking table '$table': " . $e->getMessage() . "<br>";
            $allExist = false;
        }
    }
    return $allExist;
}

function checkElectionsData($pdo) {
    try {
        // Check total elections
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM election");
        $totalElections = $stmt->fetch()['count'];
        echo "📊 Total elections in database: $totalElections<br>";
        
        if ($totalElections == 0) {
            echo "❌ No elections found in database<br>";
            return false;
        }
        
        // Check elections by status
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM election GROUP BY status");
        $statuses = $stmt->fetchAll();
        foreach ($statuses as $status) {
            echo "📊 Elections with status '{$status['status']}': {$status['count']}<br>";
        }
        
        // Check ongoing elections
        $currentDateTime = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("SELECT * FROM election WHERE start_date <= ? AND end_date >= ? AND status = 'ongoing'");
        $stmt->execute([$currentDateTime, $currentDateTime]);
        $ongoingElections = $stmt->fetchAll();
        
        echo "📊 Current ongoing elections: " . count($ongoingElections) . "<br>";
        
        if (count($ongoingElections) > 0) {
            foreach ($ongoingElections as $election) {
                echo "  - {$election['title']} ({$election['start_date']} to {$election['end_date']})<br>";
            }
        }
        
        return true;
    } catch (Exception $e) {
        echo "❌ Error checking elections: " . $e->getMessage() . "<br>";
        return false;
    }
}

function createTestData($pdo) {
    try {
        echo "<h3>Creating Test Data...</h3>";
        
        // Create test user if not exists
        $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE usn = 'TEST001'");
        $stmt->execute();
        if ($stmt->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO voter (usn, name, email, phone, semester, department, password_hash, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute(['TEST001', 'Test User', 'test@uvce.edu', '9876543210', 8, 'CSE', password_hash('test123', PASSWORD_DEFAULT)]);
            echo "✅ Test user created<br>";
        } else {
            echo "✅ Test user already exists<br>";
        }
        
        // Create test election
        $stmt = $pdo->prepare("SELECT election_id FROM election WHERE title = 'Test Student Council Election'");
        $stmt->execute();
        if ($stmt->rowCount() == 0) {
            $startDate = date('Y-m-d H:i:s', strtotime('-1 hour'));
            $endDate = date('Y-m-d H:i:s', strtotime('+7 days'));
            
            $stmt = $pdo->prepare("INSERT INTO election (title, description, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, 'ongoing', 1)");
            $stmt->execute([
                'Test Student Council Election',
                'Test election for student council representatives',
                $startDate,
                $endDate
            ]);
            $electionId = $pdo->lastInsertId();
            echo "✅ Test election created with ID: $electionId<br>";
            
            // Create test candidates
            $candidates = [
                ['John Smith', 'President candidate with experience'],
                ['Jane Doe', 'Vice President candidate'],
                ['Bob Johnson', 'Secretary candidate']
            ];
            
            foreach ($candidates as $candidate) {
                $stmt = $pdo->prepare("INSERT INTO candidate (election_id, candidate_name, candidate_description, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute([$electionId, $candidate[0], $candidate[1]]);
            }
            echo "✅ Test candidates created<br>";
        } else {
            echo "✅ Test election already exists<br>";
        }
        
        return true;
    } catch (Exception $e) {
        echo "❌ Error creating test data: " . $e->getMessage() . "<br>";
        return false;
    }
}

function testAPIResponse() {
    echo "<h3>Testing API Response...</h3>";
    
    // Test the elections API
    $apiUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/api/elections.php';
    
    // Use cURL to test the API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "API URL: $apiUrl<br>";
    echo "HTTP Response Code: $httpCode<br>";
    echo "Response: <pre>" . htmlspecialchars($response) . "</pre>";
    
    if ($httpCode == 200) {
        $data = json_decode($response, true);
        if ($data && isset($data['success']) && $data['success']) {
            echo "✅ API response successful<br>";
            if (isset($data['data']['ongoing'])) {
                echo "📊 Ongoing elections returned: " . count($data['data']['ongoing']) . "<br>";
            }
            if (isset($data['data']['upcoming'])) {
                echo "📊 Upcoming elections returned: " . count($data['data']['upcoming']) . "<br>";
            }
        } else {
            echo "❌ API returned error or invalid response<br>";
        }
    } else {
        echo "❌ API request failed with HTTP code: $httpCode<br>";
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>UVCE Voting System - Complete Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        button { padding: 10px 20px; margin: 10px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0056b3; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>UVCE Voting System - Complete Diagnostic</h1>
    
    <div class="section">
        <h2>1. Database Connection Test</h2>
        <?php $pdo = testDatabaseConnection(); ?>
    </div>
    
    <?php if ($pdo): ?>
    <div class="section">
        <h2>2. Session Status</h2>
        <?php $loggedIn = checkSessionStatus(); ?>
    </div>
    
    <div class="section">
        <h2>3. Database Tables Check</h2>
        <?php $tablesExist = checkTablesExist($pdo); ?>
    </div>
    
    <div class="section">
        <h2>4. Elections Data Check</h2>
        <?php $electionsExist = checkElectionsData($pdo); ?>
    </div>
    
    <div class="section">
        <h2>5. Quick Actions</h2>
        <form method="POST" style="display: inline;">
            <button type="submit" name="create_test_data">Create Test Data</button>
        </form>
        
        <form method="POST" style="display: inline;">
            <button type="submit" name="login_test_user">Login as Test User</button>
        </form>
        
        <a href="login.html" style="text-decoration: none;">
            <button type="button">Go to Login Page</button>
        </a>
        
        <a href="dashboard.html" style="text-decoration: none;">
            <button type="button">Go to Dashboard</button>
        </a>
    </div>
    
    <?php
    if (isset($_POST['create_test_data'])) {
        echo '<div class="section">';
        createTestData($pdo);
        echo '</div>';
    }
    
    if (isset($_POST['login_test_user'])) {
        echo '<div class="section">';
        $stmt = $pdo->prepare("SELECT * FROM voter WHERE usn = 'TEST001' AND is_active = 1");
        $stmt->execute();
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['voter_id'] = $user['voter_id'];
            $_SESSION['usn'] = $user['usn'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['logged_in'] = true;
            
            echo "✅ Logged in as test user: " . $user['name'] . "<br>";
            echo '<script>setTimeout(function(){ window.location.reload(); }, 1000);</script>';
        } else {
            echo "❌ Test user not found. Please create test data first.<br>";
        }
        echo '</div>';
    }
    ?>
    
    <?php if ($loggedIn): ?>
    <div class="section">
        <h2>6. API Response Test</h2>
        <?php testAPIResponse(); ?>
    </div>
    <?php endif; ?>
    
    <?php endif; ?>
    
    <div class="section">
        <h2>Debug Information</h2>
        <p><strong>Current Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
        <p><strong>Server:</strong> <?php echo $_SERVER['HTTP_HOST']; ?></p>
    </div>
</body>
</html>