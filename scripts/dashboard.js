// Dashboard JavaScript for UVCE Voting System
// Fixed version with correct API field names

// Global variables
let currentUser = null;
let currentElections = null;
let currentSection = 'elections';

// Initialize dashboard when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard initializing...');
    
    // Check if user is logged in
    checkUserSession();
    
    // Initialize navigation
    initializeNavigation();
    
    // Load user data
    loadUserData();
    
    // Load elections by default
    loadElections();
    
    // Initialize forms
    initializeForms();
    
    // Set default section
    switchSection('elections');
    
    console.log('Dashboard initialized successfully');
});

// Check user session
function checkUserSession() {
    const user = localStorage.getItem('user');
    const userName = localStorage.getItem('userName');
    
    if (!user && !userName) {
        console.log('No user session found, redirecting to login');
        window.location.href = 'login.html';
        return;
    }
    
    // Try to parse user data
    if (user) {
        try {
            currentUser = JSON.parse(user);
        } catch (e) {
            console.error('Error parsing user data:', e);
        }
    }
    
    // Update user header with available data
    updateUserHeader();
}

// Load user data
function loadUserData() {
    // Try to get user data from localStorage first
    const storedUser = localStorage.getItem('user');
    const userName = localStorage.getItem('userName');
    const userUSN = localStorage.getItem('userUSN');
    const userEmail = localStorage.getItem('userEmail');
    const userDepartment = localStorage.getItem('userDepartment');
    
    if (storedUser) {
        try {
            currentUser = JSON.parse(storedUser);
            updateUserHeader();
            updateProfileSection();
            return;
        } catch (e) {
            console.error('Error parsing stored user:', e);
        }
    }
    
    // If no stored user object, create from individual fields
    if (userName) {
        currentUser = {
            voter_name: userName,
            name: userName,
            usn: userUSN,
            voter_email: userEmail,
            email: userEmail,
            department: userDepartment
        };
        updateUserHeader();
        updateProfileSection();
        return;
    }
    
    // Try API as fallback
    loadUserProfile();
}

// Load user profile from API
async function loadUserProfile() {
    try {
        const response = await fetch('api/profile.php');
        const result = await response.json();
        
        if (result.success) {
            currentUser = result.data;
            updateUserHeader();
            updateProfileSection();
        } else {
            if (response.status === 401) {
                window.location.href = 'login.html';
                return;
            }
            console.error('Profile API error:', result.message);
        }
    } catch (error) {
        console.error('Profile loading error:', error);
        // Continue with whatever user data we have
    }
}

// Initialize navigation
function initializeNavigation() {
    const navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            
            const section = this.dataset.section;
            if (section) {
                switchSection(section);
                
                // Update active nav item
                navItems.forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            }
        });
    });
    
    console.log('Navigation initialized');
}

// Switch between sections
function switchSection(section) {
    console.log('Switching to section:', section);
    
    // Hide all sections
    const sections = document.querySelectorAll('.content-section');
    sections.forEach(sec => sec.classList.remove('active'));
    
    // Show target section
    const targetSection = document.getElementById(section);
    if (targetSection) {
        targetSection.classList.add('active');
        currentSection = section;
        
        // Update page title
        updatePageTitle(section);
        
        // Load section-specific data
        loadSectionData(section);
    } else {
        console.error('Section not found:', section);
    }
}

// Update page title based on section
function updatePageTitle(section) {
    const titles = {
        elections: 'Ongoing Elections',
        results: 'Election Results', 
        feedback: 'Feedback',
        profile: 'Profile Information'
    };
    
    const subtitles = {
        elections: 'Cast your vote in ongoing elections',
        results: 'View completed election results',
        feedback: 'Share your feedback with us',
        profile: 'Manage your account information'
    };
    
    const titleElement = document.getElementById('pageTitle');
    const subtitleElement = document.getElementById('pageSubtitle');
    
    if (titleElement) titleElement.textContent = titles[section] || 'Dashboard';
    if (subtitleElement) subtitleElement.textContent = subtitles[section] || '';
}

// Load section-specific data
function loadSectionData(section) {
    switch (section) {
        case 'elections':
            loadElections();
            break;
        case 'results':
            loadResults();
            break;
        case 'profile':
            updateProfileSection();
            break;
        case 'feedback':
            // Feedback section is already loaded
            break;
    }
}

// Load elections from API
async function loadElections() {
    console.log('Loading elections...');
    
    try {
        const response = await fetch('api/elections.php');
        
        if (response.status === 401) {
            console.log('User not authenticated, redirecting to login');
            window.location.href = 'login.html';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            currentElections = result.data;
            displayElections();
            console.log('Elections loaded successfully:', currentElections);
        } else {
            throw new Error(result.message || 'Failed to load elections');
        }
    } catch (error) {
        console.error('Elections loading error:', error);
        displayElectionsError();
    }
}

// Display elections on the page
function displayElections() {
    const electionsGrid = document.getElementById('electionsGrid');
    
    if (!electionsGrid) {
        console.error('Elections grid element not found');
        return;
    }
    
    if (!currentElections || (!currentElections.ongoing.length && !currentElections.upcoming.length)) {
        electionsGrid.innerHTML = `
            <div class="no-elections">
                <i class="fas fa-vote-yea"></i>
                <h3>No Active Elections</h3>
                <p>There are currently no active elections. Check back later or contact your administrator.</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    
    // Display ongoing elections
    if (currentElections.ongoing && currentElections.ongoing.length > 0) {
        html += '<div class="section-header"><h3><i class="fas fa-clock"></i> Ongoing Elections</h3></div>';
        currentElections.ongoing.forEach(election => {
            html += createElectionCard(election, 'ongoing');
        });
    }
    
    // Display upcoming elections
    if (currentElections.upcoming && currentElections.upcoming.length > 0) {
        html += '<div class="section-header"><h3><i class="fas fa-calendar"></i> Upcoming Elections</h3></div>';
        currentElections.upcoming.forEach(election => {
            html += createElectionCard(election, 'upcoming');
        });
    }
    
    electionsGrid.innerHTML = html;
}

// Create election card HTML - FIXED to use correct field names
function createElectionCard(election, type) {
    const startDate = new Date(election.start_date).toLocaleDateString();
    const endDate = new Date(election.end_date).toLocaleDateString();
    const hasVoted = election.has_voted == 1;
    
    return `
        <div class="election-card ${type}">
            <div class="election-header">
                <h4>${election.title}</h4>
                <span class="election-status ${type}">${type.charAt(0).toUpperCase() + type.slice(1)}</span>
            </div>
            <div class="election-body">
                <p class="election-description">${election.description || 'No description available'}</p>
                <div class="election-info">
                    <div class="info-item">
                        <i class="fas fa-calendar-start"></i>
                        <span>Start: ${startDate}</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-calendar-end"></i>
                        <span>End: ${endDate}</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-users"></i>
                        <span>${election.candidate_count || 0} Candidates</span>
                    </div>
                </div>
            </div>
            <div class="election-actions">
                ${type === 'ongoing' ? 
                    (hasVoted ? 
                        '<button class="btn btn-success" disabled><i class="fas fa-check"></i> Already Voted</button>' :
                        `<button class="btn btn-primary" onclick="viewCandidates(${election.election_id})"><i class="fas fa-vote-yea"></i> Vote Now</button>`
                    ) :
                    `<button class="btn btn-secondary" onclick="viewCandidates(${election.election_id})"><i class="fas fa-eye"></i> View Candidates</button>`
                }
            </div>
        </div>
    `;
}

// Display elections error
function displayElectionsError() {
    const electionsGrid = document.getElementById('electionsGrid');
    if (electionsGrid) {
        electionsGrid.innerHTML = `
            <div class="no-elections">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Loading Elections</h3>
                <p>Failed to load elections. Please refresh the page or try again later.</p>
                <button class="btn btn-primary" onclick="loadElections()">
                    <i class="fas fa-redo"></i> Try Again
                </button>
            </div>
        `;
    }
}

// View candidates for an election
async function viewCandidates(electionId) {
    console.log('Loading candidates for election:', electionId);
    
    try {
        const response = await fetch(`api/candidates.php?election_id=${electionId}`);
        const result = await response.json();
        
        if (result.success) {
            displayVotingModal(electionId, result.data);
        } else {
            alert('Failed to load candidates: ' + result.message);
        }
    } catch (error) {
        console.error('Candidates loading error:', error);
        alert('Failed to load candidates. Please try again.');
    }
}

// Display voting modal
function displayVotingModal(electionId, candidates) {
    const election = getCurrentElection(electionId);
    if (!election) {
        alert('Election not found');
        return;
    }
    
    let modalHTML = `
        <div class="modal-overlay" id="votingModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2><i class="fas fa-vote-yea"></i> ${election.title}</h2>
                    <button class="close-btn" onclick="closeVotingModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="election-description">${election.description}</p>
                    <div class="candidates-list">
    `;
    
    candidates.forEach(candidate => {
        modalHTML += `
            <div class="candidate-card">
                <input type="radio" name="selectedCandidate" value="${candidate.candidate_id}" id="candidate_${candidate.candidate_id}">
                <label for="candidate_${candidate.candidate_id}">
                    <div class="candidate-info">
                        <h4>${candidate.candidate_name}</h4>
                        <p>${candidate.candidate_description || 'No description available'}</p>
                    </div>
                </label>
            </div>
        `;
    });
    
    modalHTML += `
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeVotingModal()">Cancel</button>
                    <button class="btn btn-primary" onclick="submitVote(${electionId})">
                        <i class="fas fa-check"></i> Submit Vote
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
}

// Close voting modal
function closeVotingModal() {
    const modal = document.getElementById('votingModal');
    if (modal) {
        modal.remove();
    }
}

// Submit vote
async function submitVote(electionId) {
    const selectedCandidate = document.querySelector('input[name="selectedCandidate"]:checked');
    
    if (!selectedCandidate) {
        alert('Please select a candidate before voting.');
        return;
    }
    
    const candidateId = selectedCandidate.value;
    
    try {
        const response = await fetch('api/vote.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                election_id: electionId,
                candidate_id: candidateId
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Vote submitted successfully!');
            closeVotingModal();
            loadElections(); // Refresh elections to update vote status
        } else {
            alert('Failed to submit vote: ' + result.message);
        }
    } catch (error) {
        console.error('Vote submission error:', error);
        alert('Failed to submit vote. Please try again.');
    }
}

// Get current election by ID
function getCurrentElection(electionId) {
    if (!currentElections) return null;
    
    // Search in ongoing elections
    let election = currentElections.ongoing.find(e => e.election_id == electionId);
    if (election) return election;
    
    // Search in upcoming elections
    election = currentElections.upcoming.find(e => e.election_id == electionId);
    return election;
}

// Update user header
function updateUserHeader() {
    const userName = currentUser?.name || currentUser?.voter_name || localStorage.getItem('userName') || 'Student';
    const userUSN = currentUser?.usn || localStorage.getItem('userUSN') || '';
    
    const nameElement = document.getElementById('studentName');
    const usnElement = document.getElementById('studentUSN');
    
    if (nameElement) nameElement.textContent = userName;
    if (usnElement) usnElement.textContent = userUSN;
}

// Update profile section
function updateProfileSection() {
    if (!currentUser) return;
    
    const profileElements = {
        'profileName': currentUser.name || currentUser.voter_name || '',
        'profileUSN': currentUser.usn || '',
        'profileEmail': currentUser.email || currentUser.voter_email || '',
        'profileDepartment': currentUser.department || '',
        'profileSemester': currentUser.semester || '',
        'profilePhone': currentUser.phone || ''
    };
    
    Object.entries(profileElements).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
        }
    });
}

// Load results
async function loadResults() {
    console.log('Loading election results...');
    
    try {
        const response = await fetch('api/results.php');
        const result = await response.json();
        
        if (result.success) {
            displayResults(result.data);
        } else {
            displayResultsError(result.message);
        }
    } catch (error) {
        console.error('Results loading error:', error);
        displayResultsError('Failed to load results');
    }
}

// Display results
function displayResults(results) {
    const resultsContainer = document.getElementById('resultsContainer');
    
    if (!resultsContainer) {
        console.error('Results container not found');
        return;
    }
    
    if (!results || results.length === 0) {
        resultsContainer.innerHTML = `
            <div class="no-results">
                <i class="fas fa-chart-bar"></i>
                <h3>No Results Available</h3>
                <p>No completed elections with results yet.</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    results.forEach(election => {
        html += createResultCard(election);
    });
    
    resultsContainer.innerHTML = html;
}

// Create result card
function createResultCard(election) {
    const endDate = new Date(election.end_date).toLocaleDateString();
    
    let candidatesHTML = '';
    if (election.candidates && election.candidates.length > 0) {
        election.candidates.forEach((candidate, index) => {
            const percentage = election.total_votes > 0 ? ((candidate.votes / election.total_votes) * 100).toFixed(1) : 0;
            candidatesHTML += `
                <div class="result-item ${index === 0 ? 'winner' : ''}">
                    <div class="candidate-info">
                        <span class="candidate-name">${candidate.candidate_name}</span>
                        ${index === 0 ? '<span class="winner-badge">Winner</span>' : ''}
                    </div>
                    <div class="vote-info">
                        <span class="vote-count">${candidate.votes} votes</span>
                        <span class="vote-percentage">${percentage}%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${percentage}%"></div>
                    </div>
                </div>
            `;
        });
    }
    
    return `
        <div class="result-card">
            <div class="result-header">
                <h4>${election.title}</h4>
                <span class="result-date">Ended: ${endDate}</span>
            </div>
            <div class="result-body">
                <p class="result-description">${election.description || 'No description available'}</p>
                <div class="result-stats">
                    <span class="total-votes">Total Votes: ${election.total_votes || 0}</span>
                </div>
                <div class="candidates-results">
                    ${candidatesHTML}
                </div>
            </div>
        </div>
    `;
}

// Display results error
function displayResultsError(message) {
    const resultsContainer = document.getElementById('resultsContainer');
    if (resultsContainer) {
        resultsContainer.innerHTML = `
            <div class="no-results">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Loading Results</h3>
                <p>${message}</p>
                <button class="btn btn-primary" onclick="loadResults()">
                    <i class="fas fa-redo"></i> Try Again
                </button>
            </div>
        `;
    }
}

// Initialize forms
function initializeForms() {
    const feedbackForm = document.getElementById('feedbackForm');
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', submitFeedback);
    }
}

// Submit feedback
async function submitFeedback(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const feedbackData = {
        subject: formData.get('subject'),
        message: formData.get('message')
    };
    
    try {
        const response = await fetch('api/feedback.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(feedbackData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Feedback submitted successfully!');
            e.target.reset();
        } else {
            alert('Failed to submit feedback: ' + result.message);
        }
    } catch (error) {
        console.error('Feedback submission error:', error);
        alert('Failed to submit feedback. Please try again.');
    }
}

// Logout function
function logout() {
    if (confirm('Are you sure you want to logout?')) {
        // Clear local storage
        localStorage.removeItem('user');
        localStorage.removeItem('userName');
        localStorage.removeItem('userUSN');
        localStorage.removeItem('userEmail');
        localStorage.removeItem('userDepartment');
        
        // Call logout API
        fetch('api/logout.php', {
            method: 'POST'
        }).then(() => {
            window.location.href = 'login.html';
        }).catch(() => {
            // Even if API fails, redirect to login
            window.location.href = 'login.html';
        });
    }
}