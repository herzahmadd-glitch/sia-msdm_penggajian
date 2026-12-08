<?php
require_once 'config/koneksi.php';
$periode_home = namaPeriode(periodeAktif());
include 'includes/header.php';
?>
<div class="mb-3">
    <h1 class="page-header-title">Home</h1>
    <div class="page-header-sub">Siklus Penggajian &bull; periode <?= e($periode_home) ?></div>
</div>

<div class="welcome-banner">
    <h4 class="fw-bold mb-1">Selamat datang, <?= e(pengguna()['nama']) ?></h4>
    <p class="mb-3 opacity-75 small">Kelola absensi, jam kerja TKL, perhitungan gaji, persetujuan, hingga pembayaran dalam satu siklus penggajian.</p>
    <span class="badge bg-white text-dark px-3 py-2 rounded-pill fw-semibold">Periode berjalan: <?= e($periode_home) ?></span>
</div>

<!-- Alur Siklus Penggajian (8 Tahap sesuai Gambar 1 Figma) -->
<div class="panel-card">
    <div class="panel-title">Alur Siklus Penggajian</div>
    <div class="row g-2 text-center mt-2">
        <?php
        $steps = [
            [1, 'Master Data', 'karyawan.php'],
            [2, 'Absensi', 'absensi.php'],
            [3, 'Jam Kerja TKL', 'jam_kerja_tkl.php'],
            [4, 'Periode Gaji', 'periode_gaji.php'],
            [5, 'Daftar Gaji', 'daftar_gaji.php'],
            [6, 'Persetujuan', 'persetujuan.php'],
            [7, 'Jurnal & Biaya', 'jurnal_gaji.php'],
            [8, 'Pembayaran', 'pembayaran_gaji.php'],
        ];
        foreach ($steps as $s): ?>
        <div class="col">
            <a href="<?= e($s[2]) ?>" class="text-decoration-none text-dark flow-step d-block">
                <div class="flow-circle"><?= (int)$s[0] ?></div>
                <div class="fw-semibold" style="font-size: 0.78rem;"><?= e($s[1]) ?></div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Kartu Pintasan Modul (10 Modul) -->
<div class="row g-3">
    <?php
    $shortcuts = [
        ['Dashboard', 'Ringkasan biaya & status proses gaji', 'index.php', 'bi-grid-1x2'],
        ['Master Karyawan & Jabatan', 'Data pegawai, jabatan, gaji pokok, rekening', 'karyawan.php', 'bi-people'],
        ['Absensi', 'Rekap kehadiran, izin, sakit, lembur', 'absensi.php', 'bi-calendar-check'],
        ['Jam Kerja TKL', 'Jam kerja tenaga kerja langsung per pesanan', 'jam_kerja_tkl.php', 'bi-clock-history'],
        ['Periode Gaji', 'Atur periode dan tanggal pembayaran', 'periode_gaji.php', 'bi-calendar3'],
        ['Daftar Gaji', 'Hitung gaji, tunjangan, dan potongan', 'daftar_gaji.php', 'bi-file-earmark-spreadsheet'],
        ['Persetujuan', 'Setujui daftar gaji dan pembayaran', 'persetujuan.php', 'bi-check2-circle'],
        ['Jurnal Gaji & Distribusi Biaya', 'Jurnal akuntansi dan alokasi biaya gaji', 'jurnal_gaji.php', 'bi-journal-bookmark'],
        ['Pembayaran Gaji', 'Ajukan dan catat pembayaran gaji', 'pembayaran_gaji.php', 'bi-wallet2'],
        ['Laporan', 'Slip gaji, rekap, pajak, dan biaya', 'laporan.php', 'bi-bar-chart-line'],
    ];
    foreach ($shortcuts as $sc): ?>
    <div class="col-md-3">
        <a href="<?= e($sc[2]) ?>" class="shortcut-card">
            <div class="d-flex align-items-center gap-2 mb-2" style="color: var(--toska-btn);">
                <i class="bi <?= e($sc[3]) ?> fs-5"></i>
                <span class="fw-bold" style="font-size: 0.86rem; color: var(--toska-dark);"><?= e($sc[0]) ?></span>
            </div>
            <div class="text-muted" style="font-size: 0.76rem;"><?= e($sc[1]) ?></div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<script>
function bukaInfoSiklusHome() {
    if (typeof showSiaPopup === 'function') {
        showSiaPopup({
            variant: 'info',
            icon: 'i',
            title: 'Siklus Penggajian',
            desc: 'Periode aktif saat ini: ' + <?= json_encode($periode_home) ?> + '.',
            summary: [
                { label: 'Tahap 1 - 4', value: 'Master, Absensi, TKL, Periode' },
                { label: 'Tahap 5 - 8', value: 'Gaji, Setuju, Jurnal, Bayar' }
            ],
            buttons: [
                { label: 'Tutup', style: 'sia-btn-toska' }
            ]
        });
    }
}
</script>
<?php include 'includes/footer.php'; ?>