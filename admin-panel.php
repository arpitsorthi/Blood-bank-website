<?php
session_start();
require_once 'config.php';

// Redirect to admin login if not authenticated as admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit();
}

$conn = getDBConnection();

// Handle ALL admin actions including inventory
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_request_status'])) {
        $request_id = intval($_POST['request_id']);
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE blood_requests SET status = '$status' WHERE id = $request_id";
        $conn->query($sql);
        $success = "Request status updated successfully!";
    } elseif (isset($_POST['update_camp_status'])) {
        $camp_id = intval($_POST['camp_id']);
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE donation_camps SET status = '$status' WHERE id = $camp_id";
        $conn->query($sql);
        $success = "Camp status updated successfully!";
    } elseif (isset($_POST['add_donor'])) {
        $name = $conn->real_escape_string($_POST['name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $blood_group = $conn->real_escape_string($_POST['blood_group']);
        $dob = $conn->real_escape_string($_POST['date_of_birth']);
        $gender = $conn->real_escape_string($_POST['gender']);
        $address = $conn->real_escape_string($_POST['address']);
        
        $donor_id = 'D' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        $sql = "INSERT INTO donors (donor_id, name, email, phone, blood_group, date_of_birth, gender, address) 
                VALUES ('$donor_id', '$name', '$email', '$phone', '$blood_group', '$dob', '$gender', '$address')";
        
        if ($conn->query($sql)) {
            $success = "Donor added successfully with ID: $donor_id";
        } else {
            $error = "Error adding donor: " . $conn->error;
        }
    } elseif (isset($_POST['add_stock'])) {
        $blood_group = $conn->real_escape_string($_POST['blood_group']);
        $component_type = $conn->real_escape_string($_POST['component_type']);
        $quantity = intval($_POST['quantity']);
        $collection_date = $conn->real_escape_string($_POST['collection_date']);
        
        // Calculate expiry date based on component type
        $expiry_date = date('Y-m-d', strtotime($collection_date));
        if ($component_type === 'Whole Blood' || $component_type === 'Packed Red Blood Cells') {
            $expiry_date = date('Y-m-d', strtotime($collection_date . ' + 42 days'));
        } elseif ($component_type === 'Plasma') {
            $expiry_date = date('Y-m-d', strtotime($collection_date . ' + 1 year'));
        } elseif ($component_type === 'Platelets') {
            $expiry_date = date('Y-m-d', strtotime($collection_date . ' + 5 days'));
        }
        
        $sql = "INSERT INTO blood_inventory (blood_group, component_type, quantity, collection_date, expiry_date) 
                VALUES ('$blood_group', '$component_type', $quantity, '$collection_date', '$expiry_date')";
        
        if ($conn->query($sql)) {
            $success = "Blood stock added successfully!";
        } else {
            $error = "Error adding blood stock: " . $conn->error;
        }
    } elseif (isset($_POST['remove_expired'])) {
        $sql = "UPDATE blood_inventory SET status = 'expired' WHERE expiry_date < CURDATE() AND status = 'available'";
        if ($conn->query($sql)) {
            $success = "Expired stock marked as expired!";
        }
    } elseif (isset($_POST['delete_item'])) {
        $id = intval($_POST['item_id']);
        $sql = "DELETE FROM blood_inventory WHERE id = $id";
        if ($conn->query($sql)) {
            $success = "Item deleted successfully!";
        }
    }
}

// Get statistics for admin panel
$total_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE role != 'admin'")->fetch_assoc()['total'];
$total_donors = $conn->query("SELECT COUNT(*) as total FROM donors")->fetch_assoc()['total'];
$total_requests = $conn->query("SELECT COUNT(*) as total FROM blood_requests")->fetch_assoc()['total'];
$total_camps = $conn->query("SELECT COUNT(*) as total FROM donation_camps")->fetch_assoc()['total'];

// Get inventory statistics
$total_stock = $conn->query("SELECT SUM(quantity) as total FROM blood_inventory WHERE status = 'available' AND expiry_date >= CURDATE()")->fetch_assoc()['total'];
$expired_stock = $conn->query("SELECT SUM(quantity) as total FROM blood_inventory WHERE status = 'expired' OR expiry_date < CURDATE()")->fetch_assoc()['total'];
$low_stock = $conn->query("SELECT COUNT(*) as total FROM blood_inventory WHERE quantity < 10 AND status = 'available' AND expiry_date >= CURDATE()")->fetch_assoc()['total'];

// Get recent login logs
$login_logs = $conn->query("
    SELECT ll.*, u.name, u.role 
    FROM login_logs ll 
    LEFT JOIN users u ON ll.user_id = u.id 
    ORDER BY ll.login_time DESC 
    LIMIT 10
");

// Get pending requests
$pending_requests = $conn->query("
    SELECT br.*, u.name as hospital_name 
    FROM blood_requests br 
    LEFT JOIN users u ON br.hospital_id = u.id 
    WHERE br.status = 'Pending' 
    ORDER BY br.request_date DESC
");

// Get camp requests
$camp_requests = $conn->query("
    SELECT * FROM donation_camps 
    WHERE status = 'Pending' 
    ORDER BY created_at DESC
");

// Get all donors
$donors = $conn->query("SELECT * FROM donors ORDER BY created_at DESC LIMIT 10");

// Get inventory data
$inventory = $conn->query("
    SELECT * FROM blood_inventory 
    ORDER BY 
        CASE 
            WHEN expiry_date < CURDATE() THEN 0
            WHEN quantity < 10 THEN 1
            ELSE 2
        END,
        expiry_date ASC
");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Blood Bank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --medical-red: #dc143c;
            --medical-dark-red: #b01030;
            --medical-light-grey: #f8f9fa;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--medical-red), var(--medical-dark-red));
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
        }
        
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 5px;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--medical-red);
        }
        
        .medical-btn {
            background-color: var(--medical-red);
            color: white;
            border: none;
        }
        
        .medical-btn:hover {
            background-color: var(--medical-dark-red);
            color: white;
        }
        
        .expired {
            background-color: #f8d7da;
        }
        
        .low-stock {
            background-color: #fff3cd;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar d-md-block">
                <div class="text-center mb-4">
                    <h4><i class="bi bi-droplet"></i> Admin Panel</h4>
                    <p class="mb-0">Welcome, <?php echo $_SESSION['admin_name']; ?></p>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#dashboard" data-bs-toggle="tab">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="#inventory" data-bs-toggle="tab">
                        <i class="bi bi-droplet me-2"></i> Inventory Management
                    </a>
                    <a class="nav-link" href="#requests" data-bs-toggle="tab">
                        <i class="bi bi-clipboard-check me-2"></i> Blood Requests
                    </a>
                    <a class="nav-link" href="#camps" data-bs-toggle="tab">
                        <i class="bi bi-calendar-event me-2"></i> Donation Camps
                    </a>
                    <a class="nav-link" href="#donors" data-bs-toggle="tab">
                        <i class="bi bi-person-plus me-2"></i> Donor Management
                    </a>
                    <a class="nav-link" href="#logs" data-bs-toggle="tab">
                        <i class="bi bi-clock-history me-2"></i> Login Logs
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboard">
                        <h2 class="mb-4">Admin Dashboard</h2>
                        
                        <!-- Alerts -->
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Statistics Cards -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <i class="bi bi-people text-primary" style="font-size: 2rem;"></i>
                                    <h5>Total Users</h5>
                                    <div class="stat-number"><?php echo $total_users; ?></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <i class="bi bi-person-plus text-success" style="font-size: 2rem;"></i>
                                    <h5>Total Donors</h5>
                                    <div class="stat-number"><?php echo $total_donors; ?></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <i class="bi bi-clipboard-check text-warning" style="font-size: 2rem;"></i>
                                    <h5>Total Requests</h5>
                                    <div class="stat-number"><?php echo $total_requests; ?></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <i class="bi bi-calendar-event text-info" style="font-size: 2rem;"></i>
                                    <h5>Total Camps</h5>
                                    <div class="stat-number"><?php echo $total_camps; ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Inventory Statistics -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="stat-card">
                                    <i class="bi bi-droplet-fill text-success" style="font-size: 2rem;"></i>
                                    <h5>Available Stock</h5>
                                    <div class="stat-number"><?php echo $total_stock ?: '0'; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card">
                                    <i class="bi bi-exclamation-triangle text-warning" style="font-size: 2rem;"></i>
                                    <h5>Low Stock Items</h5>
                                    <div class="stat-number"><?php echo $low_stock; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card">
                                    <i class="bi bi-droplet text-danger" style="font-size: 2rem;"></i>
                                    <h5>Expired Stock</h5>
                                    <div class="stat-number"><?php echo $expired_stock ?: '0'; ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="mb-0">Quick Actions</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-grid gap-2">
                                            <a href="#inventory" class="btn medical-btn" data-bs-toggle="tab">
                                                <i class="bi bi-droplet"></i> Manage Inventory
                                            </a>
                                            <a href="#donors" class="btn btn-success" data-bs-toggle="tab">
                                                <i class="bi bi-person-plus"></i> Add New Donor
                                            </a>
                                            <a href="#requests" class="btn btn-warning" data-bs-toggle="tab">
                                                <i class="bi bi-clipboard-check"></i> Review Requests
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0">Recent Activity</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="list-group">
                                            <?php while($log = $login_logs->fetch_assoc()): ?>
                                            <div class="list-group-item">
                                                <small>
                                                    <strong><?php echo $log['name'] ?: $log['username']; ?></strong> 
                                                    (<?php echo $log['role']; ?>) logged in
                                                    <br>
                                                    <span class="text-muted">
                                                        <?php echo date('M j, Y g:i A', strtotime($log['login_time'])); ?>
                                                    </span>
                                                </small>
                                            </div>
                                            <?php endwhile; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Inventory Management Tab -->
                    <div class="tab-pane fade" id="inventory">
                        <h2 class="mb-4">Blood Inventory Management</h2>
                        
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <button class="btn medical-btn me-2" data-bs-toggle="modal" data-bs-target="#addStockModal">
                                    <i class="bi bi-plus-circle"></i> Add Stock
                                </button>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="remove_expired" class="btn btn-warning">
                                        <i class="bi bi-trash"></i> Remove Expired Stock
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Inventory Table -->
                        <div class="card">
                            <div class="card-header medical-bg text-white">
                                <h5 class="mb-0">Blood Stock Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Blood Group</th>
                                                <th>Component Type</th>
                                                <th>Quantity (Units)</th>
                                                <th>Collection Date</th>
                                                <th>Expiry Date</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($item = $inventory->fetch_assoc()): 
                                                $is_expired = strtotime($item['expiry_date']) < time();
                                                $is_low_stock = $item['quantity'] < 10 && !$is_expired;
                                            ?>
                                            <tr class="<?php echo $is_expired ? 'expired' : ($is_low_stock ? 'low-stock' : ''); ?>">
                                                <td><?php echo $item['blood_group']; ?></td>
                                                <td><?php echo $item['component_type']; ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td><?php echo date('M j, Y', strtotime($item['collection_date'])); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($item['expiry_date'])); ?></td>
                                                <td>
                                                    <?php if ($is_expired): ?>
                                                        <span class="badge bg-danger">Expired</span>
                                                    <?php elseif ($is_low_stock): ?>
                                                        <span class="badge bg-warning">Low Stock</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Available</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                        <button type="submit" name="delete_item" class="btn btn-sm btn-danger" 
                                                                onclick="return confirm('Are you sure you want to delete this item?')">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Blood Requests Tab -->
                    <div class="tab-pane fade" id="requests">
                        <h2 class="mb-4">Blood Request Management</h2>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Pending Blood Requests</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Request ID</th>
                                                <th>Hospital</th>
                                                <th>Blood Group</th>
                                                <th>Component</th>
                                                <th>Quantity</th>
                                                <th>Urgency</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($request = $pending_requests->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $request['request_id']; ?></td>
                                                <td><?php echo $request['hospital_name']; ?></td>
                                                <td><?php echo $request['blood_group']; ?></td>
                                                <td><?php echo $request['component_type']; ?></td>
                                                <td><?php echo $request['quantity']; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $request['urgency'] == 'Critical' ? 'danger' : 'info'; ?>">
                                                        <?php echo $request['urgency']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($request['request_date'])); ?></td>
                                                <td>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                            <option value="Pending" <?php echo $request['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="Approved" <?php echo $request['status'] == 'Approved' ? 'selected' : ''; ?>>Approve</option>
                                                            <option value="Rejected" <?php echo $request['status'] == 'Rejected' ? 'selected' : ''; ?>>Reject</option>
                                                            <option value="Dispatching" <?php echo $request['status'] == 'Dispatching' ? 'selected' : ''; ?>>Dispatching</option>
                                                            <option value="Delivered" <?php echo $request['status'] == 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                        </select>
                                                        <input type="hidden" name="update_request_status" value="1">
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Donation Camps Tab -->
                    <div class="tab-pane fade" id="camps">
                        <h2 class="mb-4">Donation Camp Management</h2>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Pending Camp Requests</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Organization</th>
                                                <th>Date</th>
                                                <th>Location</th>
                                                <th>Address</th>
                                                <th>Estimated Donors</th>
                                                <th>Contact</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($camp = $camp_requests->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $camp['organization_name']; ?></td>
                                                <td><?php echo date('M j, Y', strtotime($camp['camp_date'])); ?></td>
                                                <td><?php echo $camp['location']; ?></td>
                                                <td><?php echo $camp['address']; ?></td>
                                                <td><?php echo $camp['estimated_donors']; ?></td>
                                                <td>
                                                    <small>
                                                        <?php echo $camp['contact_person']; ?><br>
                                                        <?php echo $camp['contact_phone']; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="camp_id" value="<?php echo $camp['id']; ?>">
                                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                            <option value="Pending" <?php echo $camp['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="Approved" <?php echo $camp['status'] == 'Approved' ? 'selected' : ''; ?>>Approve</option>
                                                            <option value="Rejected" <?php echo $camp['status'] == 'Rejected' ? 'selected' : ''; ?>>Reject</option>
                                                        </select>
                                                        <input type="hidden" name="update_camp_status" value="1">
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Donor Management Tab -->
                    <div class="tab-pane fade" id="donors">
                        <h2 class="mb-4">Donor Management</h2>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Add New Donor</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <input type="hidden" name="add_donor" value="1">
                                            <div class="mb-3">
                                                <label class="form-label">Full Name</label>
                                                <input type="text" name="name" class="form-control" required>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" name="email" class="form-control">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Phone</label>
                                                        <input type="tel" name="phone" class="form-control">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Blood Group</label>
                                                        <select name="blood_group" class="form-select" required>
                                                            <option value="">Select Blood Group</option>
                                                            <option value="A+">A+</option>
                                                            <option value="A-">A-</option>
                                                            <option value="B+">B+</option>
                                                            <option value="B-">B-</option>
                                                            <option value="AB+">AB+</option>
                                                            <option value="AB-">AB-</option>
                                                            <option value="O+">O+</option>
                                                            <option value="O-">O-</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Gender</label>
                                                        <select name="gender" class="form-select" required>
                                                            <option value="">Select Gender</option>
                                                            <option value="Male">Male</option>
                                                            <option value="Female">Female</option>
                                                            <option value="Other">Other</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Date of Birth</label>
                                                <input type="date" name="date_of_birth" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Address</label>
                                                <textarea name="address" class="form-control" rows="3"></textarea>
                                            </div>
                                            <button type="submit" class="btn medical-btn w-100">Add Donor</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Recent Donors</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Donor ID</th>
                                                        <th>Name</th>
                                                        <th>Blood Group</th>
                                                        <th>Phone</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php while($donor = $donors->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo $donor['donor_id']; ?></td>
                                                        <td><?php echo $donor['name']; ?></td>
                                                        <td><?php echo $donor['blood_group']; ?></td>
                                                        <td><?php echo $donor['phone']; ?></td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Login Logs Tab -->
                    <div class="tab-pane fade" id="logs">
                        <h2 class="mb-4">Login Activity Logs</h2>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Recent Login Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Role</th>
                                                <th>Login Time</th>
                                                <th>IP Address</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            // Reset pointer and fetch again
                                            $login_logs->data_seek(0);
                                            while($log = $login_logs->fetch_assoc()): 
                                            ?>
                                            <tr>
                                                <td><?php echo $log['name'] ?: $log['username']; ?></td>
                                                <td><?php echo $log['role']; ?></td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($log['login_time'])); ?></td>
                                                <td><?php echo $log['ip_address']; ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Stock Modal -->
    <div class="modal fade" id="addStockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header medical-bg text-white">
                    <h5 class="modal-title">Add New Blood Stock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_stock" value="1">
                        <div class="mb-3">
                            <label for="bloodGroup" class="form-label">Blood Group</label>
                            <select class="form-select" id="bloodGroup" name="blood_group" required>
                                <option value="">Select Blood Group</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="componentType" class="form-label">Component Type</label>
                            <select class="form-select" id="componentType" name="component_type" required>
                                <option value="">Select Component Type</option>
                                <option value="Whole Blood">Whole Blood</option>
                                <option value="Plasma">Plasma</option>
                                <option value="Platelets">Platelets</option>
                                <option value="Packed Red Blood Cells">Packed Red Blood Cells</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity (Units)</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label for="collectionDate" class="form-label">Collection Date</label>
                            <input type="date" class="form-control" id="collectionDate" name="collection_date" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn medical-btn">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Activate tab from URL hash
        document.addEventListener('DOMContentLoaded', function() {
            var triggerTabList = [].slice.call(document.querySelectorAll('a[data-bs-toggle="tab"]'))
            triggerTabList.forEach(function (triggerEl) {
                var tabTrigger = new bootstrap.Tab(triggerEl)
                
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault()
                    tabTrigger.show()
                })
            })
            
            // Show tab based on URL hash
            if (window.location.hash) {
                var triggerEl = document.querySelector('a[href="' + window.location.hash + '"]')
                if (triggerEl) {
                    bootstrap.Tab.getInstance(triggerEl).show()
                }
            }
            
            // Set today's date as default for collection date
            document.getElementById('collectionDate').valueAsDate = new Date();
        });
    </script>
</body>
</html>