<?php
require_once 'includes/db_connection.php';
require_once 'includes/auth.php';

require_login();

$user = get_current_user();

// Ensure $user is an array
if (!is_array($user)) {
    $user = array('id' => 0, 'username' => 'Guest');
}

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_packets,
    SUM(packet_size) as total_bytes,
    COUNT(DISTINCT protocol) as protocols_count
FROM traffic_logs";

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get latest packets
$packets_query = "SELECT src_ip, dst_ip, src_port, dst_port, protocol, packet_size, timestamp 
FROM traffic_logs ORDER BY timestamp DESC LIMIT 20";
$packets_result = $conn->query($packets_query);

// Get protocol distribution
$protocol_query = "SELECT protocol, COUNT(*) as count FROM traffic_logs GROUP BY protocol";
$protocol_result = $conn->query($protocol_query);
$protocol_data = array();
while ($row = $protocol_result->fetch_assoc()) {
    $protocol_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Traffic Monitor - Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="navbar">
        <div class="container">
            <h1 class="logo">NetMonitor</h1>
            <nav>
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="logs.php">Logs</a>
                <a href="statistics.php">Statistics</a>
                <a href="monitor.php">Monitor</a>
                <a href="settings.php">Settings</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
                <a href="logout.php" class="logout">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="dashboard">
            <h2>Dashboard</h2>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Packets</h3>
                    <p class="stat-value" id="total-packets"><?php echo number_format($stats['total_packets']); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Data</h3>
                    <p class="stat-value" id="total-data"><?php echo number_format($stats['total_bytes'] / (1024*1024), 2); ?> MB</p>
                </div>
                <div class="stat-card">
                    <h3>Protocols</h3>
                    <p class="stat-value" id="protocols-count"><?php echo $stats['protocols_count']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Unique IPs</h3>
                    <p class="stat-value" id="unique-ips">0</p>
                </div>
            </div>

            <div style="text-align: center; margin: 20px 0; color: #666;">
                <small>Dashboard updates every 3 seconds • <a href="monitor.php">Start capturing packets</a></small>
            </div>

            <div class="content-grid">
                <div class="chart-container">
                    <h3>Protocol Distribution</h3>
                    <canvas id="protocolChart"></canvas>
                </div>

                <div class="chart-container">
                    <h3>Traffic Over Time</h3>
                    <canvas id="trafficChart"></canvas>
                </div>
            </div>

            <div class="table-container">
                <h3>Latest Packets</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Source IP</th>
                            <th>Destination IP</th>
                            <th>Port</th>
                            <th>Protocol</th>
                            <th>Size</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $packets_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['src_ip']); ?></td>
                            <td><?php echo htmlspecialchars($row['dst_ip']); ?></td>
                            <td><?php echo htmlspecialchars($row['src_port'] . ' → ' . $row['dst_port']); ?></td>
                            <td><span class="badge"><?php echo htmlspecialchars($row['protocol']); ?></span></td>
                            <td><?php echo $row['packet_size']; ?> B</td>
                            <td><?php echo htmlspecialchars($row['timestamp']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh statistics every 3 seconds
        function updateStats() {
            fetch('api.php?action=stats')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('total-packets').textContent = new Intl.NumberFormat().format(data.total_packets);
                    document.getElementById('total-data').textContent = (data.total_bytes / (1024*1024)).toFixed(2) + ' MB';
                    document.getElementById('protocols-count').textContent = data.protocols_count;
                    document.getElementById('unique-ips').textContent = (data.unique_sources + data.unique_destinations) / 2;
                })
                .catch(error => console.log('Error updating stats:', error));
        }

        // Update stats on page load
        updateStats();

        // Update stats every 3 seconds
        setInterval(updateStats, 3000);

        // Protocol Distribution Chart
        const protocolCtx = document.getElementById('protocolChart');
        let protocolChart = null;

        function updateProtocolChart() {
            fetch('api.php?action=protocol_distribution')
                .then(response => response.json())
                .then(data => {
                    const labels = data.map(d => d.protocol);
                    const counts = data.map(d => parseInt(d.count));

                    if (protocolChart) {
                        protocolChart.data.labels = labels;
                        protocolChart.data.datasets[0].data = counts;
                        protocolChart.update();
                    } else {
                        protocolChart = new Chart(protocolCtx, {
                            type: 'pie',
                            data: {
                                labels: labels,
                                datasets: [{
                                    data: counts,
                                    backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40']
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        position: 'bottom'
                                    }
                                }
                            }
                        });
                    }
                })
                .catch(error => console.log('Error updating protocol chart:', error));
        }

        // Traffic Chart - Hourly
        const trafficCtx = document.getElementById('trafficChart');
        let trafficChart = null;

        function updateTrafficChart() {
            fetch('api.php?action=hourly_traffic')
                .then(response => response.json())
                .then(data => {
                    const labels = data.map(d => d.hour.substring(5, 16)); // Extract time
                    const packets = data.map(d => parseInt(d.packets));

                    if (trafficChart) {
                        trafficChart.data.labels = labels;
                        trafficChart.data.datasets[0].data = packets;
                        trafficChart.update();
                    } else {
                        trafficChart = new Chart(trafficCtx, {
                            type: 'line',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Packets/Hour',
                                    data: packets,
                                    borderColor: '#36A2EB',
                                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                                    tension: 0.4
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: {
                                        display: true
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true
                                    }
                                }
                            }
                        });
                    }
                })
                .catch(error => console.log('Error updating traffic chart:', error));
        }

        // Initialize charts on load
        updateProtocolChart();
        updateTrafficChart();

        // Update charts every 5 seconds
        setInterval(() => {
            updateProtocolChart();
            updateTrafficChart();
        }, 5000);

        // Update latest packets table
        function updateLatestPackets() {
            fetch('api.php?action=latest_packets&limit=10')
                .then(response => response.json())
                .then(data => {
                    let tbody = document.querySelector('.data-table tbody');
                    if (!tbody) return;

                    tbody.innerHTML = '';
                    data.forEach(packet => {
                        const row = `<tr>
                            <td>${escapeHtml(packet.src_ip)}</td>
                            <td>${escapeHtml(packet.dst_ip)}</td>
                            <td>${escapeHtml(packet.src_port + ' → ' + packet.dst_port)}</td>
                            <td><span class="badge">${escapeHtml(packet.protocol)}</span></td>
                            <td>${packet.packet_size} B</td>
                            <td>${escapeHtml(packet.timestamp)}</td>
                        </tr>`;
                        tbody.innerHTML += row;
                    });
                })
                .catch(error => console.log('Error updating packets:', error));
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Update packets table every 4 seconds
        setInterval(updateLatestPackets, 4000);
    </script>
</body>
</html>
