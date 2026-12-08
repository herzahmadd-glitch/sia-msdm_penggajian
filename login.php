<?php
require_once 'config/koneksi.php';

if (pengguna()) {
    header('Location: index.php');
    exit;
}

$akun_list = require __DIR__ . '/config/pengguna.php';$err_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password =$_POST['password'] ?? '';

    if ($username === '' || $password === '') {$err_msg = 'Username dan password wajib diisi.';
    } elseif (isset($akun_list[$username]) && hash_equals((string)$akun_list[$username]['password'], (string)$password)) {
        $_SESSION['user'] = array_merge(['username' =>$username], $akun_list[$username]);
        kembali('index.php', 'Selamat datang, ' . ($akun_list[$username]['nama'] ?? $username) . '.', 'success');
    } else {
        $err_msg = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIA MBR Siklus Penggajian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --toska-dark: #0b4f52;
            --toska-mid: #0f6b6e;
            --toska-btn: #0f766e;
            --toska-soft: #e7f3f2;
        }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f4f7f7;
            color: #0f172a;
        }
        .login-split {
            min-height: 100vh;
            display: flex;
        }
        .left-brand-panel {
            flex: 0 0 46%;
            max-width: 46%;
            position: relative;
            overflow: hidden;
            background: linear-gradient(160deg, #0b4a4e 0%, #0f6c70 55%, #127c7f 100%);
            color: #ffffff;
            padding: 44px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .topo-pattern {
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0.22;
            background-image:
                repeating-radial-gradient(circle at 18% 28%, transparent 0, transparent 28px, rgba(255,255,255,0.28) 29px, transparent 30px),
                repeating-radial-gradient(circle at 82% 72%, transparent 0, transparent 36px, rgba(255,255,255,0.22) 37px, transparent 38px);
        }
        .brand-top, .brand-hero, .brand-foot {
            position: relative;
            z-index: 2;
        }
        .brand-header-row {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            font-weight: 800;
            font-size: 1.65rem;
            letter-spacing: -0.025em;
        }
        .brand-mark-svg {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
        }
        .brand-hero h1 {
            font-size: clamp(2rem, 3.1vw, 2.75rem);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.025em;
            margin-bottom: 16px;
            max-width: 420px;
        }
        .brand-hero p {
            font-size: 0.96rem;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.84);
            max-width: 400px;
            margin: 0;
        }
        .brand-foot {
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.65);
        }

        .right-form-panel {
            flex: 1;
            background: #f5f7f7;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 34px 30px;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.06);
        }
        .login-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--toska-dark);
            margin-bottom: 4px;
            letter-spacing: -0.02em;
        }
        .login-sub {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 22px;
        }
        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-control {
            border-radius: 9px;
            padding: 9px 12px;
            font-size: 0.88rem;
            border-color: #cbd5e1;
        }
        .form-control:focus {
            border-color: var(--toska-btn);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.14);
        }
        .input-group-text {
            border-radius: 9px;
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #64748b;
        }
        .btn-masuk {
            background: var(--toska-btn);
            border: 0;
            color: #ffffff;
            border-radius: 9px;
            padding: 10px 16px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .btn-masuk:hover {
            background: var(--toska-dark);
            color: #ffffff;
        }
        .helper-note {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            font-size: 0.76rem;
            color: #64748b;
            text-align: center;
        }

        /* Pop-up SIA */
        .sia-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1080;
            padding: 16px;
        }
        .sia-dialog {
            width: 100%;
            max-width: 380px;
            background: #ffffff;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.2);
        }
        .sia-badge {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 700;
        }
        .sia-badge.warning { background: #fef3c7; color: #d97706; }
        .sia-badge.danger { background: #fee2e2; color: #dc2626; }
        .sia-badge.loading { background: #eef2ff; color: #2563eb; }
        .sia-title { font-size: 18px; font-weight: 700; margin-bottom: 6px; color: #0f172a; }
        .sia-desc { font-size: 13.5px; color: #64748b; margin-bottom: 16px; }
        .sia-actions { display: flex; gap: 10px; justify-content: center; }
        .sia-btn {
            border: 0;
            border-radius: 9px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .sia-btn-toska { background: var(--toska-btn); color: #ffffff; }
        .sia-btn-merah { background: #dc2626; color: #ffffff; }
        .sia-spin {
            width: 24px;
            height: 24px;
            border: 3px solid #cbd5e1;
            border-top-color: #2563eb;
            border-radius: 50%;
            display: inline-block;
            animation: siaSpin 0.8s linear infinite;
        }
        @keyframes siaSpin { to { transform: rotate(360deg); } }

        @media (max-width: 900px) {
            .login-split { flex-direction: column; }
            .left-brand-panel {
                flex: none;
                max-width: 100%;
                padding: 28px 24px;
                gap: 20px;
            }
            .brand-header-row { font-size: 1.4rem; }
            .brand-mark-svg { width: 46px; height: 46px; }
            .brand-hero h1 { font-size: 1.75rem; margin-bottom: 8px; }
            .brand-foot { display: none; }
        }
    </style>
</head>
<body>
<div class="login-split">
    <section class="left-brand-panel">
        <div class="topo-pattern"></div>

        <div class="brand-top">
            <div class="brand-header-row">
                <svg class="brand-mark-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" aria-hidden="true">
                    <rect width="120" height="120" rx="24" fill="#0f766e"/>
                    <path d="M60 18 C60 18 28 54 28 77 C28 94.7 42.3 109 60 109 C77.7 109 92 94.7 92 77 C92 54 60 18 60 18 Z" fill="#ffffff"/>
                    <rect x="42" y="76" width="8" height="16" rx="1.5" fill="#0f766e"/>
                    <rect x="56" y="66" width="8" height="26" rx="1.5" fill="#0f766e"/>
                    <rect x="70" y="55" width="8" height="37" rx="1.5" fill="#0f766e"/>
                </svg>
                <span>Mulia<span style="color:#5eead4;">Flow</span></span>
            </div>
        </div>

        <div class="brand-hero">
            <h1>Satu alur untuk seluruh siklus akuntansi.</h1>
            <p>Sistem Informasi Akuntansi terintegrasi PT Mulia Boga Raya Tbk.</p>
        </div>

        <div class="brand-foot">SIA MBR &bull; Siklus Penggajian (Payroll)</div>
    </section>

    <section class="right-form-panel">
        <div class="login-card">
            <h2 class="login-title">Masuk</h2>
            <div class="login-sub">Masuk ke akun Staff MSDM atau Manajer Keuangan.</div>

            <form method="POST" id="formLogin" novalidate>
                <?= csrf() ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input
                            type="text"
                            name="username"
                            id="username"
                            class="form-control"
                            placeholder="Masukkan username"
                            value="<?= e($_POST['username'] ?? '') ?>"
                            autocomplete="username"
                            required
                        >
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="btn btn-outline-secondary" id="btnTogglePass" aria-label="Tampilkan password">
                            <i class="bi bi-eye" id="iconTogglePass"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-masuk w-100">Masuk</button>
            </form>

            <div class="helper-note">
                Akses internal PT Mulia Boga Raya Tbk &bull; Hubungi admin jika lupa kredensial.
            </div>
        </div>
    </section>
</div>

<div id="siaPopup" class="sia-backdrop" style="display: none;" aria-hidden="true">
    <div class="sia-dialog" role="dialog" aria-modal="true">
        <div id="siaPopupIcon" class="sia-badge"></div>
        <h4 id="siaPopupTitle" class="sia-title"></h4>
        <p id="siaPopupDesc" class="sia-desc"></p>
        <div id="siaPopupActions" class="sia-actions"></div>
    </div>
</div>

<script>
function showSiaPopup(opts) {
    opts = opts || {};
    const backdrop = document.getElementById('siaPopup');
    const iconEl = document.getElementById('siaPopupIcon');
    const titleEl = document.getElementById('siaPopupTitle');
    const descEl = document.getElementById('siaPopupDesc');
    const actionsEl = document.getElementById('siaPopupActions');
    if (!backdrop) return;

    iconEl.className = 'sia-badge ' + (opts.variant || 'info');
    iconEl.innerHTML = opts.loading ? '<span class="sia-spin"></span>' : (opts.icon || '!');
    titleEl.textContent = opts.title || '';
    descEl.textContent = opts.desc || '';

    actionsEl.innerHTML = '';
    (opts.buttons || []).forEach(function (btnCfg) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sia-btn ' + (btnCfg.style || 'sia-btn-toska');
        btn.textContent = btnCfg.label;
        btn.addEventListener('click', function () {
            if (typeof btnCfg.onClick === 'function') btnCfg.onClick();
            hideSiaPopup();
        });
        actionsEl.appendChild(btn);
    });

    backdrop.style.display = 'flex';
    backdrop.setAttribute('aria-hidden', 'false');
}

function hideSiaPopup() {
    const backdrop = document.getElementById('siaPopup');
    if (!backdrop) return;
    backdrop.style.display = 'none';
    backdrop.setAttribute('aria-hidden', 'true');
}

document.addEventListener('DOMContentLoaded', function () {
    const formLogin = document.getElementById('formLogin');
    const inputUser = document.getElementById('username');
    const inputPass = document.getElementById('password');
    const btnToggle = document.getElementById('btnTogglePass');
    const iconToggle = document.getElementById('iconTogglePass');

    if (btnToggle && inputPass && iconToggle) {
        btnToggle.addEventListener('click', function () {
            const isPass = inputPass.type === 'password';
            inputPass.type = isPass ? 'text' : 'password';
            iconToggle.className = isPass ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    if (formLogin) {
        formLogin.addEventListener('submit', function (e) {
            e.preventDefault();
            const u = (inputUser?.value || '').trim();
            const p = inputPass?.value || '';

            if (!u || !p) {
                showSiaPopup({
                    variant: 'warning',
                    icon: '⚠',
                    title: 'Data belum lengkap',
                    desc: 'Mohon isi username dan password terlebih dahulu.',
                    buttons: [{ label: 'Lengkapi Data', style: 'sia-btn-toska' }]
                });
                return;
            }

            showSiaPopup({
                variant: 'loading',
                loading: true,
                title: 'Memverifikasi...',
                desc: 'Mohon tunggu sebentar.'
            });
            formLogin.submit();
        });
    }

    <?php if ($err_msg !== ''): ?>
    showSiaPopup({
        variant: 'danger',
        icon: '✕',
        title: 'Gagal Masuk!',
        desc: <?= json_encode($err_msg) ?>,
        buttons: [{ label: 'Tutup', style: 'sia-btn-merah' }]
    });
    <?php endif; ?>
});
</script>
</body>
</html>