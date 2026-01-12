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

// Handle user actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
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
    <title>User Management - CineCraze Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--gap-lg);
            flex-wrap: wrap;
            gap: var(--gap-md);
        }

        .users-actions {
            display: flex;
            gap: var(--gap-sm);
            flex-wrap: wrap;
        }

        .btn-users {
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(229, 9, 20, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(229, 9, 20, 0.35);
        }

        .btn-secondary {
            background: var(--surface-light);
            color: var(--text);
            border: 1px solid var(--surface-hover);
        }

        .btn-secondary:hover {
            background: var(--surface-hover);
        }

        .search-filter-bar {
            display: flex;
            gap: var(--gap-md);
            margin-bottom: var(--gap-md);
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 16px 12px 45px;
            border: 1px solid var(--surface-light);
            border-radius: var(--border-radius-sm);
            background: var(--surface-light);
            color: var(--text);
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
        }

        .search-box i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .filter-select {
            padding: 12px 16px;
            border: 1px solid var(--surface-light);
            border-radius: var(--border-radius-sm);
            background: var(--surface-light);
            color: var(--text);
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            cursor: pointer;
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

        .users-table td {
            color: var(--text-secondary);
            font-size: clamp(0.85rem, 0.9vw, 0.95rem);
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: var(--gap-sm);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }

        .user-avatar.admin {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 500;
            color: var(--text);
        }

        .user-email {
            font-size: clamp(0.8rem, 0.85vw, 0.9rem);
            color: var(--text-muted);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: clamp(0.75rem, 0.85vw, 0.85rem);
            font-weight: 600;
        }

        .badge-admin {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }

        .badge-user {
            background: rgba(33, 150, 243, 0.15);
            color: #2196f3;
        }

        .actions-cell {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .action-btn-edit {
            background: rgba(33, 150, 243, 0.15);
            color: #2196f3;
        }

        .action-btn-edit:hover {
            background: #2196f3;
            color: white;
        }

        .action-btn-promote {
            background: rgba(76, 175, 80, 0.15);
            color: #4caf50;
        }

        .action-btn-promote:hover {
            background: #4caf50;
            color: white;
        }

        .action-btn-delete {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .action-btn-delete:hover {
            background: #f44336;
            color: white;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: var(--gap-sm);
            margin-top: var(--gap-lg);
            padding: var(--gap-md) 0;
        }

        .pagination-btn {
            padding: 8px 16px;
            border: 1px solid var(--surface-light);
            border-radius: var(--border-radius-sm);
            background: var(--surface-light);
            color: var(--text);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .pagination-btn:hover:not(:disabled) {
            background: var(--surface-hover);
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .pagination-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            animation: fadeIn 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-container {
            background: var(--dark-2);
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--gap-lg);
            border-bottom: 1px solid var(--surface-light);
        }

        .modal-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--text);
        }

        .modal-close {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 2rem;
            cursor: pointer;
            line-height: 1;
            transition: color 0.2s ease;
        }

        .modal-close:hover {
            color: var(--text);
        }

        .modal-body {
            padding: var(--gap-lg);
        }

        .form-group {
            margin-bottom: var(--gap-md);
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text);
            font-weight: 500;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--surface-light);
            border-radius: var(--border-radius-sm);
            background: var(--surface-light);
            color: var(--text);
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .form-group-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group-checkbox input[type="checkbox"] {
            width: auto;
        }

        .modal-actions {
            display: flex;
            gap: var(--gap-sm);
            justify-content: flex-end;
            padding: var(--gap-lg);
            border-top: 1px solid var(--surface-light);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @media (max-width: 768px) {
            .users-table-container {
                overflow-x: auto;
            }

            .users-table {
                min-width: 700px;
            }

            .search-filter-bar {
                flex-direction: column;
            }

            .search-box {
                min-width: 100%;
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
                    <a href="dashboard.php" class="nav-item" aria-label="Dashboard">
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
                    <a href="users.php" class="nav-item active" aria-label="Users">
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
                    <h1>User Management</h1>
                    <div class="subtitle">Manage user accounts and permissions</div>
                </div>
            </header>

            <div class="content-wrapper">
                <?php if ($status_message && !$is_ajax): ?>
                    <div class="status <?php echo $status_type; ?>" style="margin-bottom: var(--gap-md);"><?php echo htmlspecialchars($status_message); ?></div>
                <?php endif; ?>

                <div class="users-header">
                    <div>
                        <h2 style="font-size: 1.4rem; margin-bottom: 8px;">All Users</h2>
                        <p style="color: var(--text-muted);">Total: <span id="total-users-count">0</span></p>
                    </div>
                    <div class="users-actions">
                        <button class="btn-users btn-primary" onclick="openAddUserModal()">
                            <i class="fas fa-user-plus"></i>
                            <span>Add New User</span>
                        </button>
                        <button class="btn-users btn-secondary" onclick="refreshUsers()">
                            <i class="fas fa-sync-alt"></i>
                            <span>Refresh</span>
                        </button>
                    </div>
                </div>

                <div class="search-filter-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="search-users" placeholder="Search by username or email...">
                    </div>
                    <select class="filter-select" id="role-filter">
                        <option value="all">All Roles</option>
                        <option value="admin">Administrators</option>
                        <option value="user">Regular Users</option>
                    </select>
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
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary);"></i>
                                    <p style="margin-top: 16px; color: var(--text-muted);">Loading users...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pagination" id="pagination">
                    <!-- Pagination will be dynamically generated -->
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
                <div class="modal-body">
                    <div class="form-group">
                        <label for="new-username">Username</label>
                        <input type="text" id="new-username" name="username" required minlength="3" maxlength="50" placeholder="Enter username">
                    </div>
                    <div class="form-group">
                        <label for="new-email">Email</label>
                        <input type="email" id="new-email" name="email" required placeholder="Enter email address">
                    </div>
                    <div class="form-group">
                        <label for="new-password">Password</label>
                        <input type="password" id="new-password" name="password" required minlength="6" placeholder="Enter password">
                    </div>
                    <div class="form-group">
                        <div class="form-group-checkbox">
                            <input type="checkbox" id="new-is-admin" name="is_admin">
                            <label for="new-is-admin" style="margin-bottom: 0;">Make this user an admin</label>
                        </div>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-users btn-secondary" onclick="closeAddUserModal()">Cancel</button>
                    <button type="submit" class="btn-users btn-primary">
                        <i class="fas fa-save"></i>
                        <span>Create User</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal-overlay" id="edit-user-modal">
        <div class="modal-container">
            <div class="modal-header">
                <h3 class="modal-title">Edit User</h3>
                <button class="modal-close" onclick="closeEditUserModal()">&times;</button>
            </div>
            <form id="edit-user-form" onsubmit="handleEditUser(event)">
                <input type="hidden" id="edit-user-id" name="user_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-username">Username</label>
                        <input type="text" id="edit-username" name="username" required minlength="3" maxlength="50" placeholder="Enter username">
                    </div>
                    <div class="form-group">
                        <label for="edit-email">Email</label>
                        <input type="email" id="edit-email" name="email" required placeholder="Enter email address">
                    </div>
                    <div class="form-group">
                        <label for="edit-password">New Password (leave blank to keep current)</label>
                        <input type="password" id="edit-password" name="password" minlength="6" placeholder="Enter new password">
                    </div>
                    <div class="form-group">
                        <div class="form-group-checkbox">
                            <input type="checkbox" id="edit-is-admin" name="is_admin">
                            <label for="edit-is-admin" style="margin-bottom: 0;">Administrator</label>
                        </div>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-users btn-secondary" onclick="closeEditUserModal()">Cancel</button>
                    <button type="submit" class="btn-users btn-primary">
                        <i class="fas fa-save"></i>
                        <span>Update User</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let allUsers = [];
        let filteredUsers = [];
        let currentPage = 1;
        const usersPerPage = 10;

        // Sidebar toggle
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

            // Load users
            loadUsers();

            // Search and filter
            document.getElementById('search-users').addEventListener('input', filterUsers);
            document.getElementById('role-filter').addEventListener('change', filterUsers);
        });

        async function loadUsers() {
            try {
                const response = await fetch('users_api.php?action=get_users');
                const data = await response.json();
                
                if (data.error) {
                    console.error('Error loading users:', data.error);
                    return;
                }
                
                allUsers = data.users || [];
                filteredUsers = [...allUsers];
                currentPage = 1;
                renderUsers();
                renderPagination();
                updateUserCount();
            } catch (error) {
                console.error('Failed to load users:', error);
            }
        }

        function filterUsers() {
            const searchTerm = document.getElementById('search-users').value.toLowerCase();
            const roleFilter = document.getElementById('role-filter').value;
            
            filteredUsers = allUsers.filter(user => {
                const matchesSearch = user.username.toLowerCase().includes(searchTerm) || 
                                     user.email.toLowerCase().includes(searchTerm);
                const matchesRole = roleFilter === 'all' || 
                                  (roleFilter === 'admin' && user.is_admin) ||
                                  (roleFilter === 'user' && !user.is_admin);
                
                return matchesSearch && matchesRole;
            });
            
            currentPage = 1;
            renderUsers();
            renderPagination();
        }

        function renderUsers() {
            const tbody = document.getElementById('users-table-body');
            tbody.innerHTML = '';
            
            if (filteredUsers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 40px; color: var(--text-muted);">No users found</td></tr>';
                return;
            }
            
            const start = (currentPage - 1) * usersPerPage;
            const end = start + usersPerPage;
            const pageUsers = filteredUsers.slice(start, end);
            
            pageUsers.forEach(user => {
                const tr = document.createElement('tr');
                const currentUserId = <?php echo $_SESSION['user_id']; ?>;
                const isSelf = user.id === currentUserId;
                
                tr.innerHTML = `
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar ${user.is_admin ? 'admin' : ''}">${user.username.charAt(0).toUpperCase()}</div>
                            <div class="user-info">
                                <div class="user-name">${escapeHtml(user.username)}</div>
                                <div class="user-email">${escapeHtml(user.email)}</div>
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
                            ${!isSelf ? `
                                <button class="action-btn action-btn-edit" title="Edit User" onclick="openEditUserModal(${user.id})">
                                    <i class="fas fa-edit"></i>
                                </button>
                                ${!user.is_admin ? `
                                    <button class="action-btn action-btn-promote" title="Promote to Admin" onclick="toggleAdmin(${user.id}, true)">
                                        <i class="fas fa-arrow-up"></i>
                                    </button>
                                    <button class="action-btn action-btn-delete" title="Delete User" onclick="deleteUser(${user.id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                ` : `
                                    <button class="action-btn action-btn-edit" title="Remove Admin" onclick="toggleAdmin(${user.id}, false)">
                                        <i class="fas fa-arrow-down"></i>
                                    </button>
                                `}
                            ` : '<span style="color: var(--text-muted); font-size: 0.9rem;">You</span>'}
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function renderPagination() {
            const pagination = document.getElementById('pagination');
            pagination.innerHTML = '';
            
            const totalPages = Math.ceil(filteredUsers.length / usersPerPage);
            
            if (totalPages <= 1) return;
            
            // Previous button
            const prevBtn = document.createElement('button');
            prevBtn.className = 'pagination-btn';
            prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
            prevBtn.disabled = currentPage === 1;
            prevBtn.onclick = () => {
                if (currentPage > 1) {
                    currentPage--;
                    renderUsers();
                    renderPagination();
                }
            };
            pagination.appendChild(prevBtn);
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                    const pageBtn = document.createElement('button');
                    pageBtn.className = 'pagination-btn' + (i === currentPage ? ' active' : '');
                    pageBtn.textContent = i;
                    pageBtn.onclick = () => {
                        currentPage = i;
                        renderUsers();
                        renderPagination();
                    };
                    pagination.appendChild(pageBtn);
                } else if (i === currentPage - 2 || i === currentPage + 2) {
                    const dots = document.createElement('span');
                    dots.textContent = '...';
                    dots.style.padding = '0 8px';
                    dots.style.color = 'var(--text-muted)';
                    pagination.appendChild(dots);
                }
            }
            
            // Next button
            const nextBtn = document.createElement('button');
            nextBtn.className = 'pagination-btn';
            nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
            nextBtn.disabled = currentPage === totalPages;
            nextBtn.onclick = () => {
                if (currentPage < totalPages) {
                    currentPage++;
                    renderUsers();
                    renderPagination();
                }
            };
            pagination.appendChild(nextBtn);
        }

        function updateUserCount() {
            document.getElementById('total-users-count').textContent = allUsers.length;
        }

        // Modal functions
        function openAddUserModal() {
            document.getElementById('add-user-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeAddUserModal() {
            document.getElementById('add-user-modal').classList.remove('active');
            document.body.style.overflow = '';
            document.getElementById('add-user-form').reset();
        }

        function openEditUserModal(userId) {
            const user = allUsers.find(u => u.id === userId);
            if (!user) return;
            
            document.getElementById('edit-user-id').value = user.id;
            document.getElementById('edit-username').value = user.username;
            document.getElementById('edit-email').value = user.email;
            document.getElementById('edit-is-admin').checked = user.is_admin;
            document.getElementById('edit-password').value = '';
            
            document.getElementById('edit-user-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeEditUserModal() {
            document.getElementById('edit-user-modal').classList.remove('active');
            document.body.style.overflow = '';
            document.getElementById('edit-user-form').reset();
        }

        async function handleAddUser(event) {
            event.preventDefault();
            
            const form = event.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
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

        async function handleEditUser(event) {
            event.preventDefault();
            
            const form = event.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;
            
            const formData = new FormData(form);
            
            try {
                const response = await fetch('users_api.php?action=update_user', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('success', data.message);
                    closeEditUserModal();
                    loadUsers();
                } else {
                    showNotification('error', data.error || 'Failed to update user');
                }
            } catch (error) {
                showNotification('error', 'An unexpected error occurred');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        }

        async function deleteUser(userId) {
            if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                
                const response = await fetch('users.php?action=delete', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                showNotification(data.status, data.message);
                
                if (data.status === 'success') {
                    loadUsers();
                }
            } catch (error) {
                showNotification('error', 'Failed to delete user');
            }
        }

        async function toggleAdmin(userId, promote) {
            const action = promote ? 'promote' : 'demote';
            const message = promote ? 'promote this user to admin' : 'remove admin rights from this user';
            
            if (!confirm(`Are you sure you want to ${message}?`)) {
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                
                const response = await fetch('users.php?action=toggle_admin', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                showNotification(data.status, data.message);
                
                if (data.status === 'success') {
                    loadUsers();
                }
            } catch (error) {
                showNotification('error', 'Failed to update user role');
            }
        }

        function refreshUsers() {
            loadUsers();
            showNotification('info', 'Users refreshed');
        }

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
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Close modals on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddUserModal();
                closeEditUserModal();
            }
        });

        // Close modals on overlay click
        document.getElementById('add-user-modal').addEventListener('click', function(e) {
            if (e.target === this) closeAddUserModal();
        });

        document.getElementById('edit-user-modal').addEventListener('click', function(e) {
            if (e.target === this) closeEditUserModal();
        });
    </script>
</body>
</html>
