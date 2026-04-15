<?php
require_once 'config.php';

// Update existing users to have default avatar paths
$sql = "UPDATE users SET avatar = NULL WHERE avatar IS NOT NULL AND avatar LIKE 'uploads/%'";
if ($connection->query($sql) === TRUE) {
    echo "Existing avatar paths reset to NULL<br>";
} else {
    echo "Error resetting avatar paths: " . $connection->error . "<br>";
}

echo "Default avatars updated!";
?>