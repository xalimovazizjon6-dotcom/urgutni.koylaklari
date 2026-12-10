<?php
/**
 * Tizimdan chiqish: sessiya va kukilarni tozalash
 */

declare(strict_types=1);

require_once __DIR__ . '/config/security.php';
start_secure_session();

if (!empty($_SESSION['user_id'])) {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
        $stmt->execute([(int) $_SESSION['user_id']]);
    } catch (Throwable $e) {
        // Davom etamiz
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

set_safe_cookie('urgut_remember', '', -1, true);

header('Location: index.php');
exit;
