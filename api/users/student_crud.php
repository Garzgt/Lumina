<?php
require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$id     = $_POST['user_id'] ?? null;
$name   = trim($_POST['full_name'] ?? '');
$email  = trim($_POST['email'] ?? '');
$reason = trim($_POST['reason'] ?? 'Admin‑initiated ban');

try {
    /* ==========================================================
       UPDATE STUDENT
       ========================================================== */
    if ($action === 'update' && $id) {
        $stmt = $conn->prepare("
            UPDATE users 
            SET full_name = :n, email = :e 
            WHERE user_id = :i AND role='student'
        ");
        $stmt->execute([':n'=>$name, ':e'=>$email, ':i'=>$id]);
        
        // Log activity
        if (isset($_SESSION['user_id'])) {
            $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
            $logStmt->execute([$_SESSION['user_id'], "Updated student information for {$name}"]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Student information updated successfully'
        ]);
        exit;
    }

    /* ==========================================================
       DELETE STUDENT (with CASCADE handling)
       ========================================================== */
    if ($action === 'delete' && $id) {
        
        $conn->beginTransaction();
        
        try {
            // Get student info for logging
            $getStudent = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ? AND role='student'");
            $getStudent->execute([$id]);
            $student = $getStudent->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                throw new Exception('Student not found');
            }
            
            // Check for related records
            $checkSubmissions = $conn->prepare("SELECT COUNT(*) FROM submissions WHERE student_id = ?");
            $checkSubmissions->execute([$id]);
            $submissionCount = $checkSubmissions->fetchColumn();
            
            $checkCertificates = $conn->prepare("SELECT COUNT(*) FROM certificates WHERE student_id = ?");
            $checkCertificates->execute([$id]);
            $certCount = $checkCertificates->fetchColumn();
            
            $checkAchievers = $conn->prepare("SELECT COUNT(*) FROM achievers WHERE student_id = ?");
            $checkAchievers->execute([$id]);
            $achieverCount = $checkAchievers->fetchColumn();
            
            // DELETE related records first (CASCADE manually)
            
            // 1. Delete grades_parsed (via submission_id)
            $conn->prepare("
                DELETE FROM grades_parsed 
                WHERE submission_id IN (SELECT submission_id FROM submissions WHERE student_id = ?)
            ")->execute([$id]);
            
            // 2. Delete submitted_subjects
            $conn->prepare("DELETE FROM submitted_subjects WHERE student_id = ?")->execute([$id]);
            
            // 3. Delete certificates
            $conn->prepare("DELETE FROM certificates WHERE student_id = ?")->execute([$id]);
            
            // 4. Delete submissions
            $conn->prepare("DELETE FROM submissions WHERE student_id = ?")->execute([$id]);
            
            // 5. Delete achievers
            $conn->prepare("DELETE FROM achievers WHERE student_id = ?")->execute([$id]);
            
            // 6. Delete notifications
            $conn->prepare("DELETE FROM notifications WHERE recipient_id = ?")->execute([$id]);
            
            // 7. Delete remember_tokens
            $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?")->execute([$id]);
            
            // 8. Update activity_logs (set user_id to NULL instead of deleting history)
            $conn->prepare("UPDATE activity_logs SET user_id = NULL WHERE user_id = ?")->execute([$id]);
            
            // 9. Finally delete the user
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role='student'");
            $stmt->execute([$id]);
            
            // Log the deletion
            if (isset($_SESSION['user_id'])) {
                $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
                $logStmt->execute([
                    $_SESSION['user_id'], 
                    "Deleted student {$student['full_name']} ({$student['email']}) - Had {$submissionCount} submissions, {$certCount} certificates, {$achieverCount} achievements"
                ]);
            }
            
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Student record deleted successfully',
                'details' => [
                    'submissions_deleted' => $submissionCount,
                    'certificates_deleted' => $certCount,
                    'achievements_deleted' => $achieverCount
                ]
            ]);
            
        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
        
        exit;
    }

    /* ==========================================================
       BAN STUDENT
       ========================================================== */
    if ($action === 'ban' && $id) {
        
        $conn->beginTransaction();
        
        try {
            // 1. Fetch student's info
            $get = $conn->prepare("SELECT email, full_name FROM users WHERE user_id = ? AND role='student'");
            $get->execute([$id]);
            $student = $get->fetch(PDO::FETCH_ASSOC);

            if (!$student) {
                throw new Exception('Student not found');
            }

            $studentEmail = $student['email'];
            $studentName = $student['full_name'];

            // 2. Insert into ban_emails
            $ban = $conn->prepare("
                INSERT INTO ban_emails (email, reason) 
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE reason = VALUES(reason)
            ");
            $ban->execute([$studentEmail, $reason]);

            // 3. Delete related records (same as delete action)
            $conn->prepare("
                DELETE FROM grades_parsed 
                WHERE submission_id IN (SELECT submission_id FROM submissions WHERE student_id = ?)
            ")->execute([$id]);
            
            $conn->prepare("DELETE FROM submitted_subjects WHERE student_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM certificates WHERE student_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM submissions WHERE student_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM achievers WHERE student_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM notifications WHERE recipient_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?")->execute([$id]);
            $conn->prepare("UPDATE activity_logs SET user_id = NULL WHERE user_id = ?")->execute([$id]);

            // 4. Remove student from users
            $del = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role='student'");
            $del->execute([$id]);

            // Log the ban
            if (isset($_SESSION['user_id'])) {
                $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
                $logStmt->execute([
                    $_SESSION['user_id'], 
                    "Banned student {$studentName} ({$studentEmail}) - Reason: {$reason}"
                ]);
            }
            
            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Student has been banned and removed'
            ]);
            
        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
        
        exit;
    }

    /* ==========================================================
       TOGGLE STATUS (activate / deactivate account)
       ========================================================== */
    if ($action === 'toggle_status' && $id) {
        // Get current verify status and name
        $statusQ = $conn->prepare("SELECT is_verified, full_name FROM users WHERE user_id = ? AND role='student'");
        $statusQ->execute([$id]);
        $student = $statusQ->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit;
        }

        $current = $student['is_verified'];
        $newStatus = $current ? 0 : 1;
        
        $update = $conn->prepare("UPDATE users SET is_verified = ? WHERE user_id = ? AND role='student'");
        $update->execute([$newStatus, $id]);

        // Log the status change
        if (isset($_SESSION['user_id'])) {
            $statusText = $newStatus ? 'Activated' : 'Deactivated';
            $logStmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_description) VALUES (?, ?)");
            $logStmt->execute([
                $_SESSION['user_id'], 
                "{$statusText} student account: {$student['full_name']}"
            ]);
        }

        $msg = $newStatus ? "Student account is now Active" : "Student account has been set to Inactive";
        
        echo json_encode([
            'success' => true,
            'message' => $msg,
            'new_status' => $newStatus
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    error_log("Student CRUD Error: " . $e->getMessage(), 3, "../../config/pdo_error.log");
    http_response_code(500);
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => $e->getMessage()
    ]);
    
} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>