<?php
session_start();
require_once 'config.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();

// Get statistics
$total_blood_bags = $conn->query("SELECT SUM(quantity) as total FROM blood_inventory WHERE status = 'available'")->fetch_assoc()['total'];
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM blood_requests WHERE status = 'Pending'")->fetch_assoc()['total'];
$upcoming_camps = $conn->query("SELECT COUNT(*) as total FROM donation_camps WHERE camp_date >= CURDATE() AND status = 'Approved'")->fetch_assoc()['total'];

// Get critical stock levels
$critical_stock = $conn->query("
    SELECT blood_group, SUM(quantity) as total 
    FROM blood_inventory 
    WHERE status = 'available' 
    GROUP BY blood_group 
    HAVING total < 10
");

// Get recent requests
$recent_requests = $conn->query("
    SELECT br.*, u.name as hospital_name 
    FROM blood_requests br 
    LEFT JOIN users u ON br.hospital_id = u.id 
    ORDER BY br.request_date DESC 
    LIMIT 5
");

// Get upcoming camps
$upcoming_camps_list = $conn->query("
    SELECT * FROM donation_camps 
    WHERE camp_date >= CURDATE() AND status = 'Approved' 
    ORDER BY camp_date ASC 
    LIMIT 5
");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Dashboard</title>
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
            transition: transform 0.2s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .alert-critical {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        
        .stat-card {
            text-align: center;
            padding: 20px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--medical-red);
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
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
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
        <h2 class="mb-4">Welcome, <?php echo $_SESSION['name']; ?>!</h2>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="bi bi-droplet-fill text-danger" style="font-size: 2rem;"></i>
                        <h5 class="card-title mt-2">Total Blood Bags</h5>
                        <div class="stat-number"><?php echo $total_blood_bags ?: 0; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="bi bi-clock-history text-warning" style="font-size: 2rem;"></i>
                        <h5 class="card-title mt-2">Pending Requests</h5>
                        <div class="stat-number"><?php echo $pending_requests; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="bi bi-calendar-event text-info" style="font-size: 2rem;"></i>
                        <h5 class="card-title mt-2">Upcoming Camps</h5>
                        <div class="stat-number"><?php echo $upcoming_camps; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Critical Stock Alerts -->
        <?php if ($critical_stock->num_rows > 0): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header medical-bg">
                        <h5 class="mb-0">Critical Stock Levels</h5>
                    </div>
                    <div class="card-body">
                        <?php while($stock = $critical_stock->fetch_assoc()): ?>
                        <div class="alert alert-critical d-flex align-items-center" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <div>
                                <strong><?php echo $stock['blood_group']; ?></strong> is running low (only <?php echo $stock['total']; ?> units remaining)
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Recent Activity -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header medical-bg">
                        <h5 class="mb-0">Recent Requests</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php while($request = $recent_requests->fetch_assoc()): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo $request['hospital_name']; ?></h6>
                                    <small class="text-muted">Requested <?php echo $request['quantity']; ?> units of <?php echo $request['blood_group']; ?></small>
                                </div>
                                <span class="badge bg-<?php 
                                    switch($request['status']) {
                                        case 'Pending': echo 'warning'; break;
                                        case 'Approved': echo 'info'; break;
                                        case 'Dispatching': echo 'primary'; break;
                                        case 'Delivered': echo 'success'; break;
                                        default: echo 'secondary';
                                    }
                                ?> rounded-pill"><?php echo $request['status']; ?></span>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header medical-bg">
                        <h5 class="mb-0">Upcoming Blood Donation Camps</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php while($camp = $upcoming_camps_list->fetch_assoc()): ?>
                            <div class="list-group-item">
                                <h6 class="mb-1"><?php echo $camp['organization_name']; ?></h6>
                                <small class="text-muted"><?php echo date('F j, Y', strtotime($camp['camp_date'])); ?> | <?php echo $camp['location']; ?></small>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>