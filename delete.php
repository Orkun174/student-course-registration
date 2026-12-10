<?php
require "db.php";
require "functions.php";

// Deleting is only allowed with a POST request (the forms ask for confirmation first)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect("index.php", "Invalid request.", "danger");
}

$type = $_POST["type"] ?? "";
$id   = (int) ($_POST["id"] ?? 0);

if ($type === "student") {
    $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
    $stmt->execute([$id]);
    redirect("students.php", "Student was deleted successfully.");
}

if ($type === "course") {
    try {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
        $stmt->execute([$id]);
        redirect("courses.php", "Course was deleted successfully.");
    } catch (PDOException $e) {
        // The foreign key does not allow deleting a course that still has students
        redirect("courses.php", "This course cannot be deleted because students are registered to it.", "danger");
    }
}

redirect("index.php", "Invalid request.", "danger");
