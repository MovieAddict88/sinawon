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
        case 'get_stats':
            handle_get_stats($pdo);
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

function handle_get_stats($pdo) {
    $stats = [];
    
    // Total Users
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        $stats['total_users'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['total_users'] = 0;
    }
    
    // Total Movies
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM content WHERE type = 'movie'");
        $stats['total_movies'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['total_movies'] = 0;
    }
    
    // Total TV Series
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM content WHERE type = 'series'");
        $stats['total_series'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['total_series'] = 0;
    }
    
    // Total Live TV
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM content WHERE type = 'live'");
        $stats['total_live'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['total_live'] = 0;
    }
    
    // Total Servers
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM servers");
        $stats['total_servers'] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['total_servers'] = 0;
    }
    
    // Storage estimate (based on database size)
    try {
        $stmt = $pdo->query("SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE()");
        $bytes = $stmt->fetchColumn() ?: 0;
        
        if ($bytes >= 1073741824) {
            $stats['storage_used'] = round($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            $stats['storage_used'] = round($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            $stats['storage_used'] = round($bytes / 1024, 2) . ' KB';
        } else {
            $stats['storage_used'] = $bytes . ' B';
        }
    } catch (Exception $e) {
        $stats['storage_used'] = 'Unknown';
    }
    
    echo json_encode($stats);
}
?>
