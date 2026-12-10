<?php
/**
 * Ma'lumotlar bazasi ulanishi (PDO)
 * - Agar DATABASE_URL (masalan, Neon PostgreSQL) sozlangan bo'lsa -> PostgreSQL'ga ulanadi
 * - Aks holda -> avtomatik SQLite (data/urgut.sqlite) bazasidan foydalanadi
 * Barcha so'rovlar PDO Prepared Statements orqali bajariladi (SQL Injection himoyasi).
 */

declare(strict_types=1);

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $databaseUrl = getenv('DATABASE_URL') ?: '';
    $isPostgres = false;

    if ($databaseUrl !== '' && (str_starts_with($databaseUrl, 'postgres://') || str_starts_with($databaseUrl, 'postgresql://'))) {
        $parts = parse_url($databaseUrl);
        $host = $parts['host'] ?? 'localhost';
        $port = $parts['port'] ?? 5432;
        $user = isset($parts['user']) ? urldecode($parts['user']) : '';
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
        $dbName = isset($parts['path']) ? ltrim($parts['path'], '/') : '';

        $queryParams = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
        }
        $sslMode = $queryParams['sslmode'] ?? 'require';

        $dsn = "pgsql:host={$host};port={$port};dbname={$dbName};sslmode={$sslMode}";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $isPostgres = true;
    } else {
        $dataDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $dbPath = $dataDir . DIRECTORY_SEPARATOR . 'urgut.sqlite';
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }

    init_database($pdo, $isPostgres);
    return $pdo;
}

function db_driver_name(): string
{
    $url = getenv('DATABASE_URL') ?: '';
    if ($url !== '' && (str_starts_with($url, 'postgres://') || str_starts_with($url, 'postgresql://'))) {
        return 'PostgreSQL (Neon)';
    }
    return 'SQLite (PDO)';
}

function init_database(PDO $pdo, bool $isPostgres): void
{
    $idCol = $isPostgres ? 'SERIAL PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id {$idCol},
            full_name VARCHAR(120) NOT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(120) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'xodim',
            remember_token VARCHAR(128) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id {$idCol},
            customer_name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            product_name VARCHAR(150) NOT NULL,
            category VARCHAR(50) NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 1,
            unit_price INTEGER NOT NULL DEFAULT 0,
            total_price INTEGER NOT NULL DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'Yangi',
            notes TEXT DEFAULT '',
            created_by VARCHAR(50) DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Eski demo akkauntlar (admin / xodim) mavjud bo'lsa tozalash
    $pdo->exec("DELETE FROM users WHERE username IN ('admin', 'xodim') AND email IN ('admin@urgutkoylak.uz', 'xodim@urgutkoylak.uz')");

    // Asosiy administrator hisobi (agar mavjud bo'lmasa yaratiladi)
    $checkAdmin = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(username) = ?');
    $checkAdmin->execute(['azizjon2005']);
    if ((int) $checkAdmin->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'Azizjon Xalimov',
            'azizjon2005',
            'xalimovazizjon31@gmail.com',
            password_hash('2005_2007', PASSWORD_DEFAULT),
            'admin',
        ]);
    }

    // Boshlang'ich demo buyurtmalar (faqat jadval bo'sh bo'lsa)
    $orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    if ($orderCount === 0) {
        $seedOrders = [
            ['Malika Karimova', '+998901234567', "Bayramona shoyi ko'ylak", 'Ayollar', 25, 185000, 'Tayyor', "Samarqand do'koni uchun shoshilinch buyurtma", 'admin'],
            ['Jasur Abdullayev', '+998935551122', "Klassik erkaklar kostyum-shimi", 'Erkaklar', 15, 320000, 'Jarayonda', "To'y mavsumi kolleksiyasi", 'admin'],
            ['Dilnoza Rustamova', '+998942661379', "Office uslubidagi qora ko'ylak", 'Ayollar', 40, 145000, 'Yangi', "M, L, XL o'lchamlar aralash", 'xodim'],
            ['Bobur Rahimov', '+998977778899', "Bolalar yozgi paxta ko'ylagi", 'Bolalar', 60, 75000, 'Yetkazildi', "100% tabiiy paxta mato", 'admin'],
            ['Zarina Usmonova', '+998914445566', "Atlas milliy ko'ylak", 'Ayollar', 18, 210000, 'Jarayonda', "Urgut markaziy bozori uchun", 'xodim'],
            ['Otabek Tursunov', '+998993332211', "Erkaklar oq klassik ko'ylagi", 'Erkaklar', 50, 115000, 'Tayyor', "Korporativ buyurtma", 'admin'],
        ];

        $stmt = $pdo->prepare(
            'INSERT INTO orders (customer_name, phone, product_name, category, quantity, unit_price, total_price, status, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($seedOrders as $o) {
            $total = $o[4] * $o[5];
            $stmt->execute([$o[0], $o[1], $o[2], $o[3], $o[4], $o[5], $total, $o[6], $o[7], $o[8]]);
        }
    }
}
