<?php
/**
 * AJAX #6: Jonli statistika (SQL agregat so'rovlar: COUNT, SUM, GROUP BY)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/security.php';
start_secure_session();

$pdo = get_db();

$summary = $pdo->query(
    'SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(quantity), 0) AS total_items,
            COALESCE(SUM(total_price), 0) AS total_revenue
     FROM orders'
)->fetch();

$byStatus = $pdo->query(
    'SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status'
)->fetchAll();

$byCategory = $pdo->query(
    'SELECT category, COUNT(*) AS cnt, COALESCE(SUM(total_price), 0) AS revenue
     FROM orders GROUP BY category ORDER BY revenue DESC'
)->fetchAll();

$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

json_response([
    'ok' => true,
    'total_orders' => (int) ($summary['total_orders'] ?? 0),
    'total_items' => (int) ($summary['total_items'] ?? 0),
    'total_revenue' => (int) ($summary['total_revenue'] ?? 0),
    'total_users' => $userCount,
    'by_status' => $byStatus,
    'by_category' => $byCategory,
    'db_driver' => db_driver_name(),
]);
