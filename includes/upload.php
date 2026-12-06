<?php
// ================================================================
// File-upload helpers
// - Saves uploaded images to /uploads/ at the app root
// - Returns a relative path (e.g. "uploads/20260714-a1b2c3.jpg")
// - image_url() resolves paths against SITE_URL, passes URLs through
// ================================================================

require_once __DIR__ . '/config.php';

const UPLOAD_DIR       = 'uploads';
const UPLOAD_MAX_BYTES = 25 * 1024 * 1024;                          // 5 MB
const UPLOAD_ALLOWED_EXT  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
const UPLOAD_ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

/**
 * Save one uploaded image. Returns the relative path (e.g. "uploads/xyz.jpg")
 * on success, or null on failure. Populates $error with a human message on failure.
 */
function save_uploaded_image(array $file, ?string &$error = null): ?string {
    if (empty($file['tmp_name'])) {
        $error = 'No file received.';
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Upload error (code ' . (int)$file['error'] . ').';
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $error = 'File too large (max ' . (UPLOAD_MAX_BYTES / (1024*1024)) . ' MB).';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
        $error = 'Unsupported file type. Allowed: ' . implode(', ', UPLOAD_ALLOWED_EXT);
        return null;
    }

    // Real MIME check (guards against renamed .php files)
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info['mime'], UPLOAD_ALLOWED_MIME, true)) {
        $error = 'File does not appear to be a valid image.';
        return null;
    }

    $abs_dir = __DIR__ . '/../' . UPLOAD_DIR;
    if (!is_dir($abs_dir)) {
        @mkdir($abs_dir, 0755, true);
    }
    if (!is_writable($abs_dir)) {
        $error = 'Upload directory is not writable.';
        return null;
    }

    $basename = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target   = $abs_dir . '/' . $basename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        $error = 'Failed to save uploaded file.';
        return null;
    }
    @chmod($target, 0644);

    return UPLOAD_DIR . '/' . $basename;
}

/**
 * Save many uploaded images from a $_FILES[<name>] array-style entry.
 * Returns array of saved relative paths (skips failures silently).
 */
function save_uploaded_images(array $files_entry): array {
    $paths = [];
    if (empty($files_entry['tmp_name']) || !is_array($files_entry['tmp_name'])) return $paths;

    $count = count($files_entry['tmp_name']);
    for ($i = 0; $i < $count; $i++) {
        if (($files_entry['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $one = [
            'name'     => $files_entry['name'][$i]     ?? '',
            'type'     => $files_entry['type'][$i]     ?? '',
            'tmp_name' => $files_entry['tmp_name'][$i] ?? '',
            'error'    => $files_entry['error'][$i]    ?? 0,
            'size'     => $files_entry['size'][$i]     ?? 0,
        ];
        $err = null;
        $p = save_uploaded_image($one, $err);
        if ($p) $paths[] = $p;
    }
    return $paths;
}

/**
 * Remove an uploaded file from disk. No-op for full URLs.
 * Safety-guarded so only files inside /uploads/ can be removed.
 */
function delete_uploaded_file(?string $path): void {
    if (!$path) return;
    if (preg_match('#^https?://#i', $path)) return;             // external URL
    $path = ltrim($path, '/');
    if (strpos($path, UPLOAD_DIR . '/') !== 0) return;          // safety
    $abs = __DIR__ . '/../' . $path;
    $real = realpath($abs);
    $baseReal = realpath(__DIR__ . '/../' . UPLOAD_DIR);
    if ($real && $baseReal && strpos($real, $baseReal) === 0 && is_file($real)) {
        @unlink($real);
    }
}
