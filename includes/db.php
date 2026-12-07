<?php
require_once __DIR__ . '/config.php';
$categoryList = [
    "1" => "Adventure",
    "2" => "Cultural",
    "3" => "Nature",
    "4" => "Sacred",
];

//Database connection------------------------------------------------
// Live
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
// Local
// $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
//---------------------------------------------------------------
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Please verify includes/config.php credentials.');
}

// ---------------------------------------------------------------
// Small helpers
// ---------------------------------------------------------------

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Kill the request with HTTP 403 if the CSRF token doesn't match.
 * Preferred over: if (!csrf_check(...)) die('...');
 */
function require_csrf(): void {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        http_response_code(403);
        { http_response_code(403); die('Invalid form token.'); }
    }
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    return $text ?: 'blog-' . time();
}

function inr(int $amount): string {
    return '₹' . number_format($amount, 0, '.', ',');
}

/**
 * Resolve any image path for HTML output.
 * - Full URLs (http://, https://) pass through unchanged.
 * - Relative upload paths (e.g. "uploads/abc.jpg") get SITE_URL prepended.
 * - Empty/null returns a neutral placeholder path.
 */
function image_url(?string $path): string {
    if (!$path) return SITE_URL . '/uploads/placeholder.jpg';
    if (preg_match('#^https?://#i', $path)) return $path;
    return SITE_URL . '/' . ltrim($path, '/');
}

// ---------------------------------------------------------------
// Plan (meal option) helpers
// ---------------------------------------------------------------

function plan_label(?string $plan): string {
    switch ($plan) {
        case null:
        case '':           return 'Only Stay';
        case 'stay':       return 'Stay with Breakfast';
        case 'meals':      return 'Stay with Evening Snacks - Dinner - Breakfast';
        case 'stay_meals': return 'Stay with Lunch - Evening Snacks - Dinner - Breakfast';
        default:           return '—';
    }
}

function plan_icon(?string $plan): string {
    switch ($plan) {
        case 'stay':       return 'fa-bed';
        case 'meals':      return 'fa-utensils';
        case 'stay_meals': return 'fa-mug-hot';
        default:           return 'fa-circle-question';
    }
}

// ---------------------------------------------------------------
// Booking-code generator (unique short code)
// ---------------------------------------------------------------

function generate_booking_code(PDO $pdo): string {
    for ($i = 0; $i < 8; $i++) {
        $code = 'HN-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $stmt = $pdo->prepare("SELECT id FROM enquiries WHERE booking_code = ? LIMIT 1");
        $stmt->execute([$code]);
        if (!$stmt->fetch()) return $code;
    }
    return 'HN-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
}

// ---------------------------------------------------------------
// Room availability helpers (uses booking_rooms join)
// ---------------------------------------------------------------

/**
 * True if $room_id is free for [check_in, check_out).
 * Set $exclude_enquiry_id to ignore an enquiry (when re-confirming/editing).
 */
function is_room_available(PDO $pdo, int $room_id, string $check_in, string $check_out, ?int $exclude_enquiry_id = null): bool {
    $sql = "SELECT COUNT(*) FROM booking_rooms br
            JOIN enquiries e ON e.id = br.enquiry_id
            WHERE e.status='confirmed'
              AND br.room_id = ?
              AND e.check_in  IS NOT NULL
              AND e.check_out IS NOT NULL
              AND e.check_in  < ?
              AND e.check_out > ?";
    $args = [$room_id, $check_out, $check_in];
    if ($exclude_enquiry_id !== null) {
        $sql .= " AND e.id <> ?";
        $args[] = $exclude_enquiry_id;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return ((int)$stmt->fetchColumn()) === 0;
}

function count_available_rooms(PDO $pdo, string $check_in, string $check_out, ?int $exclude_enquiry_id = null): int {
    $roomIds = $pdo->query("SELECT id FROM rooms WHERE is_active=1")->fetchAll(PDO::FETCH_COLUMN);
    $availableCount = 0;
    foreach ($roomIds as $roomId) {
        if (is_room_available($pdo, (int)$roomId, $check_in, $check_out, $exclude_enquiry_id)) {
            $availableCount++;
        }
    }
    return $availableCount;
}

/** Room ids currently allocated to an enquiry (array of ints). */
function get_room_ids_for_enquiry(PDO $pdo, int $enquiry_id): array {
    $stmt = $pdo->prepare("SELECT room_id FROM booking_rooms WHERE enquiry_id = ?");
    $stmt->execute([$enquiry_id]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Full room rows for an enquiry. */
function get_rooms_for_enquiry(PDO $pdo, int $enquiry_id): array {
    $stmt = $pdo->prepare("SELECT r.* FROM booking_rooms br
                           JOIN rooms r ON r.id = br.room_id
                           WHERE br.enquiry_id = ?
                           ORDER BY r.room_number");
    $stmt->execute([$enquiry_id]);
    return $stmt->fetchAll();
}
