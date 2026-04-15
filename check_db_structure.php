<?php
require_once 'config.php';

echo "Checking database structure...\n";

// Check all columns in the leave_applications table
$query = "DESCRIBE leave_applications";
$result = mysqli_query($connection, $query);

if ($result) {
    echo "Columns in leave_applications table:\n";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ") " . $row['Null'] . " " . $row['Key'] . " " . $row['Extra'] . "\n";
    }
} else {
    echo "Error checking table structure: " . mysqli_error($connection) . "\n";
}

mysqli_close($connection);
?>