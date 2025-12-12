<?php
require_once '../../config/db.php';
session_start();

// Force JSON response
header('Content-Type: application/json; charset=utf-8');

// Clear any output buffer
if (ob_get_level()) {
    ob_end_clean();
}

$userId = $_SESSION['user_id'] ?? 0;

if (!$userId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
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
    $currentPassword = trim($_POST['current_password'] ?? '');
    $newPassword = trim($_POST['new_password'] ?? '');
    $photoName = null;

    // === VALIDATION ===
    if (empty($full_name)) {
        echo json_encode(['success' => false, 'message' => 'Full name is required']);
        exit;
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Valid email is required']);
        exit;
    }

    // === PASSWORD CHANGE LOGIC ===
    $isPasswordChange = !empty($newPassword) || !empty($currentPassword);

    if ($isPasswordChange) {
        
        // STEP 1: Check if new password is provided
        if (empty($newPassword)) {
            echo json_encode(['success' => false, 'message' => 'New password is required when changing password']);
            exit;
        }

        // STEP 2: Require current password
        if (empty($currentPassword)) {
            echo json_encode(['success' => false, 'message' => 'Current password is required to change password']);
            exit;
        }

        // STEP 3: Get user's current password from database
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }

        // STEP 4: Verify current password is correct
        $isCurrentPasswordCorrect = password_verify($currentPassword, $user['password']);
        
        if (!$isCurrentPasswordCorrect) {
            // Log failed attempt
            error_log("Failed password change attempt for user ID: $userId - Incorrect current password");
            
            echo json_encode([
                'success' => false, 
                'message' => '❌ Current password is incorrect. Please try again.',
                'error_type' => 'wrong_current_password'
            ]);
            exit;
        }

        // STEP 5: Validate new password strength
        if (strlen($newPassword) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters']);
            exit;
        }

        // STEP 6: Check password requirements
        $hasUpper = preg_match('/[A-Z]/', $newPassword);
        $hasNumber = preg_match('/[0-9]/', $newPassword);
        $hasSpecial = preg_match('/[!@#$%^&*(),.?":{}|<>_\-+=\[\]\\\/`~]/', $newPassword);

        if (!$hasUpper || !$hasNumber || !$hasSpecial) {
            echo json_encode([
                'success' => false,
                'message' => 'Password must contain at least one uppercase letter, one number, and one special character'
            ]);
            exit;
        }

        // STEP 7: Don't allow same password as current
        if (password_verify($newPassword, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'New password cannot be the same as current password']);
            exit;
        }
    }

    // === PHOTO UPLOAD ===
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $file = $_FILES['profile_picture'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed']);
            exit;
        }
        
        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 2MB']);
            exit;
        }

        $dir = '../../admin/img/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $photoName = 'adm_' . $userId . '_' . time() . '.' . $ext;
        
        if (!move_uploaded_file($file['tmp_name'], $dir . $photoName)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload profile picture']);
            exit;
        }
    }

    // === BUILD UPDATE QUERY ===
    $fields = ['full_name = ?', 'email = ?'];
    $params = [$full_name, $email];

    // Add new password ONLY if validated
    if ($isPasswordChange && !empty($newPassword)) {
        $fields[] = 'password = ?';
        $params[] = password_hash($newPassword, PASSWORD_BCRYPT);
    }

    // Add profile picture if uploaded
    if ($photoName) {
        $fields[] = 'profile_picture = ?';
        $params[] = 'img/' . $photoName;
    }

    $params[] = $userId;
    
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $updateSuccess = $stmt->execute($params);

    if (!$updateSuccess) {
        echo json_encode(['success' => false, 'message' => 'Database update failed']);
        exit;
    }

    // === LOG ACTIVITY ===
    try {
        $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
        $actions = [];
        
        if ($isPasswordChange) {
            $actions[] = 'Password changed';
        }
        if ($photoName) {
            $actions[] = 'Profile picture updated';
        }
        if (!$isPasswordChange) {
            $actions[] = 'Profile information updated';
        }
        
        $actionDescription = 'Admin updated settings: ' . implode(', ', $actions);
        $logStmt->execute([$userId, $actionDescription]);
    } catch (Exception $e) {
        // Continue even if logging fails
        error_log("Activity log failed: " . $e->getMessage());
    }

    // === SUCCESS RESPONSE ===
    $message = "Profile updated successfully";
    
    if ($isPasswordChange) {
        $message = "Password changed successfully";
    }

    echo json_encode([
        'success' => true,
        'message' => $message,
        'password_changed' => $isPasswordChange
    ]);

} catch (Exception $e) {
    error_log("Settings update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>