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
    // Load ALL activity logs (removed WHERE clause)
    $sql = "
        SELECT 
            log_id,
            al.user_id,
            action_description,
            al.timestamp,
            u.full_name AS user_name,
            u.role
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.user_id
        ORDER BY al.timestamp DESC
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
        $type = 'general'; // Default type
        $description = $log['action_description'];
        
        // Certificate-related
        if (stripos($description, 'generat') !== false && stripos($description, 'certificate') !== false) {
            $type = 'generated';
        } 
        elseif (stripos($description, 'download') !== false) {
            $type = 'downloaded';
        } 
        elseif (stripos($description, 'revok') !== false) {
            $type = 'revoked';
        } 
        elseif (stripos($description, 'email') !== false || stripos($description, 'mail') !== false) {
            $type = 'emailed';
        } 
        elseif (stripos($description, 'template') !== false) {
            $type = 'template';
        }
        // User management
        elseif (stripos($description, 'login') !== false || stripos($description, 'logged in') !== false) {
            $type = 'login';
        }
        elseif (stripos($description, 'logout') !== false || stripos($description, 'logged out') !== false) {
            $type = 'logout';
        }
        elseif (stripos($description, 'created') !== false || stripos($description, 'added') !== false) {
            $type = 'created';
        }
        elseif (stripos($description, 'updated') !== false || stripos($description, 'edited') !== false) {
            $type = 'updated';
        }
        elseif (stripos($description, 'deleted') !== false || stripos($description, 'removed') !== false) {
            $type = 'deleted';
        }
        // Submission-related
        elseif (stripos($description, 'submit') !== false) {
            $type = 'submission';
        }
        elseif (stripos($description, 'approved') !== false) {
            $type = 'approved';
        }
        elseif (stripos($description, 'rejected') !== false) {
            $type = 'rejected';
        }
        // Ranking-related
        elseif (stripos($description, 'ranking') !== false || stripos($description, 'rank') !== false) {
            $type = 'ranking';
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
        } elseif ($diff->days < 7) {
            $timeAgo = $diff->days . ' days ago';
        } elseif ($diff->days < 30) {
            $weeks = floor($diff->days / 7);
            $timeAgo = $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
        } else {
            $timeAgo = $timestamp->format('M d, Y');
        }

        $activities[] = [
            'id' => $log['log_id'],
            'type' => $type,
            'description' => $description,
            'user_name' => $log['user_name'] ?: 'System',
            'user_role' => $log['role'] ?: 'system',
            'timestamp' => $log['timestamp'],
            'time_ago' => $timeAgo
        ];
    }

    echo json_encode([
        'success' => true,
        'activities' => $activities,
        'count' => count($activities),
        'total_in_db' => (int)$conn->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn()
    ]);

} catch (PDOException $e) {
    error_log("Get Activity Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load activity log',
        'error' => $e->getMessage()
    ]);
}
?>