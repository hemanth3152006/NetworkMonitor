<?php
require_once 'includes/db_connection.php';
require_once 'includes/auth.php';

require_login();

$user = get_current_user();

// Ensure $user is an array
if (!is_array($user)) {
    $user = array('id' => 0, 'username' => 'Guest');
}

// Get detailed statistics
$stats_query = "SELECT 
    COUNT(*) as total_packets,
    SUM(packet_size) as total_bytes,
    AVG(packet_size) as avg_packet_size,
    MAX(packet_size) as max_packet_size,
    MIN(packet_size) as min_packet_size
FROM traffic_logs";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Top source IPs
$top_src_query = "SELECT src_ip, COUNT(*) as count, SUM(packet_size) as bytes 
FROM traffic_logs GROUP BY src_ip ORDER BY count DESC LIMIT 10";
$top_src_result = $conn->query($top_src_query);

// Top destination IPs
$top_dst_query = "SELECT dst_ip, COUNT(*) as count, SUM(packet_size) as bytes 
FROM traffic_logs GROUP BY dst_ip ORDER BY count DESC LIMIT 10";
$top_dst_result = $conn->query($top_dst_query);

// Protocol statistics
$protocol_query = "SELECT protocol, COUNT(*) as count, SUM(packet_size) as bytes 
FROM traffic_logs GROUP BY protocol";
$protocol_result = $conn->query($protocol_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics - Network Traffic Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <h1 class="logo">NetMonitor</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="logs.php">Logs</a>
                <a href="statistics.php" class="active">Statistics</a>
                <a href="monitor.php">Monitor</a>
                <a href="settings.php">Settings</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
                <a href="logout.php" class="logout">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="statistics-page">
            <h2>Traffic Statistics</h2>

            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Packets</h4>
                    <p class="stat-value"><?php echo number_format($stats['total_packets']); ?></p>
                </div>
                <div class="stat-card">
                    <h4>Total Data</h4>
                    <p class="stat-value"><?php echo number_format($stats['total_bytes'] / (1024*1024), 2); ?> MB</p>
                </div>
                <div class="stat-card">
                    <h4>Avg Packet Size</h4>
                    <p class="stat-value"><?php echo number_format($stats['avg_packet_size'], 0); ?> B</p>
                </div>
                <div class="stat-card">
                    <h4>Max Packet Size</h4>
                    <p class="stat-value"><?php echo number_format($stats['max_packet_size']); ?> B</p>
                </div>
            </div>

            <div class="content-grid">
                <div class="table-container">
                    <h3>Top Source IPs</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>IP Address</th>
                                <th>Packets</th>
                                <th>Data (MB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $top_src_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['src_ip']); ?></td>
                                <td><?php echo number_format($row['count']); ?></td>
                                <td><?php echo number_format($row['bytes'] / (1024*1024), 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-container">
                    <h3>Top Destination IPs</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>IP Address</th>
                                <th>Packets</th>
                                <th>Data (MB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $top_dst_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['dst_ip']); ?></td>
                                <td><?php echo number_format($row['count']); ?></td>
                                <td><?php echo number_format($row['bytes'] / (1024*1024), 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-container">
                <h3>Protocol Breakdown</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Protocol</th>
                            <th>Packets</th>
                            <th>Percentage</th>
                            <th>Data (MB)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_packets = $stats['total_packets'];
                        while ($row = $protocol_result->fetch_assoc()): 
                            $percentage = ($total_packets > 0) ? ($row['count'] / $total_packets) * 100 : 0;
                        ?>
                        <tr>
                            <td><span class="badge"><?php echo htmlspecialchars($row['protocol']); ?></span></td>
                            <td><?php echo number_format($row['count']); ?></td>
                            <td><?php echo number_format($percentage, 2); ?>%</td>
                            <td><?php echo number_format($row['bytes'] / (1024*1024), 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
