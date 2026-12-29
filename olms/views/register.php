<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Form</title>
    <link rel="stylesheet" href="../assets/register.css">
</head>
<body>
    <div class="register-container">
        <h1>Register</h1>
        <p class="subtitle">Create your LMS account</p>

        <form id="registerForm" method="POST" novalidate>
            <input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" placeholder="Enter your full name" required>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>
            <div id="emailStatus" class="error"></div>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" placeholder="Create a password (min 6 chars)" required>

            <label for="confirmPassword">Confirm Password:</label>
            <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm your password" required>

            <label>Who are you?</label>
            <div class="role-selection">
                <label>
                    <input type="radio" name="role" value="student"> Student
                </label>
                <label>
                    <input type="radio" name="role" value="teacher"> Teacher
                </label>
                <label>
                    <input type="radio" name="role" value="admin"> Admin
                </label>
            </div>
            <div id="roleError" class="error"></div>

            <button type="submit">Register</button>
            <div id="message" class="message"></div>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login Here</a>
        </div>
    </div>

    <script src="../assets/js/auth.js"></script>
</body>
</html>
