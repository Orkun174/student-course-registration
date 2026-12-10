<?php
require "db.php";
require "functions.php";

// Statistics for the dashboard cards
$totalCourses  = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalCredits  = $pdo->query("SELECT COALESCE(SUM(credits), 0) FROM courses")->fetchColumn();

// Number of students in each course (LEFT JOIN keeps courses with 0 students)
$courseStats = $pdo->query(
    "SELECT c.course_id, c.course_code, c.course_name, COUNT(s.student_id) AS student_count
     FROM courses c
     LEFT JOIN students s ON s.course_id = c.course_id
     GROUP BY c.course_id, c.course_code, c.course_name
     ORDER BY student_count DESC, c.course_code"
)->fetchAll();

// Last 5 registrations (INNER JOIN to show the course of each student)
$recentStudents = $pdo->query(
    "SELECT s.first_name, s.last_name, s.email, s.registered_at, c.course_code, c.course_name
     FROM students s
     INNER JOIN courses c ON s.course_id = c.course_id
     ORDER BY s.registered_at DESC, s.student_id DESC
     LIMIT 5"
)->fetchAll();

$pageTitle  = "Dashboard";
$activePage = "dashboard";
include "header.php";
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0">Dashboard</h1>
        <p class="text-muted mb-0">Overview of courses and student registrations</p>
    </div>
    <div class="d-flex gap-2">
        <a href="courses.php" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>New Course</a>
        <a href="students.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Register Student</a>
    </div>
</div>

<!-- Statistic cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-1">Total Courses</p>
                    <h2 class="mb-0"><?= $totalCourses ?></h2>
                </div>
                <i class="bi bi-journal-bookmark-fill stat-icon text-primary"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-1">Registered Students</p>
                    <h2 class="mb-0"><?= $totalStudents ?></h2>
                </div>
                <i class="bi bi-people-fill stat-icon text-success"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-1">Total Credits Offered</p>
                    <h2 class="mb-0"><?= $totalCredits ?></h2>
                </div>
                <i class="bi bi-award-fill stat-icon text-warning"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Students per course -->
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-bar-chart-fill me-2 text-primary"></i>Students per Course
            </div>
            <ul class="list-group list-group-flush">
                <?php if (empty($courseStats)): ?>
                    <li class="list-group-item text-muted">No courses yet.</li>
                <?php endif; ?>
                <?php foreach ($courseStats as $course): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-primary-subtle text-primary-emphasis me-2"><?= e($course["course_code"]) ?></span>
                            <?= e($course["course_name"]) ?>
                        </div>
                        <span class="badge rounded-pill <?= $course["student_count"] > 0 ? "bg-success" : "bg-secondary" ?>">
                            <?= $course["student_count"] ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Recent registrations -->
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-clock-history me-2 text-primary"></i>Recent Registrations
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentStudents)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No students registered yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($recentStudents as $student): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($student["first_name"] . " " . $student["last_name"]) ?></div>
                                    <small class="text-muted"><?= e($student["email"]) ?></small>
                                </td>
                                <td><span class="badge bg-info-subtle text-info-emphasis"><?= e($student["course_code"]) ?></span> <?= e($student["course_name"]) ?></td>
                                <td class="text-nowrap"><?= date("d.m.Y", strtotime($student["registered_at"])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
