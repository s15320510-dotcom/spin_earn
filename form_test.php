<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<h2>Form Submission Received!</h2>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    echo "<p>Form is working correctly!</p>";
    echo "<p><a href='form_test.php'>Test Again</a></p>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Test</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Form Test</h2>
            <p>This is a test to see if forms are working correctly.</p>
            
            <form method="POST">
                <div class="form-group">
                    <label for="test_field">Test Field</label>
                    <input type="text" id="test_field" name="test_field" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Submit Test</button>
            </form>
        </div>
    </div>
</body>
</html>