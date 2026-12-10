<?php
/**
 * AJAX #4: Bazadagi buyurtmani tahrirlash yoki holatini o'zgartirish (UPDATE)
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

// Tezkor holat (status) o'zgartirish rejimi
if (($_POST['mode'] ?? '') === 'status_only') {
    $status = clean_input($_POST['status'] ?? '', 30);
    $allowed = ['Yangi', 'Jarayonda', 'Tayyor', 'Yetkazildi'];
    if (!in_array($status, $allowed, true)) {
        json_response(['ok' => false, 'message' => 'Noto\'g\'ri holat tanlandi.'], 422);
    }
    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);

    json_response([
        'ok' => true,
        'message' => "Buyurtma #{$id} holati «{$status}» ga o'zgartirildi.",
    ]);
}

// To'liq tahrirlash
$validated = validate_order_input($_POST);
if (!empty($validated['errors'])) {
    json_response([
        'ok' => false,
        'message' => 'Forma ma\'lumotlarida xatolik bor.',
        'errors' => $validated['errors'],
    ], 422);
}

$d = $validated['data'];
$stmt = $pdo->prepare(
    'UPDATE orders
     SET customer_name = ?, phone = ?, product_name = ?, category = ?,
         quantity = ?, unit_price = ?, total_price = ?, status = ?, notes = ?
     WHERE id = ?'
);
$stmt->execute([
    $d['customer_name'],
    $d['phone'],
    $d['product_name'],
    $d['category'],
    $d['quantity'],
    $d['unit_price'],
    $d['total_price'],
    $d['status'],
    $d['notes'],
    $id,
]);

json_response([
    'ok' => true,
    'message' => "Buyurtma #{$id} muvaffaqiyatli yangilandi!",
]);
