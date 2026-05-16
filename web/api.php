<?php
/**
 * API Endpoint - Get Real-time Traffic Data
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'network_monitor';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    if ($conn->connect_error) {
        throw new Exception("Connection Failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database Error: ' . $e->getMessage()]);
    exit();
}

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized - Please login first']);
    exit();
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        // Get current statistics
        $stats_query = "SELECT 
            COUNT(*) as total_packets,
            SUM(packet_size) as total_bytes,
            COUNT(DISTINCT protocol) as protocols_count,
            COUNT(DISTINCT src_ip) as unique_sources,
            COUNT(DISTINCT dst_ip) as unique_destinations
        FROM traffic_logs";
        
        $stats_result = $conn->query($stats_query);
        if ($stats_result) {
            $stats = $stats_result->fetch_assoc();
            echo json_encode($stats);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;
    
    case 'latest_packets':
        // Get latest packets
        $limit = $_GET['limit'] ?? 20;
        $packets_query = "SELECT src_ip, dst_ip, src_port, dst_port, protocol, packet_size, timestamp 
        FROM traffic_logs ORDER BY timestamp DESC LIMIT " . intval($limit);
        
        $packets_result = $conn->query($packets_query);
        $packets = [];
        
        if ($packets_result) {
            while ($row = $packets_result->fetch_assoc()) {
                $packets[] = $row;
            }
            echo json_encode($packets);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;
    
    case 'protocol_distribution':
        // Get protocol breakdown
        $protocol_query = "SELECT protocol, COUNT(*) as count, SUM(packet_size) as bytes 
        FROM traffic_logs GROUP BY protocol ORDER BY count DESC";
        
        $protocol_result = $conn->query($protocol_query);
        $protocols = [];
        
        if ($protocol_result) {
            while ($row = $protocol_result->fetch_assoc()) {
                $protocols[] = $row;
            }
            echo json_encode($protocols);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;
    
    case 'top_ips':
        // Get top source IPs
        $top_query = "SELECT src_ip, COUNT(*) as count, SUM(packet_size) as bytes 
        FROM traffic_logs GROUP BY src_ip ORDER BY count DESC LIMIT 10";
        
        $top_result = $conn->query($top_query);
        $ips = [];
        
        if ($top_result) {
            while ($row = $top_result->fetch_assoc()) {
                $ips[] = $row;
            }
            echo json_encode($ips);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;
    
    case 'monitor_status':
        // Get monitor status
        $status_query = "SELECT * FROM monitor_status LIMIT 1";
        $status_result = $conn->query($status_query);
        
        if ($status_result) {
            $status = $status_result->fetch_assoc();
            echo json_encode($status);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;
    
    case 'hourly_traffic':
        // Get traffic by hour
        $hourly_query = "SELECT 
            DATE_FORMAT(timestamp, '%Y-%m-%d %H:00:00') as hour,
            COUNT(*) as packets,
            SUM(packet_size) as bytes
        FROM traffic_logs 
        WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY hour
        ORDER BY hour DESC
        LIMIT 24";
        
        $hourly_result = $conn->query($hourly_query);
        $hourly = [];
        
        if ($hourly_result) {
            while ($row = $hourly_result->fetch_assoc()) {
                $hourly[] = $row;
            }
            echo json_encode(array_reverse($hourly));
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action. Use: stats, latest_packets, protocol_distribution, hourly_traffic']);
}

$conn->close();
?>


$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        // Get current statistics
        $stats_query = "SELECT 
            COUNT(*) as total_packets,
            SUM(packet_size) as total_bytes,
            COUNT(DISTINCT protocol) as protocols_count,
            COUNT(DISTINCT src_ip) as unique_sources,
            COUNT(DISTINCT dst_ip) as unique_destinations
        FROM traffic_logs";
        
        $stats_result = $conn->query($stats_query);
        $stats = $stats_result->fetch_assoc();
        
        echo json_encode($stats);
        break;
    
    case 'latest_packets':
        // Get latest packets (last 20)
        $limit = $_GET['limit'] ?? 20;
        $packets_query = "SELECT src_ip, dst_ip, src_port, dst_port, protocol, packet_size, timestamp 
        FROM traffic_logs ORDER BY timestamp DESC LIMIT " . intval($limit);
        
        $packets_result = $conn->query($packets_query);
        $packets = [];
        
        while ($row = $packets_result->fetch_assoc()) {
            $packets[] = $row;
        }
        
        echo json_encode($packets);
        break;
    
    case 'protocol_distribution':
        // Get protocol breakdown
        $protocol_query = "SELECT protocol, COUNT(*) as count, SUM(packet_size) as bytes 
        FROM traffic_logs GROUP BY protocol ORDER BY count DESC";
        
        $protocol_result = $conn->query($protocol_query);
        $protocols = [];
        
        while ($row = $protocol_result->fetch_assoc()) {
            $protocols[] = $row;
        }
        
        echo json_encode($protocols);
        break;
    
    case 'top_ips':
        // Get top source IPs
        $top_query = "SELECT src_ip, COUNT(*) as count, SUM(packet_size) as bytes 
        FROM traffic_logs GROUP BY src_ip ORDER BY count DESC LIMIT 10";
        
        $top_result = $conn->query($top_query);
        $ips = [];
        
        while ($row = $top_result->fetch_assoc()) {
            $ips[] = $row;
        }
        
        echo json_encode($ips);
        break;
    
    case 'monitor_status':
        // Get monitor status
        $status_query = "SELECT * FROM monitor_status LIMIT 1";
        $status_result = $conn->query($status_query);
        $status = $status_result->fetch_assoc();
        
        echo json_encode($status);
        break;
    
    case 'hourly_traffic':
        // Get traffic by hour
        $hourly_query = "SELECT 
            DATE_FORMAT(timestamp, '%Y-%m-%d %H:00:00') as hour,
            COUNT(*) as packets,
            SUM(packet_size) as bytes
        FROM traffic_logs 
        WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY hour
        ORDER BY hour DESC
        LIMIT 24";
        
        $hourly_result = $conn->query($hourly_query);
        $hourly = [];
        
        while ($row = $hourly_result->fetch_assoc()) {
            $hourly[] = $row;
        }
        
        echo json_encode(array_reverse($hourly));
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
?>
