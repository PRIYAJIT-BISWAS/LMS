<?php
session_start();
header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../models/UserModel.php';

define('ALLOWED_ADMIN_EMAIL', 'admin@lms.edu');

$userModel = new UserModel($pdo);

function logAuthEvent($event) {
    $logDir = "../logs";
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $entry = "[" . date("Y-m-d H:i:s") . "] " . $event . PHP_EOL;
    file_put_contents($logDir . "/auth_log.txt", $entry, FILE_APPEND);
}

function sanitize($data) {
    return stripslashes(trim($data));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid JSON payload."]);
    exit;
}

// Verify CSRF Token
$clientToken = $input['csrf_token'] ?? '';
$serverToken = $_SESSION['csrf_token'] ?? '';
if ($serverToken === '' || !hash_equals($serverToken, $clientToken)) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Security token mismatch. Refresh and try again."]);
    exit;
}

$action = $input['action'] ?? '';

// ================= 1. LIVE EMAIL CHECK (AJAX onblur) =================
if ($action === 'check_email') {
    $email = sanitize($input['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(["available" => false, "message" => "Invalid email format."]);
        exit;
    }

    if ($userModel->emailExists($email)) {
        http_response_code(200);
        echo json_encode(["available" => false, "message" => "Email is already taken."]);
    } else {
        http_response_code(200);
        echo json_encode(["available" => true, "message" => "Email is available."]);
    }
    exit;
}

// ================= 2. REGISTER =================
if ($action === 'register') {
    $name = sanitize($input['name'] ?? '');
    $email = sanitize($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $confirmPassword = $input['confirmPassword'] ?? '';
    $role = sanitize($input['role'] ?? '');

    if ($name === '' || strlen($name) < 2) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Full name is required."]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Please enter a valid email address."]);
        exit;
    }

    if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Please select a valid role."]);
        exit;
    }

    // Enforce Single Authorized Admin Email
    if ($role === 'admin' && strtolower($email) !== ALLOWED_ADMIN_EMAIL) {
        logAuthEvent("UNAUTHORIZED ADMIN REGISTER BLOCKED | Email: $email");
        http_response_code(403);
        echo json_encode([
            "status" => "error",
            "message" => "Only the designated system administrator email can register as Admin."
        ]);
        exit;
    }

    if (strtolower($email) === ALLOWED_ADMIN_EMAIL && $role !== 'admin') {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => "This email is reserved exclusively for the System Administrator."
        ]);
        exit;
    }

    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters."]);
        exit;
    }

    if ($password !== $confirmPassword) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Passwords do not match!"]);
        exit;
    }

    if ($userModel->emailExists($email)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Email already registered!"]);
        exit;
    }

    if ($userModel->createUser($name, $email, $password, $role)) {
        logAuthEvent("REGISTER SUCCESS | Email: $email | Role: $role");
        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Registration successful! Redirecting to login...",
            "redirect" => "login.php"
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Could not create account."]);
    }
    exit;
}

// ================= 3. LOGIN =================
if ($action === 'login') {
    $email = sanitize($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $remember = !empty($input['remember']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Email and password are required."]);
        exit;
    }

    $user = $userModel->findByEmail($email);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        logAuthEvent("LOGIN FAILED | Email: $email");
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid email or password!"]);
        exit;
    }

    // Enforce Single Authorized Admin Email on Login
    if ($user['role'] === 'admin' && strtolower($user['email']) !== ALLOWED_ADMIN_EMAIL) {
        logAuthEvent("UNAUTHORIZED ADMIN LOGIN BLOCKED | Email: $email");
        http_response_code(403);
        echo json_encode([
            "status" => "error",
            "message" => "Access denied. Unauthorized admin account."
        ]);
        exit;
    }

    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    // Manage "Remember Me" HttpOnly Cookie
    if ($remember) {
        setcookie("remember_email", $user['email'], [
            'expires' => time() + (86400 * 7),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        setcookie("remember_email", "", [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    logAuthEvent("LOGIN SUCCESS | Email: $email | Role: {$user['role']}");

    $redirects = [
        'student' => 'student-dashboard.php',
        'teacher' => 'instructor-dashboard.php',
        'admin'   => 'admin-dashboard.php'
    ];

    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "message" => "Login successful! Redirecting...",
        "redirect" => $redirects[$user['role']]
    ]);
    exit;
}

http_response_code(400);
echo json_encode(["status" => "error", "message" => "Unknown action."]);
