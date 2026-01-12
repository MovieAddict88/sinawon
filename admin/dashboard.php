<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once '../config.php';

$status_message = '';
$status_type = 'info';
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'delete_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = $_POST['user_id'] ?? null;
        
        if (!$user_id) {
            $status_message = "Error: User ID is required.";
            $status_type = 'error';
        } elseif ($user_id == $_SESSION['user_id']) {
            $status_message = "Error: You cannot delete your own account.";
            $status_type = 'error';
        } else {
            try {
                $pdo = connect_db();
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND is_admin = 0");
                if ($stmt->execute([$user_id])) {
                    if ($stmt->rowCount() > 0) {
                        $status_message = "Success: User deleted successfully.";
                        $status_type = 'success';
                    } else {
                        $status_message = "Error: User not found or cannot delete admin users.";
                        $status_type = 'error';
                    }
                } else {
                    $status_message = "Error: Failed to delete user.";
                    $status_type = 'error';
                }
            } catch (Exception $e) {
                $status_message = "Error: " . $e->getMessage();
                $status_type = 'error';
            }
        }
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => $status_type, 'message' => $status_message]);
            exit;
        }
    }
    
    if ($action === 'toggle_admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = $_POST['user_id'] ?? null;
        
        if (!$user_id) {
            $status_message = "Error: User ID is required.";
            $status_type = 'error';
        } elseif ($user_id == $_SESSION['user_id']) {
            $status_message = "Error: You cannot modify your own admin status.";
            $status_type = 'error';
        } else {
            try {
                $pdo = connect_db();
                // Get current status
                $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $current = $stmt->fetch();
                
                if (!$current) {
                    $status_message = "Error: User not found.";
                    $status_type = 'error';
                } else {
                    $new_status = $current['is_admin'] ? 0 : 1;
                    $stmt = $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
                    if ($stmt->execute([$new_status, $user_id])) {
                        $status_message = $new_status ? "Success: User promoted to admin." : "Success: Admin rights removed.";
                        $status_type = 'success';
                    } else {
                        $status_message = "Error: Failed to update user.";
                        $status_type = 'error';
                    }
                }
            } catch (Exception $e) {
                $status_message = "Error: " . $e->getMessage();
                $status_type = 'error';
            }
        }
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => $status_type, 'message' => $status_message]);
            exit;
        }
    }
}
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
    <title>Dashboard - CineCraze Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--gap-lg);
            flex-wrap: wrap;
            gap: var(--gap-md);
        }
        
        .dashboard-header h1 {
            font-size: var(--h1-size);
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }
        
        .dashboard-header .subtitle {
            color: var(--text-muted);
            font-size: clamp(0.85rem, 1vw, 1rem);
            margin-top: 4px;
        }
        
        .header-actions {
            display: flex;
            gap: var(--gap-sm);
            flex-wrap: wrap;
        }
        
        .btn-dashboard {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: clamp(10px, 1.2vw, 14px) clamp(16px, 1.8vw, 24px);
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            font-size: clamp(0.85rem, 0.95vw, 1rem);
        }
        
        .btn-dashboard-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(229, 9, 20, 0.25);
        }
        
        .btn-dashboard-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(229, 9, 20, 0.35);
        }
        
        .btn-dashboard-secondary {
            background: var(--surface-light);
            color: var(--text);
            border: 1px solid var(--surface-hover);
        }
        
        .btn-dashboard-secondary:hover {
            background: var(--surface-hover);
        }
        
        .btn-dashboard-danger {
            background: rgba(244, 6, 18, 0.15);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
        
        .btn-dashboard-danger:hover {
            background: var(--danger);
            color: white;
        }
        
        /* Users Table Styles */
        .users-section {
            margin-top: var(--gap-xl);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--gap-md);
            flex-wrap: wrap;
            gap: var(--gap-sm);
        }
        
        .section-title {
            font-size: clamp(1.2rem, 1.6vw, 1.6rem);
            font-weight: 600;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: var(--gap-sm);
        }
        
        .section-title i {
            color: var(--primary);
        }
        
        .users-table-container {
            background: rgba(26, 26, 26, 0.95);
            border-radius: var(--border-radius);
            overflow: hidden;
            border: 1px solid var(--surface-light);
            box-shadow: var(--shadow);
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'Poppins', sans-serif;
        }
        
        .users-table th,
        .users-table td {
            padding: clamp(12px, 1.5vw, 18px);
            text-align: left;
        }
        
        .users-table th {
            background: rgba(229, 9, 20, 0.1);
            color: var(--text);
            font-weight: 600;
            font-size: clamp(0.85rem, 0.95vw, 1rem);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid var(--primary);
        }
        
        .users-table tbody tr {
            border-bottom: 1px solid var(--surface-light);
            transition: background 0.2s ease;
        }
        
        .users-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        
        .users-table tbody tr:last-child {
            border-bottom: none;
        }
        
        .users-table td {
            color: var(--text-secondary);
            font-size: clamp(0.85rem, 0.9vw, 0.95rem);
        }
        
        .user-cell {
            display: flex;
            align-items: center;
            gap: var(--gap-sm);
        }
        
        .user-avatar-table {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .user-avatar-table.admin {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        }
        
        .user-name-table {
            font-weight: 500;
            color: var(--text);
        }
        
        .user-email-table {
            font-size: clamp(0.8rem, 0.85vw, 0.9rem);
            color: var(--text-muted);
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: clamp(0.75rem, 0.85vw, 0.85rem);
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        
        .badge-admin {
            background: rgba(0, 212, 255, 0.15);
            color: var(--accent);
        }
        
        .badge-user {
            background: rgba(70, 211, 105, 0.15);
            color: var(--success);
        }
        
        .badge-pending {
            background: rgba(255, 165, 0, 0.15);
            color: var(--warning);
        }
        
        .actions-cell {
            display: flex;
            gap: var(--gap-sm);
            flex-wrap: wrap;
        }
        
        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            font-size: 12px;
        }
        
        .action-btn-edit {
            background: rgba(0, 212, 255, 0.15);
            color: var(--accent);
        }
        
        .action-btn-edit:hover {
            background: var(--accent);
            color: white;
        }
        
        .action-btn-delete {
            background: rgba(244, 6, 18, 0.15);
            color: var(--danger);
        }
        
        .action-btn-delete:hover {
            background: var(--danger);
            color: white;
        }
        
        .action-btn-promote {
            background: rgba(168, 85, 247, 0.15);
            color: var(--accent-purple);
        }
        
        .action-btn-promote:hover {
            background: var(--accent-purple);
            color: white;
        }
        
        /* Quick Stats Row */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--gap-md);
            margin-bottom: var(--gap-xl);
        }
        
        .quick-stat {
            background: linear-gradient(145deg, rgba(30, 30, 30, 0.95) 0%, rgba(20, 20, 20, 0.98) 100%);
            border-radius: var(--border-radius);
            padding: var(--card-padding);
            display: flex;
            align-items: center;
            gap: var(--gap-md);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .quick-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
        }
        
        .quick-stat-icon.users { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .quick-stat-icon.admins { background: linear-gradient(135deg, #00d4ff 0%, #0099cc 100%); }
        .quick-stat-icon.content { background: linear-gradient(135deg, #46d369 0%, #2ea54a 100%); }
        .quick-stat-icon.storage { background: linear-gradient(135deg, #a855f7 0%, #7c3aed 100%); }
        
        .quick-stat-info {
            flex: 1;
        }
        
        .quick-stat-value {
            font-size: clamp(1.4rem, 1.8vw, 2rem);
            font-weight: 700;
            color: var(--text);
            font-family: 'Poppins', sans-serif;
        }
        
        .quick-stat-label {
            font-size: clamp(0.75rem, 0.85vw, 0.9rem);
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        /* Activity Feed */
        .activity-section {
            margin-top: var(--gap-xl);
        }
        
        .activity-feed {
            background: rgba(26, 26, 26, 0.95);
            border-radius: var(--border-radius);
            padding: var(--card-padding);
            border: 1px solid var(--surface-light);
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: var(--gap-md);
            padding: var(--gap-md) 0;
            border-bottom: 1px solid var(--surface-light);
        }
        
        .activity-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .activity-item:first-child {
            padding-top: 0;
        }
        
        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 14px;
        }
        
        .activity-icon.login { background: rgba(70, 211, 105, 0.15); color: var(--success); }
        .activity-icon.register { background: rgba(0, 212, 255, 0.15); color: var(--accent); }
        .activity-icon.delete { background: rgba(244, 6, 18, 0.15); color: var(--danger); }
        .activity-icon.admin { background: rgba(168, 85, 247, 0.15); color: var(--accent-purple); }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-text {
            color: var(--text);
            font-size: clamp(0.85rem, 0.9vw, 0.95rem);
            margin-bottom: 4px;
        }
        
        .activity-text strong {
            color: var(--primary);
        }
        
        .activity-time {
            color: var(--text-muted);
            font-size: clamp(0.75rem, 0.85vw, 0.85rem);
        }
        
        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(8px);
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-container {
            background: linear-gradient(145deg, #1a1a1a 0%, #0a0a0a 100%);
            border-radius: var(--border-radius-lg);
            padding: var(--card-padding);
            width: 90%;
            max-width: 480px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.6);
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--gap-lg);
        }
        
        .modal-title {
            font-size: clamp(1.2rem, 1.5vw, 1.5rem);
            font-weight: 600;
            color: var(--text);
            font-family: 'Poppins', sans-serif;
        }
        
        .modal-close {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: var(--text);
            font-size: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .modal-close:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }
        
        .form-group-modal {
            margin-bottom: var(--gap-md);
        }
        
        .form-group-modal label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-secondary);
            font-size: clamp(0.85rem, 0.9vw, 0.95rem);
            font-family: 'Poppins', sans-serif;
        }
        
        .form-group-modal input {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--surface-light);
            border-radius: var(--border-radius-sm);
            color: var(--text);
            font-size: clamp(0.9rem, 0.95vw, 1rem);
            font-family: inherit;
            transition: border-color 0.2s ease;
        }
        
        .form-group-modal input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .modal-actions {
            display: flex;
            gap: var(--gap-sm);
            margin-top: var(--gap-lg);
            justify-content: flex-end;
        }
        
        .modal-actions .btn-dashboard {
            min-width: 100px;
            justify-content: center;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .users-table-container {
                overflow-x: auto;
            }
            
            .users-table {
                min-width: 600px;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
        
        @media (max-width: 200px) {
            .quick-stats {
                grid-template-columns: 1fr;
            }
            
            .actions-cell {
                flex-direction: column;
            }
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
                    <a href="dashboard.php" class="nav-item active" aria-label="Dashboard">
                        <i class="fas fa-tachometer-alt"></i>
                        <span class="nav-label">Dashboard</span>
                    </a>
                    <a href="index.php#monitoring" class="nav-item" aria-label="System Monitoring">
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
                    <h1>Admin Dashboard</h1>
                    <div class="subtitle">Monitor system stats and manage users</div>
                </div>
                <div class="header-actions">
                    <a href="index.php#monitoring" class="btn-dashboard btn-dashboard-secondary">
                        <i class="fas fa-chart-line"></i>
                        <span>Monitoring</span>
                    </a>
                    <a href="users.php" class="btn-dashboard btn-dashboard-secondary">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                    <a href="index.php" class="btn-dashboard btn-dashboard-secondary">
                        <i class="fas fa-film"></i>
                        <span>Content</span>
                    </a>
                    <a href="logout.php" class="btn-dashboard btn-dashboard-danger">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </header>

            <div class="content-wrapper">
                <?php if ($status_message && !$is_ajax): ?>
                    <div class="status <?php echo $status_type; ?>" style="margin-bottom: var(--gap-md);"><?php echo htmlspecialchars($status_message); ?></div>
                <?php endif; ?>

                <!-- Quick Stats -->
                <div class="dashboard-stats">
                    <div class="stats-grid">
                        <div class="stat-card stat-users">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-users">--</div>
                                <div class="stat-label">Total Users</div>
                            </div>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up"></i>
                                <span>Live</span>
                            </div>
                        </div>
                        
                        <div class="stat-card stat-movies">
                            <div class="stat-icon">
                                <i class="fas fa-film"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-movies">--</div>
                                <div class="stat-label">Movies</div>
                            </div>
                        </div>
                        
                        <div class="stat-card stat-series">
                            <div class="stat-icon">
                                <i class="fas fa-tv"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-series">--</div>
                                <div class="stat-label">TV Series</div>
                            </div>
                        </div>
                        
                        <div class="stat-card stat-servers">
                            <div class="stat-icon">
                                <i class="fas fa-server"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value" id="total-servers">--</div>
                                <div class="stat-label">Servers</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Management Section -->
                <div class="users-section">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-users"></i>
                            User Management
                        </h2>
                        <button class="btn-dashboard btn-dashboard-primary" onclick="openAddUserModal()">
                            <i class="fas fa-user-plus"></i>
                            <span>Add User</span>
                        </button>
                    </div>
                    
                    <div class="users-table-container">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="users-table-body">
                                <!-- Users will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Activity Feed -->
                <div class="activity-section">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-history"></i>
                            Recent Activity
                        </h2>
                    </div>
                    
                    <div class="activity-feed" id="activity-feed">
                        <div class="activity-item">
                            <div class="activity-icon login">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-text">System initialized - Dashboard loaded</div>
                                <div class="activity-time">Just now</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add User Modal -->
    <div class="modal-overlay" id="add-user-modal">
        <div class="modal-container">
            <div class="modal-header">
                <h3 class="modal-title">Add New User</h3>
                <button class="modal-close" onclick="closeAddUserModal()">&times;</button>
            </div>
            <form id="add-user-form" onsubmit="handleAddUser(event)">
                <div class="form-group-modal">
                    <label for="new-username">Username</label>
                    <input type="text" id="new-username" name="username" required minlength="3" maxlength="50" placeholder="Enter username">
                </div>
                <div class="form-group-modal">
                    <label for="new-email">Email</label>
                    <input type="email" id="new-email" name="email" required placeholder="Enter email address">
                </div>
                <div class="form-group-modal">
                    <label for="new-password">Password</label>
                    <input type="password" id="new-password" name="password" required minlength="6" placeholder="Enter password">
                </div>
                <div class="form-group-modal">
                    <label>
                        <input type="checkbox" id="new-is-admin" name="is_admin" style="width: auto; margin-right: 8px;">
                        Make this user an admin
                    </label>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-dashboard btn-dashboard-secondary" onclick="closeAddUserModal()">Cancel</button>
                    <button type="submit" class="btn-dashboard btn-dashboard-primary">Create User</button>
                </div>
            </form>
        </div>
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

            // Load dashboard data
            loadDashboardStats();
            loadUsers();
        });

        // Dashboard Stats
        async function loadDashboardStats() {
            try {
                const response = await fetch('dashboard_api.php?action=get_stats');
                const data = await response.json();
                
                if (data.error) {
                    console.warn('Dashboard stats error:', data.error);
                    return;
                }
                
                animateValue('total-users', data.total_users || 0);
                animateValue('total-movies', data.total_movies || 0);
                animateValue('total-series', data.total_series || 0);
                animateValue('total-servers', data.total_servers || 0);
            } catch (error) {
                console.warn('Failed to load dashboard stats:', error);
            }
        }

        function animateValue(id, endValue, duration = 1000) {
            const element = document.getElementById(id);
            if (!element) return;
            
            const startValue = 0;
            const startTime = performance.now();
            
            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeProgress = 1 - Math.pow(1 - progress, 3);
                const currentValue = Math.floor(startValue + (endValue - startValue) * easeProgress);
                
                element.textContent = currentValue.toLocaleString();
                
                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }
            
            requestAnimationFrame(update);
        }

        // Users Management
        async function loadUsers() {
            try {
                const response = await fetch('users_api.php?action=get_users');
                const data = await response.json();
                
                if (data.error) {
                    console.warn('Users load error:', data.error);
                    return;
                }
                
                renderUsers(data.users || []);
            } catch (error) {
                console.warn('Failed to load users:', error);
            }
        }

        function renderUsers(users) {
            const tbody = document.getElementById('users-table-body');
            tbody.innerHTML = '';
            
            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 40px; color: var(--text-muted);">No users found</td></tr>';
                return;
            }
            
            users.forEach(user => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar-table ${user.is_admin ? 'admin' : ''}">${user.username.charAt(0).toUpperCase()}</div>
                            <div>
                                <div class="user-name-table">${escapeHtml(user.username)}</div>
                                <div class="user-email-table">${escapeHtml(user.email)}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge ${user.is_admin ? 'badge-admin' : 'badge-user'}">
                            ${user.is_admin ? '<i class="fas fa-shield-alt"></i> Admin' : '<i class="fas fa-user"></i> User'}
                        </span>
                    </td>
                    <td>${formatDate(user.created_at)}</td>
                    <td>
                        <div class="actions-cell">
                            ${!user.is_admin ? `
                                <button class="action-btn action-btn-promote" title="Promote to Admin" onclick="promoteUser(${user.id})">
                                    <i class="fas fa-arrow-up"></i>
                                </button>
                                <button class="action-btn action-btn-delete" title="Delete User" onclick="deleteUser(${user.id})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : `
                                <button class="action-btn action-btn-edit" title="Remove Admin" onclick="demoteUser(${user.id})">
                                    <i class="fas fa-arrow-down"></i>
                                </button>
                            `}
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        // User Actions
        async function deleteUser(userId) {
            if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                
                const response = await fetch('dashboard.php?action=delete_user', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                showNotification(data.status, data.message);
                
                if (data.status === 'success') {
                    loadUsers();
                    loadDashboardStats();
                    addActivity('delete', `User deleted by ${escapeHtml('<?php echo $_SESSION["username"]; ?>')}`);
                }
            } catch (error) {
                showNotification('error', 'Failed to delete user');
            }
        }

        async function promoteUser(userId) {
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                
                const response = await fetch('dashboard.php?action=toggle_admin', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                showNotification(data.status, data.message);
                
                if (data.status === 'success') {
                    loadUsers();
                    addActivity('admin', `User promoted to admin`);
                }
            } catch (error) {
                showNotification('error', 'Failed to promote user');
            }
        }

        async function demoteUser(userId) {
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                
                const response = await fetch('dashboard.php?action=toggle_admin', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                showNotification(data.status, data.message);
                
                if (data.status === 'success') {
                    loadUsers();
                    addActivity('admin', `Admin rights removed from user`);
                }
            } catch (error) {
                showNotification('error', 'Failed to demote user');
            }
        }

        // Add User Modal
        function openAddUserModal() {
            document.getElementById('add-user-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeAddUserModal() {
            document.getElementById('add-user-modal').classList.remove('active');
            document.body.style.overflow = '';
            document.getElementById('add-user-form').reset();
        }

        async function handleAddUser(event) {
            event.preventDefault();
            
            const form = event.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<span>Creating...</span> <i class="fas fa-spinner fa-spin"></i>';
            submitBtn.disabled = true;
            
            const formData = new FormData(form);
            
            try {
                const response = await fetch('users_api.php?action=create_user', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('success', data.message);
                    closeAddUserModal();
                    loadUsers();
                    loadDashboardStats();
                    addActivity('register', `New user ${formData.get('username')} registered`);
                } else {
                    showNotification('error', data.error || 'Failed to create user');
                }
            } catch (error) {
                showNotification('error', 'An unexpected error occurred');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        }

        // Activity Feed
        function addActivity(type, text) {
            const feed = document.getElementById('activity-feed');
            const item = document.createElement('div');
            item.className = 'activity-item';
            item.innerHTML = `
                <div class="activity-icon ${type}">
                    <i class="fas fa-${type === 'login' ? 'sign-in-alt' : type === 'register' ? 'user-plus' : type === 'delete' ? 'trash' : 'crown'}"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-text">${text}</div>
                    <div class="activity-time">Just now</div>
                </div>
            `;
            feed.insertBefore(item, feed.firstChild);
        }

        // Utility Functions
        function showNotification(type, message) {
            const notification = document.createElement('div');
            notification.className = `status ${type}`;
            notification.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 3000; max-width: 400px; animation: slideInRight 0.3s ease;';
            notification.textContent = message;
            
            const style = document.createElement('style');
            style.textContent = '@keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }';
            document.head.appendChild(style);
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideInRight 0.3s ease reverse';
                setTimeout(() => notification.remove(), 300);
            }, 4000);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddUserModal();
            }
        });

        // Close modal on overlay click
        document.getElementById('add-user-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddUserModal();
            }
        });
    </script>
</body>
</html>
