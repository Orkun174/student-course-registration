<?php
require "db.php";
require "functions.php";

$errors = [];
$old = ["first_name" => "", "last_name" => "", "email" => "", "phone" => "", "course_id" => 0];

// INSERT: register a new student to a course
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $old = getStudentInput();
    $errors = validateStudent($old, $pdo);

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO students (first_name, last_name, email, phone, course_id) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $old["first_name"],
                $old["last_name"],
                $old["email"],
                $old["phone"] !== "" ? $old["phone"] : null,
                $old["course_id"],
            ]);

            $newId = $pdo->lastInsertId();
            redirect("students.php?highlight=$newId", "{$old["first_name"]} {$old["last_name"]} was registered successfully.");
        } catch (PDOException $e) {
            // 23000 = the email is already in the table (UNIQUE)
            if ($e->getCode() == 23000) {
                $errors[] = "The email {$old["email"]} is already registered.";
            } else {
                throw $e;
            }
        }
    }
}

// Courses for the dropdown list
$courses = $pdo->query("SELECT course_id, course_code, course_name FROM courses ORDER BY course_code")->fetchAll();

// READ: students together with their course (JOIN)
$students = $pdo->query(
    "SELECT s.student_id, s.first_name, s.last_name, s.email, s.phone, s.registered_at,
            c.course_code, c.course_name, c.credits
     FROM students s
     INNER JOIN courses c ON s.course_id = c.course_id
     ORDER BY s.student_id DESC"
)->fetchAll();

$highlight = (int) ($_GET["highlight"] ?? 0);

$pageTitle  = "Students";
$activePage = "students";
include "header.php";
?>

<h1 class="h3 mb-4"><i class="bi bi-people me-2"></i>Students</h1>

<div class="row g-4">
    <!-- Register student form -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white fw-semibold">
                <i class="bi bi-person-plus me-2"></i>Register Student
            </div>
            <div class="card-body">
                <?php if (empty($courses)): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        There are no courses yet. Please <a href="courses.php" class="alert-link">add a course</a> first.
                    </div>
                <?php else: ?>
                    <?php showErrors($errors); ?>

                    <form method="post" action="students.php" class="needs-validation" novalidate>
                        <div class="row g-2">
                            <div class="col-sm-6 mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name"
                                       maxlength="50" value="<?= e($old["first_name"]) ?>" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-sm-6 mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name"
                                       maxlength="50" value="<?= e($old["last_name"]) ?>" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   maxlength="100" placeholder="name@example.com" value="<?= e($old["email"]) ?>" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone <small class="text-muted">(optional)</small></label>
                            <input type="tel" class="form-control" id="phone" name="phone"
                                   maxlength="20" placeholder="0532 123 4567" value="<?= e($old["phone"]) ?>">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="course_id" class="form-label">Course</label>
                            <select class="form-select" id="course_id" name="course_id" required>
                                <option value="">-- Select a course --</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course["course_id"] ?>" <?= $old["course_id"] == $course["course_id"] ? "selected" : "" ?>>
                                        <?= e($course["course_code"] . " - " . $course["course_name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-person-check me-1"></i>Register
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Student list -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">
                    <i class="bi bi-list-ul me-2"></i>Registered Students
                    <span class="badge bg-success ms-1"><?= count($students) ?></span>
                </span>
                <input type="search" id="tableSearch" class="form-control form-control-sm search-box" placeholder="Search students...">
            </div>
            <div class="table-responsive">
                <table id="dataTable" class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Course</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No students registered yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($students as $student): ?>
                            <tr class="<?= $student["student_id"] == $highlight ? "highlight-row" : "" ?>">
                                <td class="text-muted"><?= $student["student_id"] ?></td>
                                <td class="fw-semibold"><?= e($student["first_name"] . " " . $student["last_name"]) ?></td>
                                <td>
                                    <div><i class="bi bi-envelope me-1 text-muted"></i><?= e($student["email"]) ?></div>
                                    <?php if ($student["phone"]): ?>
                                        <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= e($student["phone"]) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= e($student["course_code"]) ?></span>
                                    <span class="badge bg-warning text-dark"><?= e($student["credits"]) ?> CR</span>
                                    <div class="small"><?= e($student["course_name"]) ?></div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="edit_student.php?id=<?= $student["student_id"] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="post" action="delete.php" class="d-inline"
                                          data-confirm="Delete <?= e($student["first_name"] . " " . $student["last_name"]) ?>? This cannot be undone.">
                                        <input type="hidden" name="type" value="student">
                                        <input type="hidden" name="id" value="<?= $student["student_id"] ?>">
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
