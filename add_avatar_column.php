<?php
require_once 'config.php';

// Add avatar column to users table if it doesn't exist
$sql = "ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) DEFAULT NULL";

if ($connection->query($sql) === TRUE) {
    echo "Avatar column added successfully or already exists<br>";
} else {
    echo "Error adding avatar column: " . $connection->error . "<br>";
}

// Update existing users to have a default avatar based on their initials
$update_sql = "UPDATE users SET avatar = CONCAT('uploads/', username, '.jpg') WHERE avatar IS NULL";
if ($connection->query($update_sql) === TRUE) {
    echo "Default avatars assigned successfully<br>";
} else {
    echo "Error assigning default avatars: " . $connection->error . "<br>";
}

echo "Database update completed!";
?>