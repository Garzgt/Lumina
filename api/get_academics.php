<?php
// --- DEBUG (disable in production) ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- HEADERS ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// --- DB CONNECT ---
require_once __DIR__ . '/../config/db.php';

// ========== NEW: Check if filtered query is requested ==========
$type = $_GET['type'] ?? 'nested';

try {
    // ========== FILTERED QUERIES (for teacher upload dynamic dropdowns) ==========
    if ($type === 'campuses') {
        $stmt = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name ASC");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    if ($type === 'departments') {
        if (isset($_GET['campus_id'])) {
            $campus_id = (int)$_GET['campus_id'];
            $stmt = $conn->prepare("SELECT department_id, department_name FROM departments WHERE campus_id = ? ORDER BY department_name ASC");
            $stmt->execute([$campus_id]);
        } else {
            $stmt = $conn->query("SELECT department_id, department_name, campus_id FROM departments ORDER BY department_name ASC");
        }
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    if ($type === 'courses') {
        if (isset($_GET['department_id'])) {
            $department_id = (int)$_GET['department_id'];
            $stmt = $conn->prepare("SELECT course_id, course_code, course_name FROM courses WHERE department_id = ? ORDER BY course_code ASC");
            $stmt->execute([$department_id]);
        } else {
            $stmt = $conn->query("SELECT course_id, course_code, course_name, department_id FROM courses ORDER BY course_code ASC");
        }
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    // ========== ORIGINAL NESTED STRUCTURE (for existing features) ==========
    $data = [];
    $campuses = $conn->query("SELECT campus_id, campus_name FROM campuses ORDER BY campus_name")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($campuses as $camp) {
        $campus = [
            'campus_id'   => $camp['campus_id'],
            'campus_name' => $camp['campus_name'],
            'departments' => []
        ];

        $dStmt = $conn->prepare("SELECT department_id, department_name FROM departments WHERE campus_id=? ORDER BY department_name");
        $dStmt->execute([$camp['campus_id']]);
        $departments = $dStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($departments as $dep) {
            $dept = [
                'department_id'   => $dep['department_id'],
                'department_name' => $dep['department_name'],
                'courses' => []
            ];

            $cStmt = $conn->prepare("SELECT course_id, course_code, course_name FROM courses WHERE department_id=? ORDER BY course_name");
            $cStmt->execute([$dep['department_id']]);
            $dept['courses'] = $cStmt->fetchAll(PDO::FETCH_ASSOC);

            $campus['departments'][] = $dept;
        }
        $data[] = $campus;
    }

    echo json_encode($data);
} catch (Exception $e) {
    echo json_encode(['error' => true, 'message' => $e->getMessage()]);
}
?>