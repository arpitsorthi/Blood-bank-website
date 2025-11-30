<?php
session_start();
require_once 'config.php';

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Handle login and registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    
    if (isset($_POST['login'])) {
        // Login process
        $username = $conn->real_escape_string($_POST['username']);
        $password = $_POST['password'];
        
        $sql = "SELECT * FROM users WHERE username = '$username' AND status = 'active'";
        $result = $conn->query($sql);
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                
                // Log login activity
                $ip = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $log_sql = "INSERT INTO login_logs (user_id, username, ip_address, user_agent) 
                           VALUES ('{$user['id']}', '$username', '$ip', '$user_agent')";
                $conn->query($log_sql);
                
                header("Location: dashboard.php");
                exit();
            }
        }
        
        $error = "Invalid username or password!";
    } elseif (isset($_POST['register'])) {
        // Registration process
        $name = $conn->real_escape_string($_POST['name']);
        $username = $conn->real_escape_string($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $conn->real_escape_string($_POST['role']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone']);
        
        // Check if username already exists
        $check_sql = "SELECT id FROM users WHERE username = '$username'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $error = "Username already taken! Please choose a different username.";
        } else {
            $sql = "INSERT INTO users (name, username, password, role, email, phone) 
                    VALUES ('$name', '$username', '$password', '$role', '$email', '$phone')";
            
            if($conn->query($sql)) {
                $success = "Registration successful! Please login.";
            } else {
                $error = "Registration failed! Please try again.";
            }
        }
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --medical-red: #dc143c;
            --medical-light-grey: #f8f9fa;
            --medical-dark-grey: #6c757d;
        }
        
        body {
            background-color: var(--medical-light-grey);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .medical-bg {
            background-color: var(--medical-red);
            color: white;
        }
        
        .medical-btn {
            background-color: var(--medical-red);
            color: white;
            border: none;
        }
        
        .medical-btn:hover {
            background-color: #b01030;
            color: white;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .nav-link.active {
            background-color: var(--medical-red) !important;
            color: white !important;
        }
        
        .welcome-section {
            background: linear-gradient(135deg, var(--medical-red), #ff6b6b);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            border-radius: 0 0 20px 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark medical-bg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-droplet"></i> LifeBlood Bank
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Show these when user is logged in -->
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">Inventory</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="requests.php">Requests</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="camps.php">Camps</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin-login.php">Admin Panel</a>
                        </li>
                        <li class="nav-item">
                            <span class="nav-link">Welcome, <?php echo $_SESSION['name']; ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="?logout=true">Logout</a>
                        </li>
                    <?php else: ?>
                        <!-- Show these when user is not logged in -->
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">Inventory</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="requests.php">Requests</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="camps.php">Camps</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin-login.php">Admin Panel</a>
                        </li>
                        <li class="nav-item">
                        <a class="nav-link" href="index.php?logout=true">Login</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Welcome Section -->
    <?php if (!isset($_SESSION['user_id'])): ?>
    <div class="welcome-section">
        <div class="container text-center">
            <h1 class="display-4 fw-bold">Welcome to LifeBlood Bank</h1>
            <p class="lead">Saving lives through blood donation and management</p>
            <div class="row mt-4 justify-content-center">
                <div class="col-md-3">
                    <div class="text-center">
                        <i class="bi bi-droplet-fill display-6"></i>
                        <h5>Blood Donation</h5>
                        <small>Save lives with your donation</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <i class="bi bi-heart-pulse display-6"></i>
                        <h5>Blood Requests</h5>
                        <small>Request blood when needed</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <i class="bi bi-calendar-event display-6"></i>
                        <h5>Donation Camps</h5>
                        <small>Participate in donation events</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container mt-5">
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Show welcome message if user is logged in -->
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header medical-bg text-white text-center">
                            <h4 class="mb-0">Welcome back, <?php echo $_SESSION['name']; ?>!</h4>
                        </div>
                        <div class="card-body text-center">
                            <p class="lead">You are successfully logged in as <strong><?php echo $_SESSION['role']; ?></strong></p>
                            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                <a href="dashboard.php" class="btn medical-btn me-md-2">
                                    <i class="bi bi-speedometer2"></i> Go to Dashboard
                                </a>
                                <a href="inventory.php" class="btn btn-outline-primary me-md-2">
                                    <i class="bi bi-droplet"></i> View Inventory
                                </a>
                                <a href="?logout=true" class="btn btn-outline-danger">
                                    <i class="bi bi-box-arrow-right"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Show login/registration forms if user is not logged in -->
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <!-- Alerts -->
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card">
                        <div class="card-header medical-bg">
                            <ul class="nav nav-tabs card-header-tabs" id="authTabs">
                                <li class="nav-item">
                                    <a class="nav-link active" id="login-tab" data-bs-toggle="tab" href="#login">Login</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="register-tab" data-bs-toggle="tab" href="#register">Register</a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="tab-content" id="authTabsContent">
                                <!-- Login Form -->
                                <div class="tab-pane fade show active" id="login">
                                    <h4 class="mb-4">Login to Your Account</h4>
                                    <form method="POST" action="">
                                        <input type="hidden" name="login" value="1">
                                        <div class="mb-3">
                                            <label for="loginUsername" class="form-label">Username</label>
                                            <input type="text" class="form-control" id="loginUsername" name="username" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="loginPassword" class="form-label">Password</label>
                                            <input type="password" class="form-control" id="loginPassword" name="password" required>
                                        </div>
                                        <button type="submit" class="btn medical-btn w-100">Login</button>
                                    </form>
                                </div>
                                
                                <!-- Registration Form -->
                                <div class="tab-pane fade" id="register">
                                    <h4 class="mb-4">Create New Account</h4>
                                    <form method="POST" action="" id="registerForm">
                                        <input type="hidden" name="register" value="1">
                                        <div class="mb-3">
                                            <label for="registerName" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="registerName" name="name" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="registerRole" class="form-label">Role</label>
                                            <select class="form-select" id="registerRole" name="role" required>
                                                <option value="">Select Role</option>
                                                <option value="hospital">Hospital</option>
                                                <option value="donor">Donor</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label for="registerUsername" class="form-label">Username</label>
                                            <input type="text" class="form-control" id="registerUsername" name="username" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="registerEmail" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="registerEmail" name="email">
                                        </div>
                                        <div class="mb-3">
                                            <label for="registerPhone" class="form-label">Phone</label>
                                            <input type="tel" class="form-control" id="registerPhone" name="phone">
                                        </div>
                                        <div class="mb-3">
                                            <label for="registerPassword" class="form-label">Password</label>
                                            <input type="password" class="form-control" id="registerPassword" name="password" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="confirmPassword" class="form-label">Confirm Password</label>
                                            <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                        </div>
                                        <button type="submit" class="btn medical-btn w-100">Register</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light mt-5 py-4">
        <div class="container text-center">
            <p class="mb-0">&copy; 2024 LifeBlood Bank. All rights reserved.</p>
            <p class="mb-0">Saving lives, one donation at a time.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation for registration form
        document.addEventListener('DOMContentLoaded', function() {
            const registerForm = document.getElementById('registerForm');
            if (registerForm) {
                registerForm.addEventListener('submit', function(e) {
                    const password = document.getElementById('registerPassword');
                    const confirmPassword = document.getElementById('confirmPassword');
                   
                    if (password && confirmPassword && password.value !== confirmPassword.value) {
                        e.preventDefault();
                        alert('Passwords do not match!');
                        password.focus();
                    }
                });
            }

            // Switch to login tab if there's a success message from registration
            <?php if (isset($success) && isset($_POST['register'])): ?>
                const loginTab = new bootstrap.Tab(document.getElementById('login-tab'));
                loginTab.show();
            <?php endif; ?>
        });
    </script>
</body>
</html>