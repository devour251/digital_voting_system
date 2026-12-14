<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.html');
    exit;
}

// Get user information
$user_name = $_SESSION['user_name'] ?? 'Student';
$user_usn = $_SESSION['user_usn'] ?? 'USN';
$user_email = $_SESSION['user_email'] ?? '';
$user_department = $_SESSION['user_department'] ?? '';
$user_phone = $_SESSION['user_phone'] ?? '';

// Fetch ongoing elections
$elections_query = "SELECT *, 
    CASE 
        WHEN NOW() < start_date THEN 'upcoming'
        WHEN NOW() BETWEEN start_date AND end_date THEN 'ongoing'
        WHEN NOW() > end_date THEN 'completed'
        ELSE 'upcoming'
    END as current_status
    FROM election 
    WHERE NOW() BETWEEN start_date AND end_date 
    ORDER BY created_at DESC";
$elections_result = $conn->query($elections_query);

// Fetch user's votes to check what they've already voted for
$user_votes_query = "SELECT election_id FROM votes WHERE voter_id = ?";
$user_votes_stmt = $conn->prepare($user_votes_query);
$user_votes_stmt->bind_param("i", $_SESSION['user_id']);
$user_votes_stmt->execute();
$user_votes_result = $user_votes_stmt->get_result();

$voted_elections = [];
while ($vote = $user_votes_result->fetch_assoc()) {
    $voted_elections[] = $vote['election_id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - UVCE Voting</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .election-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e1e5e9;
        }
        .election-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 16px;
        }
        .election-title {
            font-size: 20px;
            font-weight: 600;
            color: #2d3748;
            margin: 0;
        }
        .election-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-ongoing {
            background: #e6fffa;
            color: #00a693;
        }
        .status-voted {
            background: #e6f6ff;
            color: #0066cc;
        }
        .election-description {
            color: #718096;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .candidate-card {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .candidate-card:hover {
            border-color: #4299e1;
            background: #f7fafc;
        }
        .candidate-card.selected {
            border-color: #4299e1;
            background: #ebf8ff;
        }
        .candidate-name {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 8px;
        }
        .candidate-info {
            color: #718096;
            font-size: 14px;
        }
        .vote-button {
            background: #4299e1;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }
        .vote-button:hover {
            background: #3182ce;
        }
        .vote-button:disabled {
            background: #a0aec0;
            cursor: not-allowed;
        }
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        .message.success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        .message.error {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #feb2b2;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-university"></i>
                    <span>UVCE Voting</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="#elections" class="nav-item active" data-section="elections">
                    <i class="fas fa-vote-yea"></i>
                    <span>Elections</span>
                </a>
                <a href="#results" class="nav-item" data-section="results">
                    <i class="fas fa-chart-bar"></i>
                    <span>Results</span>
                </a>
                <a href="#feedback" class="nav-item" data-section="feedback">
                    <i class="fas fa-comment-alt"></i>
                    <span>Feedback</span>
                </a>
                <a href="#profile" class="nav-item" data-section="profile">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <button class="logout-btn" onclick="logout()">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </button>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header">
                <div class="header-left">
                    <h1 id="pageTitle">Ongoing Elections</h1>
                    <p id="pageSubtitle">Cast your vote in ongoing elections</p>
                </div>
                <div class="header-right">
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="user-details">
                            <span class="user-name" id="userName"><?php echo htmlspecialchars($user_name); ?></span>
                            <span class="user-usn" id="userUSN"><?php echo htmlspecialchars($user_usn); ?></span>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Elections Section -->
            <section id="elections" class="content-section active">
                <div class="elections-grid" id="electionsGrid">
                    <?php if ($elections_result->num_rows > 0): ?>
                        <?php while ($election = $elections_result->fetch_assoc()): ?>
                            <?php 
                            $election_id = $election['id'];
                            $has_voted = in_array($election_id, $voted_elections);
                            
                            // Get candidates for this election
                            $candidates_query = "SELECT * FROM candidates WHERE election_id = ? ORDER BY name ASC";
                            $candidates_stmt = $conn->prepare($candidates_query);
                            $candidates_stmt->bind_param("i", $election_id);
                            $candidates_stmt->execute();
                            $candidates_result = $candidates_stmt->get_result();
                            ?>
                            
                            <div class="election-card">
                                <div class="election-header">
                                    <h3 class="election-title"><?php echo htmlspecialchars($election['title']); ?></h3>
                                    <span class="election-status <?php echo $has_voted ? 'status-voted' : 'status-ongoing'; ?>">
                                        <?php echo $has_voted ? 'Voted' : 'Ongoing'; ?>
                                    </span>
                                </div>
                                
                                <p class="election-description">
                                    <?php echo htmlspecialchars($election['description']); ?>
                                </p>
                                
                                <?php if (!$has_voted): ?>
                                    <form class="vote-form" data-election-id="<?php echo $election_id; ?>">
                                        <div class="candidates-grid">
                                            <?php while ($candidate = $candidates_result->fetch_assoc()): ?>
                                                <div class="candidate-card" onclick="selectCandidate(this, <?php echo $candidate['id']; ?>)">
                                                    <input type="radio" name="candidate_<?php echo $election_id; ?>" value="<?php echo $candidate['id']; ?>" style="display: none;">
                                                    <div class="candidate-name"><?php echo htmlspecialchars($candidate['name']); ?></div>
                                                    <div class="candidate-info">
                                                        <?php echo htmlspecialchars($candidate['party'] ?? 'Independent'); ?>
                                                    </div>
                                                </div>
                                            <?php endwhile; ?>
                                        </div>
                                        
                                        <button type="submit" class="vote-button" disabled>
                                            <i class="fas fa-vote-yea"></i> Cast Vote
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="message success">
                                        <i class="fas fa-check-circle"></i>
                                        You have already voted in this election.
                                    </div>
                                    
                                    <div class="candidates-grid">
                                        <?php 
                                        // Reset result for display
                                        $candidates_stmt->execute();
                                        $candidates_result = $candidates_stmt->get_result();
                                        while ($candidate = $candidates_result->fetch_assoc()): 
                                        ?>
                                            <div class="candidate-card" style="opacity: 0.7;">
                                                <div class="candidate-name"><?php echo htmlspecialchars($candidate['name']); ?></div>
                                                <div class="candidate-info">
                                                    <?php echo htmlspecialchars($candidate['party'] ?? 'Independent'); ?>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-elections">
                            <i class="fas fa-vote-yea"></i>
                            <h3>No Active Elections</h3>
                            <p>There are currently no active elections. Check back later or contact your administrator.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
            
            <!-- Results Section -->
            <section id="results" class="content-section">
                <div class="results-container" id="resultsContainer">
                    <div class="no-results">
                        <i class="fas fa-chart-bar"></i>
                        <h3>No Results Available</h3>
                        <p>Election results will be displayed here once elections are completed.</p>
                    </div>
                </div>
            </section>
            
            <!-- Feedback Section -->
            <section id="feedback" class="content-section">
                <div class="feedback-container">
                    <div class="feedback-card">
                        <h3>Provide Feedback</h3>
                        <p>Your feedback helps us improve the voting experience</p>
                        <form class="feedback-form">
                            <div class="form-group">
                                <label for="feedbackType">Feedback Type</label>
                                <select id="feedbackType" required>
                                    <option value="">Select feedback type</option>
                                    <option value="voting_process">Voting Process</option>
                                    <option value="candidates">Candidates</option>
                                    <option value="system">System/Technical</option>
                                    <option value="general">General Suggestions</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="feedbackText">Your Feedback</label>
                                <textarea id="feedbackText" rows="5" placeholder="Share your thoughts..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i>
                                Submit Feedback
                            </button>
                        </form>
                    </div>
                </div>
            </section>
            
            <!-- Profile Section -->
            <section id="profile" class="content-section">
                <div class="profile-container">
                    <div class="profile-card">
                        <h3>Profile Information</h3>
                        <div class="profile-info" id="profileInfo">
                            <div class="info-group">
                                <label>Name</label>
                                <span id="profileName"><?php echo htmlspecialchars($user_name); ?></span>
                            </div>
                            <div class="info-group">
                                <label>USN</label>
                                <span id="profileUSN"><?php echo htmlspecialchars($user_usn); ?></span>
                            </div>
                            <div class="info-group">
                                <label>Email</label>
                                <span id="profileEmail"><?php echo htmlspecialchars($user_email); ?></span>
                            </div>
                            <div class="info-group">
                                <label>Department</label>
                                <span id="profileDepartment"><?php echo htmlspecialchars($user_department); ?></span>
                            </div>
                            <div class="info-group">
                                <label>Phone</label>
                                <span id="profilePhone"><?php echo htmlspecialchars($user_phone); ?></span>
                            </div>
                        </div>
                        <button class="btn btn-secondary" onclick="editProfile()">
                            <i class="fas fa-edit"></i>
                            Edit Profile
                        </button>
                    </div>
                </div>
            </section>
        </main>
    </div>
    
    <script src="scripts/dashboard.js"></script>
</body>
</html>