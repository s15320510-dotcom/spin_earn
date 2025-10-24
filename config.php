<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'spin_and_earn');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session
session_start();

// Site configuration
$site_name = "Spin & Earn";
$point_value = 0.01; // 1 point = ₹0.01
$daily_spins = 10;
$referral_points = 15;
$min_withdrawal_points = 100;
$max_withdrawals_per_day = 1;
$daily_bonus_min = 5;
$daily_bonus_max = 50;
?>