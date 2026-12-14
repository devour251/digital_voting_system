<?php
// Test database connection and basic functionality
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>UVCE Voting System - Database Test</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }";
echo ".container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo ".success { color: #28a745; background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0; }";
echo ".error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 4px; margin: 10px 0; }";
echo ".info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 4px; margin: 10px 0; }";
echo "table { width: 100%; border-collapse: collapse; margin: 20px 0; }";
echo "th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }";
echo "th { background-color: #f2f2f2; }";
echo "</style></head><body>";
echo "<div class='container'>";
echo "<h1>🗳️ UVCE Voting System - Database Test</h1>";

try {
    // Test database connection
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception("Database connection failed");
    }
    
    echo "<div class='success'>✅ Database connection successful!</div>";
    
    // Test if tables exist
    $tables = ['voter', 'admin', 'election', 'candidate', 'votes', 'feedback'];
    echo "<h2>📊 Table Status Check</h2>";
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<div class='success'>✅ Table '$table' exists with {$result['count']} records</div>";
        } catch (Exception $e) {
            echo "<div class='error'>❌ Table '$table' not found or error: " . $e->getMessage() . "</div>";
        }
    }
    
    // Test if views exist
    $views = ['election_results_view', 'candidate_performance_view', 'department_participation_view', 'feedback_summary_view'];
    echo "<h2>👁️ View Status Check</h2>";
    
    foreach ($views as $view) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $view");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<div class='success'>✅ View '$view' exists with {$result['count']} records</div>";
        } catch (Exception $e) {
            echo "<div class='error'>❌ View '$view' not found or error: " . $e->getMessage() . "</div>";
        }
    }
    
    // Test admin accounts
    echo "<h2>👤 Admin Account Check</h2>";
    $stmt = $pdo->query("SELECT admin_id, admin_name, admin_email, role, is_active FROM admin");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($admins) > 0) {
        echo "<div class='success'>✅ Found " . count($admins) . " admin account(s)</div>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Active</th></tr>";
        foreach ($admins as $admin) {
            $status = $admin['is_active'] ? '✅ Active' : '❌ Inactive';
            echo "<tr>";
            echo "<td>{$admin['admin_id']}</td>";
            echo "<td>{$admin['admin_name']}</td>";
            echo "<td>{$admin['admin_email']}</td>";
            echo "<td>{$admin['role']}</td>";
            echo "<td>$status</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='error'>❌ No admin accounts found. Please run the database creation script.</div>";
    }
    
    // Test functions
    echo "<h2>🔧 Function Tests</h2>";
    
    // Test validation functions
    if (validateEmail('test@example.com')) {
        echo "<div class='success'>✅ Email validation function works</div>";
    } else {
        echo "<div class='error'>❌ Email validation function failed</div>";
    }
    
    if (validateUSN('1UV21CS001ABCD')) {
        echo "<div class='success'>✅ USN validation function works</div>";
    } else {
        echo "<div class='error'>❌ USN validation function failed</div>";
    }
    
    if (validatePhone('9876543210')) {
        echo "<div class='success'>✅ Phone validation function works</div>";
    } else {
        echo "<div class='error'>❌ Phone validation function failed</div>";
    }
    
    // Test password hashing
    $testPassword = 'testpassword123';
    $hashedPassword = hashPassword($testPassword);
    if (verifyPassword($testPassword, $hashedPassword)) {
        echo "<div class='success'>✅ Password hashing and verification works</div>";
    } else {
        echo "<div class='error'>❌ Password hashing or verification failed</div>";
    }
    
    // Test system stats function
    echo "<h2>📈 System Statistics</h2>";
    try {
        $stats = getSystemStats($pdo);
        echo "<table>";
        echo "<tr><th>Metric</th><th>Value</th></tr>";
        echo "<tr><td>Total Voters</td><td>{$stats['total_voters']}</td></tr>";
        echo "<tr><td>Active Elections</td><td>{$stats['active_elections']}</td></tr>";
        echo "<tr><td>Total Votes</td><td>{$stats['total_votes']}</td></tr>";
        echo "<tr><td>Average Feedback Rating</td><td>{$stats['avg_feedback_rating']}</td></tr>";
        echo "<tr><td>Voter Turnout %</td><td>{$stats['voter_turnout']}%</td></tr>";
        echo "</table>";
        echo "<div class='success'>✅ System statistics function works</div>";
    } catch (Exception $e) {
        echo "<div class='error'>❌ System statistics function failed: " . $e->getMessage() . "</div>";
    }
    
    // Test department participation view
    echo "<h2>🏢 Department Participation</h2>";
    try {
        $deptStats = getDepartmentParticipation($pdo);
        if (count($deptStats) > 0) {
            echo "<table>";
            echo "<tr><th>Department</th><th>Total Students</th><th>Students Voted</th><th>Participation Rate</th><th>Candidates</th></tr>";
            foreach ($deptStats as $dept) {
                echo "<tr>";
                echo "<td>{$dept['department']}</td>";
                echo "<td>{$dept['total_students']}</td>";
                echo "<td>{$dept['students_voted']}</td>";
                echo "<td>{$dept['participation_rate']}%</td>";
                echo "<td>{$dept['students_as_candidates']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<div class='info'>ℹ️ No department data available yet.</div>";
        }
        echo "<div class='success'>✅ Department participation view works</div>";
    } catch (Exception $e) {
        echo "<div class='error'>❌ Department participation view failed: " . $e->getMessage() . "</div>";
    }
    
    echo "<h2>🚀 Next Steps</h2>";
    echo "<div class='info'>";
    echo "<strong>Your database setup is ready!</strong><br><br>";
    echo "<strong>Default Admin Credentials:</strong><br>";
    echo "• Email: admin@uvce.ac.in<br>";
    echo "• Password: password<br><br>";
    echo "<strong>Test the authentication:</strong><br>";
    echo "• <a href='../signup.html'>Student Signup</a><br>";
    echo "• <a href='../login.html'>Student Login</a><br>";
    echo "• <a href='../admin-login.html'>Admin Login</a><br>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Critical Error: " . $e->getMessage() . "</div>";
    echo "<div class='info'>";
    echo "<strong>Troubleshooting:</strong><br>";
    echo "1. Make sure XAMPP MySQL is running<br>";
    echo "2. Check database credentials in config/database.php<br>";
    echo "3. Run the database creation script: create_database_v2.sql<br>";
    echo "4. Ensure database 'uvce_voting_system' exists<br>";
    echo "</div>";
}

echo "</div></body></html>";
?>