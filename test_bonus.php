<?php
require_once 'config.php';

// Test bonus system
if (isset($_GET['action']) && $_GET['action'] == 'test_bonus') {
    session_start();
    
    if (!isset($_SESSION['user_id'])) {
        echo "Please login first<br>";
        echo "<a href='login.php'>Login</a>";
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    
    // Check if user has claimed bonus today
    $stmt = $conn->prepare("SELECT COUNT(*) as claimed FROM daily_bonuses WHERE user_id = ? AND DATE(claimed_at) = CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $already_claimed = $result->fetch_assoc()['claimed'] > 0;
    
    if ($already_claimed) {
        echo "You have already claimed your bonus today!<br>";
        
        // Show last bonus
        $stmt = $conn->prepare("SELECT * FROM daily_bonuses WHERE user_id = ? ORDER BY claimed_at DESC LIMIT 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($bonus = $result->fetch_assoc()) {
            echo "Last bonus claimed: " . $bonus['points'] . " points on " . $bonus['claimed_at'] . "<br>";
        }
    } else {
        echo "You haven't claimed your bonus today<br>";
        echo "<a href='dashboard.php#daily-bonus'>Claim your bonus now</a>";
    }
    
    echo "<br><a href='test_bonus.php'>Refresh</a>";
} else {
    echo "<a href='test_bonus.php?action=test_bonus'>Test Bonus System</a><br>";
    echo "<a href='dashboard.php'>Go to Dashboard</a><br>";
}
?>