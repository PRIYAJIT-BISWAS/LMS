const INSTRUCTOR_API = "../controllers/InstructorController.php";
const csrfToken = document.getElementById("csrf_token").value;

let dashboardData = {
    courses: [],
    quizzes: [],
    assignments: [],
    submissions: [],
    materials: [],
    feedbacks: []
};

function renderList(elementId, items, emptyText, formatter) {
    const list = document.getElementById(elementId);
    list.innerHTML = "";
    if (!items || items.length === 0) {
        list.innerHTML = `<li>${emptyText}</li>`;
        return;
    }
    items.forEach(item => {
        const li = document.createElement("li");
        formatter(li, item);
        list.appendChild(li);
    });
}

function updateUI() {
    // Summary cards
    document.getElementById("totalCourses").textContent = dashboardData.courses.length;
    document.getElementById("totalQuizzes").textContent = dashboardData.quizzes.length;
    document.getElementById("totalAssignments").textContent = dashboardData.assignments.length;

    const ungradedCount = dashboardData.submissions.filter(s => s.grade === "Not graded").length;
    document.getElementById("totalSubmissions").textContent = ungradedCount;

    // Courses
    renderList("courseList", dashboardData.courses, "No courses created yet.", (li, c) => {
        li.textContent = `${c.name} - ${c.description}`;
    });

    // Quizzes
    renderList("quizList", dashboardData.quizzes, "No quizzes created yet.", (li, q) => {
        li.textContent = `${q.name} - ${q.description}`;
    });

    // Assignments
    renderList("assignmentList", dashboardData.assignments, "No assignments created yet.", (li, a) => {
        li.textContent = `${a.name} - ${a.description}`;
    });

    // Materials (with download link)
    renderList("materialList", dashboardData.materials, "No learning materials uploaded yet.", (li, m) => {
        const link = document.createElement("a");
        link.href = `../${m.filePath}`;
        link.target = "_blank";
        link.textContent = `${m.name} (${m.fileName})`;
        li.appendChild(link);
    });

    // Feedback
    renderList("feedbackList", dashboardData.feedbacks, "No feedback provided yet.", (li, f) => {
        li.textContent = `${f.student}: ${f.feedback}`;
    });

    // Submissions Table
    const tbody = document.getElementById("submissionsTable");
    tbody.innerHTML = "";
    if (dashboardData.submissions.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4">No submissions available.</td></tr>`;
    } else {
        dashboardData.submissions.forEach(sub => {
            const tr = document.createElement("tr");

            const tdStudent = document.createElement("td");
            tdStudent.textContent = sub.student_name;

            const tdTitle = document.createElement("td");
            tdTitle.textContent = sub.assignment_title;

            const tdText = document.createElement("td");
            tdText.textContent = sub.submission_text;

            const tdGrade = document.createElement("td");
            const input = document.createElement("input");
            input.type = "text";
            input.value = sub.grade === "Not graded" ? "" : sub.grade;
            input.placeholder = "e.g. 90/100";
            input.style.width = "100px";
            input.style.marginRight = "8px";

            const btn = document.createElement("button");
            btn.type = "button";
            btn.textContent = "Save";
            btn.style.padding = "8px 12px";
            btn.addEventListener("click", () => saveGrade(sub.id, input.value.trim()));

            tdGrade.appendChild(input);
            tdGrade.appendChild(btn);

            tr.append(tdStudent, tdTitle, tdText, tdGrade);
            tbody.appendChild(tr);
        });
    }
}

async function loadInstructorData() {
    try {
        const res = await fetch(INSTRUCTOR_API);
        if (res.status === 401) {
            window.location.href = "login.php";
            return;
        }
        const json = await res.json();
        if (json.status === "success") {
            dashboardData = json.data;
            updateUI();
        }
    } catch (err) {
        console.error("Error loading instructor data:", err);
    }
}

async function sendJsonAction(payload, messageElId, formToReset) {
    const msgEl = document.getElementById(messageElId);
    const res = await fetch(INSTRUCTOR_API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ...payload, csrf_token: csrfToken })
    });
    const json = await res.json();
    msgEl.style.color = json.status === "success" ? "#219653" : "red";
    msgEl.textContent = json.message;

    if (json.status === "success") {
        dashboardData = json.data;
        updateUI();
        if (formToReset) formToReset.reset();
    }
}

// 1. Create Course
document.getElementById("courseForm").addEventListener("submit", function (e) {
    e.preventDefault();
    sendJsonAction({
        action: "create_course",
        name: document.getElementById("courseName").value.trim(),
        description: document.getElementById("courseDescription").value.trim()
    }, "courseMessage", this);
});

// 2. Create Quiz
document.getElementById("quizForm").addEventListener("submit", function (e) {
    e.preventDefault();
    sendJsonAction({
        action: "create_quiz",
        name: document.getElementById("quizName").value.trim(),
        description: document.getElementById("quizDescription").value.trim()
    }, "quizMessage", this);
});

// 3. Create Assignment
document.getElementById("assignmentForm").addEventListener("submit", function (e) {
    e.preventDefault();
    sendJsonAction({
        action: "create_assignment",
        name: document.getElementById("assignmentName").value.trim(),
        description: document.getElementById("assignmentDescription").value.trim()
    }, "assignmentMessage", this);
});

// 4. Save Grade
async function saveGrade(submissionId, grade) {
    if (!grade) {
        alert("Please enter a grade first.");
        return;
    }
    await sendJsonAction({
        action: "grade_submission",
        submission_id: submissionId,
        grade: grade
    }, "gradeMessage", null);
}

// 5. Upload Learning Material (FormData for $_FILES)
document.getElementById("materialForm").addEventListener("submit", async function (e) {
    e.preventDefault();
    const name = document.getElementById("materialName").value.trim();
    const fileInput = document.getElementById("materialFile");
    const msgEl = document.getElementById("materialMessage");

    if (!fileInput.files[0]) {
        alert("Please select a file.");
        return;
    }

    const formData = new FormData();
    formData.append("action", "upload_material");
    formData.append("csrf_token", csrfToken);
    formData.append("materialName", name);
    formData.append("materialFile", fileInput.files[0]);

    const res = await fetch(INSTRUCTOR_API, {
        method: "POST",
        body: formData
    });
    const json = await res.json();
    msgEl.style.color = json.status === "success" ? "#219653" : "red";
    msgEl.textContent = json.message;

    if (json.status === "success") {
        dashboardData = json.data;
        updateUI();
        this.reset();
    }
});

// 6. Provide Feedback
document.getElementById("feedbackForm").addEventListener("submit", function (e) {
    e.preventDefault();
    sendJsonAction({
        action: "provide_feedback",
        student: document.getElementById("studentName").value.trim(),
        feedback: document.getElementById("feedbackText").value.trim()
    }, "feedbackMessage", this);
});

// Initial load
loadInstructorData();
