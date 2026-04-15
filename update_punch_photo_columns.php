<?php
require_once 'config.php';

// Add photo columns to attendance table if they don't exist
$alter_sql = "
ALTER TABLE attendance 
ADD COLUMN IF NOT EXISTS clock_in_photo VARCHAR(255) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS clock_out_photo VARCHAR(255) DEFAULT NULL
";

if ($connection->query($alter_sql) === TRUE) {
    echo "Punch photo columns added successfully or already exist<br>";
} else {
    echo "Error adding punch photo columns: " . $connection->error . "<br>";
}

// Create uploads/punch_photos directory if it doesn't exist
$upload_dir = 'uploads/punch_photos/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    echo "Created directory: " . $upload_dir . "<br>";
} else {
    echo "Directory already exists: " . $upload_dir . "<br>";
}

echo "Database and file structure update completed!";
?>