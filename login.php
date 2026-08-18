<?php
/**
 * OMNHS Form 137 System - Admin Login
 */

require_once 'config.php';
require_once 'functions.php';

// Process login
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session token. Please refresh the page and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $errors[] = 'Please enter both username and password.';
        } else {
            // Check login attempts
            $attempts_key = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
            $last_attempt_key = 'last_attempt_' . $_SERVER['REMOTE_ADDR'];
            
            $attempts = $_SESSION[$attempts_key] ?? 0;
            $last_attempt = $_SESSION[$last_attempt_key] ?? 0;
            
            // Check if user is locked out
            if ($attempts >= MAX_LOGIN_ATTEMPTS && (time() - $last_attempt) < LOGIN_TIMEOUT) {
                $remaining_time = LOGIN_TIMEOUT - (time() - $last_attempt);
                $errors[] = 'Too many failed login attempts. Please try again in ' . ceil($remaining_time / 60) . ' minutes.';
            } else {
                // Reset attempts if timeout has passed
                if ((time() - $last_attempt) >= LOGIN_TIMEOUT) {
                    $_SESSION[$attempts_key] = 0;
                    $attempts = 0;
                }
                
                // Authenticate user
                $user = authenticateAdmin($username, $password);
                
                if ($user) {
                    // Login successful
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_fullname'] = $user['full_name'];
                    $_SESSION['admin_role'] = $user['role'];
                    
                    // Reset login attempts
                    unset($_SESSION[$attempts_key]);
                    unset($_SESSION[$last_attempt_key]);
                    
                    // Log successful login
                    logAdminAction($user['id'], 'login', 'Successful login from ' . $_SERVER['REMOTE_ADDR']);
                    
                    // Redirect to intended page or admin dashboard
                    $redirect_url = $_SESSION['redirect_url'] ?? 'admin.php';
                    unset($_SESSION['redirect_url']);
                    redirect($redirect_url);
                    
                } else {
                    // Login failed
                    $_SESSION[$attempts_key] = $attempts + 1;
                    $_SESSION[$last_attempt_key] = time();
                    
                    $remaining_attempts = MAX_LOGIN_ATTEMPTS - ($attempts + 1);
                    if ($remaining_attempts > 0) {
                        $errors[] = 'Invalid username or password. ' . $remaining_attempts . ' attempt(s) remaining.';
                    } else {
                        $errors[] = 'Invalid username or password. Account locked for ' . (LOGIN_TIMEOUT / 60) . ' minutes.';
                    }
                    
                    // Log failed login attempt
                    logAdminAction(0, 'failed_login', 'Failed login attempt for username: ' . $username . ' from ' . $_SERVER['REMOTE_ADDR']);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo SCHOOL_NAME; ?></title>
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #8B9A46;
            --secondary-color: #D4AF37;
            --dark-green: #6B7A2D;
            --light-green: #A8B86A;
            --white: #FFFFFF;
            --light-gray: #F8F9FA;
            --medium-gray: #E9ECEF;
            --dark-gray: #495057;
            --danger: #DC3545;
            --success: #28A745;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.15);
            --border-radius: 12px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-green) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
        }

        .login-header {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #B8941F 100%);
            color: var(--white);
            padding: 30px;
            text-align: center;
        }

        .login-header .logo {
            width: 60px;
            height: 60px;
            background-color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: var(--primary-color);
            font-weight: bold;
        }

        .login-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .login-header p {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .login-body {
            padding: 30px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background-color: #F8D7DA;
            color: #721C24;
            border: 1px solid #F5C6CB;
        }

        .alert i {
            font-size: 1.2rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 500;
            color: var(--dark-gray);
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--medium-gray);
            border-radius: var(--border-radius);
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(139, 154, 70, 0.1);
        }

        .input-group {
            position: relative;
        }

        .input-group .form-input {
            padding-left: 45px;
        }

        .input-group .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--medium-gray);
            font-size: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.95rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-green) 100%);
            color: var(--white);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .login-footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid var(--medium-gray);
        }

        .login-footer p {
            font-size: 0.85rem;
            color: var(--dark-gray);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 20px;
            transition: var(--transition);
        }

        .back-link:hover {
            color: var(--dark-green);
        }

        .loading {
            display: none;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 3px solid var(--medium-gray);
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 480px) {
            .login-body {
                padding: 20px;
            }
            
            .login-header {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">OM</div>
            <h2>Admin Login</h2>
            <p><?php echo SCHOOL_NAME; ?></p>
        </div>

        <div class="login-body">
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Portal
            </a>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo sanitize($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" class="form-input" id="username" name="username" 
                               placeholder="Enter your username" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" class="form-input" id="password" name="password" 
                               placeholder="Enter your password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="loginBtn">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </button>

                <div class="loading" id="loadingIndicator">
                    <div class="spinner"></div>
                    <span>Logging in...</span>
                </div>
            </form>
        </div>

        <div class="login-footer">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SCHOOL_NAME; ?></p>
            <p>Form 137 Request System v<?php echo VERSION; ?></p>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loginBtn = document.getElementById('loginBtn');
            const loadingIndicator = document.getElementById('loadingIndicator');
            
            // Show loading state
            loginBtn.disabled = true;
            loadingIndicator.style.display = 'flex';
            
            // Basic validation
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                loginBtn.disabled = false;
                loadingIndicator.style.display = 'none';
            }
        });

        // Remove error styling on input
        document.getElementById('username').addEventListener('input', function() {
            this.classList.remove('error');
        });

        document.getElementById('password').addEventListener('input', function() {
            this.classList.remove('error');
        });
    </script>
</body>
</html>