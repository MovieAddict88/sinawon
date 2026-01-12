<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#e50914">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <title>System Monitoring - CineCraze Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .monitoring-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--gap-lg);
            margin-bottom: var(--gap-xl);
        }

        .monitoring-card {
            background: rgba(26, 26, 26, 0.95);
            border-radius: var(--border-radius);
            padding: var(--gap-lg);
            border: 1px solid var(--surface-light);
            box-shadow: var(--shadow);
        }

        .monitoring-card-header {
            display: flex;
            align-items: center;
            gap: var(--gap-sm);
            margin-bottom: var(--gap-md);
            padding-bottom: var(--gap-sm);
            border-bottom: 2px solid var(--primary);
        }

        .monitoring-card-header i {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .monitoring-card-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text);
        }

        .monitoring-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--gap-sm) 0;
            border-bottom: 1px solid var(--surface-light);
        }

        .monitoring-item:last-child {
            border-bottom: none;
        }

        .monitoring-label {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .monitoring-value {
            color: var(--text);
            font-weight: 600;
            font-size: 1.1rem;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .status-online {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }

        .status-warning {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }

        .status-error {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .progress-bar-container {
            width: 100%;
            height: 8px;
            background: var(--surface-light);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 8px;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--accent) 100%);
            transition: width 0.3s ease;
        }

        .activity-log {
            background: rgba(26, 26, 26, 0.95);
            border-radius: var(--border-radius);
            padding: var(--gap-lg);
            border: 1px solid var(--surface-light);
            box-shadow: var(--shadow);
        }

        .log-item {
            display: flex;
            gap: var(--gap-md);
            padding: var(--gap-sm) 0;
            border-bottom: 1px solid var(--surface-light);
        }

        .log-item:last-child {
            border-bottom: none;
        }

        .log-time {
            color: var(--text-muted);
            font-size: 0.85rem;
            white-space: nowrap;
        }

        .log-message {
            color: var(--text-secondary);
            font-size: 0.95rem;
            flex: 1;
        }

        .refresh-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .refresh-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(229, 9, 20, 0.35);
        }

        .refresh-btn i {
            transition: transform 0.3s ease;
        }

        .refresh-btn:hover i {
            transform: rotate(180deg);
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <div class="sidebar-overlay" id="sidebar-overlay"></div>
        
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="index.php" class="sidebar-logo">
                    <i class="fas fa-clapperboard"></i>
                    <span>CineCraze Admin</span>
                </a>
            </div>

            <nav class="sidebar-nav" role="navigation" aria-label="Admin navigation">
                <div class="nav-section">
                    <div class="nav-section-title">Overview</div>
                    <a href="dashboard.php" class="nav-item" aria-label="Dashboard">
                        <i class="fas fa-tachometer-alt"></i>
                        <span class="nav-label">Dashboard</span>
                    </a>
                    <a href="monitoring.php" class="nav-item active" aria-label="System Monitoring">
                        <i class="fas fa-chart-line"></i>
                        <span class="nav-label">Monitoring</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Content Management</div>
                    <a href="index.php" class="nav-item" aria-label="Content Generator">
                        <i class="fas fa-film"></i>
                        <span class="nav-label">Content Generator</span>
                    </a>
                    <a href="index.php#data-management" class="nav-item" aria-label="Content Manager">
                        <i class="fas fa-list-alt"></i>
                        <span class="nav-label">Content Manager</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">User Management</div>
                    <a href="users.php" class="nav-item" aria-label="Users">
                        <i class="fas fa-users"></i>
                        <span class="nav-label">Users</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">System</div>
                    <a href="settings.php" class="nav-item" aria-label="Settings">
                        <i class="fas fa-cog"></i>
                        <span class="nav-label">Settings</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="user-profile">
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                        <div class="user-role">Administrator</div>
                    </div>
                </div>
                <div class="user-actions">
                    <a href="change_password.php" class="icon-btn" title="Change Password" aria-label="Change Password"><i class="fas fa-key"></i></a>
                    <a href="settings.php" class="icon-btn" title="Settings" aria-label="Settings"><i class="fas fa-cog"></i></a>
                    <a href="logout.php" class="icon-btn" title="Logout" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-header">
                <button class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Toggle menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h1>System Monitoring</h1>
                    <div class="subtitle">Real-time system health and performance metrics</div>
                </div>
                <div class="header-actions">
                    <button class="refresh-btn" onclick="refreshAllData()">
                        <i class="fas fa-sync-alt"></i>
                        <span>Refresh</span>
                    </button>
                </div>
            </header>

            <div class="content-wrapper">
                <!-- System Status -->
                <div class="monitoring-grid">
                    <div class="monitoring-card">
                        <div class="monitoring-card-header">
                            <i class="fas fa-server"></i>
                            <h2 class="monitoring-card-title">System Status</h2>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Database</span>
                            <span class="status-indicator status-online" id="db-status">
                                <span class="status-dot"></span>
                                Online
                            </span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">PHP Version</span>
                            <span class="monitoring-value" id="php-version">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Server Time</span>
                            <span class="monitoring-value" id="server-time">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Uptime</span>
                            <span class="monitoring-value" id="uptime">--</span>
                        </div>
                    </div>

                    <div class="monitoring-card">
                        <div class="monitoring-card-header">
                            <i class="fas fa-database"></i>
                            <h2 class="monitoring-card-title">Database Metrics</h2>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Total Tables</span>
                            <span class="monitoring-value" id="total-tables">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Database Size</span>
                            <span class="monitoring-value" id="db-size">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Total Records</span>
                            <span class="monitoring-value" id="total-records">--</span>
                        </div>
                    </div>

                    <div class="monitoring-card">
                        <div class="monitoring-card-header">
                            <i class="fas fa-chart-bar"></i>
                            <h2 class="monitoring-card-title">Content Statistics</h2>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Movies</span>
                            <span class="monitoring-value" id="monitor-movies">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">TV Series</span>
                            <span class="monitoring-value" id="monitor-series">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Live Channels</span>
                            <span class="monitoring-value" id="monitor-live">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Total Servers</span>
                            <span class="monitoring-value" id="monitor-servers">--</span>
                        </div>
                    </div>

                    <div class="monitoring-card">
                        <div class="monitoring-card-header">
                            <i class="fas fa-users"></i>
                            <h2 class="monitoring-card-title">User Statistics</h2>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Total Users</span>
                            <span class="monitoring-value" id="monitor-users">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">Administrators</span>
                            <span class="monitoring-value" id="monitor-admins">--</span>
                        </div>
                        <div class="monitoring-item">
                            <span class="monitoring-label">New Today</span>
                            <span class="monitoring-value" id="monitor-new-users">--</span>
                        </div>
                    </div>
                </div>

                <!-- Activity Log -->
                <div class="activity-log">
                    <div class="monitoring-card-header">
                        <i class="fas fa-history"></i>
                        <h2 class="monitoring-card-title">Recent Activity Log</h2>
                    </div>
                    <div id="activity-log">
                        <div class="log-item">
                            <span class="log-time">Loading...</span>
                            <span class="log-message">Fetching activity logs...</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Sidebar toggle functions
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            const sidebarOverlay = document.getElementById('sidebar-overlay');

            if (mobileMenuToggle) {
                mobileMenuToggle.addEventListener('click', toggleSidebar);
            }

            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }

            // Load monitoring data
            loadMonitoringData();
            
            // Auto-refresh every 30 seconds
            setInterval(loadMonitoringData, 30000);
        });

        async function loadMonitoringData() {
            try {
                const response = await fetch('monitoring_api.php?action=get_monitoring');
                const data = await response.json();
                
                if (data.error) {
                    console.error('Monitoring error:', data.error);
                    return;
                }
                
                // Update system status
                document.getElementById('php-version').textContent = data.php_version || 'N/A';
                document.getElementById('server-time').textContent = data.server_time || 'N/A';
                document.getElementById('uptime').textContent = data.uptime || 'N/A';
                
                // Update database metrics
                document.getElementById('total-tables').textContent = data.total_tables || '0';
                document.getElementById('db-size').textContent = data.db_size || 'N/A';
                document.getElementById('total-records').textContent = data.total_records || '0';
                
                // Update content statistics
                document.getElementById('monitor-movies').textContent = data.total_movies || '0';
                document.getElementById('monitor-series').textContent = data.total_series || '0';
                document.getElementById('monitor-live').textContent = data.total_live || '0';
                document.getElementById('monitor-servers').textContent = data.total_servers || '0';
                
                // Update user statistics
                document.getElementById('monitor-users').textContent = data.total_users || '0';
                document.getElementById('monitor-admins').textContent = data.total_admins || '0';
                document.getElementById('monitor-new-users').textContent = data.new_users_today || '0';
                
                // Update database status
                const dbStatus = document.getElementById('db-status');
                if (data.db_status === 'online') {
                    dbStatus.className = 'status-indicator status-online';
                    dbStatus.innerHTML = '<span class="status-dot"></span>Online';
                } else {
                    dbStatus.className = 'status-indicator status-error';
                    dbStatus.innerHTML = '<span class="status-dot"></span>Offline';
                }
                
            } catch (error) {
                console.error('Failed to load monitoring data:', error);
            }
        }

        function refreshAllData() {
            const btn = document.querySelector('.refresh-btn i');
            btn.style.transform = 'rotate(360deg)';
            loadMonitoringData();
            setTimeout(() => {
                btn.style.transform = '';
            }, 300);
        }
    </script>
</body>
</html>
