<?php
// Start session BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/db.php';

// Set JSON headers
header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? 0;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Not authorized. Please login again.']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action !== 'update') {
    echo json_encode(['success' => false, 'message' => 'No action provided']);
    exit;
}

try {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $password = $_POST['password'] ?? '';  // Old field for backward compatibility
    $photoName = null;

    // Validation
    if (empty($full_name)) {
        echo json_encode(['success' => false, 'message' => 'Full name is required']);
        exit;
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Valid email is required']);
        exit;
    }

    // Check if trying to change password
    $passwordToSet = $newPassword ?: $password;
    
    if ($passwordToSet) {
        // If new password provided, require current password
        if ($newPassword && !$currentPassword) {
            echo json_encode(['success' => false, 'message' => 'Current password is required to change password']);
            exit;
        }
        
        // If current password provided, verify it
        if ($currentPassword) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
                exit;
            }
        }
        
        // Validate new password
        if (strlen($passwordToSet) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
            exit;
        }
    }

    // Photo Upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $file = $_FILES['profile_picture'];
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF allowed']);
            exit;
        }
        
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File too large. Max 2MB']);
            exit;
        }

        $dir = '../../admin/img/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $photoName = 'adm_' . $userId . '_' . time() . '.' . $ext;
        
        if (!move_uploaded_file($file['tmp_name'], $dir . $photoName)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload photo']);
            exit;
        }
    }

    // Build update query
    $fields = ['full_name = ?', 'email = ?'];
    $params = [$full_name, $email];

    if ($passwordToSet) {
        $fields[] = 'password = ?';
        $params[] = password_hash($passwordToSet, PASSWORD_BCRYPT);
    }

    if ($photoName) {
        $fields[] = 'profile_picture = ?';
        $params[] = 'img/' . $photoName;
    }

    $params[] = $userId;
    
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $result = $stmt->execute($params);

    if ($result) {
        // Log activity
        try {
            $actions = [];
            if ($passwordToSet) $actions[] = 'Password changed';
            if ($photoName) $actions[] = 'Profile picture updated';
            if (!$passwordToSet && !$photoName) $actions[] = 'Profile information updated';
            
            $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
            $logStmt->execute([$userId, 'Settings updated: ' . implode(', ', $actions)]);
        } catch (Exception $e) {
            // Continue even if logging fails
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>