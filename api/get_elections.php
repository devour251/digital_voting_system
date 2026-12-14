<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Set timezone and get current date and time
    date_default_timezone_set('Asia/Kolkata'); // Set timezone (adjust as needed)
    $current_time = date('Y-m-d H:i:s');
    
    // Update election status based on current time (fixed logic)
    $pdo->exec("UPDATE election SET status = 'completed' WHERE end_date < '$current_time'");
    $pdo->exec("UPDATE election SET status = 'ongoing' WHERE start_date <= '$current_time' AND end_date >= '$current_time' AND status != 'completed'");
    $pdo->exec("UPDATE election SET status = 'upcoming' WHERE start_date > '$current_time'");
    
    // Get all elections with their status
    $stmt = $pdo->prepare("
        SELECT 
            election_id as id,
            election_name as title,
            description,
            start_date,
            end_date,
            status,
            created_at
        FROM election 
        ORDER BY 
            CASE status 
                WHEN 'ongoing' THEN 1 
                WHEN 'upcoming' THEN 2 
                WHEN 'completed' THEN 3 
            END,
            start_date ASC
    ");
    
    $stmt->execute();
    $elections = $stmt->fetchAll();
    
    // Format the elections data
    $formatted_elections = [];
    foreach ($elections as $election) {
        $formatted_elections[] = [
            'id' => (int)$election['id'],
            'title' => $election['title'],
            'description' => $election['description'] ?: 'No description available',
            'start_date' => $election['start_date'],
            'end_date' => $election['end_date'],
            'status' => $election['status'],
            'created_at' => $election['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'elections' => $formatted_elections
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>