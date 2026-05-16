-- Network Traffic Monitor Database Schema

CREATE DATABASE IF NOT EXISTS network_monitor;
USE network_monitor;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Traffic logs table
CREATE TABLE IF NOT EXISTS traffic_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    src_ip VARCHAR(45),
    dst_ip VARCHAR(45),
    src_port INT,
    dst_port INT,
    protocol VARCHAR(20),
    packet_size INT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_info TEXT,
    INDEX idx_timestamp (timestamp),
    INDEX idx_src_ip (src_ip),
    INDEX idx_dst_ip (dst_ip),
    INDEX idx_protocol (protocol)
);

-- Traffic statistics table
CREATE TABLE IF NOT EXISTS traffic_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    total_packets INT DEFAULT 0,
    total_bytes INT DEFAULT 0,
    protocol VARCHAR(20),
    date_recorded DATE,
    UNIQUE KEY unique_protocol_date (protocol, date_recorded)
);

-- Sessions table
CREATE TABLE IF NOT EXISTS sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Monitor status table
CREATE TABLE IF NOT EXISTS monitor_status (
    id INT PRIMARY KEY AUTO_INCREMENT,
    is_running BOOLEAN DEFAULT FALSE,
    last_started TIMESTAMP,
    last_stopped TIMESTAMP,
    total_packets_captured INT DEFAULT 0,
    total_bytes_captured BIGINT DEFAULT 0
);

INSERT INTO monitor_status (is_running) VALUES (FALSE);
