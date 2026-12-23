<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT course_id, title, image_file FROM courses WHERE course_id = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM courses WHERE course_id = :id');
        $del->execute(['id' => $id]);
        deleteImage($record['image_file']);
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This course could not be deleted (it may still have linked resources).';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course | EduSphere</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-content">
            <a class="logo" href="index.php">Edu<span>Sphere</span></a>
            <nav aria-label="Main navigation">
                <ul class="nav-links">
                    <li><a href="index.php">← Back to Courses</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container" style="padding: 40px 0;">
        <div class="side-card" style="max-width: 550px; margin: 0 auto;">
            <h2>Delete Course</h2>

            <?php if ($error): ?>
                <p style="color: #dc2626; font-weight: bold;"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <p>Are you sure you want to delete <strong><?= htmlspecialchars($record['title']) ?></strong>?</p>

            <form method="post" style="display: flex; gap: 12px; align-items: center; margin-top: 18px;">
                <button type="submit" class="primary-button" style="background-color: #dc2626; border: none; cursor: pointer;">Yes, delete</button>
                <a href="index.php">Cancel</a>
            </form>
        </div>
    </main>
</body>
</html>