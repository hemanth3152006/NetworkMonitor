# Network Traffic Monitor

A legitimate, full-stack network monitoring tool built with Python + PHP + MySQL for real-time network traffic analysis and logging.

This project has two parts:
- **Backend packet capture** (Python/Scapy): runs on the machine you want to monitor (requires Administrator/root).
- **Web dashboard** (PHP): shows the captured data from MySQL.

## Features

✅ **Real-time Packet Capture** - Capture and analyze network packets in real-time  
✅ **Web Dashboard** - Beautiful, responsive web interface  
✅ **Traffic Logs** - Complete packet history with filtering and search  
✅ **Statistics** - Detailed analytics on protocols, IPs, and traffic patterns  
✅ **User Authentication** - Secure login and registration system  
✅ **Data Visualization** - Charts and graphs for traffic analysis  
✅ **Database Storage** - MySQL for persistent traffic data  

## Tech Stack

- **Backend**: Python (Scapy, MySQL Connector)
- **Frontend**: PHP, HTML5, CSS3, JavaScript
- **Database**: MySQL
- **Server**: PHP Built-in Server / Apache/XAMPP

## Project Structure

```
NetworkMonitor/
├── backend/
│   ├── monitor.py                 # Main packet capture script
│   ├── modules/
│   │   └── database.py           # Database management
│   ├── logs/                      # Log files
│   └── requirements.txt           # Python dependencies
│
├── web/
│   ├── dashboard.php             # Main dashboard
│   ├── logs.php                  # Traffic logs viewer
│   ├── statistics.php            # Statistics page
│   ├── settings.php              # User settings
│   ├── login.php                 # Login page
│   ├── register.php              # Registration page
│   ├── logout.php                # Logout handler
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css         # Main stylesheet
│   │   └── js/                   # JavaScript files
│   └── includes/
│       ├── db_connection.php     # Database connection
│       └── auth.php              # Authentication functions
│
├── schema.sql                     # Database schema
└── README.md                      # This file
```

## Prerequisites

### Required

- **Windows/Linux/Mac** with Python (3.10+ recommended)
- **MySQL** (XAMPP is easiest on Windows)
- **Apache + PHP** (XAMPP is easiest) OR PHP built-in server for local dev
- Administrator/Root privileges (for packet capture)

### Windows packet capture requirement

On Windows, Scapy needs **Npcap** to capture packets.
- Download and install: https://nmap.org/npcap/
- (Recommended) enable “WinPcap API-compatible mode” in the installer.

## Installation

### Quick setup (Windows)

1) Download / clone the repo
2) Double-click:
- `setup_windows.bat` (creates `.venv` + installs Python packages)
- `setup_xampp_link.bat` (exposes the `web/` folder under XAMPP as `/netmonitor`)
3) Start XAMPP: **Apache + MySQL**
4) Double-click `setup_db_windows.bat` to import the database schema

Then open: `http://localhost/netmonitor/`

### Linux setup (Ubuntu/Debian)

This runs the full stack on Linux (packet capture + MySQL + PHP UI).

1) Install system dependencies

```bash
sudo apt update
sudo apt install -y python3 python3-venv python3-pip php php-cli mysql-server
```

Debian alternative (MariaDB + Apache + PHP web):

```bash
sudo apt update
sudo apt install -y python3 python3-venv python3-pip apache2 php libapache2-mod-php mariadb-server
```

2) Create a Python venv and install Python deps

```bash
cd NetworkMonitor
python3 -m venv .venv
./.venv/bin/python -m pip install --upgrade pip
./.venv/bin/python -m pip install -r requirements.txt
```

3) Start MySQL and import schema

```bash
sudo systemctl enable --now mysql
./.venv/bin/python init_db.py
```

If you installed **MariaDB** instead of MySQL:

```bash
sudo systemctl enable --now mariadb
./.venv/bin/python init_db.py
```

If your MySQL user/password differs from the defaults, you can set:

```bash
export NM_DB_HOST=localhost
export NM_DB_PORT=3306
export NM_DB_USER=root
export NM_DB_PASS=''
./.venv/bin/python init_db.py
```

4) Start the PHP web server (simple/dev)

```bash
cd web
php -S 0.0.0.0:8000
```

Open:
- On the same machine: `http://localhost:8000/`
- From another device on your LAN: `http://<linux-ip>:8000/`

Optional: serve the PHP web UI through **Apache** (more “web-like”)

```bash
sudo mkdir -p /var/www/html/netmonitor
sudo rsync -a --delete ./web/ /var/www/html/netmonitor/
sudo chown -R www-data:www-data /var/www/html/netmonitor
sudo systemctl enable --now apache2
```

Open:
- `http://localhost/netmonitor/`
- or `http://<linux-ip>/netmonitor/`

If you change files in your repo, re-run the `rsync` command above to deploy updates.

5) Start packet capture (requires root/admin)

```bash
cd ../backend
sudo ../.venv/bin/python monitor.py
```

Notes:
- Packet capture usually requires `sudo` (raw socket access).
- On servers, you may need firewall rules to allow port 8000.

### Termux (Android) setup

Termux can run the **web UI + database** locally on your phone. Packet capture on Android is limited:
- Full packet capture generally requires **root** + working `libpcap` access.
- Without root, you can still run the UI and database, but the monitor won’t be able to sniff packets like on PC.

1) Install packages

```bash
pkg update -y
pkg install -y python php mariadb
```

2) Start MariaDB (MySQL-compatible)

```bash
mkdir -p $PREFIX/var/run/mysqld
mysqld_safe &
```

3) Install Python deps

```bash
cd NetworkMonitor
python -m venv .venv
./.venv/bin/python -m pip install --upgrade pip
./.venv/bin/python -m pip install -r requirements.txt
```

4) Import schema (point init_db.py at MariaDB)

```bash
export NM_DB_HOST=127.0.0.1
export NM_DB_PORT=3306
export NM_DB_USER=root
export NM_DB_PASS=''
./.venv/bin/python init_db.py
```

5) Run the web UI

```bash
cd web
php -S 127.0.0.1:8000
```

Open on the phone: `http://127.0.0.1:8000/`

Packet capture on Termux:
- If your device is rooted and you have `libpcap`/permissions, you can try running the backend monitor.
- Otherwise, run packet capture on a PC/Linux box and use the phone only for viewing the dashboard.

### 1. Setup Database

Option A (easy): phpMyAdmin

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click **Import**
3. Choose file: `schema.sql`
4. Click **Go**

Option B: script (recommended for this repo)

- Run `setup_db_windows.bat` (Windows)
- Or run: `python init_db.py`

### 2. Install Python Dependencies

```bash
cd NetworkMonitor
pip install -r requirements.txt
```

Windows: running `setup_windows.bat` does this automatically.

### 3. Configure PHP Web Server

Option A: Using XAMPP
```bash
# Recommended: link the folder (no copying)
setup_xampp_link.bat
```

Option B: Using PHP Built-in Server
```bash
cd web
php -S localhost:8000
```

## Usage

### Start Network Monitoring

1. **Open Command Prompt/PowerShell as Administrator**

2. **Start the Web UI**

If using XAMPP:
- Start **Apache** + **MySQL**
- Open `http://localhost/netmonitor/`

If using PHP built-in server:
```bash
cd NetworkMonitor\web
php -S localhost:8000
```

3. **Start Packet Capture** (in another Admin terminal)
```bash
cd NetworkMonitor\backend
python monitor.py
```

4. **Open Web Interface**
   - Go to: `http://localhost:8000` (standalone) or `http://localhost/netmonitor/` (XAMPP)
   - Register a new account
   - Login and view real-time traffic data

### Web Dashboard

- **Dashboard**: Overview of traffic statistics
- **Logs**: Browse all captured packets with filtering
- **Statistics**: Detailed analytics on traffic patterns
- **Settings**: Change password and account settings

## Features Explained

### Real-time Packet Capture
The Python backend uses Scapy to capture all network packets in real-time, extracting:
- Source/Destination IPs
- Source/Destination Ports
- Protocol (TCP, UDP, ICMP)
- Packet size
- Timestamp

### Web Interface
Built with PHP and responsive CSS, featuring:
- User authentication system
- Real-time dashboard with statistics
- Advanced filtering and search
- Data visualization with Chart.js
- Responsive design for mobile devices

### Database
MySQL stores:
- User accounts and sessions
- Traffic logs (packets, IPs, ports, protocols)
- Traffic statistics
- Monitor status

## Important Notes

⚠️ **Administrator/Root Required**: Packet capturing requires elevated privileges
⚠️ **Performance**: Capturing high traffic networks may impact system performance
⚠️ **Storage**: Traffic logs grow quickly; implement log rotation for production use
⚠️ **Ethical Use**: Only monitor networks you own or have permission to monitor

## Who can use this?

- Students learning networking / full-stack development
- Home users monitoring their own PC/network for troubleshooting
- Network admins in a lab environment (with permission)

This is **not** intended to be exposed to the public internet without extra security hardening.

## Sharing & Easy Access for Everyone

### **Option 1: LAN Access (Easiest — same Wi‑Fi)**

**How:** Everyone on your home/office Wi‑Fi can access it instantly.

1) Find your PC's local IP:
```bash
# Windows PowerShell
ipconfig
# Look for "IPv4 Address" (usually 192.168.x.x)
```

2) Share this URL with others on your network:
```
http://<your-pc-ip>/netmonitor/
Example: http://192.168.1.61/netmonitor/
```

3) If Windows Firewall blocks, allow Apache:
- Windows Defender Firewall → Allow an app through firewall → Allow Apache

**Pros:** ✅ Instant, free, no setup  
**Cons:** ❌ Only works on same Wi‑Fi, not internet-accessible

---

### **Option 2: Internet Access via Ngrok (Free tunnel)**

**How:** Generate a public internet URL instantly (works worldwide).

1) Download Ngrok: https://ngrok.com/download
2) Make sure XAMPP is running (Apache + MySQL)
3) Open PowerShell and run:
```bash
ngrok http 80
```

4) Ngrok shows a public URL like:
```
https://abc123.ngrok.io
```

5) Share that URL — anyone can access it from anywhere

**Pros:** ✅ Free, instant, internet-accessible, no VPS  
**Cons:** ❌ URL changes on restart, free tier has 2-hour sessions, slower

---

### **Option 3: Internet via localhost.run (Simple tunnel)**

**How:** One command to tunnel your PC to the internet (no signup).

1) Open PowerShell and run:
```bash
ssh -R 80:localhost:80 ssh.localhost.run
```

2) You get a public URL instantly

**Pros:** ✅ Free, no signup, one-line command  
**Cons:** ❌ Complex setup if ssh not configured, still temporary

---

### **Option 4: Professional — VPS + Domain ($5–15/month)**

**How:** Rent a Linux server, deploy there, get a domain name.

1) Rent a VPS:
   - DigitalOcean ($5/month)
   - Linode ($5/month)
   - AWS (free tier)
   - Vultr ($5/month)

2) Deploy using **Linux setup** from this README
3) Buy a domain (Namecheap, GoDaddy) — ~$10/year
4) Point domain to VPS IP
5) Set up HTTPS (free with Let's Encrypt)

**Pros:** ✅ Professional, permanent, your own domain, always online  
**Cons:** ❌ Costs money, packet capture = VPS traffic only (not your home PC)

---

## Quick Recommendation

| Scenario | Option | Why |
|----------|--------|-----|
| **Share with friends on same Wi-Fi** | LAN (Option 1) | Instant, free, easy |
| **Quick internet share (30 mins)** | Ngrok (Option 2) | Free, simple setup |
| **Family/colleagues worldwide** | localhost.run (Option 3) | One command, free |
| **Professional / always online** | VPS (Option 4) | Permanent domain, professional |

## Deploying on the internet (important limitations)

Packet capture needs low-level network access. Most shared web hosts (cPanel hosting) **cannot** run packet capture.

If you truly want internet deployment, you typically need:
- A Linux VPS / dedicated server with root access
- Ability to capture on the server’s network interface
- A secure web setup (HTTPS, strong passwords, restricted access)

Even then: it will capture the **server’s** traffic, not your home PC’s traffic.

Practical alternative:
- Keep the monitor + dashboard running at home/on LAN
- Access it remotely via VPN (recommended) instead of opening it publicly.

## Troubleshooting

### Database Connection Error
- Ensure MySQL is running
- Check database credentials in [web/includes/db_connection.php](web/includes/db_connection.php#L8-L11)
- Verify database `network_monitor` exists

Backend DB config is in [backend/monitor.py](backend/monitor.py#L302-L309)

### Scapy Not Found
```bash
pip install scapy
```

### Permission Denied (Packet Capture)
Run terminal/command prompt as **Administrator** (Windows) or with **sudo** (Linux/Mac)

### Registration error: Email already exists
Emails and usernames must be unique. Register with a new email, or delete the old user from MySQL.

### Port Already in Use
Change port in PHP command:
```bash
php -S localhost:9000
```

## College Project Highlights

This project demonstrates:
- ✅ Full-stack web development (Frontend + Backend)
- ✅ Database design and management
- ✅ Network programming concepts
- ✅ Real-time data processing
- ✅ User authentication and security
- ✅ Data visualization
- ✅ Responsive UI/UX design

## Future Enhancements

- [ ] REST API for external integrations
- [ ] Advanced traffic filtering by port/protocol
- [ ] Automated alerts on anomalous traffic
- [ ] Export data to CSV/PDF
- [ ] Multi-user session management
- [ ] Real-time WebSocket updates
- [ ] Machine learning for traffic classification
- [ ] Geographical IP mapping

## License

Educational Purpose - For college projects and learning only

## Support

For issues or questions:
1. Check the Troubleshooting section
2. Review console output for errors
3. Verify all prerequisites are installed

---

**Built for Full-Stack Development Education** 📚
