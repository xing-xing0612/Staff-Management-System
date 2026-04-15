<?php
require_once 'config.php';

// SQL to create tables for attendance system
$sql_queries = [
    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        position VARCHAR(100),
        department VARCHAR(100),
        avatar VARCHAR(255) DEFAULT NULL,
        role ENUM('admin', 'employee') DEFAULT 'employee',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    // Attendance table
    "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        date DATE NOT NULL,
        clock_in_time TIME NULL,
        clock_in_photo VARCHAR(255) DEFAULT NULL,
        clock_out_time TIME NULL,
        clock_out_photo VARCHAR(255) DEFAULT NULL,
        status ENUM('present', 'absent', 'late', 'half_day') DEFAULT 'absent',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",

    // Leave applications table
    "CREATE TABLE IF NOT EXISTS leave_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        leave_type VARCHAR(50) NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        reason TEXT,
        leave_document VARCHAR(255) DEFAULT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved_by INT NULL,
        approved_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
    )",

    // Payroll/Kiragaji table
    "CREATE TABLE IF NOT EXISTS payroll (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        month_year VARCHAR(7) NOT NULL, -- Format: YYYY-MM
        basic_salary DECIMAL(10, 2) NOT NULL,
        allowances DECIMAL(10, 2) DEFAULT 0.00,
        deductions DECIMAL(10, 2) DEFAULT 0.00,
        net_salary DECIMAL(10, 2) NOT NULL,
        worked_days INT DEFAULT 0,
        total_leave_days INT DEFAULT 0,
        status ENUM('draft', 'processed', 'paid') DEFAULT 'draft',
        processed_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
];

$success = true;
foreach ($sql_queries as $sql) {
    if (!mysqli_query($connection, $sql)) {
        echo "Error creating table: " . mysqli_error($connection) . "\n";
        $success = false;
    }
}

if ($success) {
    // Insert admin user if not exists
    $admin_check = "SELECT id FROM users WHERE username='admin'";
    $result = mysqli_query($connection, $admin_check);
    
    if (mysqli_num_rows($result) == 0) {
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = "INSERT INTO users (username, password, email, full_name, position, role) VALUES 
                         ('admin', '$password_hash', 'admin@company.com', 'Admin User', 'Administrator', 'admin')";
        
        if (mysqli_query($connection, $insert_admin)) {
            echo "Database initialized successfully!\n";
            echo "Admin user created:\n";
            echo "Username: admin\n";
            echo "Password: admin123\n";
        } else {
            echo "Error creating admin user: " . mysqli_error($connection) . "\n";
        }
    } else {
        echo "Database initialized successfully!\n";
    }
    
    // Add sample employee if none exist
    $employee_check = "SELECT id FROM users WHERE role = 'employee' LIMIT 1";
    $result = mysqli_query($connection, $employee_check);
    
    if (mysqli_num_rows($result) == 0) {
        $emp_password_hash = password_hash('emp123', PASSWORD_DEFAULT);
        $insert_employee = "INSERT INTO users (username, password, email, full_name, position, department, role) VALUES 
                         ('employee', '$emp_password_hash', 'employee@company.com', 'John Employee', 'Software Engineer', 'IT', 'employee')";
        
        if (mysqli_query($connection, $insert_employee)) {
            echo "Sample employee created:\n";
            echo "Username: employee\n";
            echo "Password: emp123\n";
        }
    }
    
    // Ensure leave_document column exists
    $alter_sql = "ALTER TABLE leave_applications ADD COLUMN IF NOT EXISTS leave_document VARCHAR(255) DEFAULT NULL";
    if (mysqli_query($connection, $alter_sql)) {
        echo "Leave document column verified/added successfully!\n";
    } else {
        echo "Error adding leave document column: " . mysqli_error($connection) . "\n";
    }
    
    // Ensure clock_in_photo and clock_out_photo columns exist
    $alter_punch_sql = "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS clock_in_photo VARCHAR(255) DEFAULT NULL, ADD COLUMN IF NOT EXISTS clock_out_photo VARCHAR(255) DEFAULT NULL";
    if (mysqli_query($connection, $alter_punch_sql)) {
        echo "Punch photo columns verified/added successfully!\n";
    } else {
        echo "Error adding punch photo columns: " . mysqli_error($connection) . "\n";
    }
} else {
    echo "Database initialization failed.\n";
}

mysqli_close($connection);
?>