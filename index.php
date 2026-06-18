<?php
require_once 'includes/auth.php';
startSession();

if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error   = '';
$success = '';
$mode    = $_GET['mode'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (($_POST['action'] ?? '') === 'register') {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = $_POST['password']         ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!$username || !$email || !$password)        $error = 'Semua field wajib diisi';
        elseif (strlen($username) < 3)                  $error = 'Username minimal 3 karakter';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Format email tidak valid';
        elseif (strlen($password) < 6)                  $error = 'Password minimal 6 karakter';
        elseif ($password !== $confirm)                  $error = 'Password tidak cocok';
        else {
            $result = register($username, $email, $password);
            if ($result['success']) { $success = 'Akun berhasil dibuat! Silakan login.'; $mode = 'login'; }
            else $error = $result['error'];
        }

    } elseif (($_POST['action'] ?? '') === 'login') {
        $emailOrUser = trim($_POST['email_or_username'] ?? '');
        $password    = $_POST['password'] ?? '';

        if (!$emailOrUser || !$password) $error = 'Semua field wajib diisi';
        else {
            $result = login($emailOrUser, $password);
            if ($result['success']) { header('Location: dashboard.php'); exit; }
            else $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>TabunganKu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ── Reset ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ── Page ── */
:root {
    --orange:  #f97316;
    --red:     #ef4444;
    --gray-50: #f9fafb;
    --gray-100:#f3f4f6;
    --gray-200:#e5e7eb;
    --gray-400:#9ca3af;
    --gray-500:#6b7280;
    --gray-700:#374151;
    --gray-900:#111827;
    --radius:  14px;
}

body {
    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
    background: #f5f5f7;
    min-height: 100vh;
    min-height: 100dvh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: env(safe-area-inset-top, 1.5rem) 1rem env(safe-area-inset-bottom, 1.5rem);
    /* Subtle grid pattern background */
    background-image: radial-gradient(circle at 1px 1px, rgba(0,0,0,0.04) 1px, transparent 0);
    background-size: 28px 28px;
    background-color: #f0f0f2;
}

/* ── Card ── */
.card {
    background: #ffffff;
    border-radius: 24px;
    width: 100%;
    max-width: 390px;
    box-shadow:
        0 1px 2px rgba(0,0,0,0.06),
        0 8px 32px rgba(0,0,0,0.09),
        0 24px 64px rgba(0,0,0,0.07);
    overflow: hidden;
    animation: cardIn .45s cubic-bezier(.22,1,.36,1) both;
}
@keyframes cardIn {
    from { opacity:0; transform:translateY(24px) scale(.97); }
    to   { opacity:1; transform:translateY(0)    scale(1); }
}

/* ── Brand header ── */
.brand {
    padding: 2.25rem 2rem 1.75rem;
    text-align: center;
}
.logo-mark {
    width: 56px; height: 56px;
    background: linear-gradient(145deg, #f97316, #ef4444);
    border-radius: 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.65rem;
    margin-bottom: .85rem;
    box-shadow: 0 4px 16px rgba(249,115,22,.35), inset 0 1px 0 rgba(255,255,255,.25);
    position: relative;
}
/* subtle shine */
.logo-mark::after {
    content: '';
    position: absolute;
    top: 5px; left: 8px;
    width: 60%; height: 38%;
    background: rgba(255,255,255,.22);
    border-radius: 50%;
    filter: blur(3px);
}
.brand-name {
    font-size: 1.35rem;
    font-weight: 800;
    color: var(--gray-900);
    letter-spacing: -.03em;
    line-height: 1;
}
.brand-tag {
    font-size: .8rem;
    color: var(--gray-400);
    margin-top: .35rem;
    font-weight: 500;
}

/* ── Tabs ── */
.tabs {
    display: flex;
    margin: 0 1.5rem 1.5rem;
    background: var(--gray-100);
    border-radius: 12px;
    padding: 3px;
    gap: 3px;
}
.tab {
    flex: 1; padding: .62rem;
    border: none; border-radius: 9px;
    font-family: inherit;
    font-weight: 700; font-size: .875rem;
    color: var(--gray-400);
    background: transparent;
    cursor: pointer;
    transition: all .22s ease;
    -webkit-tap-highlight-color: transparent;
}
.tab.active {
    background: white;
    color: var(--orange);
    box-shadow: 0 1px 6px rgba(0,0,0,.09);
}

/* ── Alert ── */
.alert {
    margin: 0 1.5rem .25rem;
    padding: .7rem 1rem;
    border-radius: 10px;
    font-size: .835rem;
    font-weight: 600;
    animation: alertIn .25s ease;
    display: flex;
    align-items: center;
    gap: .5rem;
}
@keyframes alertIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:none} }
.alert-error   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.alert-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }

/* ── Form body ── */
.form-body { padding: 1.25rem 1.5rem 1.5rem; }
.form-hidden { display: none !important; }

.field { margin-bottom: 1rem; }
.field label {
    display: block;
    font-size: .795rem;
    font-weight: 700;
    color: var(--gray-700);
    margin-bottom: .4rem;
    letter-spacing: .01em;
}
.input-wrap { position: relative; }
.field input {
    width: 100%;
    padding: .78rem 1rem;
    border: 1.5px solid var(--gray-200);
    border-radius: var(--radius);
    font-family: inherit;
    font-size: .915rem;
    color: var(--gray-900);
    background: var(--gray-50);
    outline: none;
    transition: border-color .18s, box-shadow .18s, background .18s;
    -webkit-appearance: none;
}
.field input:focus {
    border-color: var(--orange);
    background: white;
    box-shadow: 0 0 0 3.5px rgba(249,115,22,.12);
}
.field input::placeholder { color: var(--gray-400); }

/* password toggle eye */
.eye-btn {
    position: absolute;
    right: .85rem; top: 50%;
    transform: translateY(-50%);
    background: none; border: none;
    cursor: pointer; padding: .25rem;
    color: var(--gray-400);
    font-size: 1.05rem;
    line-height: 1;
    transition: color .15s;
    -webkit-tap-highlight-color: transparent;
}
.eye-btn:hover { color: var(--gray-700); }
.field input[type="password"], .field input.pw-text {
    padding-right: 2.8rem;
}

/* ── Submit button ── */
.btn-submit {
    width: 100%;
    padding: .88rem 1rem;
    background: linear-gradient(135deg, #f97316 0%, #ef4444 100%);
    color: white;
    border: none;
    border-radius: var(--radius);
    font-family: inherit;
    font-size: .95rem;
    font-weight: 700;
    cursor: pointer;
    letter-spacing: .01em;
    margin-top: .25rem;
    box-shadow: 0 4px 18px rgba(249,115,22,.38);
    transition: transform .18s ease, box-shadow .18s ease, opacity .18s;
    -webkit-tap-highlight-color: transparent;
    position: relative;
    overflow: hidden;
}
.btn-submit::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(255,255,255,.12) 0%, transparent 60%);
    pointer-events: none;
}
.btn-submit:hover   { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(249,115,22,.44); }
.btn-submit:active  { transform: translateY(0);    box-shadow: 0 3px 10px rgba(249,115,22,.30); opacity:.92; }
.btn-submit:disabled { opacity: .65; cursor: default; transform: none; }

/* ── Feature pills ── */
.features {
    display: flex;
    gap: .5rem;
    padding: 0 1.5rem 1.5rem;
}
.feat {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: .3rem;
    padding: .65rem .4rem;
    background: #fff7ed;
    border-radius: 12px;
    text-decoration: none;
    transition: background .15s;
}
.feat-icon { font-size: 1.1rem; line-height: 1; }
.feat-text {
    font-size: .65rem;
    font-weight: 700;
    color: #c2410c;
    text-align: center;
    line-height: 1.3;
}

/* ── Footer ── */
.card-footer {
    padding: 1rem 1.5rem 1.75rem;
    border-top: 1px solid var(--gray-100);
    text-align: center;
    font-size: .78rem;
    color: var(--gray-400);
}
.card-footer a {
    color: var(--orange);
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

/* ── Mobile tweaks ── */
@media (max-width: 400px) {
    body { padding: .75rem .75rem 1.5rem; }
    .card { border-radius: 20px; }
    .brand { padding: 1.75rem 1.5rem 1.5rem; }
    .logo-mark { width: 50px; height: 50px; font-size: 1.45rem; }
    .form-body { padding: 1rem 1.25rem 1.25rem; }
    .features { padding: 0 1.25rem 1.25rem; }
    .tabs { margin: 0 1.25rem 1.25rem; }
    .alert { margin: 0 1.25rem .25rem; }
    .card-footer { padding: .85rem 1.25rem 1.5rem; }
}
</style>
</head>
<body>

<div class="card" id="mainCard">

    <!-- Brand -->
    <div class="brand">
        <div class="logo-mark">🔥</div>
        <div class="brand-name">TabunganKu</div>
        <div class="brand-tag">Kelola tabunganmu, raih impianmu</div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <button class="tab <?= $mode==='login'    ? 'active' : '' ?>" id="tabLogin"    onclick="switchMode('login')">Masuk</button>
        <button class="tab <?= $mode==='register' ? 'active' : '' ?>" id="tabRegister" onclick="switchMode('register')">Daftar</button>
    </div>

    <!-- Alerts -->
    <?php if ($error):   ?>
    <div class="alert alert-error"  id="alertBox"><span>⚠️</span> <?= htmlspecialchars($error) ?></div>
    <?php elseif ($success): ?>
    <div class="alert alert-success" id="alertBox"><span>✅</span> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- ═══ LOGIN ═══ -->
    <div id="loginForm" class="<?= $mode!=='login' ? 'form-hidden' : '' ?>">
        <form class="form-body" method="POST" onsubmit="setLoading(this)">
            <input type="hidden" name="action" value="login">

            <div class="field">
                <label for="l_user">Email atau Username</label>
                <input id="l_user" type="text" name="email_or_username"
                       placeholder="nama@email.com"
                       autocomplete="username" autocapitalize="none"
                       spellcheck="false" required>
            </div>

            <div class="field">
                <label for="l_pass">Password</label>
                <div class="input-wrap">
                    <input id="l_pass" type="password" name="password"
                           placeholder="••••••••"
                           autocomplete="current-password" required>
                    <button type="button" class="eye-btn" onclick="togglePw('l_pass',this)" tabindex="-1" aria-label="Tampilkan password">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit">Masuk →</button>
        </form>

        <!-- Feature pills -->
        <div class="features">
            <div class="feat"><div class="feat-icon">🎯</div><div class="feat-text">Target Tabungan</div></div>
            <div class="feat"><div class="feat-icon">🔥</div><div class="feat-text">7 Level Api</div></div>
            <div class="feat"><div class="feat-icon">📊</div><div class="feat-text">Statistik</div></div>
        </div>

        <div class="card-footer">
            Belum punya akun? <a onclick="switchMode('register')">Daftar gratis →</a>
        </div>
    </div>

    <!-- ═══ REGISTER ═══ -->
    <div id="registerForm" class="<?= $mode!=='register' ? 'form-hidden' : '' ?>">
        <form class="form-body" method="POST" onsubmit="setLoading(this)">
            <input type="hidden" name="action" value="register">

            <div class="field">
                <label for="r_user">Username</label>
                <input id="r_user" type="text" name="username"
                       placeholder="username pilihan kamu"
                       autocomplete="username" autocapitalize="none"
                       spellcheck="false" minlength="3" required>
            </div>

            <div class="field">
                <label for="r_email">Email</label>
                <input id="r_email" type="email" name="email"
                       placeholder="nama@email.com"
                       autocomplete="email" required>
            </div>

            <div class="field">
                <label for="r_pass">Password</label>
                <div class="input-wrap">
                    <input id="r_pass" type="password" name="password"
                           placeholder="Min. 6 karakter"
                           autocomplete="new-password" minlength="6" required>
                    <button type="button" class="eye-btn" onclick="togglePw('r_pass',this)" tabindex="-1" aria-label="Tampilkan password">👁️</button>
                </div>
            </div>

            <div class="field">
                <label for="r_confirm">Konfirmasi Password</label>
                <div class="input-wrap">
                    <input id="r_confirm" type="password" name="confirm_password"
                           placeholder="Ulangi password"
                           autocomplete="new-password" required>
                    <button type="button" class="eye-btn" onclick="togglePw('r_confirm',this)" tabindex="-1" aria-label="Tampilkan password">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit">Buat Akun Gratis →</button>
        </form>

        <div class="card-footer">
            Sudah punya akun? <a onclick="switchMode('login')">Masuk →</a>
        </div>
    </div>

</div><!-- /card -->

<script>
/* ── Tab switch ── */
function switchMode(mode) {
    const isLogin = mode === 'login';
    document.getElementById('loginForm').classList.toggle('form-hidden', !isLogin);
    document.getElementById('registerForm').classList.toggle('form-hidden', isLogin);
    document.getElementById('tabLogin').classList.toggle('active', isLogin);
    document.getElementById('tabRegister').classList.toggle('active', !isLogin);
    // remove any alert that was from the other tab
    const a = document.getElementById('alertBox');
    if (a) a.remove();
    // focus first input
    const first = document.querySelector('#' + (isLogin ? 'loginForm' : 'registerForm') + ' input:not([type=hidden])');
    setTimeout(() => first?.focus(), 50);
}

/* ── Password show/hide ── */
function togglePw(inputId, btn) {
    const el = document.getElementById(inputId);
    const isText = el.type === 'text';
    el.type = isText ? 'password' : 'text';
    btn.textContent = isText ? '👁️' : '🙈';
}

/* ── Submit loading state ── */
function setLoading(form) {
    const btn = form.querySelector('.btn-submit');
    if (!btn) return;
    btn.disabled = true;
    btn.textContent = '⏳ Memproses...';
}
</script>
</body>
</html>
