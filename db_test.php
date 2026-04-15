<?php
require_once 'config.php';

if ($connection) {
    echo "Database connection successful!<br>";
    
    // Test creating a simple table to verify permissions
    $test_table = "CREATE TABLE IF NOT EXISTS test_table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($connection, $test_table)) {
        echo "Test table created successfully<br>";
        
        // Insert test data
        $insert_test = "INSERT INTO test_table (name) VALUES ('Connection Test')";
        if (mysqli_query($connection, $insert_test)) {
            echo "Test data inserted<br>";
        }
        
        // Read test data
        $read_test = "SELECT * FROM test_table";
        $result = mysqli_query($connection, $read_test);
        if ($result && mysqli_num_rows($result) > 0) {
            echo "Data retrieved successfully:<br>";
            while ($row = mysqli_fetch_assoc($result)) {
                echo "ID: " . $row['id'] . ", Name: " . $row['name'] . ", Created: " . $row['created_at'] . "<br>";
            }
        }
        
        // Clean up
        mysqli_query($connection, "DROP TABLE test_table");
        echo "Test table cleaned up<br>";
    } else {
        echo "Error creating test table: " . mysqli_error($connection) . "<br>";
    }
    
    mysqli_close($connection);
} else {
    echo "Database connection failed!<br>";
    echo "Error: " . mysqli_connect_error();
}
?>