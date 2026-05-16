<?php
require_once 'includes/db_connection.php';
require_once 'includes/auth.php';

require_login();

$user = get_current_user();

// Ensure $user is an array
if (!is_array($user)) {
    $user = array('id' => 0, 'username' => 'Guest');
}

$message = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = '<div class="error-message">All fields are required</div>';
    } elseif ($new_password !== $confirm_password) {
        $message = '<div class="error-message">New passwords do not match</div>';
    } elseif (strlen($new_password) < 6) {
        $message = '<div class="error-message">Password must be at least 6 characters</div>';
    } else {
        // Verify current password
        $check_query = "SELECT password FROM users WHERE id = " . $user['id'];
        $check_result = $conn->query($check_query);
        $user_data = $check_result->fetch_assoc();
        
        if (password_verify($current_password, $user_data['password'])) {
            $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
            $update_query = "UPDATE users SET password = '$new_hash' WHERE id = " . $user['id'];
            
            if ($conn->query($update_query)) {
                $message = '<div class="success-message">Password changed successfully</div>';
            } else {
                $message = '<div class="error-message">Error updating password</div>';
            }
        } else {
            $message = '<div class="error-message">Current password is incorrect</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Network Traffic Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <h1 class="logo">NetMonitor</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="logs.php">Logs</a>
                <a href="statistics.php">Statistics</a>
                <a href="monitor.php">Monitor</a>
                <a href="settings.php" class="active">Settings</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
                <a href="logout.php" class="logout">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="dashboard">
            <h2>Settings</h2>

            <?php echo $message; ?>

            <div style="max-width: 400px;">
                <h3 style="margin-top: 30px; margin-bottom: 20px;">Change Password</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn-primary">Change Password</button>
                </form>

                <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">

                <h3 style="margin-bottom: 20px;">Account Information</h3>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 4px;">
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
