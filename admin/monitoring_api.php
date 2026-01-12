<?php
session_start();
header('Content-Type: application/json');
require_once '../config.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$pdo = connect_db();
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_monitoring':
            handle_get_monitoring($pdo);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'An unexpected error occurred: ' . $e->getMessage()]);
}

function handle_get_monitoring($pdo) {
    $data = [];
    
    // System Information
    $data['php_version'] = phpversion();
    $data['server_time'] = date('Y-m-d H:i:s');
    $data['uptime'] = getServerUptime();
    
    // Database Status
    try {
        $pdo->query("SELECT 1");
        $data['db_status'] = 'online';
    } catch (Exception $e) {
        $data['db_status'] = 'offline';
    }
    
    // Database Metrics
    try {
        // Get total number of tables
        $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()");
        $data['total_tables'] = (int)$stmt->fetchColumn();
        
        // Get database size
        $stmt = $pdo->query("SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE()");
        $bytes = $stmt->fetchColumn() ?: 0;
        $data['db_size'] = formatBytes($bytes);
        
        // Get total records from all main tables
        $totalRecords = 0;
        try {
            $stmt = $pdo->query("SELECT COUNT(*) FROM content");
            $totalRecords += (int)$stmt->fetchColumn();
            $stmt = $pdo->query("SELECT COUNT(*) FROM users");
            $totalRecords += (int)$stmt->fetchColumn();
            $stmt = $pdo->query("SELECT COUNT(*) FROM servers");
            $totalRecords += (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            // Table might not exist
        }
        $data['total_records'] = $totalRecords;
    } catch (Exception $e) {
        $data['total_tables'] = 0;
        $data['db_size'] = 'N/A';
        $data['total_records'] = 0;
    }
    
    // Content Statistics
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM content WHERE type = 'movie'");
        $data['total_movies'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['total_movies'] = 0;
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM content WHERE type = 'series'");
        $data['total_series'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['total_series'] = 0;
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM content WHERE type = 'live'");
        $data['total_live'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['total_live'] = 0;
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM servers");
        $data['total_servers'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['total_servers'] = 0;
    }
    
    // User Statistics
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        $data['total_users'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['total_users'] = 0;
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 1");
        $data['total_admins'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['total_admins'] = 0;
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()");
        $data['new_users_today'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $data['new_users_today'] = 0;
    }
    
    echo json_encode($data);
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

function getServerUptime() {
    if (function_exists('exec') && !in_array('exec', explode(',', ini_get('disable_functions')))) {
        $uptime = @exec('uptime');
        if ($uptime) {
            return $uptime;
        }
    }
    
    // Fallback to script start time
    if (function_exists('getrusage')) {
        $data = getrusage();
        $userTime = $data['ru_utime.tv_sec'];
        return 'User time: ' . round($userTime / 3600, 2) . ' hours';
    }
    
    return 'N/A';
}
?>
