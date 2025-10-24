<?php
require_once 'config.php';

echo "<h2>Database Update Script</h2>";

// Check if reset_token column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
if ($result->num_rows == 0) {
    // Add reset_token column
    $sql = "ALTER TABLE users ADD COLUMN reset_token VARCHAR(64)";
    if ($conn->query($sql) === TRUE) {
        echo "<div class='alert alert-success'>Added reset_token column to users table.</div>";
    } else {
        echo "<div class='alert alert-error'>Error adding reset_token column: " . $conn->error . "</div>";
    }
} else {
    echo "<div class='alert alert-info'>reset_token column already exists.</div>";
}

// Check if reset_token_expires column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token_expires'");
if ($result->num_rows == 0) {
    // Add reset_token_expires column
    $sql = "ALTER TABLE users ADD COLUMN reset_token_expires DATETIME";
    if ($conn->query($sql) === TRUE) {
        echo "<div class='alert alert-success'>Added reset_token_expires column to users table.</div>";
    } else {
        echo "<div class='alert alert-error'>Error adding reset_token_expires column: " . $conn->error . "</div>";
    }
} else {
    echo "<div class='alert alert-info'>reset_token_expires column already exists.</div>";
}

echo "<p><a href='login.php' class='btn btn-primary'>Back to Login</a></p>";
?>