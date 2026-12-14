<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
    exit;
}

try {
    require_once 'config.php';
    
    // Handle both FormData and JSON input
    $input = [];
    
    // Check if data is sent as FormData (POST)
    if (!empty($_POST)) {
        $input = $_POST;
    } else {
        // Check if data is sent as JSON
        $json_input = json_decode(file_get_contents('php://input'), true);
        if ($json_input) {
            $input = $json_input;
        }
    }
    
    // Debug: Log received data
    error_log('Edit election - Received input: ' . print_r($input, true));
    
    // Validate required fields
    if (empty($input['election_id']) || empty($input['title']) || 
        empty($input['description']) || empty($input['start_date']) || 
        empty($input['end_date'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields: election_id, title, description, start_date, end_date',
            'received_fields' => array_keys($input)
        ]);
        exit;
    }
    
    $election_id = (int)$input['election_id'];
    $election_name = trim($input['title']); // Frontend sends 'title', database expects 'election_name'
    $description = trim($input['description']);
    $start_date = $input['start_date'];
    $end_date = $input['end_date'];
    
    // Validate dates
    if (strtotime($start_date) >= strtotime($end_date)) {
        echo json_encode([
            'success' => false, 
            'message' => 'End date must be after start date'
        ]);
        exit;
    }
    
    // Check if election exists
    $checkQuery = "SELECT election_id FROM election WHERE election_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('i', $election_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Election not found'
        ]);
        exit;
    }
    
    // Check if another election with same name exists (excluding current election)
    $duplicateCheck = "SELECT election_id FROM election WHERE election_name = ? AND election_id != ?";
    $duplicateStmt = $conn->prepare($duplicateCheck);
    $duplicateStmt->bind_param('si', $election_name, $election_id);
    $duplicateStmt->execute();
    $duplicateResult = $duplicateStmt->get_result();
    
    if ($duplicateResult->num_rows > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'An election with this name already exists'
        ]);
        exit;
    }
    
    // Calculate status based on dates
    $currentDateTime = date('Y-m-d H:i:s');
    $status = 'upcoming';
    if ($currentDateTime >= $start_date && $currentDateTime <= $end_date) {
        $status = 'ongoing';
    } elseif ($currentDateTime > $end_date) {
        $status = 'completed';
    }
    
    // Update election
    $updateQuery = "UPDATE election SET 
                    election_name = ?, 
                    description = ?, 
                    start_date = ?, 
                    end_date = ?, 
                    status = ?,
                    updated_at = CURRENT_TIMESTAMP 
                    WHERE election_id = ?";
    
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param('sssssi', $election_name, $description, $start_date, $end_date, $status, $election_id);
    
    if ($updateStmt->execute()) {
        if ($updateStmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Election updated successfully',
                'election' => [
                    'id' => $election_id,
                    'election_id' => $election_id,
                    'title' => $election_name,
                    'election_name' => $election_name,
                    'description' => $description,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'status' => $status
                ]
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'No changes were made to the election',
                'election' => [
                    'id' => $election_id,
                    'title' => $election_name,
                    'description' => $description,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'status' => $status
                ]
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update election: ' . $conn->error
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating election: ' . $e->getMessage()
    ]);
}

$conn->close();
?>