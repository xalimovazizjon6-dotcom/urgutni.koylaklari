<?php
/**
 * AJAX #1: Autentifikatsiya va Ro'yxatdan o'tish (Login, Register, Check Username, Session info)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/security.php';
start_secure_session();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = clean_input($_REQUEST['action'] ?? '', 30);

// 1) Joriy sessiya ma'lumotini olish (GET ?action=me)
if ($method === 'GET' && $action === 'me') {
    $user = current_user();
    json_response([
        'authenticated' => $user !== null,
        'user' => $user,
        'has_remember_cookie' => !empty($_COOKIE['urgut_remember']),
        'db_driver' => db_driver_name(),
    ]);
}

// 2) Login bandligini real-time AJAX tekshirish (GET ?action=check_username&username=...)
if ($method === 'GET' && $action === 'check_username') {
    $username = strtolower(clean_input($_GET['username'] ?? '', 50));
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) {
        json_response(['available' => false, 'message' => "Login 3-30 ta harf, raqam yoki '_' dan iborat bo'lsin."]);
    }
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(username) = ?');
    $stmt->execute([$username]);
    $exists = (int) $stmt->fetchColumn() > 0;

    json_response([
        'available' => !$exists,
        'message' => $exists ? 'Bu foydalanuvchi nomi band.' : 'Bu foydalanuvchi nomi bo\'sh!',
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'message' => 'Faqat POST so\'roviga ruxsat etiladi.'], 405);
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'Xavfsizlik tokeni (CSRF) eskirgan. Sahifani yangilang.'], 403);
}

$pdo = get_db();

// 3) Tizimga kirish (POST action=login)
if ($action === 'login') {
    $username = strtolower(clean_input($_POST['username'] ?? '', 50));
    $password = (string) ($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    $errors = [];
    if ($username === '') {
        $errors['username'] = 'Foydalanuvchi nomini kiriting.';
    }
    if ($password === '') {
        $errors['password'] = 'Parolni kiriting.';
    }
    if ($errors) {
        json_response(['ok' => false, 'errors' => $errors, 'message' => 'Iltimos, barcha maydonlarni to\'ldiring.'], 422);
    }

    $stmt = $pdo->prepare('SELECT id, full_name, username, email, password_hash, role FROM users WHERE LOWER(username) = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        json_response(['ok' => false, 'message' => 'Login yoki parol noto\'g\'ri!'], 401);
    }

    session_regenerate_id(true);
    set_user_session($user);
    set_safe_cookie('urgut_last_user', (string) $user['username'], 30, false);

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $upd = $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
        $upd->execute([$token, (int) $user['id']]);
        set_safe_cookie('urgut_remember', $token, 14, true);
    } else {
        set_safe_cookie('urgut_remember', '', -1, true);
    }

    $redirect = ($user['role'] === 'admin') ? 'admin.php' : 'dashboard.html';
    json_response([
        'ok' => true,
        'message' => 'Xush kelibsiz, ' . $user['full_name'] . '!',
        'redirect' => $redirect,
        'user' => [
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
        ],
    ]);
}

// 4) Ro'yxatdan o'tish (POST action=register)
if ($action === 'register') {
    $fullName = clean_input($_POST['full_name'] ?? '', 120);
    $username = strtolower(clean_input($_POST['username'] ?? '', 50));
    $email = strtolower(clean_input($_POST['email'] ?? '', 120));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    $errors = [];
    if (mb_strlen($fullName, 'UTF-8') < 3) {
        $errors['full_name'] = "Ism-familiya kamida 3 ta belgidan iborat bo'lsin.";
    }
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) {
        $errors['username'] = "Login 3-30 ta lotin harfi, raqam yoki '_' bo'lishi kerak.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Email manzili noto'g'ri formatda.";
    }
    if (strlen($password) < 6) {
        $errors['password'] = "Parol kamida 6 ta belgidan iborat bo'lishi kerak.";
    }
    if ($password !== $passwordConfirm) {
        $errors['password_confirm'] = "Parollar bir-biriga mos kelmadi.";
    }

    if ($errors) {
        json_response(['ok' => false, 'errors' => $errors, 'message' => 'Forma ma\'lumotlarida xatolik bor.'], 422);
    }

    // Login yoki email bandligini tekshirish (PDO Prepared Statement)
    $check = $pdo->prepare('SELECT username, email FROM users WHERE LOWER(username) = ? OR LOWER(email) = ? LIMIT 1');
    $check->execute([$username, $email]);
    $existing = $check->fetch();
    if ($existing) {
        if (strtolower((string) $existing['username']) === $username) {
            $errors['username'] = 'Bu foydalanuvchi nomi allaqachon band.';
        }
        if (strtolower((string) $existing['email']) === $email) {
            $errors['email'] = 'Bu email manzili allaqachon ro\'yxatdan o\'tgan.';
        }
        json_response(['ok' => false, 'errors' => $errors, 'message' => 'Foydalanuvchi allaqachon mavjud.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare(
        'INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([$fullName, $username, $email, $hash, 'xodim']);

    $newUserStmt = $pdo->prepare('SELECT id, full_name, username, email, role FROM users WHERE LOWER(username) = ? LIMIT 1');
    $newUserStmt->execute([$username]);
    $newUser = $newUserStmt->fetch();

    if ($newUser) {
        session_regenerate_id(true);
        set_user_session($newUser);
        set_safe_cookie('urgut_last_user', $username, 30, false);
    }

    json_response([
        'ok' => true,
        'message' => "Ro'yxatdan muvaffaqiyatli o'tdingiz! Tizimga yo'naltirilmoqda...",
        'redirect' => 'dashboard.html',
    ], 201);
}

json_response(['ok' => false, 'message' => "Noma'lum amal."], 400);
