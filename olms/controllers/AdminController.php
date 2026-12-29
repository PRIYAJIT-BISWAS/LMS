<?php
session_start();
header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../models/AdminModel.php';

// Lecture 12: Authentication & Role Authorization Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized. Please login."]);
    exit;
}

if ($_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Forbidden. Admin access only."]);
    exit;
}

$adminId = (int)$_SESSION['user_id'];
$adminModel = new AdminModel($pdo);

// Supplement 10: File Handling (Write & Read Logs)
function logAdminAction($adminId, $actionText) {
    $logDir = "../logs";
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $entry = "[" . date("Y-m-d H:i:s") . "] AdminID: $adminId | $actionText" . PHP_EOL;
    file_put_contents($logDir . "/admin_log.txt", $entry, FILE_APPEND);
}

function getSystemLogs() {
    $authLogPath = "../logs/auth_log.txt";
    if (!file_exists($authLogPath)) {
        return "No authentication log entries recorded yet.";
    }
    $content = trim(file_get_contents($authLogPath));
    if ($content === "") {
        return "No authentication log entries recorded yet.";
    }
    $lines = array_slice(explode(PHP_EOL, $content), -10);
    return implode(PHP_EOL, array_reverse($lines));
}

// Lecture 08: Input Sanitization
function cleanInput($data) {
    return stripslashes(trim($data));
}

// ================= GET: Load Admin Dashboard Data & File Reports =================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data = $adminModel->getDashboardData();
    $data['recentLogs'] = getSystemLogs();

    http_response_code(200);
    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}

// ================= POST: Save Settings, Delete User/Course =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    // Lecture 12: CSRF Token Verification
    $clientToken = $input['csrf_token'] ?? '';
    $serverToken = $_SESSION['csrf_token'] ?? '';
    if ($serverToken === '' || !hash_equals($serverToken, $clientToken)) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Invalid CSRF token."]);
        exit;
    }

    $action = $input['action'] ?? '';

    // 1. Update System Settings
    if ($action === 'save_settings') {
        $systemName = cleanInput($input['systemName'] ?? '');
        $adminEmail = cleanInput($input['adminEmail'] ?? '');

        if ($systemName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Valid system name and admin email are required."]);
            exit;
        }

        $adminModel->updateSettings($systemName, $adminEmail);

        // Lecture 09: Cookie remembering last updated admin email
        setcookie("last_admin_email", $adminEmail, [
            'expires' => time() + (86400 * 7),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        logAdminAction($adminId, "UPDATED SETTINGS: $systemName ($adminEmail)");

        $data = $adminModel->getDashboardData();
        $data['recentLogs'] = getSystemLogs();

        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "System settings saved successfully!",
            "data" => $data
        ]);
        exit;
    }

    // 2. Delete User (Prevent deleting own admin account)
    if ($action === 'delete_user') {
        $targetUserId = (int)($input['userId'] ?? 0);

        if ($targetUserId <= 0 || $targetUserId === $adminId) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Cannot delete your own active admin account."]);
            exit;
        }

        $adminModel->deleteUser($targetUserId);
        logAdminAction($adminId, "DELETED USER #$targetUserId");

        $data = $adminModel->getDashboardData();
        $data['recentLogs'] = getSystemLogs();

        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "User deleted successfully.",
            "data" => $data
        ]);
        exit;
    }

    // 3. Delete Course
    if ($action === 'delete_course') {
        $courseId = (int)($input['courseId'] ?? 0);

        if ($courseId <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid course ID."]);
            exit;
        }

        $adminModel->deleteCourse($courseId);
        logAdminAction($adminId, "DELETED COURSE #$courseId");

        $data = $adminModel->getDashboardData();
        $data['recentLogs'] = getSystemLogs();

        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "Course removed successfully.",
            "data" => $data
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Unknown action."]);
    exit;
}

http_response_code(405);
echo json_encode(["status" => "error", "message" => "Method Not Allowed."]);
