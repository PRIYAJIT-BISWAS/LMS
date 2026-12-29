const API_URL = "../controllers/AuthController.php";

// ================= REGISTRATION LOGIC =================
const registerForm = document.getElementById("registerForm");

if (registerForm) {
    const emailInput = document.getElementById("email");
    const emailStatus = document.getElementById("emailStatus");

    // Live AJAX Email Availability Check (onblur)
    emailInput.addEventListener("blur", async function () {
        const email = emailInput.value.trim();
        emailStatus.textContent = "";
        if (!email) return;

        try {
            const response = await fetch(API_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "check_email",
                    csrf_token: document.getElementById("csrf_token").value,
                    email: email
                })
            });

            const data = await response.json();
            emailStatus.style.color = data.available ? "green" : "red";
            emailStatus.textContent = data.message;
        } catch (err) {
            console.error("Email check error:", err);
        }
    });

    // Form Submit via AJAX
    registerForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const name = document.getElementById("name").value.trim();
        const email = emailInput.value.trim();
        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirmPassword").value;
        const selectedRole = document.querySelector('input[name="role"]:checked');

        const roleError = document.getElementById("roleError");
        const message = document.getElementById("message");

        roleError.textContent = "";
        message.textContent = "";

        if (!selectedRole) {
            roleError.textContent = "Please select your role.";
            return;
        }

        if (password.length < 6) {
            message.style.color = "red";
            message.textContent = "Password must be at least 6 characters.";
            return;
        }

        if (password !== confirmPassword) {
            message.style.color = "red";
            message.textContent = "Passwords do not match!";
            return;
        }

        try {
            const response = await fetch(API_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "register",
                    csrf_token: document.getElementById("csrf_token").value,
                    name: name,
                    email: email,
                    password: password,
                    confirmPassword: confirmPassword,
                    role: selectedRole.value
                })
            });

            const data = await response.json();
            message.style.color = data.status === "success" ? "green" : "red";
            message.textContent = data.message;

            if (data.status === "success") {
                setTimeout(() => {
                    window.location.replace(data.redirect);
                }, 1000);
            }
        } catch (err) {
            message.style.color = "red";
            message.textContent = "Server error. Please try again.";
        }
    });
}

// ================= LOGIN LOGIC =================
const loginForm = document.getElementById("loginForm");

if (loginForm) {
    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;
        const remember = document.getElementById("rememberMe").checked;
        const message = document.getElementById("errorMessage");

        message.textContent = "";

        try {
            const response = await fetch(API_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "login",
                    csrf_token: document.getElementById("csrf_token").value,
                    email: email,
                    password: password,
                    remember: remember
                })
            });

            const data = await response.json();
            message.style.color = data.status === "success" ? "green" : "red";
            message.textContent = data.message;

            if (data.status === "success") {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 500);
            }
        } catch (err) {
            message.style.color = "red";
            message.textContent = "Server error. Please try again.";
        }
    });
}
