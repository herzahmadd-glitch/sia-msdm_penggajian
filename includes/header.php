<?php
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? 'index.php', PHP_URL_PATH) ?: 'index.php';
$page = basename($reqPath) ?: basename($_SERVER['PHP_SELF']);
$antrean = antreanPersetujuan();
$cnt_wait = count($antrean);
$periode_header = namaPeriode(periodeAktif());
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIA MBR — Siklus Penggajian (Payroll)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css?v=20261208" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 120'%3E%3Crect width='120' height='120' rx='24' fill='%230f766e'/%3E%3Cpath d='M60 18 C60 18 28 54 28 77 C28 94.7 42.3 109 60 109 C77.7 109 92 94.7 92 77 C92 54 60 18 60 18 Z' fill='%23ffffff'/%3E%3Crect x='42' y='76' width='8' height='16' rx='1.5' fill='%230f766e'/%3E%3Crect x='56' y='66' width='8' height='26' rx='1.5' fill='%230f766e'/%3E%3Crect x='70' y='55' width='8' height='37' rx='1.5' fill='%230f766e'/%3E%3C/svg%3E">
</head>
<body>
<div id="topProgressBar" style="position:fixed;top:0;left:0;height:3px;width:0;background:#2dd4bf;z-index:2000;transition:width .25s ease,opacity .2s ease;opacity:0;pointer-events:none;"></div>
<div class="d-flex" id="appShell">
    <div class="mobile-menu-backdrop" id="mobileMenuBackdrop" aria-hidden="true"></div>
    <!-- Sidebar 11 Menu -->
    <aside class="sidebar-mbr no-print">
        <div>
            <div class="brand-box">
                <svg class="brand-logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="38" height="38" aria-hidden="true">
                    <rect width="120" height="120" rx="24" fill="#0f766e"/>
                    <path d="M60 18 C60 18 28 54 28 77 C28 94.7 42.3 109 60 109 C77.7 109 92 94.7 92 77 C92 54 60 18 60 18 Z" fill="#ffffff"/>
                    <rect x="42" y="76" width="8" height="16" rx="1.5" fill="#0f766e"/>
                    <rect x="56" y="66" width="8" height="26" rx="1.5" fill="#0f766e"/>
                    <rect x="70" y="55" width="8" height="37" rx="1.5" fill="#0f766e"/>
                </svg>
                <div>
                    <div class="fw-bold" style="font-size: 0.95rem;">Mulia<span style="color:#5eead4;">Flow</span></div>
                    <div style="font-size: 0.73rem; color: rgba(255,255,255,0.7);">SIA MBR &bull; Penggajian</div>
                </div>
            </div>

            <div class="menu-label">MENU</div>
            <nav class="nav-mbr">
                <a href="home.php" class="<?= $page == 'home.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-house-door"></i> Home</span>
                </a>
                <a href="index.php" class="<?= $page == 'index.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-grid-1x2"></i> Dashboard</span>
                </a>
                <a href="karyawan.php" class="<?= $page == 'karyawan.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-people"></i> Master Karyawan & Jabatan</span>
                </a>
                <a href="absensi.php" class="<?= $page == 'absensi.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-calendar-check"></i> Absensi</span>
                </a>
                <a href="jam_kerja_tkl.php" class="<?= $page == 'jam_kerja_tkl.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-clock-history"></i> Jam Kerja TKL</span>
                </a>
                <a href="periode_gaji.php" class="<?= $page == 'periode_gaji.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-calendar3"></i> Periode Gaji</span>
                </a>
                <a href="daftar_gaji.php" class="<?= $page == 'daftar_gaji.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-file-earmark-spreadsheet"></i> Daftar Gaji</span>
                </a>
                <a href="persetujuan.php" class="<?= $page == 'persetujuan.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-check2-circle"></i> Persetujuan</span>
                    <?php if ($cnt_wait > 0): ?>
                        <span class="badge bg-warning text-dark rounded-pill fw-bold" style="font-size: 0.72rem;"><?= (int)$cnt_wait ?></span>
                    <?php endif; ?>
                </a>
                <a href="jurnal_gaji.php" class="<?= $page == 'jurnal_gaji.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-journal-bookmark"></i> Jurnal Gaji & Distribusi Biaya</span>
                </a>
                <a href="pembayaran_gaji.php" class="<?= $page == 'pembayaran_gaji.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-wallet2"></i> Pembayaran Gaji</span>
                </a>
                <a href="laporan.php" class="<?= $page == 'laporan.php' ? 'active' : '' ?>">
                    <span class="nav-left"><i class="bi bi-bar-chart-line"></i> Laporan</span>
                </a>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <a href="logout.php" id="btnLogoutSia" class="btn-keluar"><i class="bi bi-box-arrow-left me-2"></i> Keluar</a>
        </div>
    </aside>

    <!-- Konten Utama -->
    <div class="flex-grow-1 d-flex flex-column min-vh-100">
        <header class="topbar-mbr no-print">
            <div>
                <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Buka menu" aria-expanded="false"><i class="bi bi-list fs-4"></i></button>
                <span class="badge bg-light bg-opacity-10 text-white border border-white border-opacity-25 px-3 py-1 rounded-pill">
                    Database: <strong>sia_mbr_payroll</strong> &bull; Periode Aktif: <?= e($periode_header) ?>
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <!-- Lonceng Notifikasi Topbar -->
                <div class="dropdown">
                    <button class="btn btn-sm text-white position-relative p-1" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell fs-6"></i>
                        <?php if ($cnt_wait > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="font-size: 0.65rem;">
                                <?= (int)$cnt_wait ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="width: 290px; font-size: 0.8rem;">
                        <li class="dropdown-header fw-bold text-dark">Notifikasi Persetujuan (<?= (int)$cnt_wait ?>)</li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <?php foreach ($antrean as $a): ?>
                        <li><a class="dropdown-item py-2" href="persetujuan.php?tipe=<?= e($a['tipe']) ?>&id=<?= (int)$a['id'] ?>"><span class="badge bg-warning text-dark me-1">Menunggu</span> <?= e($a['jenis'] . ' ' . $a['no']) ?></a></li>
                        <?php endforeach; ?>
                        <?php if ($cnt_wait == 0): ?>
                        <li><span class="dropdown-item-text text-muted py-2">Semua dokumen sudah diproses.</span></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-circle fs-6"></i>
                    <span class="fw-semibold"><?= e(pengguna()['nama']) ?></span>
                </div>
            </div>
        </header>

        <!-- Toast Notifikasi Pop-up Pojok Kanan Atas -->
        <?php if (isset($_SESSION['flash'])): ?>
        <div class="toast-container position-fixed top-0 end-0 p-3 no-print" style="z-index: 1080;">
            <div id="liveToast" class="toast show align-items-center text-bg-<?= e($_SESSION['flash']['tipe']) ?> border-0 shadow" role="alert">
                <div class="d-flex">
                    <div class="toast-body fw-semibold">
                        <i class="bi <?= $_SESSION['flash']['tipe'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i><?= htmlspecialchars($_SESSION['flash']['pesan']) ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
        <?php unset($_SESSION['flash']); endif; ?>

        <main class="main-area flex-grow-1">

<script>
document.addEventListener('DOMContentLoaded', function () {
    const bar = document.getElementById('topProgressBar');
    const sidebar = document.querySelector('.sidebar-mbr');
    const menuToggle = document.getElementById('mobileMenuToggle');
    const menuBackdrop = document.getElementById('mobileMenuBackdrop');
    function setMobileMenu(open) {
        if (!sidebar || !menuBackdrop || !menuToggle) return;
        sidebar.classList.toggle('is-open', open);
        menuBackdrop.classList.toggle('is-open', open);
        menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
    }
    if (menuToggle) menuToggle.addEventListener('click', function () {
        setMobileMenu(!sidebar.classList.contains('is-open'));
    });
    if (menuBackdrop) menuBackdrop.addEventListener('click', function () { setMobileMenu(false); });
    if (sidebar) sidebar.querySelectorAll('a[href]').forEach(function (link) {
        link.addEventListener('click', function () { setMobileMenu(false); });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') setMobileMenu(false);
    });
    if (bar) {
        document.addEventListener('click', function (e) {
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href') || '';
            if (
                !href ||
                href.startsWith('#') ||
                href.startsWith('javascript:') ||
                link.hasAttribute('download') ||
                link.target === '_blank' ||
                e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
            ) return;
            bar.style.opacity = '1';
            bar.style.width = '75%';
        });
    }

    const btnLogout = document.getElementById('btnLogoutSia');
    if (!btnLogout) return;

    btnLogout.addEventListener('click', function (e) {
        if (typeof showSiaPopup !== 'function') return;
        e.preventDefault();
        const targetUrl = this.getAttribute('href') || 'logout.php';

        showSiaPopup({
            variant: 'danger',
            icon: '!',
            title: 'Keluar dari sesi?',
            desc: 'Sesi login Anda akan diakhiri dan diarahkan ke halaman masuk.',
            buttons: [
                { label: 'Batal', style: 'sia-btn-netral' },
                {
                    label: 'Keluar',
                    style: 'sia-btn-merah',
                    onClick: function () {
                        showSiaPopup({
                            variant: 'loading',
                            loading: true,
                            title: 'Keluar...',
                            desc: 'Mohon tunggu sebentar.'
                        });
                        window.location.href = targetUrl;
                    }
                }
            ]
        });
    });
});
</script>