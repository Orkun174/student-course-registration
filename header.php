<?php
// Every page sets $pageTitle and $activePage before including this file
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Course Registration System</title>

    <!-- Bootstrap 5 + Bootstrap Icons (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-mortarboard-fill me-2"></i>UniReg
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === "dashboard" ? "active" : "" ?>" href="index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === "courses" ? "active" : "" ?>" href="courses.php">
                        <i class="bi bi-journal-bookmark me-1"></i>Courses
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === "students" ? "active" : "" ?>" href="students.php">
                        <i class="bi bi-people me-1"></i>Students
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">

<?php if (isset($_SESSION["flash"])): ?>
    <div class="alert alert-<?= e($_SESSION["flash"]["type"]) ?> alert-dismissible fade show auto-dismiss" role="alert">
        <i class="bi <?= $_SESSION["flash"]["type"] === "success" ? "bi-check-circle-fill" : "bi-x-circle-fill" ?> me-2"></i>
        <?= e($_SESSION["flash"]["message"]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION["flash"]); ?>
<?php endif; ?>
