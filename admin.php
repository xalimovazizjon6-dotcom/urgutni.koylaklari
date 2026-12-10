<?php
declare(strict_types=1);
require_once __DIR__ . '/config/security.php';
start_secure_session();

$user = current_user();
if (!$user) {
    header('Location: index.php');
    exit;
}

$isAdmin = ($user['role'] === 'admin');
$csrf = csrf_token();
$dbDriver = db_driver_name();
$hasRememberCookie = !empty($_COOKIE['urgut_remember']);
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🛡️ Admin Panel - "Urgutning ko'ylaklari"</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">

    <style>
        .admin-glass {
            background: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-neon);
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.3);
        }
        body.light-mode .admin-glass {
            background: rgba(255, 255, 255, 0.88);
            border-color: rgba(14, 165, 233, 0.35);
            color: #0f172a;
        }
        .admin-input, .admin-select {
            background: rgba(15, 23, 42, 0.72) !important;
            border: 1px solid rgba(56, 189, 248, 0.32) !important;
            color: #f8fafc !important;
            border-radius: 10px !important;
        }
        .admin-input::placeholder { color: #94a3b8 !important; }
        body.light-mode .admin-input,
        body.light-mode .admin-select {
            background: #ffffff !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }
        .admin-table {
            --bs-table-bg: transparent;
            --bs-table-color: #f1f5f9;
            --bs-table-hover-bg: rgba(56, 189, 248, 0.1);
            --bs-table-border-color: rgba(148, 163, 184, 0.2);
        }
        body.light-mode .admin-table {
            --bs-table-color: #0f172a;
            --bs-table-hover-bg: rgba(14, 165, 233, 0.08);
            --bs-table-border-color: #e2e8f0;
        }
        .status-select {
            font-size: 0.8rem;
            padding: 4px 8px;
            border-radius: 8px;
            min-width: 118px;
        }
        .modal-dark-glass {
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid rgba(56, 189, 248, 0.45);
            border-radius: 18px;
        }
        body.light-mode .modal-dark-glass {
            background: #ffffff;
            color: #0f172a;
        }
        .grad-btn {
            background: linear-gradient(135deg, #06b6d4, #6366f1);
            border: none;
            color: #fff;
            font-weight: 600;
            border-radius: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .grad-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.45);
            color: #fff;
        }
    </style>
</head>
<body>

    <!-- Yuqori Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark custom-navbar fixed-top shadow">
        <div class="container-fluid px-3 px-lg-4">
            <button id="menuToggleBtn" class="btn btn-info text-white fw-bold me-3 menu-btn" type="button">
                <i class="bi bi-list fs-5 me-1"></i> Menyu
            </button>

            <a class="navbar-brand d-flex align-items-center gap-2 me-auto" href="dashboard.html">
                <div class="logo-wrapper">
                    <img src="assets/logo.png" alt="Logotip" class="logo-img">
                </div>
                <div class="d-none d-sm-block">
                    <div class="fw-bold fs-6 lh-1 text-white">"Urgutning ko'ylaklari" — Admin Panel</div>
                    <small class="text-info opacity-75" style="font-size: 11px;">Ma'lumotlar bazasi, CRUD va AJAX boshqaruvi</small>
                </div>
            </a>

            <button class="navbar-toggler border-info" type="button" data-bs-toggle="collapse" data-bs-target="#topNavbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end gap-3 mt-3 mt-lg-0" id="topNavbarContent">
                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2">
                    <i class="bi bi-database-check me-1"></i><?= e($dbDriver) ?>
                </span>

                <div class="dropdown">
                    <a class="nav-link dropdown-toggle text-white fw-semibold d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-info fs-5"></i>
                        <span><?= e($user['full_name']) ?></span>
                        <span class="badge <?= $isAdmin ? 'bg-danger' : 'bg-secondary' ?> text-uppercase" style="font-size:10px;"><?= e($user['role']) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark border-info shadow">
                        <li><h6 class="dropdown-header text-info">@<?= e($user['username']) ?></h6></li>
                        <li><a class="dropdown-item" href="dashboard.html"><i class="bi bi-house-door me-2"></i>Bosh sahifa</a></li>
                        <li><a class="dropdown-item active" href="admin.php"><i class="bi bi-shield-lock me-2"></i>Admin panel</a></li>
                        <li><hr class="dropdown-divider border-secondary"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Tizimdan chiqish</a></li>
                    </ul>
                </div>

                <button id="themeToggleBtn" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold" type="button">
                    <i class="bi bi-sun-fill me-1" id="themeIcon"></i>
                    <span id="themeText">Tonggi rejim</span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Chap Sidebar -->
    <aside id="leftSidebar" class="left-sidebar">
        <h6 class="sidebar-heading text-uppercase fw-bold">
            <i class="bi bi-grid-1x2-fill text-info me-2"></i>Bo'limlar menyusi
        </h6>
        <nav class="nav flex-column gap-2">
            <a href="admin.php" class="sidebar-link active"><i class="bi bi-shield-lock-fill me-2"></i>Admin panel (DB)</a>
            <a href="dashboard.html" class="sidebar-link"><i class="bi bi-house-door-fill me-2"></i>Bosh sahifa</a>
            <a href="omborxona.html" class="sidebar-link"><i class="bi bi-box-seam-fill me-2"></i>Omborxona</a>
            <a href="sotuv.html" class="sidebar-link"><i class="bi bi-cart-check-fill me-2"></i>Sotuv bo'limi</a>
            <a href="kassa.html" class="sidebar-link"><i class="bi bi-wallet2 me-2"></i>Kassa</a>
            <a href="buyurtmalar.html" class="sidebar-link"><i class="bi bi-clipboard-check-fill me-2"></i>Buyurtmalar</a>
            <a href="qarz_daftar.html" class="sidebar-link"><i class="bi bi-journal-text me-2"></i>Qarz daftar</a>
            <a href="ishchilar.html" class="sidebar-link"><i class="bi bi-people-fill me-2"></i>Ishchilar</a>
            <a href="logout.php" class="sidebar-link text-danger mt-2"><i class="bi bi-box-arrow-right me-2"></i>Chiqish</a>
        </nav>
    </aside>

    <!-- Asosiy kontent -->
    <div class="page-wrapper">
        <main class="main-content">
            <div class="container-fluid px-3 px-lg-4 py-4">

                <?php if (!$isAdmin): ?>
                    <!-- 403 Ruxsat yo'q oynasi (oddiy xodim kirganda) -->
                    <div class="admin-glass p-5 text-center mx-auto my-5" style="max-width: 560px;">
                        <i class="bi bi-shield-exclamation display-2 text-warning mb-3 d-block"></i>
                        <h2 class="fw-bold mb-2">Kirish cheklangan (403)</h2>
                        <p class="opacity-75 mb-4">
                            Hurmatli <strong><?= e($user['full_name']) ?></strong>, sizning rolingiz
                            <span class="badge bg-secondary"><?= e($user['role']) ?></span>.
                            Admin sahifasiga faqat <strong>administrator</strong> huquqiga ega foydalanuvchilar kira oladi.
                        </p>
                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                            <a href="dashboard.html" class="btn grad-btn px-4"><i class="bi bi-house-door me-1"></i>Bosh sahifaga qaytish</a>
                            <a href="logout.php" class="btn btn-outline-danger px-4"><i class="bi bi-box-arrow-right me-1"></i>Admin bo'lib kirish</a>
                        </div>
                    </div>
                <?php else: ?>

                    <!-- Sarlavha va Sessiya/Kuki holati -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom border-info border-opacity-25">
                        <div>
                            <h1 class="h3 fw-bold section-title mb-1">
                                <i class="bi bi-shield-lock-fill me-2"></i>Admin Boshqaruv Paneli
                            </h1>
                            <div class="small opacity-75 d-flex flex-wrap gap-3">
                                <span><i class="bi bi-person-check text-info me-1"></i>Sessiya: <strong><?= e($user['username']) ?></strong> (kirish: <?= e($user['login_time']) ?>)</span>
                                <span><i class="bi bi-cookie text-warning me-1"></i>Eslab qolish kukisi: <strong><?= $hasRememberCookie ? 'Faol' : 'O\'chiq' ?></strong></span>
                            </div>
                        </div>
                        <button class="btn grad-btn px-4 py-2" id="openCreateModalBtn">
                            <i class="bi bi-plus-circle me-2"></i>Yangi buyurtma qo'shish
                        </button>
                    </div>

                    <!-- 4 ta Jonli Statistika Kartasi (AJAX #6: api/stats.php) -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-xl-3">
                            <div class="card custom-card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-uppercase small fw-bold opacity-75">Jami buyurtmalar</span>
                                        <i class="bi bi-clipboard-data fs-4 text-info"></i>
                                    </div>
                                    <div class="fs-3 fw-bold stat-value" id="statOrders">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="card custom-card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-uppercase small fw-bold opacity-75">Jami ko'ylaklar</span>
                                        <i class="bi bi-box-seam fs-4 text-warning"></i>
                                    </div>
                                    <div class="fs-3 fw-bold stat-value" id="statItems">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="card custom-card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-uppercase small fw-bold opacity-75">Umumiy summa</span>
                                        <i class="bi bi-cash-coin fs-4 text-success"></i>
                                    </div>
                                    <div class="fs-3 fw-bold stat-value" id="statRevenue">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="card custom-card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-uppercase small fw-bold opacity-75">Foydalanuvchilar</span>
                                        <i class="bi bi-people fs-4 text-primary"></i>
                                    </div>
                                    <div class="fs-3 fw-bold stat-value" id="statUsers">—</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Buyurtmalar Jadvali va SQL Qidiruv/Filtr/Saralash Paneli -->
                    <div class="admin-glass p-3 p-md-4 mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h5 class="fw-bold mb-0">
                                <i class="bi bi-table text-info me-2"></i>Buyurtmalar bazasi (CRUD + AJAX)
                            </h5>
                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2" id="ordersCountBadge">
                                Yuklanmoqda...
                            </span>
                        </div>

                        <!-- Qidiruv va Filtrlar (JS interaktivlik + AJAX #2) -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <div class="input-group">
                                    <span class="input-group-text admin-input"><i class="bi bi-search text-info"></i></span>
                                    <input type="text" id="filterSearch" class="form-control admin-input" placeholder="Mijoz, mahsulot yoki telefon...">
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <select id="filterCategory" class="form-select admin-select">
                                    <option value="">Barcha turlar</option>
                                    <option value="Ayollar">Ayollar</option>
                                    <option value="Erkaklar">Erkaklar</option>
                                    <option value="Bolalar">Bolalar</option>
                                    <option value="Maxsus">Maxsus</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <select id="filterStatus" class="form-select admin-select">
                                    <option value="">Barcha holatlar</option>
                                    <option value="Yangi">Yangi</option>
                                    <option value="Jarayonda">Jarayonda</option>
                                    <option value="Tayyor">Tayyor</option>
                                    <option value="Yetkazildi">Yetkazildi</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select id="filterSort" class="form-select admin-select">
                                    <option value="newest">Saralash: Eng yangi</option>
                                    <option value="oldest">Saralash: Eng eski</option>
                                    <option value="price_desc">Summa: Katta → Kichik</option>
                                    <option value="price_asc">Summa: Kichik → Katta</option>
                                    <option value="qty_desc">Soni: Ko'p → Kam</option>
                                </select>
                            </div>
                        </div>

                        <!-- Jadval -->
                        <div class="table-responsive">
                            <table class="table table-hover align-middle admin-table mb-0">
                                <thead>
                                    <tr class="small text-uppercase opacity-75">
                                        <th>#</th>
                                        <th>Mijoz</th>
                                        <th>Mahsulot</th>
                                        <th>Tur</th>
                                        <th>Soni</th>
                                        <th>Jami summa</th>
                                        <th>Holat (Tezkor AJAX)</th>
                                        <th class="text-end">Amallar</th>
                                    </tr>
                                </thead>
                                <tbody id="ordersTableBody">
                                    <tr>
                                        <td colspan="8" class="text-center py-4 opacity-75">Ma'lumotlar yuklanmoqda...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Foydalanuvchilar boshqaruvi (AJAX #7: api/users.php) -->
                    <div class="admin-glass p-3 p-md-4 mb-4">
                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-people-fill text-info me-2"></i>Ro'yxatdan o'tgan foydalanuvchilar
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle admin-table mb-0">
                                <thead>
                                    <tr class="small text-uppercase opacity-75">
                                        <th>#</th>
                                        <th>Ism-familiya</th>
                                        <th>Login</th>
                                        <th>Email</th>
                                        <th>Rol</th>
                                        <th class="text-end">Boshqaruv</th>
                                    </tr>
                                </thead>
                                <tbody id="usersTableBody">
                                    <tr><td colspan="6" class="text-center py-3 opacity-75">Yuklanmoqda...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- Buyurtma Qo'shish / Tahrirlash Modali -->
    <div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-dark-glass">
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-info" id="orderModalTitle">
                        <i class="bi bi-plus-circle me-2"></i>Yangi buyurtma qo'shish
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="orderForm" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id" id="orderId" value="">

                        <div id="orderFormAlert" class="alert alert-danger d-none py-2 px-3 small"></div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Mijoz ismi *</label>
                                <input type="text" class="form-control admin-input" name="customer_name" id="fCustomerName" placeholder="Masalan: Malika Karimova" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Telefon raqami *</label>
                                <input type="text" class="form-control admin-input" name="phone" id="fPhone" placeholder="+998901234567" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Mahsulot nomi *</label>
                                <input type="text" class="form-control admin-input" name="product_name" id="fProductName" placeholder="Masalan: Bayramona shoyi ko'ylak" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kategoriya *</label>
                                <select class="form-select admin-select" name="category" id="fCategory">
                                    <option value="Ayollar">Ayollar</option>
                                    <option value="Erkaklar">Erkaklar</option>
                                    <option value="Bolalar">Bolalar</option>
                                    <option value="Maxsus">Maxsus</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Holati *</label>
                                <select class="form-select admin-select" name="status" id="fStatus">
                                    <option value="Yangi">Yangi</option>
                                    <option value="Jarayonda">Jarayonda</option>
                                    <option value="Tayyor">Tayyor</option>
                                    <option value="Yetkazildi">Yetkazildi</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Soni (dona) *</label>
                                <input type="number" min="1" max="100000" class="form-control admin-input" name="quantity" id="fQuantity" value="10" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">1 dona narxi (so'm) *</label>
                                <input type="number" min="1000" step="1000" class="form-control admin-input" name="unit_price" id="fUnitPrice" value="150000" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Jami summa (avto)</label>
                                <input type="text" class="form-control admin-input fw-bold text-info" id="fTotalPreview" readonly value="1,500,000 so'm">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Izoh</label>
                                <textarea class="form-control admin-input" name="notes" id="fNotes" rows="2" placeholder="Qo'shimcha izoh (ixtiyoriy)..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary border-opacity-25">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Bekor qilish</button>
                        <button type="submit" class="btn grad-btn px-4" id="orderSaveBtn">
                            <i class="bi bi-check2-circle me-1"></i>Saqlash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast bildirishnoma -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <div id="liveToast" class="toast align-items-center text-bg-dark border border-info" role="alert">
            <div class="d-flex">
                <div class="toast-body" id="toastMsg">Bajarildi</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const CSRF_TOKEN = <?= json_encode($csrf) ?>;
        const IS_ADMIN = <?= json_encode($isAdmin) ?>;
        const CURRENT_USER_ID = <?= json_encode((int) $user['id']) ?>;

        // XSS himoyasi uchun JS escape
        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatMoney(num) {
            return Number(num || 0).toLocaleString('uz-UZ') + " so'm";
        }

        // Sidebar ochish/yopish
        document.getElementById('menuToggleBtn').addEventListener('click', () => {
            if (window.innerWidth >= 992) {
                document.body.classList.toggle('sidebar-collapsed');
            } else {
                document.body.classList.toggle('sidebar-open');
            }
        });

        // Tonggi / Tungi rejim (Kuki bilan saqlash)
        const themeBtn = document.getElementById('themeToggleBtn');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');

        function applyTheme(mode) {
            const isLight = mode === 'light';
            document.body.classList.toggle('light-mode', isLight);
            themeIcon.className = isLight ? 'bi bi-moon-stars-fill me-1' : 'bi bi-sun-fill me-1';
            themeText.textContent = isLight ? 'Tungi rejim' : 'Tonggi rejim';
        }
        if (document.cookie.includes('urgut_theme=light')) applyTheme('light');
        themeBtn.addEventListener('click', () => {
            const next = document.body.classList.contains('light-mode') ? 'dark' : 'light';
            document.cookie = `urgut_theme=${next}; path=/; max-age=${30 * 86400}; SameSite=Lax`;
            applyTheme(next);
        });

        // Toast ko'rsatish
        const toastEl = document.getElementById('liveToast');
        const toastMsg = document.getElementById('toastMsg');
        const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
        function showToast(msg, ok = true) {
            toastEl.className = `toast align-items-center text-white border ${ok ? 'bg-success border-success' : 'bg-danger border-danger'}`;
            toastMsg.textContent = msg;
            toast.show();
        }

        if (IS_ADMIN) {
            let cachedOrders = [];
            const orderModal = new bootstrap.Modal(document.getElementById('orderModal'));

            // Avtomatik narx kalkulyatori (JS interaktivlik)
            const fQty = document.getElementById('fQuantity');
            const fPrice = document.getElementById('fUnitPrice');
            const fTotal = document.getElementById('fTotalPreview');
            function updateTotalPreview() {
                const total = (parseInt(fQty.value, 10) || 0) * (parseInt(fPrice.value, 10) || 0);
                fTotal.value = formatMoney(total);
            }
            fQty.addEventListener('input', updateTotalPreview);
            fPrice.addEventListener('input', updateTotalPreview);

            // AJAX #6: Jonli statistika yuklash
            async function loadStats() {
                try {
                    const res = await fetch('api/stats.php');
                    const data = await res.json();
                    if (!data.ok) return;
                    document.getElementById('statOrders').textContent = `${data.total_orders} ta`;
                    document.getElementById('statItems').textContent = `${Number(data.total_items).toLocaleString('uz-UZ')} dona`;
                    document.getElementById('statRevenue').textContent = formatMoney(data.total_revenue);
                    document.getElementById('statUsers').textContent = `${data.total_users} nafar`;
                } catch {}
            }

            // AJAX #2: Buyurtmalarni qidiruv, filtr va saralash bilan yuklash
            async function loadOrders() {
                const params = new URLSearchParams({
                    q: document.getElementById('filterSearch').value.trim(),
                    category: document.getElementById('filterCategory').value,
                    status: document.getElementById('filterStatus').value,
                    sort: document.getElementById('filterSort').value,
                });
                const tbody = document.getElementById('ordersTableBody');
                try {
                    const res = await fetch(`api/orders_list.php?${params.toString()}`);
                    const data = await res.json();
                    if (!data.ok) {
                        tbody.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">${escapeHtml(data.message)}</td></tr>`;
                        return;
                    }
                    cachedOrders = data.orders;
                    document.getElementById('ordersCountBadge').textContent = `Topildi: ${data.count} ta`;

                    if (data.orders.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 opacity-75">Mos buyurtma topilmadi.</td></tr>';
                        return;
                    }

                    tbody.innerHTML = data.orders.map(o => `
                        <tr>
                            <td class="fw-bold text-info">#${o.id}</td>
                            <td>
                                <div class="fw-semibold">${escapeHtml(o.customer_name)}</div>
                                <small class="opacity-75">${escapeHtml(o.phone)}</small>
                            </td>
                            <td>
                                <div class="fw-semibold">${escapeHtml(o.product_name)}</div>
                                ${o.notes ? `<small class="opacity-75">${escapeHtml(o.notes)}</small>` : ''}
                            </td>
                            <td><span class="badge bg-primary bg-opacity-75">${escapeHtml(o.category)}</span></td>
                            <td>${Number(o.quantity).toLocaleString('uz-UZ')} dona</td>
                            <td class="fw-bold text-success">${formatMoney(o.total_price)}</td>
                            <td>
                                <select class="form-select admin-select status-select" data-id="${o.id}">
                                    ${['Yangi', 'Jarayonda', 'Tayyor', 'Yetkazildi'].map(st =>
                                        `<option value="${st}" ${o.status === st ? 'selected' : ''}>${st}</option>`
                                    ).join('')}
                                </select>
                            </td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-info me-1 edit-order-btn" data-id="${o.id}" title="Tahrirlash">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-order-btn" data-id="${o.id}" title="O'chirish">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `).join('');
                } catch {
                    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Server bilan aloqa uzildi.</td></tr>';
                }
            }

            // Qidiruv va filtr hodisalari
            let searchTimer = null;
            document.getElementById('filterSearch').addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadOrders, 250);
            });
            ['filterCategory', 'filterStatus', 'filterSort'].forEach(id => {
                document.getElementById(id).addEventListener('change', loadOrders);
            });

            // Yangi buyurtma modalini ochish
            document.getElementById('openCreateModalBtn').addEventListener('click', () => {
                document.getElementById('orderForm').reset();
                document.getElementById('orderId').value = '';
                document.getElementById('orderFormAlert').classList.add('d-none');
                document.getElementById('orderModalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Yangi buyurtma qo\'shish';
                updateTotalPreview();
                orderModal.show();
            });

            // Jadval ichidagi tugmalar (Edit, Delete, Tezkor Status)
            document.getElementById('ordersTableBody').addEventListener('click', async (e) => {
                const editBtn = e.target.closest('.edit-order-btn');
                if (editBtn) {
                    const id = Number(editBtn.dataset.id);
                    const order = cachedOrders.find(x => Number(x.id) === id);
                    if (!order) return;
                    document.getElementById('orderId').value = order.id;
                    document.getElementById('fCustomerName').value = order.customer_name;
                    document.getElementById('fPhone').value = order.phone;
                    document.getElementById('fProductName').value = order.product_name;
                    document.getElementById('fCategory').value = order.category;
                    document.getElementById('fStatus').value = order.status;
                    document.getElementById('fQuantity').value = order.quantity;
                    document.getElementById('fUnitPrice').value = order.unit_price;
                    document.getElementById('fNotes').value = order.notes || '';
                    document.getElementById('orderFormAlert').classList.add('d-none');
                    document.getElementById('orderModalTitle').innerHTML = `<i class="bi bi-pencil-square me-2"></i>Buyurtma #${order.id} ni tahrirlash`;
                    updateTotalPreview();
                    orderModal.show();
                    return;
                }

                // AJAX #5: Buyurtmani o'chirish
                const delBtn = e.target.closest('.delete-order-btn');
                if (delBtn) {
                    const id = delBtn.dataset.id;
                    if (!confirm(`#${id} raqamli buyurtmani bazadan o'chirishga ishonchingiz komilmi?`)) return;
                    const fd = new FormData();
                    fd.append('id', id);
                    fd.append('csrf_token', CSRF_TOKEN);
                    const res = await fetch('api/orders_delete.php', { method: 'POST', body: fd });
                    const data = await res.json();
                    showToast(data.message, data.ok);
                    if (data.ok) {
                        loadOrders();
                        loadStats();
                    }
                }
            });

            // AJAX #4 (tezkor): Status o'zgartirish
            document.getElementById('ordersTableBody').addEventListener('change', async (e) => {
                const sel = e.target.closest('.status-select');
                if (!sel) return;
                const fd = new FormData();
                fd.append('id', sel.dataset.id);
                fd.append('status', sel.value);
                fd.append('mode', 'status_only');
                fd.append('csrf_token', CSRF_TOKEN);
                const res = await fetch('api/orders_update.php', { method: 'POST', body: fd });
                const data = await res.json();
                showToast(data.message, data.ok);
                loadStats();
            });

            // AJAX #3 va #4: Buyurtma saqlash (CREATE / UPDATE)
            document.getElementById('orderForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('orderFormAlert');
                alertBox.classList.add('d-none');

                const id = document.getElementById('orderId').value;
                const url = id ? 'api/orders_update.php' : 'api/orders_create.php';
                const fd = new FormData(e.target);

                const res = await fetch(url, { method: 'POST', body: fd });
                const data = await res.json();

                if (data.ok) {
                    orderModal.hide();
                    showToast(data.message, true);
                    loadOrders();
                    loadStats();
                } else {
                    const firstErr = data.errors ? Object.values(data.errors)[0] : data.message;
                    alertBox.textContent = firstErr || 'Xatolik yuz berdi.';
                    alertBox.classList.remove('d-none');
                }
            });

            // AJAX #7: Foydalanuvchilar ro'yxati
            async function loadUsers() {
                const tbody = document.getElementById('usersTableBody');
                try {
                    const res = await fetch('api/users.php');
                    const data = await res.json();
                    if (!data.ok) return;
                    tbody.innerHTML = data.users.map(u => `
                        <tr>
                            <td class="text-info fw-bold">#${u.id}</td>
                            <td class="fw-semibold">${escapeHtml(u.full_name)}</td>
                            <td><code>${escapeHtml(u.username)}</code></td>
                            <td>${escapeHtml(u.email)}</td>
                            <td>
                                <span class="badge ${u.role === 'admin' ? 'bg-danger' : 'bg-secondary'} text-uppercase">
                                    ${escapeHtml(u.role)}
                                </span>
                            </td>
                            <td class="text-end">
                                ${Number(u.id) === CURRENT_USER_ID
                                    ? '<span class="small opacity-50">Joriy hisob</span>'
                                    : `
                                        <button class="btn btn-sm btn-outline-warning me-1 toggle-role-btn" data-id="${u.id}">
                                            Rolni almashtirish
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger delete-user-btn" data-id="${u.id}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    `
                                }
                            </td>
                        </tr>
                    `).join('');
                } catch {}
            }

            document.getElementById('usersTableBody').addEventListener('click', async (e) => {
                const roleBtn = e.target.closest('.toggle-role-btn');
                const delBtn = e.target.closest('.delete-user-btn');
                if (!roleBtn && !delBtn) return;

                const fd = new FormData();
                fd.append('csrf_token', CSRF_TOKEN);
                if (roleBtn) {
                    fd.append('action', 'toggle_role');
                    fd.append('id', roleBtn.dataset.id);
                } else {
                    if (!confirm("Foydalanuvchini o'chirishga ishonchingiz komilmi?")) return;
                    fd.append('action', 'delete');
                    fd.append('id', delBtn.dataset.id);
                }
                const res = await fetch('api/users.php', { method: 'POST', body: fd });
                const data = await res.json();
                showToast(data.message, data.ok);
                if (data.ok) {
                    loadUsers();
                    loadStats();
                }
            });

            // Boshlang'ich yuklash
            loadStats();
            loadOrders();
            loadUsers();
        }
    </script>
</body>
</html>
