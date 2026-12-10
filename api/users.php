<?php
/**
 * AJAX #7: Admin uchun foydalanuvchilarni boshqarish (ro'yxat, rol o'zgartirish, o'chirish)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/security.php';
start_secure_session();

$user = current_user();
if (!$user || $user['role'] !== 'admin') {
    json_response(['ok' => false, 'message' => 'Faqat administrator uchun ruxsat etiladi.'], 403);
}

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT id, full_name, username, email, role, created_at FROM users ORDER BY id ASC');
    json_response([
        'ok' => true,
        'users' => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf($csrf)) {
        json_response(['ok' => false, 'message' => 'CSRF token yaroqsiz.'], 403);
    }

    $action = clean_input($_POST['action'] ?? '', 30);
    $targetId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!$targetId || $targetId < 1) {
        json_response(['ok' => false, 'message' => 'Foydalanuvchi ID noto\'g\'ri.'], 422);
    }

    if ($targetId === $user['id']) {
        json_response(['ok' => false, 'message' => 'O\'zingizning hisobingizni o\'zgartira olmaysiz.'], 400);
    }

    if ($action === 'toggle_role') {
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$targetId]);
        $row = $stmt->fetch();
        if (!$row) {
            json_response(['ok' => false, 'message' => 'Foydalanuvchi topilmadi.'], 404);
        }
        $newRole = ($row['role'] === 'admin') ? 'xodim' : 'admin';
        $upd = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $upd->execute([$newRole, $targetId]);
        json_response(['ok' => true, 'message' => "Foydalanuvchi roli «{$newRole}» ga o'zgartirildi.", 'role' => $newRole]);
    }

    if ($action === 'delete') {
        $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $del->execute([$targetId]);
        json_response(['ok' => true, 'message' => 'Foydalanuvchi o\'chirildi.']);
    }
}

json_response(['ok' => false, 'message' => 'Noto\'g\'ri so\'rov.'], 400);
