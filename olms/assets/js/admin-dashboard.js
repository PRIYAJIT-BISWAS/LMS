const ADMIN_API = "../controllers/AdminController.php";
const csrfToken = document.getElementById("csrf_token").value;

function renderDashboard(data) {
    const users = data.users || [];
    const courses = data.courses || [];

    // Update Summary Cards
    document.getElementById("userCount").textContent = users.length;
    document.getElementById("courseCount").textContent = courses.length;

    // Render Users Table safely with textContent (XSS-safe)
    const userTable = document.getElementById("userTable");
    userTable.innerHTML = "";

    if (users.length === 0) {
        userTable.innerHTML = '<tr><td colspan="4">No users available.</td></tr>';
    } else {
        users.forEach(user => {
            const row = document.createElement("tr");

            const nameCell = document.createElement("td");
            const emailCell = document.createElement("td");
            const roleCell = document.createElement("td");
            const actionCell = document.createElement("td");

            nameCell.textContent = user.name;
            emailCell.textContent = user.email;
            roleCell.textContent = user.role;

            const delBtn = document.createElement("button");
            delBtn.type = "button";
            delBtn.textContent = "Delete";
            delBtn.style.backgroundColor = "#e74c3c";
            delBtn.style.color = "white";
            delBtn.style.border = "none";
            delBtn.style.padding = "6px 12px";
            delBtn.style.borderRadius = "4px";
            delBtn.style.cursor = "pointer";
            delBtn.addEventListener("click", () => deleteUser(user.id, user.name));

            actionCell.appendChild(delBtn);
            row.append(nameCell, emailCell, roleCell, actionCell);
            userTable.appendChild(row);
        });
    }

    // Render Courses Table
    const courseTable = document.getElementById("courseTable");
    courseTable.innerHTML = "";

    if (courses.length === 0) {
        courseTable.innerHTML = '<tr><td colspan="5">No courses available.</td></tr>';
    } else {
        courses.forEach((course, index) => {
            const row = document.createElement("tr");

            const idCell = document.createElement("td");
            const nameCell = document.createElement("td");
            const instCell = document.createElement("td");
            const statusCell = document.createElement("td");
            const actionCell = document.createElement("td");

            idCell.textContent = index + 1;
            nameCell.textContent = course.name;
            instCell.textContent = course.instructor || "Not assigned";
            statusCell.textContent = "Available";

            const delBtn = document.createElement("button");
            delBtn.type = "button";
            delBtn.textContent = "Remove";
            delBtn.style.backgroundColor = "#e74c3c";
            delBtn.style.color = "white";
            delBtn.style.border = "none";
            delBtn.style.padding = "6px 12px";
            delBtn.style.borderRadius = "4px";
            delBtn.style.cursor = "pointer";
            delBtn.addEventListener("click", () => deleteCourse(course.id, course.name));

            actionCell.appendChild(delBtn);
            row.append(idCell, nameCell, instCell, statusCell, actionCell);
            courseTable.appendChild(row);
        });
    }

    // System Report & File Logs
    document.getElementById("reportText").textContent =
        "Total Registered Users: " + users.length +
        " | Total Active Courses: " + courses.length;

    document.getElementById("systemLogBox").textContent = data.recentLogs || "No logs found.";

    // Populate Settings Form
    if (data.settings) {
        document.getElementById("systemName").value = data.settings.system_name;
        document.getElementById("adminEmail").value = data.settings.admin_email;
    }
}

async function loadAdminData() {
    try {
        const res = await fetch(ADMIN_API);
        if (res.status === 401) {
            window.location.href = "login.php";
            return;
        }
        const json = await res.json();
        if (json.status === "success") {
            renderDashboard(json.data);
        }
    } catch (err) {
        console.error("Failed to load admin data:", err);
    }
}

// Save System Settings (AJAX POST)
document.getElementById("settingsForm").addEventListener("submit", async function (event) {
    event.preventDefault();

    const systemName = document.getElementById("systemName").value.trim();
    const adminEmail = document.getElementById("adminEmail").value.trim();
    const msgEl = document.getElementById("settingsMessage");

    const res = await fetch(ADMIN_API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            action: "save_settings",
            csrf_token: csrfToken,
            systemName: systemName,
            adminEmail: adminEmail
        })
    });

    const json = await res.json();
    msgEl.style.color = json.status === "success" ? "#219653" : "red";
    msgEl.textContent = json.message;

    if (json.status === "success") {
        renderDashboard(json.data);
    }
});

// Delete User
async function deleteUser(userId, userName) {
    if (!confirm(`Delete user "${userName}"?`)) return;

    const res = await fetch(ADMIN_API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            action: "delete_user",
            csrf_token: csrfToken,
            userId: userId
        })
    });
    const json = await res.json();
    alert(json.message);
    if (json.status === "success") {
        renderDashboard(json.data);
    }
}

// Delete Course
async function deleteCourse(courseId, courseName) {
    if (!confirm(`Remove course "${courseName}"?`)) return;

    const res = await fetch(ADMIN_API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            action: "delete_course",
            csrf_token: csrfToken,
            courseId: courseId
        })
    });
    const json = await res.json();
    alert(json.message);
    if (json.status === "success") {
        renderDashboard(json.data);
    }
}

// Initial Load
loadAdminData();
