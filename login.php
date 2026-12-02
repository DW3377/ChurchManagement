<?php
/**
 Group Members:
 Gabrielle Flash (2110225)
 Sidonie Mason (2103542)
 Danah Webber (2306184)
 Celine Goover (2102504)
 */

/**
 * Login Page
 * Authenticates users and starts their session
 */

// Start session
session_start();

// Include database connection
require_once('config/database.php');
require_once('includes/auth.php');
require_once('includes/functions.php');

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Initialize variables
$error = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $username = sanitize($_POST['username']);
    $password = $_POST['password']; // Don't sanitize password (might remove special chars)
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Query database for user
        $sql = "SELECT id, username, password, role, status FROM users WHERE username = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Check if user exists
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Check if account is active
            if ($user['status'] != 'Active') {
                $error = 'Your account has been deactivated. Please contact the administrator.';
            }
            // Verify password
            else if (password_verify($password, $user['password'])) {
                // Password is correct - log user in
                loginUser($user['id'], $user['username'], $user['role']);
                
                // Redirect to dashboard
                redirect('dashboard.php');
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CMIS</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Override login page gradient to match site colors */
        .login-container {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
        }
        
        .login-header i {
            color: #4a5568;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <!-- Header -->
        <div class="login-header">
            <i class="bi bi-church" style="font-size: 3rem;"></i>
            <h2>CMIS Login</h2>
            <p>Church Management Information System</p>
        </div>
        
        <!-- Error Alert -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" action="login.php" class="needs-validation" novalidate>
            <!-- Username -->
            <div class="mb-3">
                <label for="username" class="form-label">
                    <i class="bi bi-person"></i> Username
                </label>
                <input type="text" 
                       class="form-control" 
                       id="username" 
                       name="username" 
                       placeholder="Enter your username"
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       required>
                <div class="invalid-feedback">
                    Please enter your username
                </div>
            </div>
            
            <!-- Password -->
            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="bi bi-lock"></i> Password
                </label>
                <input type="password" 
                       class="form-control" 
                       id="password" 
                       name="password" 
                       placeholder="Enter your password"
                       required>
                <div class="invalid-feedback">
                    Please enter your password
                </div>
            </div>
            
            <!-- Remember Me -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember">
                <label class="form-check-label" for="remember">
                    Remember me
                </label>
            </div>
            
            <!-- Submit Button -->
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </button>
            </div>
        </form>
        
        <!-- Test Credentials Info -->
        <div class="mt-4 p-3" style="background-color: #f8f9fa; border-radius: 8px;">
            <h6 class="mb-2"><strong>Test Login Credentials:</strong></h6>
            <div class="row small">
                <div class="col-6 mb-2">
                    <strong>Administrator:</strong><br>
                    Username: <code>admin</code><br>
                    Password: <code>admin123</code>
                </div>
                <div class="col-6 mb-2">
                    <strong>Pastor:</strong><br>
                    Username: <code>pastor</code><br>
                    Password: <code>pastor123</code>
                </div>
                <div class="col-6 mb-2">
                    <strong>Ministry Leader:</strong><br>
                    Username: <code>leader</code><br>
                    Password: <code>leader123</code>
                </div>
                <div class="col-6 mb-2">
                    <strong>Clerk:</strong><br>
                    Username: <code>clerk</code><br>
                    Password: <code>clerk123</code>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Form Validation -->
<script>
(function () {
    'use strict'
    const forms = document.querySelectorAll('.needs-validation')
    Array.from(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

</body>
</html>