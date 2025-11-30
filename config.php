<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bbms');

// Create connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Initialize database tables
function initializeDatabase() {
    $conn = getDBConnection();
    
    // Users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'hospital', 'donor') NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $conn->query($sql);
    
    // Login logs table
    $sql = "CREATE TABLE IF NOT EXISTS login_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        username VARCHAR(50),
        login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ip_address VARCHAR(45),
        user_agent TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )";
    
    $conn->query($sql);
    
    // Blood inventory table
    $sql = "CREATE TABLE IF NOT EXISTS blood_inventory (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
        component_type ENUM('Whole Blood', 'Plasma', 'Platelets', 'Packed Red Blood Cells') NOT NULL,
        quantity INT NOT NULL,
        collection_date DATE NOT NULL,
        expiry_date DATE NOT NULL,
        status ENUM('available', 'expired', 'used') DEFAULT 'available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $conn->query($sql);
    
    // Blood requests table
    $sql = "CREATE TABLE IF NOT EXISTS blood_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id VARCHAR(20) UNIQUE NOT NULL,
        hospital_id INT,
        blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
        component_type ENUM('Whole Blood', 'Plasma', 'Platelets', 'Packed Red Blood Cells') NOT NULL,
        quantity INT NOT NULL,
        urgency ENUM('Routine', 'Critical') NOT NULL,
        patient_details TEXT,
        status ENUM('Pending', 'Approved', 'Rejected', 'Dispatching', 'Delivered') DEFAULT 'Pending',
        request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (hospital_id) REFERENCES users(id)
    )";
    
    $conn->query($sql);
    
    // Donation camps table
    $sql = "CREATE TABLE IF NOT EXISTS donation_camps (
        id INT AUTO_INCREMENT PRIMARY KEY,
        organization_name VARCHAR(255) NOT NULL,
        camp_date DATE NOT NULL,
        location VARCHAR(255) NOT NULL,
        address TEXT NOT NULL,
        estimated_donors INT NOT NULL,
        contact_person VARCHAR(100) NOT NULL,
        contact_phone VARCHAR(20) NOT NULL,
        contact_email VARCHAR(100),
        status ENUM('Pending', 'Approved', 'Rejected', 'Completed') DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $conn->query($sql);
    
    // Donors table
    $sql = "CREATE TABLE IF NOT EXISTS donors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        donor_id VARCHAR(20) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
        date_of_birth DATE,
        gender ENUM('Male', 'Female', 'Other'),
        address TEXT,
        last_donation_date DATE,
        eligibility_status ENUM('Eligible', 'Not Eligible', 'Pending') DEFAULT 'Pending',
        medical_conditions TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $conn->query($sql);
    
    // Create default admin user
    $sql = "INSERT IGNORE INTO users (username, password, role, name, email) 
            VALUES ('admin', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', 'admin', 'System Administrator', 'admin@bloodbank.com')";
    $conn->query($sql);
    
    $conn->close();
}

// Call initialize function
initializeDatabase();
?>