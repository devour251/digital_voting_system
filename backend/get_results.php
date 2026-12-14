<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "uvce_voting_system";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get completed elections with results
    $stmt = $conn->prepare("SELECT * FROM election WHERE end_date < NOW() ORDER BY end_date DESC");
    $stmt->execute();
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $results = [];
    
    foreach ($elections as $election) {
        // Get candidates with vote counts for this election
        $stmt = $conn->prepare("SELECT * FROM candidate WHERE election_id = ? ORDER BY vote_count DESC, name ASC");
        $stmt->execute([$election['id']]);
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $election['candidates'] = $candidates;
        $results[] = $election;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $results
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn = null;
?>