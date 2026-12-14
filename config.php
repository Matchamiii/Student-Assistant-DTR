<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();

$host = 'localhost';
$db   = 'student_assistant_dtr';
$user = 'root';
$pass = ''; // Default XAMPP MySQL password is blank. Change if yours is different.
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Keeps CURDATE() and timestamps in MySQL the same as PHP (Philippine time).
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config.php and make sure MySQL is running.');
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function logged_in(): bool {
    return isset($_SESSION['user_id']);
}
function is_admin(): bool {
    return ($_SESSION['role'] ?? '') === 'Admin';
}
function require_login(): void {
    global $pdo;
    if (logged_in()) {
        // Re-check the account, so deactivated users lose access immediately.
        $stmt = $pdo->prepare("SELECT u.student_id, r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? AND u.status='Active'");
        $stmt->execute([$_SESSION['user_id']]);
        if ($account = $stmt->fetch()) {
            $_SESSION['role'] = $account['role_name'];
            $_SESSION['student_id'] = $account['student_id'] ? (int)$account['student_id'] : null;
            return;
        }
        $_SESSION = [];
    }
    header('Location: login.php');
    exit;
}
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied. Administrator access is required.');
    }
}
function log_activity(PDO $pdo, string $type, string $description = ''): void {
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, student_id, activity_type, description) VALUES (?, ?, ?, ?)');
    $stmt->execute([$_SESSION['user_id'] ?? null, $_SESSION['student_id'] ?? null, $type, $description]);
}
function current_student_id(): ?int {
    return isset($_SESSION['student_id']) ? (int)$_SESSION['student_id'] : null;
}

// Reads a text field safely (arrays or missing values become an empty string).
function input(array $source, string $key): string {
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
function csrf_token(): string {
    return $_SESSION['csrf'] ?? ($_SESSION['csrf'] = bin2hex(random_bytes(32)));
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

// Every POST request must carry the token of the current session.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !hash_equals(csrf_token(), input($_POST, 'csrf'))) {
    http_response_code(419);
    exit('Your form expired. Go back, refresh the page, and try again.');
}
