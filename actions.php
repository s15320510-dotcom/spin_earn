<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT u.*, s.spins_used, s.last_spin_date FROM users u JOIN spins s ON u.id = s.user_id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Reset spins if it's a new day
$today = date('Y-m-d');
if ($user['last_spin_date'] != $today) {
    $stmt = $conn->prepare("UPDATE spins SET spins_used = 0, last_spin_date = ? WHERE user_id = ?");
    $stmt->bind_param("si", $today, $user_id);
    $stmt->execute();
    $user['spins_used'] = 0;
}

$spins_left = $daily_spins - $user['spins_used'];

if ($_POST['action'] == 'spin') {
    // Check if user has spins left
    if ($spins_left <= 0) {
        echo json_encode(['success' => false, 'message' => 'No spins left for today.']);
        exit();
    }
    
    // Possible points user can win
    $possible_points = [10, 20, 30, 40, 50, 60, 70, 80, 90, 100];
    $won_points = $possible_points[array_rand($possible_points)];
    
    // Update user points
    $new_points = $user['points'] + $won_points;
    $stmt = $conn->prepare("UPDATE users SET points = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_points, $user_id);
    $stmt->execute();
    
    // Update spins used
    $stmt = $conn->prepare("UPDATE spins SET spins_used = spins_used + 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Record transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, transaction_type, points_earned) VALUES (?, ?, 'spin_win', ?)");
    $transaction_amount = $won_points * $point_value;
    $stmt->bind_param("idi", $user_id, $transaction_amount, $won_points);
    $stmt->execute();
    
    // Update session
    $_SESSION['points'] = $new_points;
    
    echo json_encode([
        'success' => true, 
        'points' => $won_points,
        'message' => "Congratulations! You won $won_points points!",
        'total_points' => $new_points,
        'spins_left' => $spins_left - 1
    ]);
} 
elseif ($_POST['action'] == 'withdraw') {
    $upi_id = $_POST['upi_id'];
    $points = intval($_POST['points']);
    
    // Check daily withdrawal limit
    $stmt = $conn->prepare("SELECT COUNT(*) as withdrawals FROM withdrawals WHERE user_id = ? AND DATE(created_at) = CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $withdrawals_today = $result->fetch_assoc()['withdrawals'];
    
    if ($withdrawals_today >= $max_withdrawals_per_day) {
        echo json_encode(['success' => false, 'message' => "You can only make $max_withdrawals_per_day withdrawal per day. Please try again tomorrow."]);
        exit();
    }
    
    // Validate UPI ID
    if (empty($upi_id) || !filter_var($upi_id, FILTER_VALIDATE_REGEXP, [
        "options" => ["regexp" => "/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/"]
    ])) {
        echo json_encode(['success' => false, 'message' => 'Invalid UPI ID format.']);
        exit();
    }
    
    // Validate points
    if ($points < $min_withdrawal_points) {
        echo json_encode(['success' => false, 'message' => "Minimum withdrawal is $min_withdrawal_points points."]);
        exit();
    }
    
    if ($points > $user['points']) {
        echo json_encode(['success' => false, 'message' => 'Insufficient points.']);
        exit();
    }
    
    // Calculate amount
    $amount = $points * $point_value;
    
    // Deduct points from user
    $new_points = $user['points'] - $points;
    $stmt = $conn->prepare("UPDATE users SET points = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_points, $user_id);
    $stmt->execute();
    
    // Record withdrawal
    $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, upi_id, points, amount) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isid", $user_id, $upi_id, $points, $amount);
    $stmt->execute();
    
    // Record transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, transaction_type, points_deducted) VALUES (?, ?, 'withdrawal', ?)");
    $stmt->bind_param("idi", $user_id, $amount, $points);
    $stmt->execute();
    
    // Update session
    $_SESSION['points'] = $new_points;
    
    echo json_encode([
        'success' => true, 
        'message' => "Withdrawal request for ₹$amount submitted successfully!",
        'total_points' => $new_points
    ]);
}
else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>