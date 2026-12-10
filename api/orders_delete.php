<?php
/**
 * AJAX #5: Bazadagi buyurtmani o'chirish (DELETE)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/security.php';
start_secure_session();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'message' => 'Faqat POST so\'rovi qabul qilinadi.'], 405);
}

$user = current_user();
if (!$user || $user['role'] !== 'admin') {
    json_response(['ok' => false, 'message' => 'Bu amal faqat administrator uchun.'], 403);
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'CSRF token yaroqsiz.'], 403);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    json_response(['ok' => false, 'message' => 'Buyurtma ID noto\'g\'ri.'], 422);
}

$pdo = get_db();
$stmt = $pdo->prepare('DELETE FROM orders WHERE id = ?');
$stmt->execute([$id]);

if ($stmt->rowCount() === 0) {
    json_response(['ok' => false, 'message' => 'Buyurtma topilmadi.'], 404);
}

json_response([
    'ok' => true,
    'message' => "Buyurtma #{$id} bazadan o'chirildi.",
]);
