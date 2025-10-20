<?php
require_once '../../config/db.php';

$action = $_POST['action'] ?? '';
$id      = $_POST['user_id'] ?? null;
$name    = trim($_POST['full_name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$reason  = trim($_POST['reason'] ?? 'Admin‑initiated ban');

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
        echo "Student information updated successfully.";
        exit;
    }

    /* ==========================================================
       DELETE STUDENT
       ========================================================== */
    if ($action === 'delete' && $id) {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = :i AND role='student'");
        $stmt->execute([':i'=>$id]);
        echo "Student record deleted successfully.";
        exit;
    }

    /* ==========================================================
       BAN STUDENT
       ========================================================== */
    if ($action === 'ban' && $id) {

        // 1. Fetch student’s email before deleting
        $get = $conn->prepare("SELECT email FROM users WHERE user_id = :i AND role='student'");
        $get->execute([':i'=>$id]);
        $student = $get->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            echo "Student not found.";
            exit;
        }

        $email = $student['email'];

        // 2. Insert into ban_emails (ignore duplicates)
        $ban = $conn->prepare("
            INSERT IGNORE INTO ban_emails (email, reason) 
            VALUES (:e, :r)
        ");
        $ban->execute([':e'=>$email, ':r'=>$reason]);

        // 3. Remove student from users
        $del = $conn->prepare("DELETE FROM users WHERE user_id = :i AND role='student'");
        $del->execute([':i'=>$id]);

        echo "Student has been banned and removed.";
        exit;
    }

    /* ==========================================================
       TOGGLE STATUS (activate / deactivate account)
       ========================================================== */
    if ($action === 'toggle_status' && $id) {
        // Get current verify status
        $statusQ = $conn->prepare("SELECT is_verified FROM users WHERE user_id = :i AND role='student'");
        $statusQ->execute([':i'=>$id]);
        $current = $statusQ->fetchColumn();

        if ($current === false) {
            echo "Student not found.";
            exit;
        }

        $newStatus = $current ? 0 : 1;
        $update = $conn->prepare("UPDATE users SET is_verified = :s WHERE user_id = :i AND role='student'");
        $update->execute([':s'=>$newStatus, ':i'=>$id]);

        $msg = $newStatus ? "Student account is now Active." : "Student account has been set to Inactive.";
        echo $msg;
        exit;
    }

    echo "Invalid action.";

} catch (PDOException $e) {
    error_log("Student CRUD Error: " . $e->getMessage(), 3, "../../config/pdo_error.log");
    http_response_code(500);
    echo "Database error: " . $e->getMessage();
}
?>