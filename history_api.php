<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_GET['action'] == 'get_history') {
    // Get today's earnings
    $today_earnings = 0;
    $stmt = $conn->prepare("SELECT SUM(points_earned) as total FROM transactions WHERE user_id = ? AND transaction_type = 'spin_win' AND DATE(created_at) = CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $today_earnings = $row['total'] ?? 0;
    }

    // Get referral earnings
    $referral_earnings = 0;
    $stmt = $conn->prepare("SELECT SUM(points_earned) as total FROM transactions WHERE user_id = ? AND transaction_type = 'referral'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $referral_earnings = $row['total'] ?? 0;
    }

    // Get recent transactions
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $recent_transactions = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_transactions[] = $row;
    }

    // Get withdrawal history
    $stmt = $conn->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $withdrawal_history = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $withdrawal_history[] = $row;
    }

    echo json_encode([
        'success' => true,
        'today_earnings' => $today_earnings,
        'referral_earnings' => $referral_earnings,
        'total_earnings' => $today_earnings + $referral_earnings,
        'recent_transactions' => $recent_transactions,
        'withdrawal_history' => $withdrawal_history
    ]);
}
?>