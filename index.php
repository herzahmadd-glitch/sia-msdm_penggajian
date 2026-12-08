<?php
require_once 'config/koneksi.php';

$ringkas_karyawan = row("SELECT COUNT(*) AS total,
    COALESCE(SUM(jenis_pegawai='TKL'),0) AS tkl
    FROM karyawan WHERE status='Aktif'");
$tot_karyawan = (int)($ringkas_karyawan['total'] ?? 0);
$tot_tkl      = (int)($ringkas_karyawan['tkl'] ?? 0);
$tot_tetap    = $tot_karyawan - $tot_tkl;
$per          = periodeAktif();
$periode_sekarang = namaPeriode($per);
$dg           = $per ? dokumenPeriode($per['id_periode']) : null; // Dashboard hanya membaca; sinkronisasi dilakukan pada proses penggajian.
$biaya        = $dg ? distribusiBiaya($dg['id_daftar_gaji']) : ['btkl' => 0, 'bop' => 0, 'adm' => 0];
$total_biaya  = array_sum($biaya);
$status_dokumen = $dg ? row("SELECT
    (SELECT status FROM jurnal_gaji WHERE id_daftar_gaji=? ORDER BY id_jurnal DESC LIMIT 1) AS jurnal,
    (SELECT status FROM pembayaran_gaji WHERE id_daftar_gaji=? ORDER BY id_pembayaran DESC LIMIT 1) AS pembayaran",
    [$dg['id_daftar_gaji'], $dg['id_daftar_gaji']]) : null; // Baca status tanpa membangun ulang jurnal.
$jg = $status_dokumen && $status_dokumen['jurnal'] !== null
    ? ['status' => $status_dokumen['jurnal']] : null;
$rentang      = [$per['tanggal_mulai'] ?? date('Y-m-01'), $per['tanggal_akhir'] ?? date('Y-m-t')];
$jml_hadir    = val("SELECT (SELECT COUNT(*) FROM absensi WHERE tanggal BETWEEN ? AND ?) + (SELECT COUNT(*) FROM jam_kerja_tkl WHERE tanggal BETWEEN ? AND ?)", array_merge($rentang, $rentang));
$bayar = $status_dokumen && $status_dokumen['pembayaran'] !== null
    ? ['status' => $status_dokumen['pembayaran']] : null;
$tahapan = [
    'Rekap Absensi & TKL'       => $jml_hadir ? "$jml_hadir data" : 'Belum ada',
    'Daftar Gaji'               => $dg['status'] ?? 'Belum dibuat',
    'Jurnal & Distribusi Biaya' => $jg['status'] ?? 'Menunggu persetujuan',
    'Pembayaran Gaji'           => ($dg['status'] ?? '') === 'Dibayar' ? 'Dibayar' : ($bayar['status'] ?? 'Belum diajukan'),
];
$tren = array_reverse(rows("SELECT p.bulan, p.tahun, SUM(d.total_bruto) bruto, SUM(d.total_bersih) bersih FROM daftar_gaji d JOIN periode_gaji p USING(id_periode)
                            WHERE d.total_bruto > 0 GROUP BY p.tahun, p.bulan ORDER BY p.tahun DESC, p.bulan DESC LIMIT 7"));

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Dashboard Penggajian</h1>
        <div class="page-header-sub">ringkasan siklus penggajian periode <?= e($periode_sekarang) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="laporan.php?jenis=rekap_dept&export=excel" id="btnExportDashboard" class="btn btn-soft">Export</a>
        <a href="daftar_gaji.php" class="btn btn-toska">+ Proses Gaji</a>
    </div>
</div>

<!-- 4 Kartu KPI -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="panel-card mb-0">
            <div class="text-muted small">Total Gaji Bruto</div>
            <div class="fs-4 fw-bold mt-1" style="color:var(--toska-dark);"><?= formatRp($dg['total_bruto'] ?? 0) ?></div>
            <div class="small text-muted">Periode <?= e($periode_sekarang) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel-card mb-0">
            <div class="text-muted small">Total Gaji Bersih</div>
            <div class="fs-4 fw-bold mt-1 text-success"><?= formatRp($dg['total_bersih'] ?? 0) ?></div>
            <div class="small text-muted">Take home pay pegawai</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel-card mb-0">
            <div class="text-muted small">Pegawai Aktif</div>
            <div class="fs-4 fw-bold mt-1" style="color:var(--toska-btn);"><?= (int)$tot_karyawan ?> orang</div>
            <div class="small text-muted"><?= (int)$tot_tetap ?> Tetap &bull; <?= (int)$tot_tkl ?> TKL</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel-card mb-0">
            <div class="text-muted small">Status Siklus</div>
            <div class="fs-5 fw-bold mt-1 text-dark"><?= e($dg['status'] ?? 'Belum dibuat') ?></div>
            <div class="small text-muted">Dokumen <?= e($dg['no_daftar_gaji'] ?? '-') ?></div>
        </div>
    </div>
</div>

<!-- Distribusi Biaya & Status Proses -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="panel-card h-100 mb-0">
            <div class="panel-title">Distribusi Biaya Gaji (<?= e($periode_sekarang) ?>)</div>
            <?php foreach (LABEL_BIAYA as $k => $label): $persen = $total_biaya > 0 ? round($biaya[$k] / $total_biaya * 100, 1) : 0; ?>
            <div class="mb-3">
                <div class="d-flex justify-content-between small fw-semibold mb-1"><span><?= e($label) ?></span><span style="color: var(--toska-btn);"><?= $persen ?>%</span></div>
                <div class="progress" style="height: 9px; border-radius: 6px; background: #e2e8f0;"><div class="progress-bar" style="width: <?= $persen ?>%; background-color: var(--toska-btn);"></div></div>
                <div class="small text-muted mt-1"><?= formatRp($biaya[$k]) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel-card h-100 mb-0">
            <div class="panel-title">Status Tahapan Siklus</div>
            <?php foreach ($tahapan as $nama => $st): ?>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small"><span><?= e($nama) ?></span><?= badge($st) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Grafik Tren 7 Bulan Terakhir -->
<div class="panel-card mb-4">
    <div class="panel-title">Tren Total Gaji Bruto & Gaji Bersih (maks. 7 periode terakhir, dalam Juta Rp)</div>
    <canvas id="chartGaji" height="80"></canvas>
</div>

<!-- Persetujuan Menunggu (Dinamis dari Database) -->
<div class="panel-card">
    <div class="panel-title">Persetujuan Menunggu</div>
    <div class="table-responsive">
        <table class="table-mbr">
            <thead>
                <tr>
                    <th>No Dokumen</th>
                    <th>Jenis</th>
                    <th>Diajukan oleh</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $antre = $antrean ?? antreanPersetujuan(); foreach ($antre as $w): ?>
                <tr>
                    <td class="fw-bold"><?= e($w['no']) ?></td><td><?= e($w['jenis']) ?></td><td>Staff MSDM</td>
                    <td><?= tglId($w['tanggal']) ?></td><td class="fw-bold"><?= formatRp($w['total']) ?></td>
                    <td><span class="badge-pill st-yellow">Menunggu Persetujuan</span></td>
                    <td><a href="persetujuan.php?tipe=<?= e($w['tipe']) ?>&id=<?= (int)$w['id'] ?>" class="btn btn-sm btn-soft py-0 px-2">Tinjau</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$antre): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada dokumen yang menunggu persetujuan saat ini.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartGaji'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($t) => substr(namaBulan($t['bulan']), 0, 3) . ' ' . $t['tahun'], $tren)) ?>,
        datasets: [
            { label: 'Gaji Bruto (Juta Rp)', data: <?= json_encode(array_map(fn($t) => round($t['bruto'] / 1e6, 2), $tren)) ?>, backgroundColor: '#0f5257', borderRadius: 4 },
            { label: 'Gaji Bersih (Juta Rp)', data: <?= json_encode(array_map(fn($t) => round($t['bersih'] / 1e6, 2), $tren)) ?>, backgroundColor: '#36a39e', borderRadius: 4 }
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
});

document.addEventListener('DOMContentLoaded', function () {
    const btnExport = document.getElementById('btnExportDashboard');
    if (btnExport) {
        btnExport.addEventListener('click', function (e) {
            if (typeof showSiaPopup !== 'function') return;
            e.preventDefault();
            const href = this.getAttribute('href');

            showSiaPopup({
                variant: 'info',
                icon: '?',
                title: 'Export Rekap Gaji?',
                desc: 'Rekap gaji per departemen akan diunduh dalam format Excel (CSV).',
                summary: [
                    { label: 'Laporan', value: 'Rekap Gaji per Departemen' },
                    { label: 'Periode', value: <?= json_encode($periode_sekarang) ?> }
                ],
                buttons: [
                    {
                        label: 'Export',
                        style: 'sia-btn-toska',
                        onClick: function () {
                            showSiaPopup({
                                variant: 'loading',
                                loading: true,
                                title: 'Mengexport...',
                                desc: 'Mohon tunggu sebentar.'
                            });
                            setTimeout(function () {
                                if (href) window.location.href = href;
                                showSiaPopup({
                                    variant: 'success',
                                    icon: '✓',
                                    title: 'Berhasil Export!',
                                    desc: 'Laporan berhasil diexport.',
                                    buttons: [{ label: 'Kembali ke Daftar', style: 'sia-btn-toska' }]
                                });
                            }, 350);
                        }
                    },
                    { label: 'Periksa Lagi', style: 'sia-btn-netral' }
                ]
            });
        });
    }
});
</script>
<?php include 'includes/footer.php'; ?>