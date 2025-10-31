<?php
/**
 * Certificate Template CRUD Operations
 * Actions: save_template, delete_template, activate_template
 */

require_once '../../config/db.php';
session_start();

header('Content-Type: application/json');

// Verify admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$adminId = $_SESSION['user_id'];

try {
    switch ($action) {
        
        // ═══════════════════════════════════════════
        // SAVE/UPDATE TEMPLATE
        // ═══════════════════════════════════════════
        case 'save_template':
            
            $campusId = isset($_POST['campus_id']) ? intval($_POST['campus_id']) : 0;
            
            if ($campusId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid campus ID']);
                exit;
            }

            // Get text fields
            $universityName = isset($_POST['university_name']) ? trim($_POST['university_name']) : 'Pampanga State University';
            $campusDisplayName = isset($_POST['campus_display_name']) ? trim($_POST['campus_display_name']) : '';
            $certificateTitle = isset($_POST['certificate_title']) ? trim($_POST['certificate_title']) : 'CERTIFICATE OF RECOGNITION';
            $recognitionIntro = isset($_POST['recognition_intro']) ? trim($_POST['recognition_intro']) : 'This certificate is presented to';
            $campusHeadName = isset($_POST['campus_head_name']) ? trim($_POST['campus_head_name']) : '';
            $campusHeadTitle = isset($_POST['campus_head_title']) ? trim($_POST['campus_head_title']) : '';
            $issuanceLocation = isset($_POST['issuance_location']) ? trim($_POST['issuance_location']) : '';

            // Check if template exists
            $checkStmt = $conn->prepare("SELECT template_id FROM certificate_templates WHERE campus_id = :campus_id");
            $checkStmt->execute([':campus_id' => $campusId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            // Handle file uploads
            $uploadDir = '../../certificates/templates/';
            
            // Create directories if not exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            if (!is_dir($uploadDir . 'backgrounds/')) {
                mkdir($uploadDir . 'backgrounds/', 0755, true);
            }
            if (!is_dir($uploadDir . 'logos/')) {
                mkdir($uploadDir . 'logos/', 0755, true);
            }

            // Initialize file paths
            $backgroundImage = null;
            $psuMainLogo = 'logos/psu-main-logo.png'; // Default
            $campusLogo = null;

            // Get existing values if updating
            if ($existing) {
                $existingData = $conn->prepare("SELECT background_image, psu_main_logo, campus_logo FROM certificate_templates WHERE template_id = :id");
                $existingData->execute([':id' => $existing['template_id']]);
                $oldFiles = $existingData->fetch(PDO::FETCH_ASSOC);
                
                $backgroundImage = $oldFiles['background_image'];
                $psuMainLogo = $oldFiles['psu_main_logo'];
                $campusLogo = $oldFiles['campus_logo'];
            }

            // Upload Background Image
            if (isset($_FILES['background_image']) && $_FILES['background_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['background_image'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png'];
                
                if (in_array($ext, $allowed)) {
                    $filename = 'bg_campus_' . $campusId . '_' . time() . '.' . $ext;
                    $filepath = $uploadDir . 'backgrounds/' . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        $backgroundImage = 'certificates/templates/backgrounds/' . $filename;
                        
                        // Delete old background if exists
                        if ($existing && !empty($oldFiles['background_image'])) {
                            $oldPath = '../../' . $oldFiles['background_image'];
                            if (file_exists($oldPath)) {
                                unlink($oldPath);
                            }
                        }
                    }
                }
            }

            // Upload PSU Main Logo
            if (isset($_FILES['psu_main_logo']) && $_FILES['psu_main_logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['psu_main_logo'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['png'];
                
                if (in_array($ext, $allowed)) {
                    $filename = 'psu_logo_' . time() . '.' . $ext;
                    $filepath = $uploadDir . 'logos/' . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        $psuMainLogo = 'certificates/templates/logos/' . $filename;
                    }
                }
            }

            // Upload Campus Logo
            if (isset($_FILES['campus_logo']) && $_FILES['campus_logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['campus_logo'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['png'];
                
                if (in_array($ext, $allowed)) {
                    $filename = 'campus_' . $campusId . '_logo_' . time() . '.' . $ext;
                    $filepath = $uploadDir . 'logos/' . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $filepath)) {
                        $campusLogo = 'certificates/templates/logos/' . $filename;
                        
                        // Delete old campus logo if exists
                        if ($existing && !empty($oldFiles['campus_logo'])) {
                            $oldPath = '../../' . $oldFiles['campus_logo'];
                            if (file_exists($oldPath)) {
                                unlink($oldPath);
                            }
                        }
                    }
                }
            }

            if ($existing) {
                // UPDATE existing template
                $sql = "
                    UPDATE certificate_templates SET
                        background_image = :background_image,
                        psu_main_logo = :psu_main_logo,
                        campus_logo = :campus_logo,
                        university_name = :university_name,
                        campus_display_name = :campus_display_name,
                        certificate_title = :certificate_title,
                        recognition_intro = :recognition_intro,
                        campus_head_name = :campus_head_name,
                        campus_head_title = :campus_head_title,
                        issuance_location = :issuance_location,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE campus_id = :campus_id
                ";
            } else {
                // INSERT new template
                $sql = "
                    INSERT INTO certificate_templates (
                        campus_id,
                        template_name,
                        background_image,
                        psu_main_logo,
                        campus_logo,
                        university_name,
                        campus_display_name,
                        certificate_title,
                        recognition_intro,
                        campus_head_name,
                        campus_head_title,
                        issuance_location,
                        is_active
                    ) VALUES (
                        :campus_id,
                        :template_name,
                        :background_image,
                        :psu_main_logo,
                        :campus_logo,
                        :university_name,
                        :campus_display_name,
                        :certificate_title,
                        :recognition_intro,
                        :campus_head_name,
                        :campus_head_title,
                        :issuance_location,
                        1
                    )
                ";
            }

            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':campus_id', $campusId, PDO::PARAM_INT);
            $stmt->bindValue(':background_image', $backgroundImage);
            $stmt->bindValue(':psu_main_logo', $psuMainLogo);
            $stmt->bindValue(':campus_logo', $campusLogo);
            $stmt->bindValue(':university_name', $universityName);
            $stmt->bindValue(':campus_display_name', $campusDisplayName);
            $stmt->bindValue(':certificate_title', $certificateTitle);
            $stmt->bindValue(':recognition_intro', $recognitionIntro);
            $stmt->bindValue(':campus_head_name', $campusHeadName);
            $stmt->bindValue(':campus_head_title', $campusHeadTitle);
            $stmt->bindValue(':issuance_location', $issuanceLocation);
            
            if (!$existing) {
                $stmt->bindValue(':template_name', $campusDisplayName . ' Template');
            }
            
            $stmt->execute();

            // Log activity
            $logStmt = $conn->prepare("
                INSERT INTO activity_logs (user_id, action_description) 
                VALUES (:user_id, :description)
            ");
            $logStmt->execute([
                ':user_id' => $adminId,
                ':description' => ($existing ? 'Updated' : 'Created') . ' certificate template for campus ID ' . $campusId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Template saved successfully',
                'template_id' => $existing ? $existing['template_id'] : $conn->lastInsertId()
            ]);
            break;

        // ═══════════════════════════════════════════
        // DELETE TEMPLATE
        // ═══════════════════════════════════════════
        case 'delete_template':
            
            $templateId = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;
            
            if ($templateId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid template ID']);
                exit;
            }

            // Get file paths before deleting
            $filesStmt = $conn->prepare("SELECT background_image, campus_logo FROM certificate_templates WHERE template_id = :id");
            $filesStmt->execute([':id' => $templateId]);
            $files = $filesStmt->fetch(PDO::FETCH_ASSOC);

            // Delete template
            $deleteStmt = $conn->prepare("DELETE FROM certificate_templates WHERE template_id = :id");
            $deleteStmt->execute([':id' => $templateId]);

            // Delete associated files
            if ($files) {
                if (!empty($files['background_image'])) {
                    $bgPath = '../../' . $files['background_image'];
                    if (file_exists($bgPath)) {
                        unlink($bgPath);
                    }
                }
                if (!empty($files['campus_logo'])) {
                    $logoPath = '../../' . $files['campus_logo'];
                    if (file_exists($logoPath)) {
                        unlink($logoPath);
                    }
                }
            }

            // Log activity
            $logStmt = $conn->prepare("
                INSERT INTO activity_logs (user_id, action_description) 
                VALUES (:user_id, :description)
            ");
            $logStmt->execute([
                ':user_id' => $adminId,
                ':description' => 'Deleted certificate template ID ' . $templateId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Template deleted successfully'
            ]);
            break;

        // ═══════════════════════════════════════════
        // ACTIVATE/DEACTIVATE TEMPLATE
        // ═══════════════════════════════════════════
        case 'toggle_active':
            
            $templateId = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;
            $isActive = isset($_POST['is_active']) ? intval($_POST['is_active']) : 0;
            
            if ($templateId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid template ID']);
                exit;
            }

            $stmt = $conn->prepare("UPDATE certificate_templates SET is_active = :active WHERE template_id = :id");
            $stmt->execute([
                ':active' => $isActive,
                ':id' => $templateId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Template status updated'
            ]);
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
            break;
    }

} catch (PDOException $e) {
    error_log("Template CRUD Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>