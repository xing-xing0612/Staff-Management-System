<?php
require_once 'config.php';

// Add leave_document column to leave_applications table if it doesn't exist
$alter_sql = "
ALTER TABLE leave_applications 
ADD COLUMN IF NOT EXISTS leave_document VARCHAR(255) DEFAULT NULL
";

if ($connection->query($alter_sql) === TRUE) {
    echo "Leave document column added successfully or already exists<br>";
} else {
    echo "Error adding leave document column: " . $connection->error . "<br>";
}

// Create uploads/leave_documents directory if it doesn't exist
$old_upload_dir = 'uploads/leave_documents/';
if (!file_exists($old_upload_dir)) {
    mkdir($old_upload_dir, 0777, true);
    echo "Created directory: " . $old_upload_dir . "<br>";
} else {
    echo "Directory already exists: " . $old_upload_dir . "<br>";
}



echo "Database and file structure update completed!<br>";
echo "Note: The 'leave_document' column is used to store leave photo paths.";
?>