#!/usr/bin/env python3
"""
Network Traffic Monitor - Main Backend
Captures and analyzes network traffic in real-time
"""

import socket
import textwrap
import json
import sys
import mysql.connector
from datetime import datetime
import struct
import ipaddress
import time

import psutil

# Try to import scapy for packet capturing
try:
    from scapy.all import sniff, IP, TCP, UDP, ICMP
    SCAPY_AVAILABLE = True
except ImportError:
    SCAPY_AVAILABLE = False
    print("[!] Scapy not installed. Install with: pip install scapy")

class NetworkMonitor:
    def __init__(self, db_config):
        self.db_config = db_config
        self.packet_count = 0
        self.bytes_count = 0
        self.packets = []

        self._local_ipv4s = self._get_local_ipv4s()
        self._conn_cache = {}
        self._conn_cache_ts = 0.0
        self._conn_cache_ttl_seconds = 2.0
        self._psutil_warned = False

    def _get_local_ipv4s(self):
        local_ips = {"127.0.0.1"}
        try:
            for _ifname, addrs in psutil.net_if_addrs().items():
                for addr in addrs:
                    if getattr(addr, "family", None) == socket.AF_INET:
                        if addr.address:
                            local_ips.add(addr.address)
        except Exception:
            # If this fails, we still keep loopback; process attribution may be less accurate.
            pass
        return local_ips

    def _refresh_connection_cache(self):
        now = time.time()
        if (now - self._conn_cache_ts) < self._conn_cache_ttl_seconds:
            return

        cache = {}
        try:
            for conn in psutil.net_connections(kind="inet"):
                if not conn.laddr:
                    continue

                if conn.type == socket.SOCK_STREAM:
                    proto = "TCP"
                elif conn.type == socket.SOCK_DGRAM:
                    proto = "UDP"
                else:
                    continue

                l_ip, l_port = conn.laddr
                r_ip = None
                r_port = None
                if conn.raddr:
                    r_ip, r_port = conn.raddr

                pid = conn.pid
                if not pid:
                    continue

                try:
                    pname = psutil.Process(pid).name()
                except Exception:
                    pname = None

                key = (proto, l_ip, l_port, r_ip, r_port)
                cache[key] = (pid, pname)

        except Exception as e:
            if not self._psutil_warned:
                self._psutil_warned = True
                print(f"[!] Process attribution unavailable (psutil): {e}")

        self._conn_cache = cache
        self._conn_cache_ts = now

    def _lookup_process(self, proto, src_ip, src_port, dst_ip, dst_port):
        if proto not in {"TCP", "UDP"}:
            return None

        local_side = None
        remote_side = None
        if src_ip in self._local_ipv4s:
            local_side = (src_ip, src_port)
            remote_side = (dst_ip, dst_port)
        elif dst_ip in self._local_ipv4s:
            local_side = (dst_ip, dst_port)
            remote_side = (src_ip, src_port)
        else:
            return None

        self._refresh_connection_cache()
        l_ip, l_port = local_side
        r_ip, r_port = remote_side

        # Exact 5-tuple match
        hit = self._conn_cache.get((proto, l_ip, l_port, r_ip, r_port))
        if hit:
            return hit

        # Sometimes local address in net_connections may be 0.0.0.0; fallback
        hit = self._conn_cache.get((proto, "0.0.0.0", l_port, r_ip, r_port))
        if hit:
            return hit

        # UDP often has no raddr; fallback to matching by local port only
        for (p, lip, lp, rip, rp), info in self._conn_cache.items():
            if p == proto and lp == l_port and (lip == l_ip or lip == "0.0.0.0"):
                return info
        return None
        
    def connect_db(self):
        """Connect to MySQL database"""
        try:
            conn = mysql.connector.connect(**self.db_config)
            return conn
        except mysql.connector.Error as err:
            print(f"[!] Database Error: {err}")
            return None
    
    def save_packet_to_db(self, packet_data):
        """Save captured packet to database"""
        conn = self.connect_db()
        if not conn:
            return False
        
        try:
            cursor = conn.cursor()
            query = """
                INSERT INTO traffic_logs 
                (src_ip, dst_ip, src_port, dst_port, protocol, packet_size, data_info) 
                VALUES (%s, %s, %s, %s, %s, %s, %s)
            """
            cursor.execute(query, (
                packet_data['src_ip'],
                packet_data['dst_ip'],
                packet_data['src_port'],
                packet_data['dst_port'],
                packet_data['protocol'],
                packet_data['packet_size'],
                packet_data['data_info']
            ))
            conn.commit()
            cursor.close()
            conn.close()
            return True
        except mysql.connector.Error as err:
            print(f"[!] Error saving packet: {err}")
            return False
    
    def parse_packet(self, packet):
        """Parse captured packet and extract information"""
        try:
            # IP layer
            if IP in packet:
                ip_layer = packet[IP]
                src_ip = ip_layer.src
                dst_ip = ip_layer.dst
                protocol = "Unknown"
                src_port = 0
                dst_port = 0
                
                # TCP layer
                if TCP in packet:
                    tcp_layer = packet[TCP]
                    src_port = tcp_layer.sport
                    dst_port = tcp_layer.dport
                    protocol = "TCP"
                
                # UDP layer
                elif UDP in packet:
                    udp_layer = packet[UDP]
                    src_port = udp_layer.sport
                    dst_port = udp_layer.dport
                    protocol = "UDP"
                
                # ICMP layer
                elif ICMP in packet:
                    protocol = "ICMP"
                
                packet_data = {
                    'src_ip': src_ip,
                    'dst_ip': dst_ip,
                    'src_port': src_port,
                    'dst_port': dst_port,
                    'protocol': protocol,
                    'packet_size': len(packet),
                    'data_info': str(packet.summary())[:500]
                }

                proc = self._lookup_process(protocol, src_ip, src_port, dst_ip, dst_port)
                if proc:
                    pid, pname = proc
                    proc_label = f"{pname or 'unknown'} (pid {pid})"
                    packet_data['data_info'] = (packet_data['data_info'] + f" | proc={proc_label}")[:500]
                else:
                    proc_label = None
                
                self.packet_count += 1
                self.bytes_count += len(packet)
                self.packets.append(packet_data)
                
                # Save to database
                self.save_packet_to_db(packet_data)
                
                # Print to console
                if proc_label:
                    print(
                        f"[+] {protocol} | {src_ip}:{src_port} -> {dst_ip}:{dst_port} "
                        f"| Size: {len(packet)} bytes | Proc: {proc_label}"
                    )
                else:
                    print(f"[+] {protocol} | {src_ip}:{src_port} -> {dst_ip}:{dst_port} | Size: {len(packet)} bytes")
                
        except Exception as e:
            print(f"[!] Error parsing packet: {e}")
    
    def start_capturing(self, interface=None, packet_count=0):
        """Start capturing network packets"""
        if not SCAPY_AVAILABLE:
            print("[!] Scapy is required for packet capturing")
            return
        
        print(f"[*] Starting network traffic capture...")
        print(f"[*] Interface: {interface if interface else 'Default'}")
        print(f"[*] Packets to capture: {packet_count if packet_count > 0 else 'Unlimited (Press Ctrl+C to stop)'}")
        print("[*] Listening for packets...\n")
        
        try:
            sniff(
                iface=interface,
                prn=self.parse_packet,
                store=False,
                count=packet_count if packet_count > 0 else 0
            )
        except KeyboardInterrupt:
            print(f"\n[*] Capture stopped by user")
            print(f"[+] Total packets captured: {self.packet_count}")
            print(f"[+] Total bytes captured: {self.bytes_count}")
        except PermissionError:
            print("[!] This script requires administrator/root privileges")
            print("[!] Run with: sudo python3 monitor.py (Linux) or as Administrator (Windows)")
    
    def get_statistics(self):
        """Get traffic statistics from database"""
        conn = self.connect_db()
        if not conn:
            return None
        
        try:
            cursor = conn.cursor(dictionary=True)
            
            # Total packets
            cursor.execute("SELECT COUNT(*) as total_packets FROM traffic_logs")
            total_packets = cursor.fetchone()['total_packets']
            
            # Total bytes
            cursor.execute("SELECT SUM(packet_size) as total_bytes FROM traffic_logs")
            result = cursor.fetchone()
            total_bytes = result['total_bytes'] if result['total_bytes'] else 0
            
            # Protocol breakdown
            cursor.execute("""
                SELECT protocol, COUNT(*) as count, SUM(packet_size) as bytes 
                FROM traffic_logs 
                GROUP BY protocol
            """)
            protocols = cursor.fetchall()
            
            cursor.close()
            conn.close()
            
            return {
                'total_packets': total_packets,
                'total_bytes': total_bytes,
                'protocols': protocols
            }
        except mysql.connector.Error as err:
            print(f"[!] Error getting statistics: {err}")
            return None

def main():
    # Database configuration
    db_config = {
        'host': 'localhost',
        'user': 'root',
        'password': '',  # XAMPP default is empty
        'database': 'network_monitor'
    }
    
    monitor = NetworkMonitor(db_config)
    
    print("""
╔═══════════════════════════════════════════════════╗
║     NETWORK TRAFFIC MONITOR - Backend Module      ║
║              Version 1.0                          ║
╚═══════════════════════════════════════════════════╝
    """)
    
    # Start capturing (requires admin/root)
    monitor.start_capturing(interface=None, packet_count=0)

if __name__ == "__main__":
    main()
