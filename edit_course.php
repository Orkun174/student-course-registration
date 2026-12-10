<?php
require "db.php";
require "functions.php";

$id = (int) ($_GET["id"] ?? 0);

// Load the course we want to edit
$stmt = $pdo->prepare("SELECT * FROM courses WHERE course_id = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    redirect("courses.php", "Course not found.", "danger");
}

$errors = [];

// UPDATE: save the changes
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = getCourseInput();
    $errors = validateCourse($data);

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE courses
                 SET course_code = ?, course_name = ?, instructor = ?, credits = ?
                 WHERE course_id = ?"
            );
            $stmt->execute([$data["course_code"], $data["course_name"], $data["instructor"], (int) $data["credits"], $id]);

            redirect("courses.php?highlight=$id", "Course \"{$data["course_name"]}\" was updated successfully.");
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "Another course already uses the code {$data["course_code"]}.";
            } else {
                throw $e;
            }
        }
    }

    // Keep what the user typed if there was an error
    $course = array_merge($course, $data);
}

$pageTitle  = "Edit Course";
$activePage = "courses";
include "header.php";
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="courses.php">Courses</a></li>
        <li class="breadcrumb-item active" aria-current="page">Edit <?= e($course["course_code"]) ?></li>
    </ol>
</nav>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-warning fw-semibold">
                <i class="bi bi-pencil-square me-2"></i>Edit Course
            </div>
            <div class="card-body">
                <?php showErrors($errors); ?>

                <form method="post" action="edit_course.php?id=<?= $id ?>" class="needs-validation" novalidate
                      data-confirm="Save the changes to this course?">
                    <div class="mb-3">
                        <label for="course_code" class="form-label">Course Code</label>
                        <input type="text" class="form-control text-uppercase" id="course_code" name="course_code"
                               maxlength="10" value="<?= e($course["course_code"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="course_name" class="form-label">Course Name</label>
                        <input type="text" class="form-control" id="course_name" name="course_name"
                               maxlength="100" value="<?= e($course["course_name"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="instructor" class="form-label">Instructor</label>
                        <input type="text" class="form-control" id="instructor" name="instructor"
                               maxlength="100" value="<?= e($course["instructor"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-4">
                        <label for="credits" class="form-label">Credits</label>
                        <input type="number" class="form-control" id="credits" name="credits"
                               min="1" step="1" value="<?= e($course["credits"]) ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning flex-grow-1">
                            <i class="bi bi-check2-circle me-1"></i>Update Course
                        </button>
                        <a href="courses.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
