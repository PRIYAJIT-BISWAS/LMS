<?php
session_start();
header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../models/InstructorModel.php';

// Lecture 12: Authentication & Role Authorization Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized. Please login."]);
    exit;
}

if ($_SESSION['user_role'] !== 'teacher') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Forbidden. Teacher access only."]);
    exit;
}

$instructorId = (int)$_SESSION['user_id'];
$model = new InstructorModel($pdo);

// Supplement 10: File Handling Audit Log
function logInstructorAction($instructorId, $message) {
    $logDir = "../logs";
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $entry = "[" . date("Y-m-d H:i:s") . "] InstructorID: $instructorId | $message" . PHP_EOL;
    file_put_contents($logDir . "/instructor_log.txt", $entry, FILE_APPEND);
}

// Lecture 08: Input Sanitization
function cleanInput($data) {
    return stripslashes(trim($data));
}

// ================= GET: Fetch All Instructor Data =================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "data" => $model->getDashboardData($instructorId)
    ]);
    exit;
}

// ================= POST: Handle Actions & File Uploads =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isMultipart = strpos($contentType, 'multipart/form-data') !== false;

    $input = $isMultipart ? $_POST : (json_decode(file_get_contents("php://input"), true) ?? []);

    // Lecture 12: CSRF Token Check
    $clientToken = $input['csrf_token'] ?? '';
    $serverToken = $_SESSION['csrf_token'] ?? '';
    if ($serverToken === '' || !hash_equals($serverToken, $clientToken)) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Invalid CSRF token."]);
        exit;
    }

    $action = $input['action'] ?? '';

    // 1. Create Course
    if ($action === 'create_course') {
        $name = cleanInput($input['name'] ?? '');
        $desc = cleanInput($input['description'] ?? '');

        if ($name === '' || $desc === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Course name and description are required."]);
            exit;
        }

        $model->createCourse($instructorId, $name, $desc);

        // Lecture 09: Cookie remembering last created course
        setcookie("last_created_course", $name, [
            'expires' => time() + (86400 * 7),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        logInstructorAction($instructorId, "CREATED COURSE: $name");
        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Course created successfully!",
            "data" => $model->getDashboardData($instructorId)
        ]);
        exit;
    }

    // 2. Create Quiz
    if ($action === 'create_quiz') {
        $name = cleanInput($input['name'] ?? '');
        $desc = cleanInput($input['description'] ?? '');

        if ($name === '' || $desc === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Quiz name and description are required."]);
            exit;
        }

        $model->createQuiz($instructorId, $name, $desc);
        logInstructorAction($instructorId, "CREATED QUIZ: $name");

        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Quiz created successfully!",
            "data" => $model->getDashboardData($instructorId)
        ]);
        exit;
    }

    // 3. Manage Assignments
    if ($action === 'create_assignment') {
        $name = cleanInput($input['name'] ?? '');
        $desc = cleanInput($input['description'] ?? '');

        if ($name === '' || $desc === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Assignment name and description are required."]);
            exit;
        }

        $model->createAssignment($instructorId, $name, $desc);
        logInstructorAction($instructorId, "CREATED ASSIGNMENT: $name");

        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Assignment created successfully!",
            "data" => $model->getDashboardData($instructorId)
        ]);
        exit;
    }

    // 4. Grade Student Submission
    if ($action === 'grade_submission') {
        $submissionId = (int)($input['submission_id'] ?? 0);
        $grade = cleanInput($input['grade'] ?? '');

        if ($submissionId <= 0 || $grade === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Valid submission ID and grade are required."]);
            exit;
        }

        $model->gradeSubmission($submissionId, $grade);
        logInstructorAction($instructorId, "GRADED SUBMISSION #$submissionId: $grade");

        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "Grade saved successfully!",
            "data" => $model->getDashboardData($instructorId)
        ]);
        exit;
    }

    // 5. Upload Learning Material ($_FILES - Lecture 08)
    if ($action === 'upload_material') {
        $materialName = cleanInput($input['materialName'] ?? '');

        if ($materialName === '' || !isset($_FILES['materialFile']) || $_FILES['materialFile']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Material title and a valid file are required."]);
            exit;
        }

        $file = $_FILES['materialFile'];
        $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Allowed file types: PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP."]);
            exit;
        }

        if ($file['size'] > 10 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "File size must be under 10MB."]);
            exit;
        }

        $uploadDir = "../uploads/materials/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeOriginalName = basename($file['name']);
        $storedName = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $safeOriginalName);
        $destination = $uploadDir . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Failed to move uploaded file."]);
            exit;
        }

        $model->saveMaterial($instructorId, $materialName, $safeOriginalName, "uploads/materials/" . $storedName);
        logInstructorAction($instructorId, "UPLOADED MATERIAL: $materialName ($safeOriginalName)");

        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Material uploaded successfully!",
            "data" => $model->getDashboardData($instructorId)
        ]);
        exit;
    }

    // 6. Provide Feedback
    if ($action === 'provide_feedback') {
        $studentName = cleanInput($input['student'] ?? '');
        $feedbackText = cleanInput($input['feedback'] ?? '');

        if ($studentName === '' || $feedbackText === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Student name and feedback are required."]);
            exit;
        }

        $model->addFeedback($instructorId, $studentName, $feedbackText);
        logInstructorAction($instructorId, "SENT FEEDBACK TO: $studentName");

        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Feedback submitted successfully!",
            "data" => $model->getDashboardData($instructorId)
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Unknown action."]);
    exit;
}

http_response_code(405);
echo json_encode(["status" => "error", "message" => "Method Not Allowed."]);
