<?php
class StudentModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getDashboardData($userId) {
        // 1. Enrolled courses
        $stmt = $this->pdo->prepare("SELECT course_name FROM student_enrollments WHERE user_id = ? ORDER BY id ASC");
        $stmt->execute([$userId]);
        $courses = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 2. Latest assignment
        $stmt = $this->pdo->prepare("SELECT submission_text FROM student_assignments WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$userId]);
        $assignment = $stmt->fetchColumn() ?: "";

        // 3. Quiz score
        $stmt = $this->pdo->prepare("SELECT score FROM student_quizzes WHERE user_id = ?");
        $stmt->execute([$userId]);
        $quizRow = $stmt->fetch(PDO::FETCH_ASSOC);
        $quizScore = $quizRow !== false ? (int)$quizRow['score'] : null;

        // 4. Notifications
        $stmt = $this->pdo->prepare("SELECT message FROM student_notifications WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$userId]);
        $notifications = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($notifications)) {
            $notifications = [
                "Welcome to the LMS Student Dashboard!",
                "Check your courses and assignments regularly."
            ];
        }

        return [
            "courses" => $courses,
            "assignment" => $assignment,
            "quizScore" => $quizScore,
            "notifications" => $notifications
        ];
    }

    public function enrollCourse($userId, $courseName) {
        $check = $this->pdo->prepare("SELECT id FROM student_enrollments WHERE user_id = ? AND course_name = ?");
        $check->execute([$userId, $courseName]);
        if ($check->fetch()) {
            return false;
        }

        $stmt = $this->pdo->prepare("INSERT INTO student_enrollments (user_id, course_name) VALUES (?, ?)");
        $stmt->execute([$userId, $courseName]);

        $this->addNotification($userId, "You successfully enrolled in $courseName.");
        return true;
    }

    public function submitAssignment($userId, $submissionText) {
        $stmt = $this->pdo->prepare("INSERT INTO student_assignments (user_id, submission_text) VALUES (?, ?)");
        $stmt->execute([$userId, $submissionText]);

        $this->addNotification($userId, "Your HTML assignment has been submitted.");
        return true;
    }

    public function submitQuiz($userId, $score) {
        $check = $this->pdo->prepare("SELECT score FROM student_quizzes WHERE user_id = ?");
        $check->execute([$userId]);
        if ($check->fetch()) {
            return false;
        }

        $stmt = $this->pdo->prepare("INSERT INTO student_quizzes (user_id, score) VALUES (?, ?)");
        $stmt->execute([$userId, $score]);

        $this->addNotification($userId, "You completed the HTML Basic Quiz.");
        return true;
    }

    private function addNotification($userId, $message) {
        $stmt = $this->pdo->prepare("INSERT INTO student_notifications (user_id, message) VALUES (?, ?)");
        $stmt->execute([$userId, $message]);
    }
}
