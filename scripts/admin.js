// Admin Panel JavaScript

let currentAdminSection = 'dashboard';

// Initialize admin panel
document.addEventListener('DOMContentLoaded', function() {
    initializeAdminPanel();
    initializeAdminNavigation();
    switchAdminSection('dashboard');
    initializeModals();
    loadDashboardStats(); // Load initial dashboard data
});

// Initialize admin panel functionality
function initializeAdminPanel() {
    // Initialize feedback toggle
    const feedbackToggle = document.getElementById('feedbackToggle');
    if (feedbackToggle) {
        feedbackToggle.addEventListener('change', toggleFeedbackSystem);
    }
    
    // Initialize search functionality
    const studentSearch = document.getElementById('studentSearch');
    if (studentSearch) {
        studentSearch.addEventListener('input', searchStudents);
    }
}

// Initialize admin navigation
function initializeAdminNavigation() {
    const navItems = document.querySelectorAll('.admin-sidebar .nav-item');
    
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const section = this.getAttribute('data-section');
            if (section) switchAdminSection(section);
        });
    });
}

// Switch between admin sections
function switchAdminSection(sectionName) {
    console.log('Switching to admin section:', sectionName); // Debug log
    
    // Update navigation
    document.querySelectorAll('.admin-sidebar .nav-item').forEach(item => {
        item.classList.remove('active');
        if (item.getAttribute('data-section') === sectionName) {
            item.classList.add('active');
        }
    });
    
    // Update content sections
    document.querySelectorAll('.admin-main .content-section').forEach(section => {
        section.classList.remove('active');
    });
    
    const targetSection = document.getElementById(sectionName);
    if (targetSection) {
        targetSection.classList.add('active');
        console.log('Activated section:', sectionName); // Debug log
    } else {
        console.error('Section not found:', sectionName); // Error log
    }
    
    // Update page header
    updateAdminPageHeader(sectionName);
    currentAdminSection = sectionName;
    
    // Load section-specific data
    switch(sectionName) {
        case 'dashboard':
            loadDashboardStats();
            break;
        case 'elections':
            loadElectionsData();
            break;
        case 'candidates':
            loadCandidatesData();
            break;
        case 'students':
            loadStudentsData();
            break;
        case 'feedback':
            loadFeedbackData();
            break;
    }
}




// Update admin page header
function updateAdminPageHeader(sectionName) {
    const pageTitle = document.getElementById('pageTitle');
    const pageSubtitle = document.getElementById('pageSubtitle');
    
    const headers = {
        dashboard: { title: 'Dashboard', subtitle: 'Overview of voting system' },
        elections: { title: 'Manage Elections', subtitle: 'Create and manage elections' },
        candidates: { title: 'Manage Candidates', subtitle: 'Add and manage election candidates' },
        students: { title: 'Student Management', subtitle: 'View and manage registered students' },
        feedback: { title: 'Feedback Control', subtitle: 'Manage feedback system and responses' },
        reports: { title: 'Reports', subtitle: 'Generate and view system reports' }
    };
    
    if (headers[sectionName]) {
        pageTitle.textContent = headers[sectionName].title;
        pageSubtitle.textContent = headers[sectionName].subtitle;
    }
}

// Modal functions
function initializeModals() {
    // Initialize create election modal
    const createElectionForm = document.querySelector('#createElectionModal .modal-form');
    if (createElectionForm) {
        createElectionForm.addEventListener('submit', submitCreateElection);
    }
    
    // Initialize add candidate modal
    const addCandidateForm = document.querySelector('#addCandidateModal .modal-form');
    if (addCandidateForm) {
        addCandidateForm.addEventListener('submit', submitAddCandidate);
    }
}

function showCreateElectionModal() {
    const modal = document.getElementById('createElectionModal');
    modal.classList.add('active');
    modal.style.display = 'flex';
}

function showAddCandidateModal() {
    const modal = document.getElementById('addCandidateModal');
    modal.classList.add('active');
    modal.style.display = 'flex';
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.remove('active');
    modal.style.display = 'none';
    
    // Reset form
    const form = modal.querySelector('form');
    if (form) form.reset();
}

// Submit create election form
function submitCreateElection(e) {
    e.preventDefault();
    
    const electionData = {
        name: document.getElementById('electionName').value,
        description: document.getElementById('electionDescription').value,
        startDate: document.getElementById('startDate').value,
        endDate: document.getElementById('endDate').value
    };
    
    if (!electionData.name || !electionData.startDate || !electionData.endDate) {
        showAdminNotification('Please fill in all required fields', 'warning');
        return;
    }
    
    const submitBtn = e.target.querySelector('button[type="submit"]');
    setAdminButtonLoading(submitBtn, true);
    
    // Here you would make actual API call to create election
    setTimeout(() => {
        setAdminButtonLoading(submitBtn, false);
        closeModal('createElectionModal');
        showAdminNotification('Election created successfully!', 'success');
    }, 1000);
}

// Submit add candidate form
function submitAddCandidate(e) {
    e.preventDefault();
    
    const candidateData = {
        name: document.getElementById('candidateName').value,
        usn: document.getElementById('candidateUSN').value,
        department: document.getElementById('candidateDepartment').value,
        election: document.getElementById('candidateElection').value,
        manifesto: document.getElementById('candidateManifesto').value
    };
    
    if (!candidateData.name || !candidateData.usn || !candidateData.department || !candidateData.election) {
        showAdminNotification('Please fill in all required fields', 'warning');
        return;
    }
    
    const submitBtn = e.target.querySelector('button[type="submit"]');
    setAdminButtonLoading(submitBtn, true);
    
    // Here you would make actual API call to add candidate
    setTimeout(() => {
        setAdminButtonLoading(submitBtn, false);
        closeModal('addCandidateModal');
        showAdminNotification('Candidate added successfully!', 'success');
    }, 1000);
}

// Toggle feedback system
function toggleFeedbackSystem() {
    const toggle = document.getElementById('feedbackToggle');
    const status = toggle.checked ? 'enabled' : 'disabled';
    
    // Here you would make API call to update feedback status
    showAdminNotification(`Feedback system ${status}`, 'info');
}

// Search students
function searchStudents() {
    const searchTerm = document.getElementById('studentSearch').value.toLowerCase();
    const tableRows = document.querySelectorAll('.students-table tbody tr');
    
    tableRows.forEach(row => {
        if (!row.classList.contains('no-data')) {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        }
    });
}

// Data loading functions
function loadDashboardStats() {
    // Reset stats to 0
    document.getElementById('activeElectionsCount').textContent = '0';
    document.getElementById('registeredStudentsCount').textContent = '0';
    document.getElementById('totalVotesCount').textContent = '0';
    document.getElementById('voterTurnoutPercent').textContent = '0%';
    
    // Here you would make actual API calls to get stats
    // fetch('/api/admin/stats')
    //     .then(response => response.json())
    //     .then(stats => {
    //         document.getElementById('activeElectionsCount').textContent = stats.activeElections;
    //         document.getElementById('registeredStudentsCount').textContent = stats.registeredStudents;
    //         document.getElementById('totalVotesCount').textContent = stats.totalVotes;
    //         document.getElementById('voterTurnoutPercent').textContent = stats.voterTurnout + '%';
    //     })
    //     .catch(error => console.error('Error loading stats:', error));
}

function loadElectionsData() {
    const electionsTableBody = document.getElementById('electionsTableBody');
    
    // Clear and show no data message
    electionsTableBody.innerHTML = `
        <tr class="no-data">
            <td colspan="6">No elections found. Create your first election to get started.</td>
        </tr>
    `;
    
    // Here you would make actual API call to fetch elections
    // fetch('/api/admin/elections')
    //     .then(response => response.json())
    //     .then(elections => {
    //         if (elections.length > 0) {
    //             electionsTableBody.innerHTML = '';
    //             elections.forEach(election => {
    //                 electionsTableBody.appendChild(createElectionRow(election));
    //             });
    //         }
    //     })
    //     .catch(error => console.error('Error loading elections:', error));
}

function loadCandidatesData() {
    const candidatesGrid = document.getElementById('candidatesGrid');
    
    // Clear and show no data message
    candidatesGrid.innerHTML = `
        <div class="no-candidates">
            <p>No candidates found. Add candidates to elections to see them here.</p>
        </div>
    `;
    
    // Here you would make actual API call to fetch candidates
    // fetch('/api/admin/candidates')
    //     .then(response => response.json())
    //     .then(candidates => {
    //         if (candidates.length > 0) {
    //             candidatesGrid.innerHTML = '';
    //             candidates.forEach(candidate => {
    //                 candidatesGrid.appendChild(createCandidateCard(candidate));
    //             });
    //         }
    //     })
    //     .catch(error => console.error('Error loading candidates:', error));
    
    // Also load elections for the dropdown
    loadElectionsForDropdown();
}

function loadStudentsData() {
    const studentsTableBody = document.getElementById('studentsTableBody');
    
    // Clear and show no data message
    studentsTableBody.innerHTML = `
        <tr class="no-data">
            <td colspan="6">No students found. Students will appear here after registration.</td>
        </tr>
    `;
    
    // Here you would make actual API call to fetch students
    // fetch('/api/admin/students')
    //     .then(response => response.json())
    //     .then(students => {
    //         if (students.length > 0) {
    //             studentsTableBody.innerHTML = '';
    //             students.forEach(student => {
    //                 studentsTableBody.appendChild(createStudentRow(student));
    //             });
    //         }
    //     })
    //     .catch(error => console.error('Error loading students:', error));
}

function loadFeedbackData() {
    const feedbackList = document.getElementById('feedbackList');
    
    // Clear and show no data message
    feedbackList.innerHTML = `
        <div class="no-feedback">
            <p>No feedback received yet. Enable feedback system to start receiving student feedback.</p>
        </div>
    `;
    
    // Here you would make actual API call to fetch feedback
    // fetch('/api/admin/feedback')
    //     .then(response => response.json())
    //     .then(feedback => {
    //         if (feedback.length > 0) {
    //             feedbackList.innerHTML = '';
    //             feedback.forEach(item => {
    //                 feedbackList.appendChild(createFeedbackItem(item));
    //             });
    //         }
    //     })
    //     .catch(error => console.error('Error loading feedback:', error));
}

function loadElectionsForDropdown() {
    const electionSelect = document.getElementById('candidateElection');
    
    // Clear existing options except the first one
    electionSelect.innerHTML = `
        <option value="">Select Election</option>
        <!-- Elections will be populated dynamically -->
    `;
    
    // Here you would make actual API call to fetch elections for dropdown
    // fetch('/api/admin/elections')
    //     .then(response => response.json())
    //     .then(elections => {
    //         elections.forEach(election => {
    //             const option = document.createElement('option');
    //             option.value = election.id;
    //             option.textContent = election.name;
    //             electionSelect.appendChild(option);
    //         });
    //     })
    //     .catch(error => console.error('Error loading elections for dropdown:', error));
}

// Management functions (placeholders for backend integration)
function editElection(electionId) {
    showAdminNotification('Edit election functionality will be implemented with backend', 'info');
}

function deleteElection(electionId) {
    if (confirm('Are you sure you want to delete this election?')) {
        // Here you would make API call to delete election
        showAdminNotification('Election deleted successfully', 'success');
    }
}

function editCandidate(candidateId) {
    showAdminNotification('Edit candidate functionality will be implemented with backend', 'info');
}

function deleteCandidate(candidateId) {
    if (confirm('Are you sure you want to delete this candidate?')) {
        // Here you would make API call to delete candidate
        showAdminNotification('Candidate deleted successfully', 'success');
    }
}

function viewStudent(studentId) {
    showAdminNotification('Student details view will be implemented with backend', 'info');
}

function editStudent(studentId) {
    showAdminNotification('Edit student functionality will be implemented with backend', 'info');
}

function replyToFeedback(feedbackId) {
    showAdminNotification('Reply to feedback functionality will be implemented with backend', 'info');
}

function deleteFeedback(feedbackId) {
    if (confirm('Are you sure you want to delete this feedback?')) {
        // Here you would make API call to delete feedback
        showAdminNotification('Feedback deleted successfully', 'success');
    }
}

// Utility functions
function setAdminButtonLoading(button, isLoading) {
    if (isLoading) {
        button.classList.add('loading');
        button.disabled = true;
    } else {
        button.classList.remove('loading');
        button.disabled = false;
    }
}

function showAdminNotification(message, type = 'info') {
    const existingNotification = document.querySelector('.admin-notification');
    if (existingNotification) existingNotification.remove();
    
    const notification = document.createElement('div');
    notification.className = `admin-notification ${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
        <span>${message}</span>
        <button class="close-notification" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 2rem;
        right: 2rem;
        background: ${type === 'success' ? 'var(--success-color)' : type === 'warning' ? 'var(--warning-color)' : 'var(--accent-color)'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-hover);
        z-index: 1000;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        transform: translateX(100%);
        transition: transform 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    setTimeout(() => notification.style.transform = 'translateX(0)', 100);
    setTimeout(() => {
        if (notification.parentElement) {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => notification.remove(), 300);
        }
    }, 4000);
}

// Admin logout function
function adminLogout() {
    if (confirm('Are you sure you want to logout?')) {
        showAdminNotification('Logging out...', 'info');
        setTimeout(() => window.location.href = 'index.html', 1000);
    }
}

// Mobile sidebar toggle
function toggleAdminMobileSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');
    sidebar.classList.toggle('open');
}

// Add CSS for admin loading state
const adminStyle = document.createElement('style');
adminStyle.textContent = `
    .btn.loading::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 20px;
        height: 20px;
        border: 2px solid transparent;
        border-top: 2px solid currentColor;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        to { transform: translate(-50%, -50%) rotate(360deg); }
    }
`;
document.head.appendChild(adminStyle);