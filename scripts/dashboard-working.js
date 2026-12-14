// Global variables
let currentElectionId = null;
let userData = null;

// Initialize dashboard when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in (using your auth.js localStorage)
    checkAuthentication();
    loadUserInfo();
    loadElections();
    setupNavigation();
    setupFeedbackForm();
    setupLogout();
});

// Check authentication using localStorage (set by your auth.js)
function checkAuthentication() {
    const userType = localStorage.getItem('userType');
    const userId = localStorage.getItem('userId');
    const userName = localStorage.getItem('userName');
    
    console.log('Auth check:', { userType, userId, userName }); // Debug log
    
    if (userType !== 'voter' || !userId || !userName) {
        // User not logged in, redirect to login
        console.log('User not authenticated, redirecting to login');
        window.location.href = 'login.html';
        return;
    }
}

// Load user information from localStorage (set by your auth.js)
function loadUserInfo() {
    const userName = localStorage.getItem('userName') || localStorage.getItem('userFirstName') || 'Student';
    const userUSN = localStorage.getItem('userUSN') || localStorage.getItem('usn') || localStorage.getItem('userEmail') || 'N/A';
    
    // Update header display if elements exist
    const userNameElement = document.getElementById('userName');
    const userUSNElement = document.getElementById('userUSN');
    
    if (userNameElement) userNameElement.textContent = userName;
    if (userUSNElement) userUSNElement.textContent = userUSN;
    
    console.log('User info loaded:', { userName, userUSN }); // Debug log
}

// Setup logout functionality
function setupLogout() {
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Clear localStorage
            localStorage.removeItem('userName');
            localStorage.removeItem('userUSN');
            localStorage.removeItem('userEmail');
            localStorage.removeItem('userDepartment');
            localStorage.removeItem('userId');
            localStorage.removeItem('userType');
            
            // Redirect to home page
            window.location.href = 'index.html';
        });
    }
}

// Setup navigation
function setupNavigation() {
    const navItems = document.querySelectorAll('.nav-item');
    const sections = document.querySelectorAll('.content-section');
    
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all nav items
            navItems.forEach(nav => nav.classList.remove('active'));
            
            // Add active class to clicked item
            this.classList.add('active');
            
            // Hide all sections
            sections.forEach(section => section.classList.remove('active'));
            
            // Show target section
            const targetSection = this.getAttribute('data-section');
            const section = document.getElementById(targetSection);
            if (section) {
                section.classList.add('active');
                
                // Update page title
                updatePageTitle(targetSection);
                
                // Load section-specific data
                loadSectionData(targetSection);
            }
        });
    });
}

// Update page title based on section
function updatePageTitle(section) {
    const titles = {
        'elections': 'Ongoing Elections',
        'results': 'Election Results',
        'feedback': 'Provide Feedback',
        'profile': 'Your Profile'
    };
    
    const subtitles = {
        'elections': 'Cast your vote in ongoing elections',
        'results': 'View completed election results',
        'feedback': 'Share your thoughts and suggestions',
        'profile': 'View and manage your profile information'
    };
    
    const titleElement = document.getElementById('pageTitle');
    const subtitleElement = document.getElementById('pageSubtitle');
    
    if (titleElement) titleElement.textContent = titles[section] || 'Dashboard';
    if (subtitleElement) subtitleElement.textContent = subtitles[section] || 'Welcome to your dashboard';
}

// Load section-specific data
function loadSectionData(section) {
    switch(section) {
        case 'results':
            loadResults();
            break;
        case 'profile':
            loadProfile();
            break;
        // Elections are loaded on page load, feedback doesn't need additional loading
    }
}

// Load elections - FIXED VERSION
function loadElections() {
    const container = document.getElementById('electionsGrid');
    
    // Show loading
    if (container) {
        container.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Loading elections...</p>
            </div>
        `;
    }
    
    console.log('Fetching elections from api/get_elections.php'); // Debug log
    
    fetch('api/get_elections.php')
        .then(response => {
            console.log('Response status:', response.status); // Debug log
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Elections API Response:', data); // Debug log
            
            if (data.success && data.elections) {
                if (data.elections.length === 0) {
                    showNoElections();
                } else {
                    displayElections(data.elections);
                }
            } else {
                console.error('API returned success=false or no elections array:', data);
                showNoElections();
            }
        })
        .catch(error => {
            console.error('Error loading elections:', error);
            showElectionError();
        });
}

// Show no elections message
function showNoElections() {
    const container = document.getElementById('electionsGrid');
    if (container) {
        container.innerHTML = `
            <div class="no-elections">
                <i class="fas fa-vote-yea"></i>
                <h3>No Active Elections</h3>
                <p>There are currently no active elections. Check back later or contact your administrator.</p>
            </div>
        `;
    }
}

// Show election loading error
function showElectionError() {
    const container = document.getElementById('electionsGrid');
    if (container) {
        container.innerHTML = `
            <div class="no-elections">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Loading Elections</h3>
                <p>There was an error loading elections. Please try again later.</p>
                <button class="btn btn-primary" onclick="loadElections()">Retry</button>
            </div>
        `;
    }
}

// Calculate election status based on current time (client-side backup)
function calculateElectionStatus(election) {
    const now = new Date();
    const startDate = new Date(election.start_date);
    const endDate = new Date(election.end_date);
    
    if (now < startDate) {
        return 'upcoming';
    } else if (now >= startDate && now <= endDate) {
        return 'ongoing';
    } else {
        return 'completed';
    }
}

// Display elections - FIXED VERSION
function displayElections(elections) {
    const container = document.getElementById('electionsGrid');
    
    if (!elections || elections.length === 0) {
        showNoElections();
        return;
    }
    
    // Update status client-side for real-time accuracy
    elections.forEach(election => {
        const calculatedStatus = calculateElectionStatus(election);
        election.status = calculatedStatus; // Override backend status with real-time calculation
    });
    
    // Organize elections by status
    const ongoing = elections.filter(election => election.status === 'ongoing');
    const upcoming = elections.filter(election => election.status === 'upcoming');
    const completed = elections.filter(election => election.status === 'completed');
    
    let html = '';
    
    // Display ongoing elections
    if (ongoing.length > 0) {
        html += '<h3 class="section-subtitle">🔴 Ongoing Elections</h3>';
        ongoing.forEach(election => {
            html += createElectionCard(election, 'ongoing');
        });
    }
    
    // Display upcoming elections
    if (upcoming.length > 0) {
        html += '<h3 class="section-subtitle">⏰ Upcoming Elections</h3>';
        upcoming.forEach(election => {
            html += createElectionCard(election, 'upcoming');
        });
    }
    
    // Display completed elections (in results section)
    if (completed.length > 0) {
        html += '<h3 class="section-subtitle">✅ Recently Completed</h3>';
        completed.forEach(election => {
            html += createElectionCard(election, 'completed');
        });
    }
    
    if (html === '') {
        showNoElections();
    } else {
        container.innerHTML = html;
    }
}

// Create election card HTML - IMPROVED VERSION
function createElectionCard(election, statusOverride = null) {
    // Use client-side calculated status for real-time accuracy
    const realTimeStatus = statusOverride || calculateElectionStatus(election);
    
    const startDate = new Date(election.start_date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    const endDate = new Date(election.end_date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    let statusClass, statusIcon, statusText, actionButton;
    
    switch(realTimeStatus) {
        case 'ongoing':
            statusClass = 'status-ongoing';
            statusIcon = 'fa-play-circle';
            statusText = 'Ongoing';
            actionButton = `
                <button class="btn btn-primary" onclick="openVoteModal(${election.id})">
                    <i class="fas fa-vote-yea"></i>
                    Vote Now
                </button>
            `;
            break;
        case 'upcoming':
            statusClass = 'status-upcoming';
            statusIcon = 'fa-clock';
            statusText = 'Upcoming';
            actionButton = `
                <button class="btn btn-secondary" disabled>
                    <i class="fas fa-clock"></i>
                    Not Started
                </button>
            `;
            break;
        case 'completed':
            statusClass = 'status-completed';
            statusIcon = 'fa-check-circle';
            statusText = 'Completed';
            actionButton = `
                <button class="btn btn-outline-primary" onclick="viewResults(${election.id})">
                    <i class="fas fa-chart-bar"></i>
                    View Results
                </button>
            `;
            break;
        default:
            statusClass = 'status-upcoming';
            statusIcon = 'fa-question-circle';
            statusText = 'Unknown';
            actionButton = '';
    }
    
    return `
        <div class="election-card">
            <div class="election-header">
                <h4>${election.title}</h4>
                <span class="election-status ${statusClass}">
                    <i class="fas ${statusIcon}"></i>
                    ${statusText}
                </span>
            </div>
            <p class="election-description">${election.description || 'No description available.'}</p>
            <div class="election-dates">
                <div class="date-info">
                    <i class="fas fa-calendar-alt"></i>
                    <span><strong>Start:</strong> ${startDate}</span>
                </div>
                <div class="date-info">
                    <i class="fas fa-calendar-alt"></i>
                    <span><strong>End:</strong> ${endDate}</span>
                </div>
            </div>
            <div class="election-actions">
                ${actionButton}
            </div>
        </div>
    `;
}

// Open vote modal - FIXED VERSION
function openVoteModal(electionId) {
    currentElectionId = electionId;
    const modal = document.getElementById('voteModal');
    const modalBody = document.getElementById('voteModalBody');
    
    if (!modal || !modalBody) {
        alert('Voting interface not available. Please refresh the page.');
        return;
    }
    
    // Show loading
    modalBody.innerHTML = `
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading candidates...</p>
        </div>
    `;
    
    modal.style.display = 'block';
    
    // Check if user has already voted
    const userId = localStorage.getItem('userId');
    
    fetch(`api/check_vote_status.php?user_id=${userId}&election_id=${electionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.has_voted) {
                modalBody.innerHTML = `
                    <div class="already-voted">
                        <i class="fas fa-check-circle"></i>
                        <h3>Already Voted</h3>
                        <p>You have already cast your vote for: <strong>${data.voted_for.candidate_name}</strong></p>
                        <p>Thank you for participating in this election!</p>
                    </div>
                `;
                return;
            }
            
            // Load candidates if not voted
            return fetch(`api/get_candidates.php?election_id=${electionId}`);
        })
        .then(response => {
            if (response) return response.json();
        })
        .then(data => {
            if (data && data.success) {
                displayCandidates(data);
            } else if (data) {
                modalBody.innerHTML = `
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>${data.error || 'Unable to load candidates'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading vote data:', error);
            modalBody.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Error loading voting information. Please try again.</p>
                </div>
            `;
        });
}

// Display candidates in modal - FIXED VERSION
function displayCandidates(data) {
    const { election, candidates } = data;
    const modalTitle = document.getElementById('voteModalTitle');
    const modalBody = document.getElementById('voteModalBody');
    
    if (modalTitle) {
        modalTitle.textContent = `Vote for: ${election.title}`;
    }
    
    if (!candidates || candidates.length === 0) {
        modalBody.innerHTML = `
            <div class="no-candidates">
                <i class="fas fa-users"></i>
                <p>No candidates found for this election.</p>
            </div>
        `;
        return;
    }
    
    let html = '<form id="voteForm">';
    
    candidates.forEach(candidate => {
        html += `
            <div class="candidate-option">
                <input type="radio" id="candidate-${candidate.id}" name="candidate" value="${candidate.id}" required>
                <label for="candidate-${candidate.id}" class="candidate-card">
                    <div class="candidate-info">
                        <h4>${candidate.name}</h4>
                        ${candidate.department ? `<p class="candidate-department">${candidate.department} - Year ${candidate.year_of_study}</p>` : ''}
                        ${candidate.manifesto ? `<p class="candidate-manifesto">${candidate.manifesto}</p>` : ''}
                    </div>
                </label>
            </div>
        `;
    });
    
    html += `
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeVoteModal()">Cancel</button>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-vote-yea"></i>
                Cast Vote
            </button>
        </div>
    </form>`;
    
    modalBody.innerHTML = html;
    
    // Setup form submission
    const voteForm = document.getElementById('voteForm');
    if (voteForm) {
        voteForm.addEventListener('submit', submitVote);
    }
}

// Submit vote - FIXED VERSION
function submitVote(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const candidateId = formData.get('candidate');
    const userId = localStorage.getItem('userId');
    
    if (!candidateId) {
        alert('Please select a candidate before voting.');
        return;
    }
    
    // Show loading
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    submitBtn.disabled = true;
    
    // Submit vote
    fetch('api/vote.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            user_id: parseInt(userId),
            election_id: currentElectionId,
            candidate_id: parseInt(candidateId)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            document.getElementById('voteModalBody').innerHTML = `
                <div class="vote-success">
                    <i class="fas fa-check-circle"></i>
                    <h3>Vote Submitted Successfully!</h3>
                    <p>${data.message}</p>
                    <button class="btn btn-primary" onclick="closeVoteModal(); loadElections();">Close</button>
                </div>
            `;
        } else {
            alert(data.message || 'Error submitting vote');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error submitting vote:', error);
        alert('Error submitting vote. Please try again.');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Close vote modal
function closeVoteModal() {
    const modal = document.getElementById('voteModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

// View results
function viewResults(electionId) {
    // Switch to results tab
    document.querySelector('[data-section="results"]').click();
    
    // Load specific election results
    loadElectionResults(electionId);
}

// Load results section
function loadResults() {
    const container = document.getElementById('resultsContainer');
    if (!container) return;
    
    container.innerHTML = `
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading results...</p>
        </div>
    `;
    
    // Load completed elections
    fetch('api/get_elections.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const completedElections = data.elections.filter(e => e.status === 'completed');
                displayResultsList(completedElections);
            } else {
                container.innerHTML = '<p>No results available.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading results:', error);
            container.innerHTML = '<p>Error loading results.</p>';
        });
}

// Display results list
function displayResultsList(elections) {
    const container = document.getElementById('resultsContainer');
    
    if (elections.length === 0) {
        container.innerHTML = `
            <div class="no-results">
                <i class="fas fa-chart-bar"></i>
                <h3>No Results Available</h3>
                <p>No completed elections found.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="results-list">';
    elections.forEach(election => {
        html += `
            <div class="result-card" onclick="loadElectionResults(${election.id})">
                <h4>${election.title}</h4>
                <p>Completed: ${new Date(election.end_date).toLocaleDateString()}</p>
                <button class="btn btn-outline-primary">View Results</button>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
}

// Load specific election results
function loadElectionResults(electionId) {
    const container = document.getElementById('resultsContainer');
    
    container.innerHTML = `
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading election results...</p>
        </div>
    `;
    
    fetch(`api/get_results.php?election_id=${electionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayElectionResults(data);
            } else {
                container.innerHTML = '<p>Error loading results.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading election results:', error);
            container.innerHTML = '<p>Error loading results.</p>';
        });
}

// Display election results
function displayElectionResults(data) {
    const container = document.getElementById('resultsContainer');
    const { election, results, total_votes } = data;
    
    let html = `
        <div class="election-results">
            <div class="results-header">
                <h3>${election.title}</h3>
                <p>Total Votes: ${total_votes}</p>
                <button class="btn btn-secondary" onclick="loadResults()">← Back to Results</button>
            </div>
            <div class="candidates-results">
    `;
    
    results.forEach((result, index) => {
        const isWinner = index === 0 && result.vote_count > 0;
        html += `
            <div class="candidate-result ${isWinner ? 'winner' : ''}">
                <div class="candidate-info">
                    <h4>${result.candidate_name} ${isWinner ? '🏆' : ''}</h4>
                    <p>${result.department} - Year ${result.year_of_study}</p>
                </div>
                <div class="vote-stats">
                    <div class="vote-count">${result.vote_count} votes</div>
                    <div class="vote-percentage">${result.percentage}%</div>
                    <div class="vote-bar">
                        <div class="vote-fill" style="width: ${result.percentage}%"></div>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div></div>';
    container.innerHTML = html;
}

// Load profile section
function loadProfile() {
    const container = document.getElementById('profileContainer');
    if (!container) return;
    
    const userName = localStorage.getItem('userName') || 'N/A';
    const userEmail = localStorage.getItem('userEmail') || 'N/A';
    const userDepartment = localStorage.getItem('userDepartment') || 'N/A';
    const userId = localStorage.getItem('userId') || 'N/A';
    
    container.innerHTML = `
        <div class="profile-info">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3>${userName}</h3>
            </div>
            <div class="profile-details">
                <div class="detail-item">
                    <label>Name:</label>
                    <span>${userName}</span>
                </div>
                <div class="detail-item">
                    <label>Email:</label>
                    <span>${userEmail}</span>
                </div>
                <div class="detail-item">
                    <label>Department:</label>
                    <span>${userDepartment}</span>
                </div>
                <div class="detail-item">
                    <label>User ID:</label>
                    <span>${userId}</span>
                </div>
            </div>
        </div>
    `;
}

// Setup feedback form
function setupFeedbackForm() {
    const feedbackForm = document.getElementById('feedbackForm');
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const feedback = document.getElementById('feedbackText').value.trim();
            if (!feedback) {
                alert('Please enter your feedback.');
                return;
            }
            
            // Simulate feedback submission
            alert('Thank you for your feedback! We appreciate your input.');
            this.reset();
        });
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('voteModal');
    if (event.target === modal) {
        closeVoteModal();
    }
};

// Close modal when pressing Escape
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeVoteModal();
    }
});