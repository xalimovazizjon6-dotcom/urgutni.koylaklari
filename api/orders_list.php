<?php
/**
 * AJAX #2: Ma'lumotlar bazasidan turli SQL so'rovlar (qidiruv, filtr, saralash) bilan chiqarish
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/security.php';
start_secure_session();

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Avtorizatsiya talab qilinadi.'], 401);
}

$q = clean_input($_GET['q'] ?? '', 100);
$status = clean_input($_GET['status'] ?? '', 30);
$category = clean_input($_GET['category'] ?? '', 50);
$sort = clean_input($_GET['sort'] ?? 'newest', 20);

$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . mb_strtolower($q, 'UTF-8') . '%';
    $where[] = '(LOWER(customer_name) LIKE ? OR LOWER(product_name) LIKE ? OR LOWER(phone) LIKE ? OR LOWER(notes) LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

$allowedStatuses = ['Yangi', 'Jarayonda', 'Tayyor', 'Yetkazildi'];
if ($status !== '' && in_array($status, $allowedStatuses, true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$allowedCategories = ['Ayollar', 'Erkaklar', 'Bolalar', 'Maxsus'];
if ($category !== '' && in_array($category, $allowedCategories, true)) {
    $where[] = 'category = ?';
    $params[] = $category;
}

// SQL Injection oldini olish uchun ORDER BY faqat ruxsat etilgan qiymatlardan tanlanadi
$orderByMap = [
    'newest' => 'id DESC',
    'oldest' => 'id ASC',
    'price_desc' => 'total_price DESC, id DESC',
    'price_asc' => 'total_price ASC, id DESC',
    'qty_desc' => 'quantity DESC, id DESC',
];
$orderBy = $orderByMap[$sort] ?? 'id DESC';

$sql = 'SELECT id, customer_name, phone, product_name, category, quantity, unit_price, total_price, status, notes, created_by, created_at FROM orders';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderBy . ' LIMIT 200';

$pdo = get_db();
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

json_response([
    'ok' => true,
    'count' => count($orders),
    'orders' => $orders,
]);
