<?php
// Create Test Data for UVCE Voting System

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config/database.php';

try {
    $pdo = getDBConnection();
    
    echo json_encode(['message' => 'Creating test data...']) . "\n";
    
    // Create test users
    $testUsers = [
        ['john.doe@uvce.edu', 'John Doe', '1UV19CS001', '9876543210', 8, 'CSE', 'student123'],
        ['jane.smith@uvce.edu', 'Jane Smith', '1UV19EC002', '9876543211', 6, 'ECE', 'student123'],
        ['bob.wilson@uvce.edu', 'Bob Wilson', '1UV19ME003', '9876543212', 4, 'ME', 'student123'],
        ['alice.brown@uvce.edu', 'Alice Brown', '1UV19CV004', '9876543213', 2, 'CV', 'student123']
    ];
    
    foreach ($testUsers as $user) {
        // Check if user already exists
        $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE email = ?");
        $stmt->execute([$user[0]]);
        
        if ($stmt->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO voter (email, name, usn, phone, semester, department, password_hash, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $user[0], $user[1], $user[2], $user[3], $user[4], $user[5],
                password_hash($user[6], PASSWORD_DEFAULT)
            ]);
            echo json_encode(['message' => "Created user: {$user[1]}"]) . "\n";
        } else {
            echo json_encode(['message' => "User already exists: {$user[1]}"]) . "\n";
        }
    }
    
    // Create test elections
    $testElections = [
        [
            'title' => 'Student Council Election 2024',
            'description' => 'Annual election for student council representatives',
            'start_date' => date('Y-m-d H:i:s', strtotime('-1 hour')),
            'end_date' => date('Y-m-d H:i:s', strtotime('+7 days')),
            'status' => 'ongoing'
        ],
        [
            'title' => 'Cultural Committee Election',
            'description' => 'Election for cultural committee head',
            'start_date' => date('Y-m-d H:i:s', strtotime('-2 hours')),
            'end_date' => date('Y-m-d H:i:s', strtotime('+5 days')),
            'status' => 'ongoing'
        ],
        [
            'title' => 'Sports Captain Election',
            'description' => 'Election for sports team captain',
            'start_date' => date('Y-m-d H:i:s', strtotime('+2 days')),
            'end_date' => date('Y-m-d H:i:s', strtotime('+9 days')),
            'status' => 'upcoming'
        ]
    ];
    
    foreach ($testElections as $election) {
        // Check if election already exists
        $stmt = $pdo->prepare("SELECT election_id FROM election WHERE title = ?");
        $stmt->execute([$election['title']]);
        
        if ($stmt->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO election (title, description, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $election['title'],
                $election['description'],
                $election['start_date'],
                $election['end_date'],
                $election['status']
            ]);
            $electionId = $pdo->lastInsertId();
            echo json_encode(['message' => "Created election: {$election['title']} (ID: $electionId)"]) . "\n";
            
            // Create candidates for this election
            $candidates = [];
            if ($election['title'] == 'Student Council Election 2024') {
                $candidates = [
                    ['Rahul Kumar', 'Experienced leader with vision for student welfare'],
                    ['Priya Sharma', 'Dedicated to improving campus facilities'],
                    ['Arjun Patel', 'Focus on academic and extracurricular balance']
                ];
            } elseif ($election['title'] == 'Cultural Committee Election') {
                $candidates = [
                    ['Sneha Reddy', 'Creative organizer with fresh ideas'],
                    ['Vikram Singh', 'Passionate about cultural events'],
                    ['Meera Nair', 'Experience in event management']
                ];
            } elseif ($election['title'] == 'Sports Captain Election') {
                $candidates = [
                    ['Rohit Sharma', 'Team player with leadership skills'],
                    ['Sakshi Gupta', 'Multi-sport athlete and motivator']
                ];
            }
            
            foreach ($candidates as $candidate) {
                $stmt = $pdo->prepare("INSERT INTO candidate (election_id, candidate_name, candidate_description, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute([$electionId, $candidate[0], $candidate[1]]);
                echo json_encode(['message' => "  - Created candidate: {$candidate[0]}"]) . "\n";
            }
        } else {
            echo json_encode(['message' => "Election already exists: {$election['title']}"]) . "\n";
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Test data creation completed successfully!']) . "\n";
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error creating test data: ' . $e->getMessage()]) . "\n";
}
?>