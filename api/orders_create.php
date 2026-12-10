<?php
/**
 * AJAX #3: Formadan kelgan yangi buyurtmani validatsiya qilib bazaga qo'shish (INSERT)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/security.php';
start_secure_session();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'message' => 'Faqat POST so\'rovi qabul qilinadi.'], 405);
}

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Tizimga kiring.'], 401);
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'CSRF token yaroqsiz.'], 403);
}

$validated = validate_order_input($_POST);
if (!empty($validated['errors'])) {
    json_response([
        'ok' => false,
        'message' => 'Forma ma\'lumotlarida xatolik bor.',
        'errors' => $validated['errors'],
    ], 422);
}

$d = $validated['data'];
$pdo = get_db();
$stmt = $pdo->prepare(
    'INSERT INTO orders (customer_name, phone, product_name, category, quantity, unit_price, total_price, status, notes, created_by)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
    $user['username'],
]);

$newId = 0;
try {
    $newId = (int) $pdo->lastInsertId();
} catch (Throwable $e) {
    $newId = 0;
}

json_response([
    'ok' => true,
    'message' => "Yangi buyurtma bazaga muvaffaqiyatli qo'shildi!",
    'id' => $newId,
], 201);
