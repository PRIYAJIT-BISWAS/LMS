<?php
class AdminModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getDashboardData() {
        // 1. All registered users
        $userStmt = $this->pdo->query("SELECT id, full_name AS name, email, role, created_at FROM users ORDER BY id DESC");
        $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. All courses joined with instructor name
        $courses = [];
        try {
            $courseStmt = $this->pdo->query("
                SELECT ic.id, ic.course_name AS name, u.full_name AS instructor
                FROM instructor_courses ic
                LEFT JOIN users u ON ic.instructor_id = u.id
                ORDER BY ic.id DESC
            ");
            $courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $courses = [];
        }

        // 3. System settings
        $setStmt = $this->pdo->query("SELECT system_name, admin_email FROM system_settings WHERE id = 1");
        $settings = $setStmt->fetch(PDO::FETCH_ASSOC) ?: [
            "system_name" => "Online Learning Management System",
            "admin_email" => "admin@lms.edu"
        ];

        return [
            "users" => $users,
            "courses" => $courses,
            "settings" => $settings
        ];
    }

    public function updateSettings($systemName, $adminEmail) {
        $stmt = $this->pdo->prepare("
            INSERT INTO system_settings (id, system_name, admin_email)
            VALUES (1, ?, ?)
            ON DUPLICATE KEY UPDATE system_name = VALUES(system_name), admin_email = VALUES(admin_email)
        ");
        return $stmt->execute([$systemName, $adminEmail]);
    }

    public function deleteUser($userId) {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$userId]);
    }

    public function deleteCourse($courseId) {
        $stmt = $this->pdo->prepare("DELETE FROM instructor_courses WHERE id = ?");
        return $stmt->execute([$courseId]);
    }
}
