<?php
declare(strict_types=1);
require_once __DIR__ . '/config/security.php';
start_secure_session();

$user = current_user();
$csrf = csrf_token();
$lastUser = clean_input($_COOKIE['urgut_last_user'] ?? '', 50);
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👕 "Urgutning ko'ylaklari" - Tizimga Kirish</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
            background-color: #030712;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        .bg-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(90px);
            z-index: 0;
            opacity: 0.45;
            animation: floatOrb 10s infinite alternate ease-in-out;
        }
        .orb-1 {
            width: 380px;
            height: 380px;
            background: #00c6ff;
            top: -100px;
            left: -100px;
        }
        .orb-2 {
            width: 420px;
            height: 420px;
            background: #2563eb;
            bottom: -120px;
            right: -100px;
            animation-delay: -5s;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(40px, 30px) scale(1.1); }
        }

        .login-card {
            position: relative;
            z-index: 1;
            max-width: 1000px;
            width: 100%;
            background: rgba(11, 19, 43, 0.88);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1.5px solid rgba(0, 198, 255, 0.45);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65), 0 0 35px rgba(0, 198, 255, 0.25);
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .auth-tabs {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 14px;
            padding: 4px;
        }
        .auth-tab-btn {
            border: none;
            border-radius: 10px;
            padding: 9px 14px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #94a3b8;
            background: transparent;
            transition: all 0.25s ease;
        }
        .auth-tab-btn.active {
            background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(0, 114, 255, 0.35);
        }

        .custom-input-group {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(15, 23, 42, 0.72);
            transition: all 0.25s ease;
        }
        .custom-input-group:focus-within {
            border-color: #38bdf8;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.15);
            background: rgba(15, 23, 42, 0.95);
        }
        .custom-input-group .input-group-text {
            background: transparent;
            border: none;
            color: #38bdf8;
            padding-left: 15px;
        }
        .custom-input-group .form-control {
            background: transparent;
            border: none;
            color: #f8fafc;
            padding: 12px 14px 12px 6px;
            font-size: 0.94rem;
        }
        .custom-input-group .form-control::placeholder {
            color: #94a3b8;
        }
        .custom-input-group .form-control:focus {
            box-shadow: none;
            color: #ffffff;
        }

        .toggle-pass-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding-right: 15px;
            transition: color 0.2s;
        }
        .toggle-pass-btn:hover { color: #38bdf8; }

        .submit-btn {
            background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%);
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            letter-spacing: 0.3px;
            box-shadow: 0 8px 20px rgba(0, 114, 255, 0.35);
            transition: all 0.25s ease;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(0, 198, 255, 0.55);
            background: linear-gradient(135deg, #38bdf8 0%, #2563eb 100%);
        }

        .login-banner-side {
            background: linear-gradient(135deg, #0072ff 0%, #0a1f7a 55%, #03045e 100%);
            position: relative;
            overflow: hidden;
            box-shadow: inset 0 0 35px rgba(0, 0, 0, 0.35);
        }
        @media (min-width: 992px) {
            .login-banner-side {
                border-top-left-radius: 145px;
                border-bottom-left-radius: 45px;
            }
        }
        .login-banner-side::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px);
            background-size: 22px 22px;
            opacity: 0.55;
        }
        .banner-content { position: relative; z-index: 2; }

        .brand-icon-box {
            width: 78px;
            height: 78px;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        }

        .demo-box {
            background: rgba(2, 6, 23, 0.45);
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 14px;
            padding: 12px 16px;
            font-size: 0.84rem;
        }
        .strength-bar {
            height: 5px;
            border-radius: 4px;
            background: rgba(148, 163, 184, 0.2);
            overflow: hidden;
        }
        .strength-fill {
            height: 100%;
            width: 0;
            transition: width 0.25s ease, background-color 0.25s ease;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3 p-md-4">

    <div class="bg-orb orb-1"></div>
    <div class="bg-orb orb-2"></div>

    <div class="card login-card">
        <div class="row g-0">

            <!-- Chap tomon: Login va Ro'yxatdan o'tish -->
            <div class="col-lg-6 p-4 p-sm-5 d-flex flex-column justify-content-center">
                <div class="text-center mb-3">
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill px-3 py-2 mb-2">
                        <i class="bi bi-shield-lock-fill me-1"></i> ERP Boshqaruv Paneli
                    </span>
                    <h2 class="text-white fw-bold mb-1" id="authHeading">Tizimga kirish</h2>
                    <p class="small mb-0" style="color:#94a3b8;" id="authSubheading">
                        Davom etish uchun hisob ma'lumotlaringizni kiriting
                    </p>
                </div>

                <?php if ($user): ?>
                    <div class="alert alert-info bg-info bg-opacity-10 border-info border-opacity-50 text-light small d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <i class="bi bi-person-check-fill text-info me-1"></i>
                            Siz <strong><?= e($user['full_name']) ?></strong> (<?= e($user['role']) ?>) sifatida kirgansiz.
                        </div>
                        <div class="d-flex gap-1">
                            <a href="<?= $user['role'] === 'admin' ? 'admin.php' : 'dashboard.html' ?>" class="btn btn-sm btn-info text-dark fw-semibold">O'tish</a>
                            <a href="logout.php" class="btn btn-sm btn-outline-danger">Chiqish</a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Tab almashtirgich (JS interaktivlik #1) -->
                <div class="auth-tabs d-grid grid-template-columns-2 mb-3" style="display:grid; grid-template-columns: 1fr 1fr; gap:4px;">
                    <button type="button" class="auth-tab-btn active" id="tabLoginBtn">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Kirish
                    </button>
                    <button type="button" class="auth-tab-btn" id="tabRegisterBtn">
                        <i class="bi bi-person-plus me-1"></i>Ro'yxatdan o'tish
                    </button>
                </div>

                <!-- Umumiy xabar joyi -->
                <div id="authAlert" class="alert d-none py-2 px-3 small mb-3" role="alert"></div>

                <!-- LOGIN FORMASI -->
                <form id="loginForm" method="POST" action="api/auth.php" novalidate>
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                    <div class="mb-3">
                        <label for="loginUsername" class="form-label text-light small fw-medium">Foydalanuvchi nomi</label>
                        <div class="input-group custom-input-group">
                            <span class="input-group-text"><i class="bi bi-person-fill fs-5"></i></span>
                            <input type="text" id="loginUsername" name="username" class="form-control"
                                   value="<?= e($lastUser) ?>" placeholder="Masalan: admin" required autocomplete="username">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="loginPassword" class="form-label text-light small fw-medium">Parol</label>
                        <div class="input-group custom-input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill fs-5"></i></span>
                            <input type="password" id="loginPassword" name="password" class="form-control"
                                   placeholder="Parolingizni kiriting" required autocomplete="current-password">
                            <button type="button" class="toggle-pass-btn" data-target="loginPassword" title="Parolni ko'rsatish">
                                <i class="bi bi-eye fs-5"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input bg-transparent border-secondary" type="checkbox" id="rememberMe" name="remember" value="1">
                            <label class="form-check-label small" style="color:#cbd5e1;" for="rememberMe">
                                Eslab qolish (Kuki)
                            </label>
                        </div>
                        <button type="button" class="btn btn-link p-0 text-info small text-decoration-none fw-medium"
                                data-bs-toggle="modal" data-bs-target="#helpModal">
                            Yordam / Demo kirish
                        </button>
                    </div>

                    <button type="submit" class="btn btn-primary submit-btn w-100 text-white" id="loginSubmitBtn">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Tizimga kirish
                    </button>
                </form>

                <!-- RO'YXATDAN O'TISH FORMASI -->
                <form id="registerForm" method="POST" action="api/auth.php" class="d-none" novalidate>
                    <input type="hidden" name="action" value="register">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                    <div class="mb-2">
                        <label for="regFullName" class="form-label text-light small fw-medium">Ism va familiya</label>
                        <div class="input-group custom-input-group">
                            <span class="input-group-text"><i class="bi bi-person-vcard-fill"></i></span>
                            <input type="text" id="regFullName" name="full_name" class="form-control" placeholder="Masalan: Jasur Karimov" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label for="regUsername" class="form-label text-light small fw-medium">Login</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-at"></i></span>
                                <input type="text" id="regUsername" name="username" class="form-control" placeholder="jasur_01" required>
                            </div>
                            <div id="usernameCheckMsg" class="small mt-1" style="min-height:18px;"></div>
                        </div>
                        <div class="col-sm-6">
                            <label for="regEmail" class="form-label text-light small fw-medium">Email</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                                <input type="email" id="regEmail" name="email" class="form-control" placeholder="mail@example.uz" required>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label for="regPassword" class="form-label text-light small fw-medium">Parol</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" id="regPassword" name="password" class="form-control" placeholder="Kamida 6 belgi" required>
                                <button type="button" class="toggle-pass-btn" data-target="regPassword" title="Parolni ko'rsatish">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label for="regPasswordConfirm" class="form-label text-light small fw-medium">Parolni tasdiqlang</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-check2-circle"></i></span>
                                <input type="password" id="regPasswordConfirm" name="password_confirm" class="form-control" placeholder="Qayta kiriting" required>
                            </div>
                        </div>
                    </div>

                    <!-- Parol kuchi indikatori (JS interaktivlik #2) -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1" style="color:#94a3b8;">
                            <span>Parol mustahkamligi:</span>
                            <span id="strengthText">—</span>
                        </div>
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary submit-btn w-100 text-white" id="regSubmitBtn">
                        <i class="bi bi-person-plus-fill me-2"></i>Ro'yxatdan o'tish
                    </button>
                </form>
            </div>

            <!-- O'ng tomon: Banner -->
            <div class="col-lg-6 login-banner-side p-4 p-sm-5 d-flex flex-column justify-content-center align-items-center text-center text-white">
                <div class="banner-content w-100">
                    <div class="brand-icon-box">
                        <i class="bi bi-shop-window fs-1 text-info"></i>
                    </div>
                    <h1 class="fw-bold fst-italic display-5 mb-2">XUSH KELIBSIZ!</h1>
                    <p class="lead text-light text-opacity-75 mb-4 px-lg-2 fs-6">
                        <strong>"Urgutning ko'ylaklari"</strong> — tikuvchilik korxonasi boshqaruv tizimi
                    </p>

                    <div class="demo-box text-start mx-auto" style="max-width: 340px;">
                        <div class="fw-bold text-info mb-2">
                            <i class="bi bi-key-fill me-1"></i>Demo kirish ma'lumotlari:
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Admin: <code>admin</code> / <code>admin123</code></span>
                            <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 small quick-fill-btn"
                                    data-user="admin" data-pass="admin123" style="font-size:11px;">To'ldirish</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Xodim: <code>xodim</code> / <code>xodim123</code></span>
                            <button type="button" class="btn btn-xs btn-outline-light py-0 px-2 small quick-fill-btn"
                                    data-user="xodim" data-pass="xodim123" style="font-size:11px;">To'ldirish</button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Yordam Modal (qora dizaynga mos) -->
    <div class="modal fade" id="helpModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-light border border-info border-opacity-50" style="background:#0f172a; border-radius:18px;">
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title text-info fw-bold"><i class="bi bi-info-circle me-2"></i>Tizimga kirish bo'yicha yordam</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small" style="color:#cbd5e1;">
                    <p><strong>Admin sahifasiga kirish</strong> uchun <code>admin</code> / <code>admin123</code> orqali kiring.</p>
                    <p><strong>Oddiy xodim</strong> sifatida <code>xodim</code> / <code>xodim123</code> orqali kirishingiz yoki "Ro'yxatdan o'tish" bo'limidan yangi hisob ochishingiz mumkin.</p>
                    <p class="mb-0 text-info"><i class="bi bi-shield-check me-1"></i>"Eslab qolish" belgilansa, xavfsiz HttpOnly kuki orqali sessiyangiz saqlanadi.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const tabLoginBtn = document.getElementById('tabLoginBtn');
        const tabRegisterBtn = document.getElementById('tabRegisterBtn');
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const authHeading = document.getElementById('authHeading');
        const authSubheading = document.getElementById('authSubheading');
        const authAlert = document.getElementById('authAlert');

        function showAlert(message, type = 'danger') {
            authAlert.className = `alert alert-${type} py-2 px-3 small mb-3`;
            authAlert.textContent = message;
            authAlert.classList.remove('d-none');
        }
        function hideAlert() {
            authAlert.classList.add('d-none');
        }

        // Tab almashtirish
        function switchTab(mode) {
            hideAlert();
            if (mode === 'login') {
                tabLoginBtn.classList.add('active');
                tabRegisterBtn.classList.remove('active');
                loginForm.classList.remove('d-none');
                registerForm.classList.add('d-none');
                authHeading.textContent = 'Tizimga kirish';
                authSubheading.textContent = "Davom etish uchun hisob ma'lumotlaringizni kiriting";
            } else {
                tabRegisterBtn.classList.add('active');
                tabLoginBtn.classList.remove('active');
                registerForm.classList.remove('d-none');
                loginForm.classList.add('d-none');
                authHeading.textContent = "Ro'yxatdan o'tish";
                authSubheading.textContent = "Yangi foydalanuvchi hisobini yarating";
            }
        }
        tabLoginBtn.addEventListener('click', () => switchTab('login'));
        tabRegisterBtn.addEventListener('click', () => switchTab('register'));

        // Parolni ko'rsatish / yashirish
        document.querySelectorAll('.toggle-pass-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.target);
                const icon = btn.querySelector('i');
                const isPass = input.type === 'password';
                input.type = isPass ? 'text' : 'password';
                icon.className = isPass ? 'bi bi-eye-slash fs-5' : 'bi bi-eye fs-5';
            });
        });

        // Demo tugmalari bilan tezkor to'ldirish
        document.querySelectorAll('.quick-fill-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                switchTab('login');
                document.getElementById('loginUsername').value = btn.dataset.user;
                document.getElementById('loginPassword').value = btn.dataset.pass;
            });
        });

        // Parol mustahkamligini real-time tekshirish
        const regPass = document.getElementById('regPassword');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');

        regPass.addEventListener('input', () => {
            const val = regPass.value;
            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const levels = [
                { w: '0%', color: 'transparent', text: '—' },
                { w: '25%', color: '#ef4444', text: 'Juda kuchsiz' },
                { w: '50%', color: '#f59e0b', text: "O'rtacha" },
                { w: '75%', color: '#38bdf8', text: 'Yaxshi' },
                { w: '100%', color: '#22c55e', text: 'Kuchli' },
            ];
            const lvl = levels[Math.min(score, 4)];
            strengthFill.style.width = lvl.w;
            strengthFill.style.backgroundColor = lvl.color;
            strengthText.textContent = lvl.text;
            strengthText.style.color = lvl.color === 'transparent' ? '#94a3b8' : lvl.color;
        });

        // AJAX: Login bandligini real-time tekshirish
        let usernameTimer = null;
        const regUsername = document.getElementById('regUsername');
        const usernameCheckMsg = document.getElementById('usernameCheckMsg');

        regUsername.addEventListener('input', () => {
            clearTimeout(usernameTimer);
            const val = regUsername.value.trim();
            if (val.length < 3) {
                usernameCheckMsg.textContent = '';
                return;
            }
            usernameTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`api/auth.php?action=check_username&username=${encodeURIComponent(val)}`);
                    const data = await res.json();
                    usernameCheckMsg.textContent = data.message;
                    usernameCheckMsg.style.color = data.available ? '#4ade80' : '#f87171';
                } catch {
                    usernameCheckMsg.textContent = '';
                }
            }, 350);
        });

        // AJAX: Login va Ro'yxatdan o'tish formalarini yuborish
        async function handleAuthSubmit(form, submitBtn) {
            hideAlert();
            const originalHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Kuting...';

            try {
                const formData = new FormData(form);
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    body: formData,
                });
                const data = await res.json();

                if (data.ok) {
                    showAlert(data.message, 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect || 'dashboard.html';
                    }, 500);
                } else {
                    const firstErr = data.errors ? Object.values(data.errors)[0] : data.message;
                    showAlert(firstErr || 'Xatolik yuz berdi.', 'danger');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHtml;
                }
            } catch (err) {
                showAlert('Server bilan ulanishda xatolik yuz berdi.', 'danger');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
        }

        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            handleAuthSubmit(loginForm, document.getElementById('loginSubmitBtn'));
        });

        registerForm.addEventListener('submit', (e) => {
            e.preventDefault();
            handleAuthSubmit(registerForm, document.getElementById('regSubmitBtn'));
        });
    </script>
</body>
</html>
