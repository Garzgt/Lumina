<?php
require_once '../config/db.php';

// Get parameters
$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';

// Enable error logging
error_log("file_blob.php - Type: $type, ID: $id");

// Validate inputs
if (empty($type) || empty($id) || !is_numeric($id)) {
    error_log("Invalid parameters");
    serveNotFound($type);
    exit;
}

try {
    if ($type === 'profile') {
        
        // ═══════════════════════════════════════════════════════
        // STEP 1: Try users.profile_picture_blob (BLOB)
        // ═══════════════════════════════════════════════════════
        
        $stmt = $conn->prepare("
            SELECT 
                profile_picture_blob,
                profile_picture_mime
            FROM users 
            WHERE user_id = ?
        ");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && !empty($user['profile_picture_blob'])) {
            $mimeType = $user['profile_picture_mime'] ?: 'image/jpeg';
            error_log("✅ Serving users.profile_picture_blob for user $id (" . strlen($user['profile_picture_blob']) . " bytes)");
            
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . strlen($user['profile_picture_blob']));
            header('Cache-Control: public, max-age=86400');
            echo $user['profile_picture_blob'];
            exit;
        }
        
        // ═══════════════════════════════════════════════════════
        // STEP 2: Try submissions.formal_picture_blob (BLOB) ⭐ NEW!
        // ═══════════════════════════════════════════════════════
        
        $stmt2 = $conn->prepare("
            SELECT 
                formal_picture_blob,
                formal_picture_mime
            FROM submissions
            WHERE student_id = ?
            AND status = 'approved'
            AND formal_picture_blob IS NOT NULL
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt2->execute([$id]);
        $submission = $stmt2->fetch(PDO::FETCH_ASSOC);
        
        if ($submission && !empty($submission['formal_picture_blob'])) {
            $mimeType = $submission['formal_picture_mime'] ?: 'image/jpeg';
            error_log("✅ Serving submissions.formal_picture_blob for user $id (" . strlen($submission['formal_picture_blob']) . " bytes)");
            
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . strlen($submission['formal_picture_blob']));
            header('Cache-Control: public, max-age=86400');
            echo $submission['formal_picture_blob'];
            exit;
        }
        
        // ═══════════════════════════════════════════════════════
        // STEP 3: No BLOB found - serve default
        // ═══════════════════════════════════════════════════════
        
        error_log("❌ No BLOB image found for user $id - serving default");
        serveDefaultImage();
        exit;
        
    } 
    // ═══════════════════════════════════════════════════════
    // ⭐ SUBMISSION DOCUMENTS (COR, ID, Formal Picture, Grade Screenshot)
    // ═══════════════════════════════════════════════════════
    elseif (in_array($type, ['student_id_card', 'certificate_of_registration', 'formal_picture', 'grade_screenshot'])) {
        
        // Map type to column names
        $blobColumn = $type . '_blob';
        $mimeColumn = $type . '_mime';
        
        $stmt = $conn->prepare("
            SELECT 
                {$blobColumn} as blob_data,
                {$mimeColumn} as mime_type
            FROM submissions
            WHERE submission_id = ?
        ");
        $stmt->execute([$id]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($doc && !empty($doc['blob_data'])) {
            $mimeType = $doc['mime_type'] ?: 'application/octet-stream';
            error_log("✅ Serving {$type} for submission $id (" . strlen($doc['blob_data']) . " bytes)");
            
            // Clean any output buffers
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . strlen($doc['blob_data']));
            header('Cache-Control: private, max-age=3600');
            
            // For PDFs, force inline display
            if (strpos($mimeType, 'pdf') !== false) {
                header('Content-Disposition: inline; filename="' . $type . '_' . $id . '.pdf"');
            }
            
            echo $doc['blob_data'];
            exit;
        }
        
        error_log("❌ No {$type} blob found for submission $id");
        serveNotFound($type);
        exit;
        
    } 
    else {
        error_log("❌ Unknown type: $type");
        serveNotFound($type);
        exit;
    }
    
} catch (PDOException $e) {
    error_log('❌ Database error in file_blob.php: ' . $e->getMessage());
    serveNotFound($type);
    exit;
}

/**
 * Serve default placeholder image (for profile pictures only)
 */
function serveDefaultImage() {
    // Try multiple possible paths
    $possiblePaths = [
        __DIR__ . '/../img/default_user.png',
        __DIR__ . '/../admin/img/default_user.png',
        __DIR__ . '/../../img/default_user.png'
    ];
    
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            error_log("✅ Serving default image: $path");
            header('Content-Type: image/png');
            header('Cache-Control: public, max-age=86400');
            readfile($path);
            exit;
        }
    }
    
    // Last resort: Generate 1x1 transparent PNG
    error_log("⚠️ No default image found - generating placeholder");
    header('Content-Type: image/png');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
}

/**
 * Serve "not found" response for submission documents
 */
function serveNotFound($type) {
    // Return 404 with appropriate message
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => ucfirst(str_replace('_', ' ', $type)) . ' not found or not uploaded.'
    ]);
}
?>