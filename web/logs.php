<?php
require_once 'includes/db_connection.php';
require_once 'includes/auth.php';

require_login();

$user = get_current_user();

// Ensure $user is an array
if (!is_array($user)) {
    $user = array('id' => 0, 'username' => 'Guest');
}

// Pagination
$page = $_GET['page'] ?? 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Filtering
$filter_ip = $_GET['ip'] ?? '';
$filter_protocol = $_GET['protocol'] ?? '';

$where = "WHERE 1=1";
if ($filter_ip) {
    $filter_ip = $conn->real_escape_string($filter_ip);
    $where .= " AND (src_ip LIKE '%$filter_ip%' OR dst_ip LIKE '%$filter_ip%')";
}
if ($filter_protocol) {
    $filter_protocol = $conn->real_escape_string($filter_protocol);
    $where .= " AND protocol = '$filter_protocol'";
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM traffic_logs $where";
$count_result = $conn->query($count_query);
$count = $count_result->fetch_assoc();
$total = $count['total'];
$total_pages = ceil($total / $per_page);

// Get logs
$query = "SELECT * FROM traffic_logs $where ORDER BY timestamp DESC LIMIT $offset, $per_page";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traffic Logs - Network Traffic Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <h1 class="logo">NetMonitor</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="logs.php" class="active">Logs</a>
                <a href="statistics.php">Statistics</a>
                <a href="monitor.php">Monitor</a>
                <a href="settings.php">Settings</a>
                <span class="user-info">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
                <a href="logout.php" class="logout">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="logs-page">
            <h2>Traffic Logs</h2>

            <div class="filter-section">
                <form method="GET" action="logs.php" class="filter-form">
                    <input type="text" name="ip" placeholder="Filter by IP" value="<?php echo htmlspecialchars($filter_ip); ?>">
                    <select name="protocol">
                        <option value="">All Protocols</option>
                        <option value="TCP" <?php echo $filter_protocol === 'TCP' ? 'selected' : ''; ?>>TCP</option>
                        <option value="UDP" <?php echo $filter_protocol === 'UDP' ? 'selected' : ''; ?>>UDP</option>
                        <option value="ICMP" <?php echo $filter_protocol === 'ICMP' ? 'selected' : ''; ?>>ICMP</option>
                    </select>
                    <button type="submit" class="btn-primary">Filter</button>
                </form>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Source IP</th>
                            <th>Dest IP</th>
                            <th>Port</th>
                            <th>Protocol</th>
                            <th>Size (bytes)</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['src_ip']); ?></td>
                            <td><?php echo htmlspecialchars($row['dst_ip']); ?></td>
                            <td><?php echo htmlspecialchars($row['src_port'] . ' → ' . $row['dst_port']); ?></td>
                            <td><span class="badge"><?php echo htmlspecialchars($row['protocol']); ?></span></td>
                            <td><?php echo number_format($row['packet_size']); ?></td>
                            <td><?php echo htmlspecialchars($row['timestamp']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1&ip=<?php echo urlencode($filter_ip); ?>&protocol=<?php echo urlencode($filter_protocol); ?>" class="btn-secondary">First</a>
                    <a href="?page=<?php echo $page-1; ?>&ip=<?php echo urlencode($filter_ip); ?>&protocol=<?php echo urlencode($filter_protocol); ?>" class="btn-secondary">Previous</a>
                <?php endif; ?>

                <span>Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>&ip=<?php echo urlencode($filter_ip); ?>&protocol=<?php echo urlencode($filter_protocol); ?>" class="btn-secondary">Next</a>
                    <a href="?page=<?php echo $total_pages; ?>&ip=<?php echo urlencode($filter_ip); ?>&protocol=<?php echo urlencode($filter_protocol); ?>" class="btn-secondary">Last</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
