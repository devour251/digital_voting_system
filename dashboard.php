<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UVCE Voting System - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }

        .user-info {
            background: #f8f9ff;
            padding: 15px;
            margin: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: white;
            font-size: 20px;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-item:hover,
        .nav-item.active {
            background: #667eea;
            color: white;
        }

        .nav-item i {
            margin-right: 10px;
            width: 20px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .content-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .content-section {
            display: none;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .content-section.active {
            display: block;
        }

        /* Elections Grid */
        .section-subtitle {
            color: #667eea;
            margin: 20px 0 15px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .election-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .election-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .election-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .election-header h4 {
            color: #333;
            font-size: 18px;
        }

        .election-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-ongoing {
            background: #e8f5e8;
            color: #28a745;
        }

        .status-upcoming {
            background: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .election-description {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .election-dates {
            margin-bottom: 15px;
        }

        .date-info {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            color: #777;
            font-size: 14px;
        }

        .date-info i {
            margin-right: 8px;
            color: #667eea;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-outline-primary {
            background: transparent;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-outline-primary:hover {
            background: #667eea;
            color: white;
        }

        /* Loading and Messages */
        .loading-spinner {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }

        .loading-spinner i {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .no-elections {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-elections i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 20px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
        }

        .candidate-option {
            margin-bottom: 15px;
        }

        .candidate-card {
            display: block;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .candidate-option input[type="radio"]:checked + .candidate-card {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .candidate-option input[type="radio"] {
            display: none;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo">🗳️ UVCE Voting</div>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div style="font-weight: 600; color: #333;" id="userName">Loading...</div>
                <div style="font-size: 12px; color: #666;" id="userUSN">Loading...</div>
            </div>
            
            <div class="nav-menu">
                <div class="nav-item active" data-section="elections">
                    <i class="fas fa-vote-yea"></i>
                    Elections
                </div>
                <div class="nav-item" data-section="results">
                    <i class="fas fa-chart-bar"></i>
                    Results
                </div>
                <div class="nav-item" data-section="feedback">
                    <i class="fas fa-comment"></i>
                    Feedback
                </div>
                <div class="nav-item" data-section="profile">
                    <i class="fas fa-user-circle"></i>
                    Profile
                </div>
                <div class="nav-item" id="logoutBtn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-header">
                <h1 id="pageTitle">Ongoing Elections</h1>
                <p id="pageSubtitle">Cast your vote in ongoing elections</p>
            </div>

            <!-- Elections Section -->
            <div id="elections" class="content-section active">
                <div id="electionsGrid">
                    <div class="loading-spinner">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Loading elections...</p>
                    </div>
                </div>
            </div>

            <!-- Results Section -->
            <div id="results" class="content-section">
                <div id="resultsContainer">
                    <p>Loading results...</p>
                </div>
            </div>

            <!-- Feedback Section -->
            <div id="feedback" class="content-section">
                <h3>Share Your Feedback</h3>
                <form id="feedbackForm">
                    <div style="margin-bottom: 15px;">
                        <label for="feedbackText">Your feedback:</label>
                        <textarea id="feedbackText" rows="5" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" placeholder="Share your thoughts about the voting system..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Feedback</button>
                </form>
            </div>

            <!-- Profile Section -->
            <div id="profile" class="content-section">
                <div id="profileContainer">
                    <p>Loading profile...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Vote Modal -->
    <div id="voteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="voteModalTitle">Vote</h2>
                <span onclick="closeVoteModal()" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <div class="modal-body" id="voteModalBody">
                Loading...
            </div>
        </div>
    </div>

    <script src="scripts/dashboard-working.js"></script>
</body>
</html>