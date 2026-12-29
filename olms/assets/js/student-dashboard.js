const STUDENT_API = "../controllers/StudentController.php";
const csrfToken = document.getElementById("csrf_token").value;

let studentData = {
    courses: [],
    assignment: "",
    quizScore: null,
    notifications: []
};

// Render Dashboard UI from Server JSON
function updateDashboard() {
    document.getElementById("courseCount").textContent = studentData.courses.length;
    document.getElementById("assignmentCount").textContent = studentData.assignment ? 1 : 0;
    document.getElementById("quizCount").textContent = studentData.quizScore !== null ? 1 : 0;

    let progress = studentData.courses.length > 0 ? 25 : 0;
    if (studentData.assignment) progress += 25;
    if (studentData.quizScore !== null) progress += 50;

    document.getElementById("progressSummary").textContent = progress + "%";
    document.getElementById("progressBar").style.width = progress + "%";
    document.getElementById("progressText").textContent = progress + "% completed";

    // Enrolled courses
    const courseList = document.getElementById("enrolledCourses");
    courseList.innerHTML = "";
    if (studentData.courses.length === 0) {
        courseList.innerHTML = "<li>You have not enrolled in any courses yet.</li>";
    } else {
        studentData.courses.forEach(course => {
            const li = document.createElement("li");
            li.textContent = course;
            courseList.appendChild(li);
        });
    }

    // Update enroll buttons
    document.querySelectorAll(".enroll-btn").forEach(button => {
        const enrolled = studentData.courses.includes(button.dataset.course);
        button.disabled = enrolled;
        button.textContent = enrolled ? "Enrolled" : "Enroll in Course";
    });

    // Notifications
    const notificationList = document.getElementById("notificationList");
    notificationList.innerHTML = "";
    studentData.notifications.forEach(note => {
        const li = document.createElement("li");
        li.textContent = note;
        notificationList.appendChild(li);
    });

    // Grades table
    const gradesTable = document.getElementById("gradesTable");
    if (studentData.quizScore === null) {
        gradesTable.innerHTML = `
            <tr>
                <td>Web Development</td>
                <td>HTML Quiz</td>
                <td>Not graded</td>
            </tr>`;
    } else {
        gradesTable.innerHTML = `
            <tr>
                <td>Web Development</td>
                <td>HTML Quiz</td>
                <td>${studentData.quizScore}/100</td>
            </tr>`;
        // Lock quiz if already attempted
        document.querySelectorAll('input[name="answer"]').forEach(input => input.disabled = true);
        const quizBtn = document.querySelector('#quizForm button[type="submit"]');
        if (quizBtn) quizBtn.disabled = true;
        document.getElementById("quizResult").textContent =
            "You already completed this quiz. Your score is " + studentData.quizScore + "/100.";
    }
}

// Fetch initial data from MySQL on page load
async function loadStudentData() {
    try {
        const res = await fetch(STUDENT_API);
        if (res.status === 401) {
            window.location.href = "login.php";
            return;
        }
        const json = await res.json();
        if (json.status === "success") {
            studentData = json.data;
            updateDashboard();
        }
    } catch (err) {
        console.error("Failed to load student data:", err);
    }
}

// Enroll in Course (AJAX POST)
document.querySelectorAll(".enroll-btn").forEach(button => {
    button.addEventListener("click", async function () {
        const courseName = button.dataset.course;
        const res = await fetch(STUDENT_API, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "enroll",
                csrf_token: csrfToken,
                course: courseName
            })
        });
        const json = await res.json();
        if (json.status === "success") {
            studentData = json.data;
            updateDashboard();
            alert(json.message);
        } else {
            alert(json.message);
        }
    });
});

// Submit Assignment (AJAX POST)
document.getElementById("assignmentForm").addEventListener("submit", async function (event) {
    event.preventDefault();
    const textEl = document.getElementById("assignmentText");
    const msgEl = document.getElementById("assignmentMessage");
    const submission = textEl.value.trim();

    if (!submission) return;

    const res = await fetch(STUDENT_API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            action: "submit_assignment",
            csrf_token: csrfToken,
            submission: submission
        })
    });
    const json = await res.json();
    msgEl.style.color = json.status === "success" ? "green" : "red";
    msgEl.textContent = json.message;

    if (json.status === "success") {
        studentData = json.data;
        updateDashboard();
        this.reset();
    }
});

// Submit Quiz (AJAX POST)
document.getElementById("quizForm").addEventListener("submit", async function (event) {
    event.preventDefault();
    const answer = document.querySelector('input[name="answer"]:checked');
    const quizResult = document.getElementById("quizResult");

    if (!answer) {
        quizResult.style.color = "red";
        quizResult.textContent = "Please select an answer!";
        return;
    }

    const res = await fetch(STUDENT_API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            action: "submit_quiz",
            csrf_token: csrfToken,
            answer: answer.value
        })
    });
    const json = await res.json();
    quizResult.style.color = json.status === "success" ? "green" : "red";
    quizResult.textContent = json.message;

    if (json.status === "success") {
        studentData = json.data;
        updateDashboard();
    }
});

// Initialize on load
loadStudentData();
