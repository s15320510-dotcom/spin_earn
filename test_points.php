<?php
require_once 'config.php';

// Test points update
if (isset($_GET['user_id']) && isset($_GET['points'])) {
    $user_id = intval($_GET['user_id']);
    $points = intval($_GET['points']);
    
    // Update user points
    $stmt = $conn->prepare("UPDATE users SET points = ? WHERE id = ?");
    $stmt->bind_param("ii", $points, $user_id);
    if ($stmt->execute()) {
        echo "Points updated successfully to $points for user $user_id";
    } else {
        echo "Error updating points: " . $conn->error;
    }
} else {
    echo "Please provide user_id and points parameters";
}
?>