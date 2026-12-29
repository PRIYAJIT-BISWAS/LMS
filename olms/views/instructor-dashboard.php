<?php
session_start();

// Lecture 09 & 12: Protect page & verify Teacher role
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header("Location: login.php");
    exit;
}

if ($_SESSION['user_role'] !== 'teacher') {
    http_response_code(403);
    die("403 Forbidden: Access restricted to Teachers only.");
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$instructorName = htmlspecialchars($_SESSION['user_name']);
$lastCourse = isset($_COOKIE['last_created_course']) ? htmlspecialchars($_COOKIE['last_created_course']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard - LMS</title>
    <link rel="stylesheet" href="../assets/instructor-dashboard.css">
</head>
<body>
    <input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <!-- Sidebar -->
    <aside class="sidebar">
        <h2>My LMS</h2>
        <div class="user-info">
            <h3 id="instructorName"><?php echo $instructorName; ?></h3>
            <p>Teacher Account</p>
        </div>

        <nav>
            <a href="#overview">Dashboard</a>
            <a href="#courses">Create Courses</a>
            <a href="#quizzes">Create Quizzes</a>
            <a href="#grading">Grade Submission</a>
            <a href="#assignments">Manage Assignments</a>
            <a href="#materials">Upload Learning Materials</a>
            <a href="#feedback">Provide Feedback</a>
        </nav>

        <button id="logoutBtn" class="logout-btn" onclick="window.location.href='../logout.php'">Logout</button>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header>
            <h1>Instructor Dashboard</h1>
            <p>Welcome to your teaching portal, <?php echo $instructorName; ?>!
                <?php if ($lastCourse !== ''): ?>
                    (Last created course: <strong><?php echo $lastCourse; ?></strong>)
                <?php endif; ?>
            </p>
        </header>

        <!-- Overview -->
        <section id="overview">
            <h2>Overview</h2>
            <div class="summary-cards">
                <div class="summary-card">
                    <h3>Total Courses</h3>
                    <p id="totalCourses">0</p>
                </div>
                <div class="summary-card">
                    <h3>Total Quizzes</h3>
                    <p id="totalQuizzes">0</p>
                </div>
                <div class="summary-card">
                    <h3>Assignments</h3>
                    <p id="totalAssignments">0</p>
                </div>
                <div class="summary-card">
                    <h3>Submissions to Grade</h3>
                    <p id="totalSubmissions">0</p>
                </div>
            </div>
        </section>

        <!-- Create Courses -->
        <section id="courses">
            <h2>Create Courses</h2>
            <div class="content-card">
                <form id="courseForm" method="POST">
                    <label for="courseName">Course Name:</label>
                    <input type="text" id="courseName" placeholder="Enter course name" required>

                    <label for="courseDescription">Course Description:</label>
                    <textarea id="courseDescription" placeholder="Enter course description" required></textarea>

                    <button type="submit">Create Course</button>
                </form>
                <div id="courseMessage" class="message"></div>

                <h3 class="subheading">My Courses</h3>
                <ul id="courseList">
                    <li>No courses created yet.</li>
                </ul>
            </div>
        </section>

        <!-- Create Quizzes -->
        <section id="quizzes">
            <h2>Create Quizzes</h2>
            <div class="content-card">
                <form id="quizForm" method="POST">
                    <label for="quizName">Quiz Name:</label>
                    <input type="text" id="quizName" placeholder="Enter quiz name" required>

                    <label for="quizDescription">Quiz Description:</label>
                    <textarea id="quizDescription" placeholder="Enter quiz description" required></textarea>

                    <button type="submit">Create Quiz</button>
                </form>
                <div id="quizMessage" class="message"></div>

                <h3 class="subheading">My Quizzes</h3>
                <ul id="quizList">
                    <li>No quizzes created yet.</li>
                </ul>
            </div>
        </section>

        <!-- Grade Submission -->
        <section id="grading">
            <h2>Grade Submission</h2>
            <div class="content-card">
                <table>
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Assignment</th>
                            <th>Submission</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody id="submissionsTable">
                        <tr>
                            <td colspan="4">No submissions available.</td>
                        </tr>
                    </tbody>
                </table>
                <div id="gradeMessage" class="message"></div>
            </div>
        </section>

        <!-- Manage Assignments -->
        <section id="assignments">
            <h2>Manage Assignments</h2>
            <div class="content-card">
                <form id="assignmentForm" method="POST">
                    <label for="assignmentName">Assignment Name:</label>
                    <input type="text" id="assignmentName" placeholder="Enter assignment name" required>

                    <label for="assignmentDescription">Assignment Description:</label>
                    <textarea id="assignmentDescription" placeholder="Enter assignment description" required></textarea>

                    <button type="submit">Create Assignment</button>
                </form>
                <div id="assignmentMessage" class="message"></div>

                <h3 class="subheading">My Assignments</h3>
                <ul id="assignmentList">
                    <li>No assignments created yet.</li>
                </ul>
            </div>
        </section>

        <!-- Upload Learning Materials -->
        <section id="materials">
            <h2>Upload Learning Materials</h2>
            <div class="content-card">
                <form id="materialForm" method="POST" enctype="multipart/form-data">
                    <label for="materialName">Material Name:</label>
                    <input type="text" id="materialName" placeholder="Enter material title" required>

                    <label for="materialFile">Choose Learning Material:</label>
                    <input type="file" id="materialFile" required>

                    <button type="submit">Upload Material</button>
                </form>
                <div id="materialMessage" class="message"></div>

                <h3 class="subheading">Uploaded Materials</h3>
                <ul id="materialList">
                    <li>No learning materials uploaded yet.</li>
                </ul>
            </div>
        </section>

        <!-- Provide Feedback -->
        <section id="feedback">
            <h2>Provide Feedback</h2>
            <div class="content-card">
                <form id="feedbackForm" method="POST">
                    <label for="studentName">Student Name:</label>
                    <input type="text" id="studentName" placeholder="Enter student name" required>

                    <label for="feedbackText">Feedback:</label>
                    <textarea id="feedbackText" placeholder="Write feedback for the student" required></textarea>

                    <button type="submit">Send Feedback</button>
                </form>
                <div id="feedbackMessage" class="message"></div>

                <h3 class="subheading">Provided Feedback</h3>
                <ul id="feedbackList">
                    <li>No feedback provided yet.</li>
                </ul>
            </div>
        </section>

        <footer>
            &copy; 2026 Online Learning Management System
        </footer>
    </main>

    <script src="../assets/js/instructor-dashboard.js"></script>
</body>
</html>
