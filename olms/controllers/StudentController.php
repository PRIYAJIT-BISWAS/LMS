<?php
session_start();
header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../models/StudentModel.php';

// Lecture 12: Authentication & Role Authorization Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized. Please login."]);
    exit;
}

if ($_SESSION['user_role'] !== 'student') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Forbidden. Student access only."]);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$studentModel = new StudentModel($pdo);

// Supplement 10: Text File Handling
function logStudentAction($userId, $actionText) {
    $logDir = "../logs";
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $entry = "[" . date("Y-m-d H:i:s") . "] UserID: $userId | $actionText" . PHP_EOL;
    file_put_contents($logDir . "/student_log.txt", $entry, FILE_APPEND);
}

// Lecture 08: Input Sanitization
function cleanInput($data) {
    return stripslashes(trim($data));
}

// ================= GET: Load Student Dashboard State =================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data = $studentModel->getDashboardData($userId);
    http_response_code(200);
    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}

// ================= POST: Enroll, Assignment, Quiz =================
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

    // 1. Enroll in Course
    if ($action === 'enroll') {
        $course = cleanInput($input['course'] ?? '');
        $allowedCourses = ['Web Development', 'Database Management', 'Programming with C++'];

        if (!in_array($course, $allowedCourses, true)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid course selected."]);
            exit;
        }

        if (!$studentModel->enrollCourse($userId, $course)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Already enrolled in $course."]);
            exit;
        }

        // Lecture 09: Cookie tracking last enrolled course
        setcookie("last_enrolled_course", $course, [
            'expires' => time() + (86400 * 7),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        logStudentAction($userId, "ENROLLED IN COURSE: $course");
        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Successfully enrolled in $course",
            "data" => $studentModel->getDashboardData($userId)
        ]);
        exit;
    }

    // 2. Submit Assignment
    if ($action === 'submit_assignment') {
        $submission = cleanInput($input['submission'] ?? '');

        if ($submission === '' || strlen($submission) < 3) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Please write your assignment answer before submitting."]);
            exit;
        }

        $studentModel->submitAssignment($userId, $submission);
        logStudentAction($userId, "SUBMITTED ASSIGNMENT (" . strlen($submission) . " chars)");

        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Assignment submitted successfully!",
            "data" => $studentModel->getDashboardData($userId)
        ]);
        exit;
    }

    // 3. Attempt Quiz
    if ($action === 'submit_quiz') {
        $answer = cleanInput($input['answer'] ?? '');

        if (!in_array($answer, ['a', 'b', 'c'], true)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Please select a valid answer!"]);
            exit;
        }

        $score = ($answer === 'a') ? 100 : 0;

        if (!$studentModel->submitQuiz($userId, $score)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "You have already submitted this demo quiz."]);
            exit;
        }

        logStudentAction($userId, "COMPLETED QUIZ | Score: $score/100");
        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => $score === 100
                ? "Correct answer! Your score is 100/100."
                : "Incorrect answer. Your score is 0/100.",
            "data" => $studentModel->getDashboardData($userId)
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Unknown action."]);
    exit;
}

http_response_code(405);
echo json_encode(["status" => "error", "message" => "Method Not Allowed."]);
