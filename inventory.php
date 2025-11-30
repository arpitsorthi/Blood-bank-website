<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_expired'])) {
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
    <title>Blood Bank - Inventory</title>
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
        
        .expired {
            background-color: #f8d7da;
        }
        
        .low-stock {
            background-color: #fff3cd;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <!-- Replace the entire navbar in inventory.php with this: -->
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
                        <a class="nav-link active" href="inventory.php">Inventory</a>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Blood Inventory Management</h2>
            <div>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="remove_expired" class="btn btn-warning">
                        <i class="bi bi-trash"></i> Remove Expired Stock
                    </button>
                </form>
            </div>
        </div>
        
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
        
        <!-- Inventory Table -->
        <div class="card">
            <div class="card-header medical-bg">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>