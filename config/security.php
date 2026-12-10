<?php
/**
 * Xavfsizlik, Sessiya, Kuki, Validatsiya va XSS himoya yordamchilari
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Xavfsiz PHP sessiyani ishga tushirish
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // Agar sessiya yo'q bo'lsa, "Eslab qolish" kukisi orqali tiklash
    if (empty($_SESSION['user_id']) && !empty($_COOKIE['urgut_remember'])) {
        $token = trim((string) $_COOKIE['urgut_remember']);
        if (preg_match('/^[a-f0-9]{64}$/', $token)) {
            try {
                $pdo = get_db();
                $stmt = $pdo->prepare('SELECT id, full_name, username, email, role FROM users WHERE remember_token = ? LIMIT 1');
                $stmt->execute([$token]);
                $user = $stmt->fetch();
                if ($user) {
                    set_user_session($user);
                }
            } catch (Throwable $e) {
                // Kuki yaroqsiz bo'lsa e'tiborsiz qoldiramiz
            }
        }
    }
}

/**
 * Foydalanuvchini sessiyaga yozish
 */
function set_user_session(array $user): void
{
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    $_SESSION['email'] = (string) $user['email'];
    $_SESSION['role'] = (string) $user['role'];
    $_SESSION['login_time'] = date('H:i:s');
}

/**
 * Xavfsiz kuki o'rnatish
 */
function set_safe_cookie(string $name, string $value, int $days = 7, bool $httpOnly = true): void
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    setcookie($name, $value, [
        'expires' => time() + ($days * 86400),
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => $httpOnly,
        'samesite' => 'Lax',
    ]);
}

/**
 * XSS hujumlaridan himoya: HTML belgilarini zararsizlantirish
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Kiruvchi matnni tozalash (XSS va ortiqcha belgilardan)
 */
function clean_input(mixed $value, int $maxLength = 255): string
{
    $str = trim((string) ($value ?? ''));
    $str = strip_tags($str);
    $str = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $str) ?? $str;
    if (mb_strlen($str, 'UTF-8') > $maxLength) {
        $str = mb_substr($str, 0, $maxLength, 'UTF-8');
    }
    return trim($str);
}

/**
 * CSRF token yaratish va tekshirish
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    start_secure_session();
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Joriy tizimga kirgan foydalanuvchini olish
 */
function current_user(): ?array
{
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['user_id'],
        'username' => (string) $_SESSION['username'],
        'full_name' => (string) $_SESSION['full_name'],
        'email' => (string) ($_SESSION['email'] ?? ''),
        'role' => (string) $_SESSION['role'],
        'login_time' => (string) ($_SESSION['login_time'] ?? ''),
    ];
}

/**
 * JSON javob qaytarish (AJAX endpointlar uchun)
 */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Buyurtma ma'lumotlarini server tomonida validatsiya qilish
 * @return array{errors: array<string,string>, data: array<string,mixed>}
 */
function validate_order_input(array $input): array
{
    $customerName = clean_input($input['customer_name'] ?? '', 120);
    $phone = clean_input($input['phone'] ?? '', 30);
    $productName = clean_input($input['product_name'] ?? '', 150);
    $category = clean_input($input['category'] ?? '', 50);
    $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
    $unitPrice = filter_var($input['unit_price'] ?? null, FILTER_VALIDATE_INT);
    $status = clean_input($input['status'] ?? 'Yangi', 30);
    $notes = clean_input($input['notes'] ?? '', 500);

    $allowedCategories = ['Ayollar', 'Erkaklar', 'Bolalar', 'Maxsus'];
    $allowedStatuses = ['Yangi', 'Jarayonda', 'Tayyor', 'Yetkazildi'];

    $errors = [];

    if (mb_strlen($customerName, 'UTF-8') < 2) {
        $errors['customer_name'] = "Mijoz ismi kamida 2 ta belgidan iborat bo'lishi kerak.";
    }
    if (!preg_match('/^\+?[0-9\s\-()]{9,20}$/', $phone)) {
        $errors['phone'] = "Telefon raqami noto'g'ri formatda (masalan: +998901234567).";
    }
    if (mb_strlen($productName, 'UTF-8') < 2) {
        $errors['product_name'] = "Mahsulot nomi kamida 2 ta belgi bo'lishi kerak.";
    }
    if (!in_array($category, $allowedCategories, true)) {
        $errors['category'] = "Kategoriya noto'g'ri tanlandi.";
    }
    if ($quantity === false || $quantity < 1 || $quantity > 100000) {
        $errors['quantity'] = "Soni 1 dan 100 000 gacha butun son bo'lishi kerak.";
    }
    if ($unitPrice === false || $unitPrice < 1000 || $unitPrice > 50000000) {
        $errors['unit_price'] = "Narx 1 000 so'mdan kam bo'lmasligi kerak.";
    }
    if (!in_array($status, $allowedStatuses, true)) {
        $errors['status'] = "Buyurtma holati noto'g'ri.";
    }

    return [
        'errors' => $errors,
        'data' => [
            'customer_name' => $customerName,
            'phone' => $phone,
            'product_name' => $productName,
            'category' => $category,
            'quantity' => $quantity ?: 1,
            'unit_price' => $unitPrice ?: 0,
            'total_price' => ($quantity ?: 1) * ($unitPrice ?: 0),
            'status' => $status,
            'notes' => $notes,
        ],
    ];
}
