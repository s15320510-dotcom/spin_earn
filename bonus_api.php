<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_POST['action'] == 'claim_bonus') {
    // Check if user has already claimed bonus today
    $stmt = $conn->prepare("SELECT COUNT(*) as claimed FROM daily_bonuses WHERE user_id = ? AND DATE(claimed_at) = CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $already_claimed = $result->fetch_assoc()['claimed'] > 0;
    
    if ($already_claimed) {
        echo json_encode(['success' => false, 'message' => 'You have already claimed your daily bonus today!']);
        exit();
    }
    
    // Generate random bonus points between min and max
    $bonus_points = rand($daily_bonus_min, $daily_bonus_max);
    
    // Get current user points
    $stmt = $conn->prepare("SELECT points FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $current_points = $user['points'];
    
    // Update user points
    $new_points = $current_points + $bonus_points;
    $stmt = $conn->prepare("UPDATE users SET points = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_points, $user_id);
    $stmt->execute();
    
    // Record daily bonus
    $stmt = $conn->prepare("INSERT INTO daily_bonuses (user_id, points) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $bonus_points);
    $stmt->execute();
    
    // Record transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, transaction_type, points_earned) VALUES (?, ?, 'daily_bonus', ?)");
    $transaction_amount = $bonus_points * $point_value;
    $stmt->bind_param("idi", $user_id, $transaction_amount, $bonus_points);
    $stmt->execute();
    
    // Update session
    $_SESSION['points'] = $new_points;
    
    echo json_encode([
        'success' => true,
        'points' => $bonus_points,
        'message' => "Congratulations! You won $bonus_points points from your daily bonus!",
        'total_points' => $new_points
    ]);
}
?>