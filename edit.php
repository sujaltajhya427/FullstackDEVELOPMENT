<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM courses WHERE course_id = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$validCategoryIds = array_column($categories, 'category_id');
$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

$errors = [];
$category_id = $record['category_id'];
$title = $record['title'];
$description = $record['description'];
$image_url = $record['image_url'];
$image_alt = $record['image_alt'];
$course_link = $record['course_link'];
$course_level = $record['course_level'];
$duration_weeks = $record['duration_weeks'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $image_alt = trim($_POST['image_alt'] ?? '');
    $course_link = trim($_POST['course_link'] ?? '');
    $course_level = trim($_POST['course_level'] ?? '');
    $duration_weeks = filter_var($_POST['duration_weeks'] ?? '', FILTER_VALIDATE_INT);

    if ($category_id === false || !in_array($category_id, $validCategoryIds)) {
        $errors[] = 'Please select a valid category.';
    }
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must be 150 characters or fewer.';
    }
    if ($description === '') {
        $errors[] = 'Description is required.';
    }
    if ($image_url !== '' && (mb_strlen($image_url) > 500 || !filter_var($image_url, FILTER_VALIDATE_URL))) {
        $errors[] = 'Image URL must be a valid URL (max 500 characters).';
    }
    $hasFile = ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($image_url === '' && !$hasFile && empty($record['image_file'])) {
        $errors[] = 'Upload an image or enter an image URL.';
    }
    if ($image_alt === '' || mb_strlen($image_alt) > 200) {
        $errors[] = 'Image alt text is required and must be 200 characters or fewer.';
    }
    if ($course_link === '' || mb_strlen($course_link) > 500 || !filter_var($course_link, FILTER_VALIDATE_URL)) {
        $errors[] = 'A valid course link URL (max 500 characters) is required.';
    }
    if (!in_array($course_level, $allowedLevels, true)) {
        $errors[] = 'Please select a valid course level.';
    }
    if ($duration_weeks === false || $duration_weeks < 1) {
        $errors[] = 'Duration must be a whole number of at least 1 week.';
    }

    $imageFile = null;
    if (!$errors) {
        $imageFile = uploadImage($errors);
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE courses
                 SET category_id = :category_id,
                     title = :title,
                     description = :description,
                     image_url = :image_url,
                     image_alt = :image_alt,
                     image_file = COALESCE(:image_file, image_file),
                     course_link = :course_link,
                     course_level = :course_level,
                     duration_weeks = :duration_weeks
                 WHERE course_id = :id'
            );
            $stmt->execute([
                'category_id' => $category_id,
                'title' => $title,
                'description' => $description,
                'image_url' => $image_url,
                'image_alt' => $image_alt,
                'image_file' => $imageFile,
                'course_link' => $course_link,
                'course_level' => $course_level,
                'duration_weeks' => $duration_weeks,
                'id' => $id,
            ]);
            if ($imageFile !== null) {
                deleteImage($record['image_file']);
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            deleteImage($imageFile);
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course | EduSphere</title>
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
        <div class="side-card" style="max-width: 650px; margin: 0 auto;">
            <h2>Edit Course</h2>

            <?php if ($errors): ?>
                <ul class="errors" style="color: #dc2626; margin-bottom: 18px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                <div>
                    <label for="title">Title</label><br>
                    <input type="text" id="title" name="title" maxlength="150" value="<?= htmlspecialchars($title) ?>" style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label for="category_id">Category</label><br>
                    <select id="category_id" name="category_id" style="width: 100%; padding: 8px;">
                        <option value="">-- Select category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['category_id'] ?>" <?= ((int) $category_id === (int) $cat['category_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="description">Description</label><br>
                    <textarea id="description" name="description" rows="4" style="width: 100%; padding: 8px;"><?= htmlspecialchars($description) ?></textarea>
                </div>

                <div>
                    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
                    <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">
                </div>

                <div>
                    <label for="image_url">Image URL (optional if you upload)</label><br>
                    <input type="url" id="image_url" name="image_url" maxlength="500" value="<?= htmlspecialchars($image_url) ?>" style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label for="image_alt">Image Alt Text</label><br>
                    <input type="text" id="image_alt" name="image_alt" maxlength="200" value="<?= htmlspecialchars($image_alt) ?>" style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label for="course_link">Course Link URL</label><br>
                    <input type="url" id="course_link" name="course_link" maxlength="500" value="<?= htmlspecialchars($course_link) ?>" style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label for="course_level">Level</label><br>
                    <select id="course_level" name="course_level" style="width: 100%; padding: 8px;">
                        <?php foreach ($allowedLevels as $lvl): ?>
                            <option value="<?= htmlspecialchars($lvl) ?>" <?= ($course_level === $lvl) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($lvl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="duration_weeks">Duration (weeks)</label><br>
                    <input type="number" id="duration_weeks" name="duration_weeks" min="1" value="<?= htmlspecialchars((string) $duration_weeks) ?>" style="width: 100%; padding: 8px;">
                </div>

                <div style="display: flex; gap: 12px; align-items: center; margin-top: 8px;">
                    <button type="submit" class="primary-button" style="border: none; cursor: pointer;">Save changes</button>
                    <a href="index.php">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>