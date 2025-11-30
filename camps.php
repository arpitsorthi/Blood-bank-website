<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();

// Initialize variables
$success = '';
$error = '';

// Handle camp registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_camp'])) {
    $organization_name = $conn->real_escape_string($_POST['organization_name']);
    $camp_date = $conn->real_escape_string($_POST['camp_date']);
    $location = $conn->real_escape_string($_POST['location']);
    $address = $conn->real_escape_string($_POST['address']);
    $estimated_donors = intval($_POST['estimated_donors']);
    $contact_person = $conn->real_escape_string($_POST['contact_person']);
    $contact_phone = $conn->real_escape_string($_POST['contact_phone']);
    $contact_email = $conn->real_escape_string($_POST['contact_email']);
    
    // Validate required fields
    if (empty($organization_name) || empty($camp_date) || empty($location) || empty($address) || empty($contact_person) || empty($contact_phone) || empty($contact_email)) {
        $error = "All required fields must be filled!";
    } else {
        // Validate camp date is in the future
        $today = date('Y-m-d');
        $min_date = date('Y-m-d', strtotime('+2 days'));
        
        if ($camp_date <= $today) {
            $error = "Camp date must be in the future!";
        } elseif ($camp_date < $min_date) {
            $error = "Camp date must be at least 2 days from today!";
        } elseif ($estimated_donors < 10 || $estimated_donors > 1000) {
            $error = "Estimated donors must be between 10 and 1000!";
        } elseif (!filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address!";
        } else {
            // Insert camp request
            $sql = "INSERT INTO donation_camps (organization_name, camp_date, location, address, estimated_donors, contact_person, contact_phone, contact_email) 
                    VALUES ('$organization_name', '$camp_date', '$location', '$address', $estimated_donors, '$contact_person', '$contact_phone', '$contact_email')";
            
            if ($conn->query($sql)) {
                $success = "Camp registration submitted successfully! It will be reviewed by administrators. Your camp will appear in the list once approved.";
            } else {
                $error = "Error submitting camp registration: " . $conn->error;
            }
        }
    }
}

// Get approved upcoming camps for everyone
$upcoming_camps = $conn->query("
    SELECT * FROM donation_camps 
    WHERE camp_date >= CURDATE() AND status = 'Approved' 
    ORDER BY camp_date ASC
") or die("Error getting upcoming camps: " . $conn->error);

// Get all camp requests for the current user (based on contact info)
$user_email = $_SESSION['email'] ?? '';
$user_phone = $_SESSION['phone'] ?? '';
$user_camp_requests = $conn->query("
    SELECT * FROM donation_camps 
    WHERE contact_email = '$user_email' OR contact_phone = '$user_phone'
    ORDER BY created_at DESC
") or die("Error getting user camp requests: " . $conn->error);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Camps</title>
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
        
        .camp-card {
            transition: transform 0.2s;
        }
        
        .camp-card:hover {
            transform: translateY(-5px);
        }
        
        .status-pending { 
            background-color: #fff3cd; 
            color: #856404; 
        }
        .status-approved { 
            background-color: #d4edda; 
            color: #155724; 
        }
        .status-rejected { 
            background-color: #f8d7da; 
            color: #721c24; 
        }
        .status-completed { 
            background-color: #e2e3e5; 
            color: #383d41; 
        }
        
        .required-field::after {
            content: " *";
            color: var(--medical-red);
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <!-- Replace the entire navbar in camps.php with this: -->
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
                        <a class="nav-link active" href="camps.php">Camps</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin-login.php">Admin Panel</a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">Welcome, <?php echo $_SESSION['name']; ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?logout=true">Logout</a>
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
                        <a class="nav-link" href="index.php">Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <h2 class="mb-4">Camp & Donation Management</h2>
        
        <!-- Alerts -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row mb-4">
            <!-- Register Camp Form -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header medical-bg">
                        <h5 class="mb-0">Register Blood Donation Camp</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" id="campForm">
                            <input type="hidden" name="register_camp" value="1">
                            
                            <div class="mb-3">
                                <label for="organizationName" class="form-label required-field">Organization Name</label>
                                <input type="text" class="form-control" id="organizationName" name="organization_name" 
                                       value="<?php echo isset($_POST['organization_name']) ? htmlspecialchars($_POST['organization_name']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="campDate" class="form-label required-field">Camp Date</label>
                                <input type="date" class="form-control" id="campDate" name="camp_date" 
                                       value="<?php echo isset($_POST['camp_date']) ? htmlspecialchars($_POST['camp_date']) : ''; ?>" 
                                       required>
                                <div class="form-text">Camp date must be at least 2 days from today</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="location" class="form-label required-field">Location Name</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" 
                                       placeholder="e.g., Community Hall, School Auditorium" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label required-field">Full Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" 
                                          placeholder="Full street address with city and zip code" required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="estimatedDonors" class="form-label required-field">Estimated Number of Donors</label>
                                <input type="number" class="form-control" id="estimatedDonors" name="estimated_donors" 
                                       value="<?php echo isset($_POST['estimated_donors']) ? htmlspecialchars($_POST['estimated_donors']) : '50'; ?>" 
                                       min="10" max="1000" required>
                                <div class="form-text">Minimum 10 donors, maximum 1000 donors</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="contactPerson" class="form-label required-field">Contact Person Name</label>
                                <input type="text" class="form-control" id="contactPerson" name="contact_person" 
                                       value="<?php echo isset($_POST['contact_person']) ? htmlspecialchars($_POST['contact_person']) : htmlspecialchars($_SESSION['name']); ?>" 
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="contactPhone" class="form-label required-field">Contact Phone</label>
                                <input type="tel" class="form-control" id="contactPhone" name="contact_phone" 
                                       value="<?php echo isset($_POST['contact_phone']) ? htmlspecialchars($_POST['contact_phone']) : (isset($_SESSION['phone']) ? htmlspecialchars($_SESSION['phone']) : ''); ?>" 
                                       pattern="[0-9]{10}" required>
                                <div class="form-text">10-digit phone number without spaces or dashes</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="contactEmail" class="form-label required-field">Contact Email</label>
                                <input type="email" class="form-control" id="contactEmail" name="contact_email" 
                                       value="<?php echo isset($_POST['contact_email']) ? htmlspecialchars($_POST['contact_email']) : (isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''); ?>" 
                                       required>
                            </div>
                            
                            <button type="submit" class="btn medical-btn w-100">
                                <i class="bi bi-send-check"></i> Submit Camp Registration
                            </button>
                        </form>
                    </div>
                </div>

                <!-- My Camp Requests Section -->
                <?php if ($user_camp_requests->num_rows > 0): ?>
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-check"></i> My Camp Requests
                            <span class="badge bg-light text-dark float-end"><?php echo $user_camp_requests->num_rows; ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Organization</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($camp = $user_camp_requests->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <small><strong><?php echo htmlspecialchars($camp['organization_name']); ?></strong></small>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($camp['location']); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo date('M j, Y', strtotime($camp['camp_date'])); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge status-<?php echo strtolower($camp['status']); ?>">
                                                <?php echo $camp['status']; ?>
                                            </span>
                                            <?php if ($camp['status'] == 'Pending'): ?>
                                                <br><small class="text-muted">Awaiting approval</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Donor Information & Upcoming Camps -->
            <div class="col-md-6">
                <!-- Upcoming Camps Section -->
                <div class="card mb-4">
                    <div class="card-header medical-bg">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-event"></i> Upcoming Blood Donation Camps
                            <?php if ($upcoming_camps->num_rows > 0): ?>
                                <span class="badge bg-light text-dark float-end"><?php echo $upcoming_camps->num_rows; ?> camps</span>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($upcoming_camps->num_rows > 0): ?>
                            <div class="row">
                                <?php 
                                $upcoming_camps->data_seek(0); // Reset pointer
                                while($camp = $upcoming_camps->fetch_assoc()): 
                                    $camp_date = new DateTime($camp['camp_date']);
                                    $today = new DateTime();
                                    $days_until = $today->diff($camp_date)->days;
                                    $is_soon = $days_until <= 7;
                                    $is_tomorrow = $days_until == 1;
                                    $is_today = $days_until == 0;
                                ?>
                                <div class="col-12 mb-3">
                                    <div class="card camp-card h-100 border-<?php echo $is_today ? 'danger' : ($is_soon ? 'warning' : 'success'); ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title mb-0"><?php echo htmlspecialchars($camp['organization_name']); ?></h6>
                                                <?php if ($is_today): ?>
                                                    <span class="badge bg-danger">Today!</span>
                                                <?php elseif ($is_tomorrow): ?>
                                                    <span class="badge bg-warning text-dark">Tomorrow!</span>
                                                <?php elseif ($is_soon): ?>
                                                    <span class="badge bg-warning text-dark">Soon!</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <p class="card-text mb-2">
                                                <i class="bi bi-calendar-event text-primary"></i> 
                                                <strong><?php echo date('l, F j, Y', strtotime($camp['camp_date'])); ?></strong>
                                            </p>
                                            
                                            <p class="card-text mb-2">
                                                <i class="bi bi-geo-alt text-success"></i> 
                                                <?php echo htmlspecialchars($camp['location']); ?>
                                            </p>
                                            
                                            <p class="card-text mb-2">
                                                <i class="bi bi-people text-info"></i> 
                                                <?php echo $camp['estimated_donors']; ?> estimated donors
                                            </p>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($camp['contact_phone']); ?>
                                                    <?php if (!empty($camp['contact_email'])): ?>
                                                        <br><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($camp['contact_email']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            
                                            <div class="mt-3">
                                                <small class="text-muted">
                                                    <strong>Address:</strong><br>
                                                    <?php echo nl2br(htmlspecialchars($camp['address'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <small class="text-muted">
                                                <i class="bi bi-clock"></i> 
                                                <?php 
                                                if ($is_today) {
                                                    echo "<strong>Happening Today!</strong>";
                                                } elseif ($is_tomorrow) {
                                                    echo "<strong>Tomorrow!</strong>";
                                                } else {
                                                    echo "In " . $days_until . " days";
                                                }
                                                ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x" style="font-size: 3rem; color: #6c757d;"></i>
                                <p class="text-muted mt-2">No upcoming camps scheduled. Check back later or register a new camp.</p>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <a href="admin-panel.php#camps" class="btn medical-btn btn-sm">
                                        <i class="bi bi-gear"></i> Manage Camp Requests
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Donor Information -->
                <div class="card">
                    <div class="card-header medical-bg">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> Donor Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <h6>Eligibility Criteria for Blood Donation</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="small">
                                    <li><strong>Age:</strong> 18-65 years</li>
                                    <li><strong>Weight:</strong> ≥50 kg</li>
                                    <li><strong>Hemoglobin:</strong> ≥12.5 g/dL</li>
                                    <li><strong>Health:</strong> Good general health</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="small">
                                    <li><strong>No fever</strong> in last 2 weeks</li>
                                    <li><strong>No tattoos</strong> in last 6 months</li>
                                    <li><strong>Not pregnant</strong> or breastfeeding</li>
                                    <li><strong>No major surgery</strong> in 6 months</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <h6>Benefits of Blood Donation</h6>
                            <ul class="small">
                                <li>Free health checkup</li>
                                <li>Reduces risk of heart disease</li>
                                <li>Burns calories (approx. 650 per donation)</li>
                                <li>Stimulates blood cell production</li>
                                <li><strong>Saves up to 3 lives!</strong></li>
                            </ul>
                        </div>

                        <!-- Quick Stats -->
                        <div class="row text-center mt-3 p-2" style="background-color: #f8f9fa; border-radius: 8px;">
                            <div class="col-4">
                                <h5 class="text-danger mb-1">1</h5>
                                <small class="text-muted">Donation<br>saves 3 lives</small>
                            </div>
                            <div class="col-4">
                                <h5 class="text-danger mb-1">42</h5>
                                <small class="text-muted">Days between<br>donations</small>
                            </div>
                            <div class="col-4">
                                <h5 class="text-danger mb-1">56</h5>
                                <small class="text-muted">Days for red cells<br>renewal</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum date to 2 days from today for camp date
        document.addEventListener('DOMContentLoaded', function() {
            const campDate = document.getElementById('campDate');
            if (campDate) {
                const today = new Date();
                const minDate = new Date(today);
                minDate.setDate(minDate.getDate() + 2); // Minimum 2 days from today
                
                // Format date for input min attribute
                const minDateString = minDate.toISOString().split('T')[0];
                campDate.min = minDateString;
                
                // If no value set, set to min date
                if (!campDate.value) {
                    campDate.value = minDateString;
                }
                
                // Add validation for date selection
                campDate.addEventListener('change', function() {
                    const selectedDate = new Date(this.value);
                    if (selectedDate < minDate) {
                        alert('Camp date must be at least 2 days from today! Please select a later date.');
                        this.value = minDateString;
                    }
                });
            }

            // Phone number validation - allow only numbers
            const phoneInput = document.getElementById('contactPhone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                    if (this.value.length > 10) {
                        this.value = this.value.slice(0, 10);
                    }
                });
            }

            // Form validation
            const campForm = document.getElementById('campForm');
            if (campForm) {
                campForm.addEventListener('submit', function(e) {
                    const estimatedDonors = document.getElementById('estimatedDonors');
                    const campDate = document.getElementById('campDate');
                    const phone = document.getElementById('contactPhone');
                    
                    let isValid = true;
                    let errorMessage = '';
                    
                    // Check estimated donors
                    if (estimatedDonors.value < 10 || estimatedDonors.value > 1000) {
                        isValid = false;
                        errorMessage = 'Estimated donors must be between 10 and 1000.';
                        estimatedDonors.focus();
                    }
                    
                    // Check phone number
                    if (phone.value.length !== 10) {
                        isValid = false;
                        errorMessage = 'Please enter a valid 10-digit phone number.';
                        if (isValid) phone.focus(); // Only focus if this is the first error
                    }
                    
                    // Check camp date
                    const selectedDate = new Date(campDate.value);
                    const minDate = new Date();
                    minDate.setDate(minDate.getDate() + 2);
                    
                    if (selectedDate < minDate) {
                        isValid = false;
                        errorMessage = 'Camp date must be at least 2 days from today.';
                        if (isValid) campDate.focus();
                    }
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert('Please fix the following error:\n' + errorMessage);
                    }
                });
            }

            // Auto-fill contact person with user's name if empty
            const contactPerson = document.getElementById('contactPerson');
            const userName = '<?php echo htmlspecialchars($_SESSION['name']); ?>';
            if (contactPerson && !contactPerson.value && userName) {
                contactPerson.value = userName;
            }
        });
    </script>
</body>
</html>