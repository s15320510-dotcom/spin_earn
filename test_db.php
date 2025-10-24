<?php
require_once 'config.php';

// Test database connection
if ($conn->ping()) {
    echo "Database connection successful!";
    
    // Test if tables exist
    $tables = ['users', 'spins', 'transactions', 'withdrawals'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            echo "<br>Table '$table' exists.";
        } else {
            echo "<br>Table '$table' does not exist.";
        }
    }
} else {
    echo "Database connection failed: " . $conn->error;
}

$conn->close();
?>