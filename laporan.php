<?php
require_once 'config/koneksi.php';

$JENIS = [
    'slip_gaji'   => ['Slip Gaji', 'Slip gaji per karyawan'],
    'rekap_dept'  => ['Rekap Gaji', 'Rekap gaji per departemen'],
    'pajak_bpjs'  => ['Pajak & BPJS', 'PPh 21 dan BPJS disetor'],
    'absensi'     => ['Absensi', 'Rekap kehadiran dan lembur'],
    'biaya_tkl'   => ['Biaya TKL', 'Biaya tenaga kerja langsung'],
    'jurnal_gaji' => ['Jurnal Gaji', 'Jurnal & distribusi biaya'],
];
$EXPORT_LAIN = ['karyawan' => 'Master Karyawan', 'persetujuan' => 'Persetujuan', 'pembayaran' => 'Pembayaran Gaji'];
$jenis = $_GET['jenis'] ?? 'rekap_dept';
if (!isset($JENIS[$jenis]) && !isset($EXPORT_LAIN[$jenis])) $jenis = 'rekap_dept';

$periode_list = rows("SELECT * FROM periode_gaji ORDER BY tahun DESC, bulan DESC");
$per = periodeAktif();
foreach ($periode_list as $p) if ($p['id_periode'] == ($_GET['periode'] ?? 0)) $per = $p;
$idp = $per['id_periode'] ?? 0;
$rentang = [$per['tanggal_mulai'] ?? date('Y-m-01'), $per['tanggal_akhir'] ?? date('Y-m-t')];
$dept = $_GET['dept'] ?? '';
$dept_list = array_column(rows("SELECT DISTINCT departemen FROM jabatan ORDER BY departemen"), 'departemen');
$fd = [$dept, $dept]; // filter departemen: (?='' OR j.departemen=?)
$F  = "(?='' OR j.departemen=?)";
$dok = dokumenPeriode($idp);
if ($dok) $dok = sinkronDokumen($dok['id_daftar_gaji']);

$head = []; $data = []; $total = []; // $total: indeks kolom yang dijumlahkan
$join = "FROM detail_gaji dt JOIN daftar_gaji d USING(id_daftar_gaji) JOIN karyawan k USING(id_karyawan) JOIN jabatan j USING(id_jabatan) WHERE d.id_periode=? AND $F";

switch ($jenis) {
    case 'slip_gaji':
        $head = ['NIK', 'Karyawan', 'Gaji Pokok', 'Tunjangan', 'Lembur', 'Bruto', 'Potongan', 'Gaji Bersih']; $total = [2, 3, 4, 5, 6, 7];
        $data = rows("SELECT k.NIK, k.nama, dt.gaji_pokok, dt.tunjangan, dt.lembur, dt.bruto, dt.pph21+dt.bpjs+dt.potongan_lain, dt.gaji_bersih, dt.id_detail_gaji $join ORDER BY k.NIK", array_merge([$idp], $fd));
        break;
    case 'rekap_dept':
        $head = ['Departemen', 'Pegawai', 'Gaji Bruto', 'Potongan', 'Gaji Bersih']; $total = [1, 2, 3, 4];
        $data = rows("SELECT j.departemen, COUNT(*), SUM(dt.bruto), SUM(dt.pph21+dt.bpjs+dt.potongan_lain), SUM(dt.gaji_bersih) $join GROUP BY j.departemen", array_merge([$idp], $fd));
        break;
    case 'pajak_bpjs':
        $head = ['NIK', 'Karyawan', 'Departemen', 'PPh 21', 'BPJS', 'Total Setor']; $total = [3, 4, 5];
        $data = rows("SELECT k.NIK, k.nama, j.departemen, dt.pph21, dt.bpjs, dt.pph21+dt.bpjs $join ORDER BY k.NIK", array_merge([$idp], $fd));
        break;
    case 'absensi':
        $head = ['NIK', 'Nama', 'Tanggal', 'Status', 'Masuk', 'Keluar', 'Jam Lembur', 'Keterangan'];
        $data = rows("SELECT k.NIK, k.nama, DATE_FORMAT(a.tanggal,'%d/%m/%Y'), a.status_kehadiran, TIME_FORMAT(a.jam_masuk,'%H:%i'), TIME_FORMAT(a.jam_keluar,'%H:%i'), a.jam_lembur, a.keterangan
                      FROM absensi a JOIN karyawan k USING(id_karyawan) JOIN jabatan j USING(id_jabatan) WHERE a.tanggal BETWEEN ? AND ? AND $F ORDER BY a.tanggal, k.NIK", array_merge($rentang, $fd));
        break;
    case 'biaya_tkl':
        $head = ['NIK', 'Karyawan TKL', 'No Pesanan', 'Jam Normal', 'Jam Lembur', 'Tarif/Jam', 'Biaya TKL']; $total = [6];
        $data = rows("SELECT k.NIK, k.nama, t.no_pesanan, t.jam_normal, t.jam_lembur, t.tarif, t.biaya_tkl
                      FROM jam_kerja_tkl t JOIN karyawan k USING(id_karyawan) JOIN jabatan j USING(id_jabatan) WHERE t.tanggal BETWEEN ? AND ? AND $F ORDER BY t.tanggal", array_merge($rentang, $fd));
        break;
    case 'jurnal_gaji': // jurnal tidak dipecah per departemen
        $head = ['Kode Akun', 'Nama Akun', 'Pusat Biaya', 'Debit', 'Kredit']; $total = [3, 4];
        $jg = sinkronJurnal($dok);
        if ($jg) $data = rows("SELECT kode_akun, nama_akun, pusat_biaya, debit, kredit FROM detail_jurnal WHERE id_jurnal=? ORDER BY id_detail_jurnal", [$jg['id_jurnal']]);
        break;
    case 'karyawan':
        $head = ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Jenis', 'Gaji Pokok', 'Status'];
        $data = rows("SELECT k.NIK, k.nama, j.nama_jabatan, j.departemen, k.jenis_pegawai, k.gaji_pokok, k.status FROM karyawan k JOIN jabatan j USING(id_jabatan) ORDER BY k.NIK");
        break;
    case 'persetujuan':
        $head = ['No Daftar Gaji', 'Jenis', 'Tanggal', 'Status', 'Catatan'];
        $data = rows("SELECT d.no_daftar_gaji, p.jenis_dokumen, p.tanggal, p.status, p.catatan FROM persetujuan_gaji p JOIN daftar_gaji d USING(id_daftar_gaji) ORDER BY p.id_persetujuan");
        break;
    case 'pembayaran':
        $head = ['No Pembayaran', 'No Daftar Gaji', 'Tanggal', 'Total', 'Status', 'Referensi Bank'];
        $data = rows("SELECT p.no_pembayaran, d.no_daftar_gaji, p.tanggal_bayar, p.total_bayar, p.status, p.referensi_bank FROM pembayaran_gaji p JOIN daftar_gaji d USING(id_daftar_gaji) ORDER BY p.id_pembayaran");
        break;
}
$data = array_map('array_values', $data);
$kaki = [];
if ($total && $data) {
    foreach ($head as $i => $_) $kaki[$i] = in_array($i, $total) ? array_sum(array_column($data, $i)) : '';
    $kaki[0] = 'Total';
}
$judul = $JENIS[$jenis][1] ?? $EXPORT_LAIN[$jenis];

if (($_GET['export'] ?? '') === 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=Laporan_SIA_MBR_$jenis.csv");
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    // cegah sel dibaca sebagai rumus oleh Excel
    $aman = fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) && !is_numeric($v) ? "'$v" : $v;
    foreach (array_merge([$head], $data, $kaki ? [$kaki] : []) as $baris) fputcsv($out, array_map($aman, array_slice($baris, 0, count($head))), ';', '"', '\\');
    exit;
}

// Kolom angka rupiah diformat saat ditampilkan
$rupiah = ['Gaji Pokok', 'Tunjangan', 'Lembur', 'Bruto', 'Potongan', 'Gaji Bersih', 'Gaji Bruto', 'PPh 21', 'BPJS', 'Total Setor', 'Tarif/Jam', 'Biaya TKL', 'Debit', 'Kredit', 'Total'];
$tampil = fn($v, $i) => in_array($head[$i], $rupiah) && is_numeric($v) ? formatAngka($v) : e($v);
$qs = http_build_query(['jenis' => $jenis, 'periode' => $idp, 'dept' => $dept]);

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Laporan</h1>
        <div class="page-header-sub">periode <?= e(namaPeriode($per)) ?></div>
    </div>
    <div class="d-flex gap-2 no-print">
        <button type="button" id="btnExportPdf" class="btn btn-soft">Export PDF</button>
        <a href="laporan.php?<?= e($qs) ?>&export=excel" id="btnExportExcel" class="btn btn-toska">Export Excel</a>
    </div>
</div>

<div class="panel-card no-print">
    <div class="panel-title">Filter Laporan</div>
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4"><label class="small text-muted fw-semibold d-block mb-1">Jenis Laporan</label>
            <select name="jenis" class="form-select form-select-sm">
                <?php foreach ($JENIS as $k => $v): ?><option value="<?= $k ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= e($v[1]) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="small text-muted fw-semibold d-block mb-1">Periode</label>
            <select name="periode" class="form-select form-select-sm">
                <?php foreach ($periode_list as $p): ?><option value="<?= $p['id_periode'] ?>" <?= $p['id_periode'] == $idp ? 'selected' : '' ?>><?= e(namaPeriode($p)) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="small text-muted fw-semibold d-block mb-1">Departemen</label>
            <select name="dept" class="form-select form-select-sm">
                <option value="">Semua departemen</option>
                <?php foreach ($dept_list as $d): ?><option <?= $dept === $d ? 'selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><button type="submit" class="btn btn-toska w-100">Tampilkan</button></div>
    </form>
</div>

<div class="panel-card py-3 no-print">
    <div class="row g-2">
        <?php foreach ($JENIS as $k => $v): ?>
        <div class="col-md-2"><a href="laporan.php?<?= e(http_build_query(['jenis' => $k, 'periode' => $idp, 'dept' => $dept])) ?>" class="rep-card <?= $jenis === $k ? 'active' : '' ?>"><div class="t"><?= e($v[0]) ?></div><div class="d"><?= e($v[1]) ?></div></a></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel-card">
    <div class="panel-title"><?= e($judul) ?> — <?= e(namaPeriode($per)) ?></div>
    <?php if ($dok && !sudahDisetujui($dok) && in_array($jenis, ['slip_gaji', 'rekap_dept', 'pajak_bpjs'])): ?>
        <div class="alert alert-warning small py-2">Angka masih sementara: daftar gaji berstatus <?= e($dok['status']) ?>.</div>
    <?php endif; ?>
    <div class="table-responsive">
    <table class="table-mbr">
        <thead><tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?><?php if ($jenis === 'slip_gaji'): ?><th class="no-print">Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($data as $b): ?>
            <tr>
                <?php foreach ($head as $i => $_): ?><td><?= $tampil($b[$i], $i) ?></td><?php endforeach; ?>
                <?php if ($jenis === 'slip_gaji'): ?><td class="no-print"><a href="slip_gaji.php?id=<?= (int)$b[8] ?>" target="_blank" class="btn btn-sm btn-toska py-0 px-2">Cetak Slip</a></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="<?= count($head) + 1 ?>" class="text-center text-muted py-4">Belum ada data untuk pilihan ini.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($kaki): ?><tfoot><tr><?php foreach ($kaki as $i => $v): ?><td><?= $tampil($v, $i) ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?>
    </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnPdf = document.getElementById('btnExportPdf');
    const btnExcel = document.getElementById('btnExportExcel');
    const namaLaporan = <?= json_encode($judul) ?>;
    const namaPeriode = <?= json_encode(namaPeriode($per)) ?>;

    function konfirmasiExport(formatLabel, jalankanExport) {
        if (typeof showSiaPopup !== 'function') {
            jalankanExport();
            return;
        }

        showSiaPopup({
            variant: 'info',
            icon: '?',
            title: 'Export Laporan?',
            desc: 'Pastikan laporan sudah benar.',
            summary: [
                { label: 'Laporan', value: namaLaporan },
                { label: 'Periode', value: namaPeriode },
                { label: 'Format', value: formatLabel }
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
                            jalankanExport();
                            showSiaPopup({
                                variant: 'success',
                                icon: '✓',
                                title: 'Berhasil Export!',
                                desc: 'Laporan berhasil diexport.',
                                buttons: [
                                    { label: 'Kembali ke Daftar', style: 'sia-btn-toska' }
                                ]
                            });
                        }, 400);
                    }
                },
                {
                    label: 'Periksa Lagi',
                    style: 'sia-btn-netral'
                }
            ]
        });
    }

    if (btnPdf) {
        btnPdf.addEventListener('click', function () {
            konfirmasiExport('PDF (Print)', function () {
                window.print();
            });
        });
    }

    if (btnExcel) {
        btnExcel.addEventListener('click', function (e) {
            e.preventDefault();
            const href = this.getAttribute('href');
            konfirmasiExport('Excel (CSV)', function () {
                if (href) {
                    const link = document.createElement('a');
                    link.href = href;
                    link.download = '';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                }
            });
        });
    }
});
</script>
<?php include 'includes/footer.php'; ?>