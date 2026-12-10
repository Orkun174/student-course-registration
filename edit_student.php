<?php
require "db.php";
require "functions.php";

$id = (int) ($_GET["id"] ?? 0);

// Load the student we want to edit
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    redirect("students.php", "Student not found.", "danger");
}

$errors = [];

// UPDATE: save the new information / new course
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = getStudentInput();
    $errors = validateStudent($data, $pdo);

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE students
                 SET first_name = ?, last_name = ?, email = ?, phone = ?, course_id = ?
                 WHERE student_id = ?"
            );
            $stmt->execute([
                $data["first_name"],
                $data["last_name"],
                $data["email"],
                $data["phone"] !== "" ? $data["phone"] : null,
                $data["course_id"],
                $id,
            ]);

            redirect("students.php?highlight=$id", "{$data["first_name"]} {$data["last_name"]}'s information was updated.");
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "The email {$data["email"]} is used by another student.";
            } else {
                throw $e;
            }
        }
    }

    // Keep what the user typed if there was an error
    $student = array_merge($student, $data);
}

// Courses for the dropdown list
$courses = $pdo->query("SELECT course_id, course_code, course_name FROM courses ORDER BY course_code")->fetchAll();

$pageTitle  = "Edit Student";
$activePage = "students";
include "header.php";
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="students.php">Students</a></li>
        <li class="breadcrumb-item active" aria-current="page">Edit Student #<?= $id ?></li>
    </ol>
</nav>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-warning fw-semibold">
                <i class="bi bi-pencil-square me-2"></i>Edit Student
            </div>
            <div class="card-body">
                <?php showErrors($errors); ?>

                <form method="post" action="edit_student.php?id=<?= $id ?>" class="needs-validation" novalidate
                      data-confirm="Save the changes to this student?">
                    <div class="row g-2">
                        <div class="col-sm-6 mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name"
                                   maxlength="50" value="<?= e($student["first_name"]) ?>" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name"
                                   maxlength="50" value="<?= e($student["last_name"]) ?>" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                               maxlength="100" value="<?= e($student["email"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone <small class="text-muted">(optional)</small></label>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               maxlength="20" value="<?= e($student["phone"]) ?>">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-4">
                        <label for="course_id" class="form-label">Enrolled Course</label>
                        <select class="form-select" id="course_id" name="course_id" required>
                            <option value="">-- Select a course --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= $course["course_id"] ?>" <?= $student["course_id"] == $course["course_id"] ? "selected" : "" ?>>
                                    <?= e($course["course_code"] . " - " . $course["course_name"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning flex-grow-1">
                            <i class="bi bi-check2-circle me-1"></i>Update Student
                        </button>
                        <a href="students.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
