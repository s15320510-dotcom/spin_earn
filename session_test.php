<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_SESSION['test_value'] = $_POST['test_value'] ?? 'No value provided';
    echo "<h2>Session Set Successfully!</h2>";
    echo "<p>Value stored in session: " . htmlspecialchars($_SESSION['test_value']) . "</p>";
    echo "<p><a href='session_test.php'>Check Session</a> | <a href='session_test.php?reset=1'>Reset Session</a></p>";
    exit();
}

if (isset($_GET['reset'])) {
    session_destroy();
    echo "<h2>Session Reset!</h2>";
    echo "<p>Session has been destroyed.</p>";
    echo "<p><a href='session_test.php'>Start New Session Test</a></p>";
    exit();
}

$session_value = $_SESSION['test_value'] ?? 'No value set';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Test - Spin & Earn</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Session Test</h2>
            <p>Current session value: <strong><?php echo htmlspecialchars($session_value); ?></strong></p>
            
            <form method="POST">
                <div class="form-group">
                    <label for="test_value">Enter a Test Value</label>
                    <input type="text" id="test_value" name="test_value" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Store in Session</button>
            </form>
            
            <div style="margin-top: 20px;">
                <p><a href="session_test.php?reset=1" class="btn btn-secondary">Reset Session</a></p>
            </div>
        </div>
    </div>
</body>
</html>