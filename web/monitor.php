<?php
require_once 'includes/db_connection.php';
require_once 'includes/auth.php';

require_login();

$user = get_current_user();
if (!is_array($user)) {
    $user = array('id' => 0, 'username' => 'Guest');
}

$message = '';
$status_query = "SELECT * FROM monitor_status LIMIT 1";
$status_result = $conn->query($status_query);
$status = $status_result->fetch_assoc();

// Handle monitor control
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'start_monitor') {
        $update_query = "UPDATE monitor_status SET is_running = TRUE, last_started = NOW()";
        if ($conn->query($update_query)) {
            $message = '<div class="success-message">Monitor started! Run the Python backend now.</div>';
            // Refresh status
            $status_result = $conn->query($status_query);
            $status = $status_result->fetch_assoc();
        }
    } elseif ($action == 'stop_monitor') {
        $update_query = "UPDATE monitor_status SET is_running = FALSE, last_stopped = NOW()";
        if ($conn->query($update_query)) {
            $message = '<div class="success-message">Monitor stopped.</div>';
            // Refresh status
            $status_result = $conn->query($status_query);
            $status = $status_result->fetch_assoc();
        }
    } elseif ($action == 'clear_logs') {
        $clear_query = "DELETE FROM traffic_logs";
        if ($conn->query($clear_query)) {
            $message = '<div class="success-message">Traffic logs cleared.</div>';
        }
    }
}

$is_running = $status['is_running'] ?? false;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Control - Network Traffic Monitor</title>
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
                <a href="monitor.php" class="active">Monitor</a>
                <a href="settings.php">Settings</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
                <a href="logout.php" class="logout">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="dashboard">
            <h2>Monitor Control</h2>

            <?php echo $message; ?>

            <div class="monitor-control-section">
                <h3>Packet Capture Control</h3>
                
                <div class="status-box">
                    <div class="status-indicator <?php echo $is_running ? 'running' : 'stopped'; ?>"></div>
                    <div class="status-text">
                        <p><strong>Status:</strong> <span class="status-label"><?php echo $is_running ? 'RUNNING' : 'STOPPED'; ?></span></p>
                        <p><strong>Last Started:</strong> <?php echo $status['last_started'] ?? 'Never'; ?></p>
                        <p><strong>Last Stopped:</strong> <?php echo $status['last_stopped'] ?? 'Never'; ?></p>
                    </div>
                </div>

                <div class="control-buttons">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="start_monitor">
                        <button type="submit" class="btn-primary" <?php echo $is_running ? 'disabled' : ''; ?>>
                            Start Monitor
                        </button>
                    </form>

                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="stop_monitor">
                        <button type="submit" class="btn-danger" <?php echo !$is_running ? 'disabled' : ''; ?>>
                            Stop Monitor
                        </button>
                    </form>
                </div>

                <div class="info-box">
                    <h4>How to Use:</h4>
                    <ol>
                        <li>Click "Start Monitor" above to enable packet capturing</li>
                        <li>Open a new terminal as <strong>Administrator</strong></li>
                        <li>Navigate to: <code>D:\NetworkMonitor\backend</code></li>
                        <li>Run: <code>py monitor.py</code></li>
                        <li>Packets will be captured and appear in real-time on the dashboard</li>
                        <li>Click "Stop Monitor" when done</li>
                    </ol>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Packets Captured</h3>
                    <p class="stat-value"><?php echo number_format($status['total_packets_captured']); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Data Captured</h3>
                    <p class="stat-value"><?php echo number_format($status['total_bytes_captured'] / (1024*1024), 2); ?> MB</p>
                </div>
            </div>

            <div class="danger-zone">
                <h3>Danger Zone</h3>
                <p>Clear all traffic logs from the database:</p>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="clear_logs">
                    <button type="submit" class="btn-danger" onclick="return confirm('Are you sure? This will delete all traffic logs!');">
                        Clear All Logs
                    </button>
                </form>
            </div>
        </div>
    </div>

    <style>
        .monitor-control-section {
            margin-bottom: 30px;
        }

        .status-box {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .status-indicator {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 20px;
            animation: pulse 2s infinite;
        }

        .status-indicator.running {
            background-color: #27ae60;
            box-shadow: 0 0 10px rgba(39, 174, 96, 0.7);
        }

        .status-indicator.stopped {
            background-color: #e74c3c;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .status-text p {
            margin: 5px 0;
            font-size: 14px;
        }

        .status-label {
            font-weight: bold;
            padding: 4px 12px;
            border-radius: 20px;
            color: white;
        }

        .status-box .status-label {
            background-color: #3498db;
        }

        .control-buttons {
            margin: 20px 0;
            display: flex;
            gap: 10px;
        }

        .control-buttons button {
            flex: 1;
            padding: 15px;
            font-size: 16px;
            font-weight: bold;
        }

        .control-buttons button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-danger {
            background-color: #e74c3c;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-danger:hover:not(:disabled) {
            background-color: #c0392b;
        }

        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 20px;
            border-radius: 4px;
            margin: 20px 0;
        }

        .info-box h4 {
            margin-top: 0;
            color: #1976d2;
        }

        .info-box ol {
            margin: 10px 0;
            padding-left: 20px;
        }

        .info-box li {
            margin: 8px 0;
            line-height: 1.6;
        }

        .info-box code {
            background: #fff;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
            color: #d32f2f;
        }

        .danger-zone {
            background: #ffebee;
            border-left: 4px solid #f44336;
            padding: 20px;
            border-radius: 4px;
            margin-top: 30px;
        }

        .danger-zone h3 {
            color: #c62828;
            margin-top: 0;
        }
    </style>
</body>
</html>
