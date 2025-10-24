<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "User not logged in. Please <a href='login.php'>login</a> first.";
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h2>Debug Information</h2>";
echo "<p>User ID: $user_id</p>";

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();

echo "<h3>User Data:</h3>";
if ($user_data) {
    echo "<pre>" . print_r($user_data, true) . "</pre>";
} else {
    echo "<p>No user data found!</p>";
}

// Get spins data
$stmt = $conn->prepare("SELECT * FROM spins WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$spins_result = $stmt->get_result();
$spins_data = $spins_result->fetch_assoc();

echo "<h3>Spins Data:</h3>";
if ($spins_data) {
    echo "<pre>" . print_r($spins_data, true) . "</pre>";
} else {
    echo "<p>No spins data found!</p>";
}

echo "<p><a href='dashboard.php'>Back to Dashboard</a></p>";
?>