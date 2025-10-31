<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

// Verify admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$limit = max(1, min($limit, 50)); // Between 1 and 50

try {
    $sql = "
        SELECT 
            log_id,
            user_id,
            action_description,
            timestamp,
            u.full_name AS user_name,
            u.role
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.user_id
        WHERE action_description LIKE '%certificate%'
           OR action_description LIKE '%revoke%'
           OR action_description LIKE '%template%'
        ORDER BY timestamp DESC
        LIMIT :limit
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format activities for frontend
    $activities = [];
    
    foreach ($logs as $log) {
        // Determine activity type based on description
        $type = 'generated';
        $description = $log['action_description'];
        
        if (stripos($description, 'downloaded') !== false) {
            $type = 'downloaded';
        } elseif (stripos($description, 'revoked') !== false || stripos($description, 'revoke') !== false) {
            $type = 'revoked';
        } elseif (stripos($description, 'emailed') !== false || stripos($description, 'email') !== false) {
            $type = 'emailed';
        } elseif (stripos($description, 'template') !== false) {
            $type = 'template';
        }

        // Format timestamp
        $timestamp = new DateTime($log['timestamp']);
        $now = new DateTime();
        $diff = $now->diff($timestamp);
        
        if ($diff->days == 0) {
            if ($diff->h == 0) {
                if ($diff->i == 0) {
                    $timeAgo = 'Just now';
                } else {
                    $timeAgo = $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
                }
            } else {
                $timeAgo = $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
            }
        } elseif ($diff->days == 1) {
            $timeAgo = 'Yesterday';
        } else {
            $timeAgo = $diff->days . ' days ago';
        }

        $activities[] = [
            'id' => $log['log_id'],
            'type' => $type,
            'description' => $description,
            'user_name' => $log['user_name'] ?: 'System',
            'timestamp' => $log['timestamp'],
            'time_ago' => $timeAgo
        ];
    }

    echo json_encode([
        'success' => true,
        'activities' => $activities,
        'count' => count($activities)
    ]);

} catch (PDOException $e) {
    error_log("Get Activity Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load activity log',
        'error' => $e->getMessage() // For debugging
    ]);
}
?>