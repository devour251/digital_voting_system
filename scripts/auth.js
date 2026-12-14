// Authentication JavaScript for UVCE Voting System
// Handles login and registration forms

// Form validation rules
const validationRules = {
    firstName: { required: true, minLength: 2, pattern: /^[a-zA-Z\s]+$/ },
    lastName: { required: true, minLength: 2, pattern: /^[a-zA-Z\s]+$/ },
    email: { required: true, pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/ },
    usn: { required: true, pattern: /^[Uu]\d{2}[A-Za-z]{2}\d{2}[A-Za-z]\d{6}$/ },
    phone: { required: true, pattern: /^[6-9]\d{9}$/ },
    department: { required: true },
    password: { required: true, minLength: 8 }
};

// Show/hide password toggle
function togglePassword(fieldId) {
    const passwordField = document.getElementById(fieldId);
    const toggleIcon = passwordField.nextElementSibling.querySelector('i');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordField.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
}

// Redirect function
function redirectTo(url) {
    window.location.href = url;
}

// Show notification
function showNotification(message, type = 'success') {
    // Remove existing notifications
    const existingNotifs = document.querySelectorAll('.notification');
    existingNotifs.forEach(notif => notif.remove());
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    // Add to document
    document.body.appendChild(notification);
    
    // Show notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    // Hide notification after 5 seconds
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}

// Initialize forms
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const signupForm = document.getElementById('signupForm');
    const adminLoginForm = document.getElementById('adminLoginForm');
    
    if (loginForm) loginForm.addEventListener('submit', handleLogin);
    if (signupForm) signupForm.addEventListener('submit', handleSignup);
    if (adminLoginForm) adminLoginForm.addEventListener('submit', handleAdminLogin);
    
    // USN formatting
    const usnInput = document.getElementById('usn');
    if (usnInput) {
        usnInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
    
    // Real-time validation
    addInputValidation();
});

// Handle login form submission  
function handleLogin(e) {
    e.preventDefault();
    
    const loginId = document.getElementById('loginId').value.trim();
    const password = document.getElementById('password').value;
    
    if (!loginId || !password) {
        showMessage('Please fill in all fields', 'error');
        return;
    }
    
    // Send login request to backend
    const submitBtn = e.target.querySelector('button[type="submit"]');
    setButtonLoading(submitBtn, true);
    
    // Try new API first, then fallback to existing backend
    fetch('api/login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            loginId: loginId,
            password: password
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            // Store user data for dashboard
            if (data.user) {
                localStorage.setItem('userName', data.user.name);
                localStorage.setItem('userUSN', data.user.usn);
                localStorage.setItem('userEmail', data.user.email);
                localStorage.setItem('userDepartment', data.user.department);
                localStorage.setItem('userId', data.user.id || data.user.voter_id);
                localStorage.setItem('userType', 'voter');
                localStorage.setItem('user', JSON.stringify(data.user));
            }
            // Redirect to dashboard
            setTimeout(() => {
                window.location.href = data.redirect || 'dashboard.html';
            }, 1000);
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('New API failed, trying fallback:', error);
        // Fallback to existing backend endpoint
        fetch('backend/user_login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                login: loginId,
                password: password
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                // Store user data for dashboard
                localStorage.setItem('userName', data.user.name);
                localStorage.setItem('userUSN', data.user.usn);
                localStorage.setItem('userEmail', data.user.email);
                localStorage.setItem('userDepartment', data.user.department);
                localStorage.setItem('userId', data.user.id);
                localStorage.setItem('userType', 'voter');
                localStorage.setItem('user', JSON.stringify(data.user));
                // Redirect to dashboard
                setTimeout(() => {
                    window.location.href = 'dashboard.html';
                }, 1000);
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(fallbackError => {
            console.error('Both login endpoints failed:', fallbackError);
            showMessage('Login failed. Please try again.', 'error');
        });
    })
    .finally(() => {
        setButtonLoading(submitBtn, false);
    });
}

// Handle signup form submission
function handleSignup(e) {
    e.preventDefault();
    
    if (!validateSignupForm()) return;
    
    // Get form data
    const formData = {
        firstName: document.getElementById('firstName').value.trim(),
        lastName: document.getElementById('lastName').value.trim(),
        email: document.getElementById('email').value.trim(),
        usn: document.getElementById('usn').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        department: document.getElementById('department').value,
        password: document.getElementById('password').value,
        confirmPassword: document.getElementById('confirmPassword').value
    };
    
    // Send registration request to backend
    const submitBtn = e.target.querySelector('button[type="submit"]');
    setButtonLoading(submitBtn, true);
    
    // Try new API first, then fallback to existing backend
    fetch('api/signup.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            // Clear form
            e.target.reset();
            // Redirect to login page
            setTimeout(() => {
                window.location.href = data.redirect || 'login.html';
            }, 2000);
        } else {
            if (data.errors && Array.isArray(data.errors)) {
                data.errors.forEach(error => {
                    showMessage(error, 'error');
                });
            } else {
                showMessage(data.message, 'error');
            }
        }
    })
    .catch(error => {
        console.error('New API failed, trying fallback:', error);
        // Fallback to existing backend endpoint
        fetch('backend/register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                // Clear form
                e.target.reset();
                // Redirect to login page
                setTimeout(() => {
                    window.location.href = 'login.html';
                }, 2000);
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(fallbackError => {
            console.error('Both registration endpoints failed:', fallbackError);
            showMessage('Registration failed. Please try again.', 'error');
        });
    })
    .finally(() => {
        setButtonLoading(submitBtn, false);
    });
}

// Handle admin login form submission (keep existing functionality)
function handleAdminLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');
    
    // Clear previous messages
    if (errorDiv) errorDiv.style.display = 'none';
    if (successDiv) successDiv.style.display = 'none';
    
    if (!email || !password) {
        if (errorDiv) {
            errorDiv.textContent = 'Please fill in all fields';
            errorDiv.style.display = 'block';
        }
        return;
    }
    
    // Send admin login request to backend
    const submitBtn = e.target.querySelector('button[type="submit"]');
    setButtonLoading(submitBtn, true);
    
    fetch('backend/admin_login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            email: email,
            password: password
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Login response:', data); // Debug log
        if (data.success) {
            // Store admin session data in sessionStorage for security
            sessionStorage.setItem('adminLoggedIn', 'true');
            sessionStorage.setItem('adminEmail', data.admin.email);
            sessionStorage.setItem('adminName', data.admin.name || 'Administrator');
            sessionStorage.setItem('adminId', data.admin.id);
            sessionStorage.setItem('userType', 'admin');
            
            console.log('Admin session set:', sessionStorage.getItem('adminLoggedIn')); // Debug log
            console.log('Admin email set:', sessionStorage.getItem('adminEmail')); // Debug log
            
            if (successDiv) {
                successDiv.textContent = data.message + ' Redirecting...';
                successDiv.style.display = 'block';
            }
            
            // Clear any old localStorage admin data
            localStorage.removeItem('adminName');
            localStorage.removeItem('adminEmail');
            localStorage.removeItem('adminId');
            localStorage.removeItem('userType');
            
            // Redirect to admin panel with longer delay to ensure sessionStorage is set
            setTimeout(() => {
                window.location.href = 'admin-panel.html';
            }, 1500);
        } else {
            if (errorDiv) {
                errorDiv.textContent = data.message || 'Login failed. Please try again.';
                errorDiv.style.display = 'block';
            }
        }
    })
    .catch(error => {
        console.error('Admin login error:', error);
        if (errorDiv) {
            errorDiv.textContent = 'An error occurred. Please try again.';
            errorDiv.style.display = 'block';
        }
    })
    .finally(() => {
        setButtonLoading(submitBtn, false);
    });
}

// Validate signup form
function validateSignupForm() {
    const fields = ['firstName', 'lastName', 'email', 'usn', 'phone', 'department', 'password'];
    let isValid = true;
    
    fields.forEach(field => {
        if (!validateField(field)) isValid = false;
    });
    
    // Check password confirmation
    const password = document.getElementById('password')?.value;
    const confirmPassword = document.getElementById('confirmPassword')?.value;
    if (password !== confirmPassword) {
        showFieldError('confirmPassword', 'Passwords do not match');
        isValid = false;
    }
    
    // Check terms agreement
    const agreeTerms = document.getElementById('agreeTerms');
    if (!agreeTerms?.checked) {
        showMessage('Please agree to the Terms & Conditions', 'error');
        isValid = false;
    }
    
    return isValid;
}

// Validate individual field
function validateField(fieldName) {
    const field = document.getElementById(fieldName);
    const rule = validationRules[fieldName];
    const value = field.value.trim();
    
    if (rule.required && !value) {
        showFieldError(fieldName, `${fieldName} is required`);
        return false;
    }
    
    if (value && rule.pattern && !rule.pattern.test(value)) {
        showFieldError(fieldName, 'Invalid format');
        return false;
    }
    
    clearFieldError(fieldName);
    return true;
}

// Show field error
function showFieldError(fieldName, message) {
    const field = document.getElementById(fieldName);
    const inputGroup = field.closest('.input-group') || field.parentElement;
    
    clearFieldError(fieldName);
    field.classList.add('error');
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    inputGroup.appendChild(errorDiv);
}

// Clear field error
function clearFieldError(fieldName) {
    const field = document.getElementById(fieldName);
    const inputGroup = field.closest('.input-group') || field.parentElement;
    const errorMessage = inputGroup.querySelector('.error-message');
    
    field.classList.remove('error', 'success');
    if (errorMessage) errorMessage.remove();
}

// Add real-time input validation
function addInputValidation() {
    const inputs = document.querySelectorAll('input, select');
    
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.trim() && validationRules[this.id]) {
                validateField(this.id);
            }
        });
        
        input.addEventListener('input', function() {
            this.classList.remove('error');
            const errorMessage = this.closest('.input-group')?.querySelector('.error-message');
            if (errorMessage) errorMessage.remove();
        });
    });
}

// Set button loading state
function setButtonLoading(button, isLoading) {
    if (isLoading) {
        button.classList.add('loading');
        button.disabled = true;
    } else {
        button.classList.remove('loading');
        button.disabled = false;
    }
}

// Show message notification (enhanced version)
function showMessage(message, type = 'info') {
    const existingMessage = document.querySelector('.auth-message');
    if (existingMessage) existingMessage.remove();
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `auth-message ${type}`;
    messageDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
        ${message}
    `;
    
    messageDiv.style.cssText = `
        position: fixed;
        top: 2rem;
        right: 2rem;
        background: ${type === 'success' ? 'var(--success-color)' : 'var(--error-color)'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-hover);
        z-index: 1000;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transform: translateX(100%);
        transition: transform 0.3s ease;
    `;
    
    document.body.appendChild(messageDiv);
    setTimeout(() => messageDiv.style.transform = 'translateX(0)', 100);
    setTimeout(() => {
        messageDiv.style.transform = 'translateX(100%)';
        setTimeout(() => messageDiv.remove(), 300);
    }, 3000);
}

// Format USN input
if (document.getElementById('usn')) {
    document.getElementById('usn').addEventListener('input', function(e) {
        this.value = this.value.toUpperCase();
    });
}

// Format phone input (numbers only)
if (document.getElementById('phone')) {
    document.getElementById('phone').addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
}