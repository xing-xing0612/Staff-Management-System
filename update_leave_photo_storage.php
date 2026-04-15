<?php
/**
 * Update script to ensure leave photo storage works properly
 */

require_once 'config.php';

echo "<h2>Leave Photo Storage Update</h2>\n";

// Ensure uploads directory exists
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
    echo "✓ Created uploads directory<br>\n";
} else {
    echo "✓ uploads directory already exists<br>\n";
}

// Verify that the leave_document column exists in the leave_applications table
$tableCheckQuery = "SHOW COLUMNS FROM leave_applications LIKE 'leave_document'";
$result = mysqli_query($connection, $tableCheckQuery);

if (!$result || mysqli_num_rows($result) == 0) {
    // Column doesn't exist, create it
    $alterSql = "ALTER TABLE leave_applications ADD COLUMN leave_document VARCHAR(255) DEFAULT NULL";
    if (mysqli_query($connection, $alterSql)) {
        echo "✓ Added leave_document column to leave_applications table<br>\n";
    } else {
        echo "✗ Error adding leave_document column: " . mysqli_error($connection) . "<br>\n";
    }
} else {
    echo "✓ leave_document column already exists in leave_applications table<br>\n";
}

echo "<h3>Update Complete!</h3>\n";
echo "<p>Leave photos will now be saved to the uploads directory and displayed properly.</p>\n";
?>