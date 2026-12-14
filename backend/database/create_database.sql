-- UVCE Voting System Database Structure
-- Create Database
CREATE DATABASE IF NOT EXISTS uvce_voting_system;
USE uvce_voting_system;

-- 1. Users Table (Students)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    usn VARCHAR(14) UNIQUE NOT NULL,
    phone_number VARCHAR(15) NOT NULL,
    department ENUM('CSE', 'ECE', 'EEE', 'Mech', 'ISE', 'AI/ML', 'Civil', 'Other') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_usn (usn),
    INDEX idx_department (department)
);

-- 2. Admin Table
CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    admin_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    
    INDEX idx_email (email)
);

-- 3. Elections Table
CREATE TABLE elections (
    election_id INT AUTO_INCREMENT PRIMARY KEY,
    election_name VARCHAR(100) NOT NULL,
    description TEXT,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('upcoming', 'ongoing', 'completed') DEFAULT 'upcoming',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES admin(admin_id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_dates (start_date, end_date)
);

-- 4. Candidates Table
CREATE TABLE candidates (
    candidate_id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    user_id INT NOT NULL,
    manifesto TEXT,
    vote_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_candidate_election (election_id, user_id),
    INDEX idx_election (election_id),
    INDEX idx_vote_count (vote_count)
);

-- 5. Votes Table
CREATE TABLE votes (
    vote_id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    voter_id INT NOT NULL,
    candidate_id INT NOT NULL,
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE,
    FOREIGN KEY (voter_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(candidate_id) ON DELETE CASCADE,
    UNIQUE KEY unique_vote_per_election (election_id, voter_id),
    INDEX idx_election (election_id),
    INDEX idx_voter (voter_id)
);

-- 6. Feedback Table
CREATE TABLE feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    election_id INT NULL,
    feedback_type ENUM('general', 'election_specific', 'system_issue', 'suggestion') DEFAULT 'general',
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'reviewed', 'responded') DEFAULT 'pending',
    admin_response TEXT NULL,
    responded_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE SET NULL,
    FOREIGN KEY (responded_by) REFERENCES admin(admin_id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_type (feedback_type)
);

-- Create Views

-- 1. Election Results View with JOIN and Aggregate Functions
CREATE VIEW election_results AS
SELECT 
    e.election_id,
    e.election_name,
    e.status,
    COUNT(DISTINCT c.candidate_id) as total_candidates,
    COUNT(DISTINCT v.vote_id) as total_votes,
    COUNT(DISTINCT v.voter_id) as total_voters,
    ROUND((COUNT(DISTINCT v.voter_id) * 100.0 / 
        (SELECT COUNT(*) FROM users WHERE is_active = TRUE)), 2) as voter_turnout_percentage
FROM elections e
LEFT JOIN candidates c ON e.election_id = c.election_id AND c.is_active = TRUE
LEFT JOIN votes v ON e.election_id = v.election_id
GROSS BY e.election_id, e.election_name, e.status;

-- 2. Candidate Performance View
CREATE VIEW candidate_performance AS
SELECT 
    c.candidate_id,
    CONCAT(u.first_name, ' ', u.last_name) as candidate_name,
    u.usn,
    u.department,
    e.election_name,
    c.vote_count,
    RANK() OVER (PARTITION BY c.election_id ORDER BY c.vote_count DESC) as ranking,
    ROUND((c.vote_count * 100.0 / NULLIF((
        SELECT SUM(vote_count) FROM candidates WHERE election_id = c.election_id
    ), 0)), 2) as vote_percentage
FROM candidates c
JOIN users u ON c.user_id = u.user_id
JOIN elections e ON c.election_id = e.election_id
WHERE c.is_active = TRUE;

-- 3. Department Wise Participation View
CREATE VIEW department_participation AS
SELECT 
    u.department,
    COUNT(DISTINCT u.user_id) as total_students,
    COUNT(DISTINCT v.voter_id) as students_voted,
    ROUND((COUNT(DISTINCT v.voter_id) * 100.0 / COUNT(DISTINCT u.user_id)), 2) as participation_rate,
    COUNT(DISTINCT c.candidate_id) as students_as_candidates
FROM users u
LEFT JOIN votes v ON u.user_id = v.voter_id
LEFT JOIN candidates c ON u.user_id = c.user_id AND c.is_active = TRUE
WHERE u.is_active = TRUE
GROUP BY u.department
ORDER BY participation_rate DESC;

-- Insert Default Admin
INSERT INTO admin (admin_name, email, password_hash, role) 
VALUES ('System Administrator', 'admin@uvce.ac.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');
-- Default password: 'password' (should be changed in production)

-- Create indexes for better performance
CREATE INDEX idx_votes_election_candidate ON votes(election_id, candidate_id);
CREATE INDEX idx_feedback_user_status ON feedback(user_id, status);
CREATE INDEX idx_users_active ON users(is_active);
CREATE INDEX idx_elections_status_dates ON elections(status, start_date, end_date);