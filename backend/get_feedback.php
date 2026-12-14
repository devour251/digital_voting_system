<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    require_once 'config.php';
    
    // Get optional filters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
    
    // Build query with optional filters
    $query = "SELECT * FROM feedback";
    $conditions = [];
    $params = [];
    $types = '';
    
    if ($category && $category !== 'all') {
        $conditions[] = "category = ?";
        $params[] = $category;
        $types .= 's';
    }
    
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(' AND ', $conditions);
    }
    
    $query .= " ORDER BY submitted_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $feedback = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Format the submitted date
            $row['submitted_at_formatted'] = date('M d, Y \\a\\t h:i A', strtotime($row['submitted_at']));
            $row['time_ago'] = timeAgo($row['submitted_at']);
            $feedback[] = $row;
        }
    }
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM feedback";
    if (!empty($conditions)) {
        $countQuery .= " WHERE " . implode(' AND ', array_slice($conditions, 0, -2)); // Remove limit/offset conditions
        $countStmt = $conn->prepare($countQuery);
        if (count($params) > 2) { // If we have params other than limit/offset
            $countStmt->bind_param(substr($types, 0, -2), ...array_slice($params, 0, -2));
        }
        $countStmt->execute();
        $countResult = $countStmt->get_result();
    } else {
        $countResult = $conn->query($countQuery);
    }
    
    $totalCount = $countResult->fetch_assoc()['total'];
    
    echo json_encode([
        'success' => true,
        'feedback' => $feedback,
        'count' => count($feedback),
        'total' => (int)$totalCount,
        'has_more' => ($offset + $limit) < $totalCount
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching feedback: ' . $e->getMessage(),
        'feedback' => []
    ]);
}

// Helper function to calculate time ago
function timeAgo($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

$conn->close();
?>