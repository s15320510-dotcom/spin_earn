<?php
require_once 'config.php';

echo "<h2>Connection Test Results</h2>";

// Test database connection
echo "<h3>Database Connection</h3>";
if ($conn->connect_error) {
    echo "<div class='alert alert-error'>Connection failed: " . $conn->connect_error . "</div>";
} else {
    echo "<div class='alert alert-success'>Database connection successful!</div>";
    echo "<p>Host: " . DB_HOST . "</p>";
    echo "<p>Database: " . DB_NAME . "</p>";
}

// Test session
echo "<h3>Session Test</h3>";
session_start();
$_SESSION['test'] = 'working';
if (isset($_SESSION['test']) && $_SESSION['test'] === 'working') {
    echo "<div class='alert alert-success'>Session is working correctly!</div>";
} else {
    echo "<div class='alert alert-error'>Session is not working properly.</div>";
}

// Test if required tables exist
echo "<h3>Database Tables</h3>";
$tables = ['users', 'spins', 'transactions', 'withdrawals', 'daily_bonuses'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "<div class='alert alert-success'>Table '$table' exists.</div>";
    } else {
        echo "<div class='alert alert-error'>Table '$table' does not exist.</div>";
    }
}

// Test a simple query
echo "<h3>Simple Query Test</h3>";
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<div class='alert alert-success'>Query executed successfully. Users in database: " . $row['count'] . "</div>";
} else {
    echo "<div class='alert alert-error'>Query failed: " . $conn->error . "</div>";
}

echo "<p style='margin-top: 30px;'><a href='login.php' class='btn btn-primary'>Back to Login</a></p>";
?>