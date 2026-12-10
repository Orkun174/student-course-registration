<?php
// Helper functions used by all pages

// Escape text before printing it in HTML (prevents XSS)
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// Save a message in the session and go to another page
function redirect($url, $message, $type = "success")
{
    $_SESSION["flash"] = ["message" => $message, "type" => $type];
    header("Location: $url");
    exit;
}

// Print a list of error messages as a Bootstrap alert
function showErrors($errors)
{
    if (empty($errors)) {
        return;
    }
    echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>';
    echo '<strong>Please fix the following:</strong><ul class="mb-0 mt-2">';
    foreach ($errors as $error) {
        echo "<li>" . e($error) . "</li>";
    }
    echo "</ul></div>";
}

// ---------- Courses ----------

function getCourseInput()
{
    return [
        "course_code" => strtoupper(trim($_POST["course_code"] ?? "")),
        "course_name" => trim($_POST["course_name"] ?? ""),
        "instructor"  => trim($_POST["instructor"] ?? ""),
        "credits"     => trim($_POST["credits"] ?? ""),
    ];
}

function validateCourse($data)
{
    $errors = [];

    if ($data["course_code"] === "") {
        $errors[] = "Course code is required.";
    } elseif (strlen($data["course_code"]) > 10) {
        $errors[] = "Course code can be at most 10 characters.";
    }
    if ($data["course_name"] === "") {
        $errors[] = "Course name is required.";
    }
    if ($data["instructor"] === "") {
        $errors[] = "Instructor name is required.";
    }
    if (!ctype_digit($data["credits"]) || (int) $data["credits"] <= 0) {
        $errors[] = "Credits must be a positive whole number.";
    }

    return $errors;
}

// ---------- Students ----------

function getStudentInput()
{
    return [
        "first_name" => trim($_POST["first_name"] ?? ""),
        "last_name"  => trim($_POST["last_name"] ?? ""),
        "email"      => strtolower(trim($_POST["email"] ?? "")),
        "phone"      => trim($_POST["phone"] ?? ""),
        "course_id"  => (int) ($_POST["course_id"] ?? 0),
    ];
}

function validateStudent($data, $pdo)
{
    $errors = [];

    if ($data["first_name"] === "") {
        $errors[] = "First name is required.";
    }
    if ($data["last_name"] === "") {
        $errors[] = "Last name is required.";
    }
    if (!filter_var($data["email"], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if ($data["phone"] !== "" && !preg_match('/^[0-9 +()-]{7,20}$/', $data["phone"])) {
        $errors[] = "Phone number may only contain digits, spaces and + ( ) -.";
    }

    // Make sure the selected course really exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE course_id = ?");
    $stmt->execute([$data["course_id"]]);
    if ($stmt->fetchColumn() == 0) {
        $errors[] = "Please select a valid course.";
    }

    return $errors;
}
