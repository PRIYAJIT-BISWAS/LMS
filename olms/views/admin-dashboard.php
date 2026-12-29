<?php
session_start();

define('ALLOWED_ADMIN_EMAIL', 'admin@lms.edu');

// Lecture 09 & 12: Protect page & verify single authorized Admin account
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header("Location: login.php");
    exit;
}

if ($_SESSION['user_role'] !== 'admin' || strtolower($_SESSION['user_email'] ?? '') !== ALLOWED_ADMIN_EMAIL) {
    http_response_code(403);
    die("403 Forbidden: Access restricted strictly to the authorized System Administrator.");
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$adminName = htmlspecialchars($_SESSION['user_name']);
$cookieAdminEmail = isset($_COOKIE['last_admin_email']) ? htmlspecialchars($_COOKIE['last_admin_email']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LMS</title>
    <link rel="stylesheet" href="../assets/admin-dashboard.css">
</head>
<body>
    <input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <!-- Sidebar -->
    <aside class="sidebar">
        <h2>My LMS</h2>
        <div class="user-info">
            <h3 id="adminName"><?php echo $adminName; ?></h3>
            <p>Administrator Account</p>
        </div>

        <nav>
            <a href="#overview">Dashboard</a>
            <a href="#courses">Manage Courses</a>
            <a href="#users">Manage Users</a>
            <a href="#reports">View System Reports</a>
            <a href="#settings">Manage System Settings</a>
        </nav>

        <button id="logoutBtn" class="logout-btn" onclick="window.location.href='../logout.php'">Logout</button>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header>
            <h1>Admin Dashboard</h1>
            <p>Welcome to the LMS Administration Portal, <?php echo $adminName; ?>!</p>
        </header>

        <!-- Overview -->
        <section id="overview">
            <h2>Overview</h2>
            <div class="summary-cards">
                <div class="summary-card">
                    <h3>Total Courses</h3>
                    <p id="courseCount">0</p>
                </div>
                <div class="summary-card">
                    <h3>Total Users</h3>
                    <p id="userCount">0</p>
                </div>
                <div class="summary-card">
                    <h3>System Reports</h3>
                    <p id="reportCount">1</p>
                </div>
                <div class="summary-card">
                    <h3>System Settings</h3>
                    <p>Active</p>
                </div>
            </div>
        </section>

        <!-- Manage Courses -->
        <section id="courses">
            <h2>Manage Courses</h2>
            <div class="content-card">
                <table>
                    <thead>
                        <tr>
                            <th>Course ID</th>
                            <th>Course Name</th>
                            <th>Instructor</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="courseTable">
                        <tr>
                            <td colspan="5">No courses available.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Manage Users -->
        <section id="users">
            <h2>Manage Users</h2>
            <div class="content-card">
                <table>
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="userTable">
                        <tr>
                            <td colspan="4">No users available.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- View System Reports -->
        <section id="reports">
            <h2>View System Reports</h2>
            <div class="content-card">
                <h3 style="margin-bottom:10px; color:#26345c;">System Summary</h3>
                <p id="reportText" style="margin-bottom:18px;">Loading system report...</p>

                <h3 style="margin-bottom:10px; color:#26345c;">Recent Authentication Logs (logs/auth_log.txt)</h3>
                <pre id="systemLogBox" style="background:#f4f6fb; padding:14px; border-radius:6px; font-size:13px; overflow-x:auto; line-height:1.6;">Loading logs...</pre>
            </div>
        </section>

        <!-- Manage System Settings -->
        <section id="settings">
            <h2>Manage System Settings</h2>
            <div class="content-card">
                <form id="settingsForm" method="POST">
                    <label for="systemName">System Name:</label>
                    <input type="text" id="systemName" value="Online Learning Management System" required>

                    <label for="adminEmail">Admin Email:</label>
                    <input type="email" id="adminEmail" placeholder="Enter admin contact email" value="<?php echo $cookieAdminEmail; ?>" required>

                    <button type="submit">Save Settings</button>
                </form>
                <div id="settingsMessage" class="message"></div>
            </div>
        </section>

        <footer>
            &copy; 2026 Online Learning Management System
        </footer>
    </main>

    <script src="../assets/js/admin-dashboard.js"></script>
</body>
</html>
