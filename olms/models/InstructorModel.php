<?php
class InstructorModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getDashboardData($instructorId) {
        // 1. Courses
        $stmt = $this->pdo->prepare("SELECT id, course_name AS name, description FROM instructor_courses WHERE instructor_id = ? ORDER BY id DESC");
        $stmt->execute([$instructorId]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Quizzes
        $stmt = $this->pdo->prepare("SELECT id, quiz_name AS name, description FROM instructor_quizzes WHERE instructor_id = ? ORDER BY id DESC");
        $stmt->execute([$instructorId]);
        $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Assignments
        $stmt = $this->pdo->prepare("SELECT id, assignment_name AS name, description FROM instructor_assignments WHERE instructor_id = ? ORDER BY id DESC");
        $stmt->execute([$instructorId]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 4. Student Submissions to Grade (joined with users table)
        $subStmt = $this->pdo->prepare("
            SELECT sa.id, u.full_name AS student_name, sa.course_name AS assignment_title, sa.submission_text, COALESCE(sa.grade, 'Not graded') AS grade
            FROM student_assignments sa
            JOIN users u ON sa.user_id = u.id
            ORDER BY sa.id DESC
        ");
        $subStmt->execute();
        $submissions = $subStmt->fetchAll(PDO::FETCH_ASSOC);

        // 5. Uploaded Materials
        $stmt = $this->pdo->prepare("SELECT id, material_name AS name, file_name AS fileName, file_path AS filePath FROM instructor_materials WHERE instructor_id = ? ORDER BY id DESC");
        $stmt->execute([$instructorId]);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 6. Feedback
        $stmt = $this->pdo->prepare("SELECT id, student_name AS student, feedback_text AS feedback FROM instructor_feedback WHERE instructor_id = ? ORDER BY id DESC");
        $stmt->execute([$instructorId]);
        $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            "courses" => $courses,
            "quizzes" => $quizzes,
            "assignments" => $assignments,
            "submissions" => $submissions,
            "materials" => $materials,
            "feedbacks" => $feedbacks
        ];
    }

    public function createCourse($instructorId, $name, $description) {
        $stmt = $this->pdo->prepare("INSERT INTO instructor_courses (instructor_id, course_name, description) VALUES (?, ?, ?)");
        return $stmt->execute([$instructorId, $name, $description]);
    }

    public function createQuiz($instructorId, $name, $description) {
        $stmt = $this->pdo->prepare("INSERT INTO instructor_quizzes (instructor_id, quiz_name, description) VALUES (?, ?, ?)");
        return $stmt->execute([$instructorId, $name, $description]);
    }

    public function createAssignment($instructorId, $name, $description) {
        $stmt = $this->pdo->prepare("INSERT INTO instructor_assignments (instructor_id, assignment_name, description) VALUES (?, ?, ?)");
        return $stmt->execute([$instructorId, $name, $description]);
    }

    public function gradeSubmission($submissionId, $grade) {
        $stmt = $this->pdo->prepare("UPDATE student_assignments SET grade = ? WHERE id = ?");
        return $stmt->execute([$grade, $submissionId]);
    }

    public function saveMaterial($instructorId, $name, $fileName, $filePath) {
        $stmt = $this->pdo->prepare("INSERT INTO instructor_materials (instructor_id, material_name, file_name, file_path) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$instructorId, $name, $fileName, $filePath]);
    }

    public function addFeedback($instructorId, $studentName, $feedbackText) {
        $stmt = $this->pdo->prepare("INSERT INTO instructor_feedback (instructor_id, student_name, feedback_text) VALUES (?, ?, ?)");
        return $stmt->execute([$instructorId, $studentName, $feedbackText]);
    }
}
