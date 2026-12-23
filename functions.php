<?php
function formatDuration(int $weeks): string
{
    return $weeks . ($weeks === 1 ? ' week' : ' weeks');
}

// An uploaded image wins over the image URL
function imageSrc(array $course): string
{
    if (!empty($course['image_file'])) {
        return 'uploads/' . rawurlencode($course['image_file']);
    }
    return $course['image_url'] ?? '';
}

// Returns the new filename, or null if no file was chosen or it failed
function uploadImage(array &$errors): ?string
{
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $file = $_FILES['file'] ?? null;

    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > $maxSize) {
        $errors[] = 'File is too large (maximum 2 MB).';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'The upload failed. Please try again.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $name)) {
        $errors[] = 'The image could not be saved.';
        return null;
    }
    return $name;
}

function deleteImage(?string $name): void
{
    if (!empty($name)) {
        $path = __DIR__ . '/uploads/' . basename($name);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
