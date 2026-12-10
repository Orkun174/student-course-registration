<?php
require "db.php";
require "functions.php";

$errors = [];
$old = ["course_code" => "", "course_name" => "", "instructor" => "", "credits" => ""];

// INSERT: add a new course
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $old = getCourseInput();
    $errors = validateCourse($old);

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO courses (course_code, course_name, instructor, credits) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$old["course_code"], $old["course_name"], $old["instructor"], (int) $old["credits"]]);

            $newId = $pdo->lastInsertId();
            redirect("courses.php?highlight=$newId", "Course \"{$old["course_name"]}\" was added successfully.");
        } catch (PDOException $e) {
            // 23000 = duplicate value for a UNIQUE column
            if ($e->getCode() == 23000) {
                $errors[] = "A course with the code {$old["course_code"]} already exists.";
            } else {
                throw $e;
            }
        }
    }
}

// READ: all courses with the number of registered students (JOIN)
$courses = $pdo->query(
    "SELECT c.course_id, c.course_code, c.course_name, c.instructor, c.credits,
            COUNT(s.student_id) AS student_count
     FROM courses c
     LEFT JOIN students s ON s.course_id = c.course_id
     GROUP BY c.course_id, c.course_code, c.course_name, c.instructor, c.credits
     ORDER BY c.course_code"
)->fetchAll();

$highlight = (int) ($_GET["highlight"] ?? 0);

$pageTitle  = "Courses";
$activePage = "courses";
include "header.php";
?>

<h1 class="h3 mb-4"><i class="bi bi-journal-bookmark me-2"></i>Courses</h1>

<div class="row g-4">
    <!-- Add course form -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white fw-semibold">
                <i class="bi bi-plus-circle me-2"></i>Add New Course
            </div>
            <div class="card-body">
                <?php showErrors($errors); ?>

                <form method="post" action="courses.php" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="course_code" class="form-label">Course Code</label>
                        <input type="text" class="form-control text-uppercase" id="course_code" name="course_code"
                               maxlength="10" placeholder="e.g. CS101" value="<?= e($old["course_code"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="course_name" class="form-label">Course Name</label>
                        <input type="text" class="form-control" id="course_name" name="course_name"
                               maxlength="100" placeholder="e.g. Introduction to Programming" value="<?= e($old["course_name"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="instructor" class="form-label">Instructor</label>
                        <input type="text" class="form-control" id="instructor" name="instructor"
                               maxlength="100" placeholder="e.g. Dr. Ayse Yilmaz" value="<?= e($old["instructor"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="credits" class="form-label">Credits</label>
                        <input type="number" class="form-control" id="credits" name="credits"
                               min="1" step="1" placeholder="e.g. 3" value="<?= e($old["credits"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>Add Course
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Course list -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">
                    <i class="bi bi-list-ul me-2"></i>All Courses
                    <span class="badge bg-primary ms-1"><?= count($courses) ?></span>
                </span>
                <input type="search" id="tableSearch" class="form-control form-control-sm search-box" placeholder="Search courses...">
            </div>
            <div class="table-responsive">
                <table id="dataTable" class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Code</th>
                            <th>Course Name</th>
                            <th>Instructor</th>
                            <th class="text-center">Credits</th>
                            <th class="text-center">Students</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($courses)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No courses yet. Add the first one!</td></tr>
                        <?php endif; ?>
                        <?php foreach ($courses as $course): ?>
                            <tr class="<?= $course["course_id"] == $highlight ? "highlight-row" : "" ?>">
                                <td><span class="badge bg-primary"><?= e($course["course_code"]) ?></span></td>
                                <td><?= e($course["course_name"]) ?></td>
                                <td><?= e($course["instructor"]) ?></td>
                                <td class="text-center"><span class="badge bg-warning text-dark"><?= e($course["credits"]) ?> CR</span></td>
                                <td class="text-center">
                                    <span class="badge rounded-pill <?= $course["student_count"] > 0 ? "bg-success" : "bg-secondary" ?>">
                                        <?= $course["student_count"] ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="edit_course.php?id=<?= $course["course_id"] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="post" action="delete.php" class="d-inline"
                                          data-confirm="Delete the course <?= e($course["course_code"]) ?>? This cannot be undone.">
                                        <input type="hidden" name="type" value="course">
                                        <input type="hidden" name="id" value="<?= $course["course_id"] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
