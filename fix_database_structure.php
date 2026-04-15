<?php
require_once 'config.php';

echo "Updating database structure...\n";

// Ensure leave_document column exists
$alter_sql = "ALTER TABLE leave_applications ADD COLUMN IF NOT EXISTS leave_document VARCHAR(255) DEFAULT NULL";
if (mysqli_query($connection, $alter_sql)) {
    echo "✓ Leave document column verified/added successfully!\n";
} else {
    echo "✗ Error adding leave document column: " . mysqli_error($connection) . "\n";
}

// Ensure clock_in_photo and clock_out_photo columns exist
$alter_punch_sql = "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS clock_in_photo VARCHAR(255) DEFAULT NULL, ADD COLUMN IF NOT EXISTS clock_out_photo VARCHAR(255) DEFAULT NULL";
if (mysqli_query($connection, $alter_punch_sql)) {
    echo "✓ Punch photo columns verified/added successfully!\n";
} else {
    echo "✗ Error adding punch photo columns: " . mysqli_error($connection) . "\n";
}

// Create necessary directories
$dirs = ['uploads/leave_documents/', 'uploads/avatars/', 'uploads/punch_photos/'];
foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
        echo "✓ Created directory: $dir\n";
    } else {
        echo "- Directory already exists: $dir\n";
    }
}

echo "\nDatabase structure update completed!\n";
?>