<?php
require_once 'config/koneksi.php';

if (isset($_GET['id'])) {
    $dg = ambilDokumen((int)$_GET['id']);
} else {
    $dg = dokumenAktif();
}
$url = 'jurnal_gaji.php' . ($dg ? '?id=' . $dg['id_daftar_gaji'] : '');
$jg = sinkronJurnal($dg);

if (isset($_POST['posting_jurnal'])) {
    wajibStaf($url);
    if (!$jg) kembali($url, 'Jurnal baru bisa diposting setelah daftar gaji disetujui.', 'danger');
    if ($jg['status'] === 'Posted') kembali($url, 'Jurnal ini sudah diposting.', 'warning');
    if ($jg['total_debit'] <= 0 || abs($jg['total_debit'] - $jg['total_kredit']) > 1) kembali($url, 'Debit dan kredit tidak seimbang.', 'danger');
    q("UPDATE jurnal_gaji SET status='Posted', tanggal=CURDATE() WHERE id_jurnal=?", [$jg['id_jurnal']]);
    kembali($url, 'Jurnal gaji berhasil diposting ke Buku Besar.');
}

$baris = $jg ? rows("SELECT * FROM detail_jurnal WHERE id_jurnal=? ORDER BY id_detail_jurnal", [$jg['id_jurnal']]) : [];
$biaya = $jg ? distribusiBiaya($dg['id_daftar_gaji']) : ['btkl' => 0, 'bop' => 0, 'adm' => 0];
$total_biaya = array_sum($biaya);
$daftar = rows("SELECT d.id_daftar_gaji, d.no_daftar_gaji, p.bulan, p.tahun FROM daftar_gaji d JOIN periode_gaji p USING(id_periode) ORDER BY p.tahun DESC, p.bulan DESC");

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Jurnal Gaji & Distribusi Biaya</h1>
        <div class="page-header-sub">periode <?= e($dg ? namaPeriode($dg) : namaPeriode(periodeAktif())) ?></div>
    </div>
    <div class="d-flex gap-2 no-print">
        <?php if ($daftar): ?>
        <form method="GET"><select name="id" class="form-select" onchange="this.form.submit()">
            <?php if (!$dg): ?><option value="">-- pilih periode --</option><?php endif; ?>
            <?php foreach ($daftar as $d): ?><option value="<?= $d['id_daftar_gaji'] ?>" <?= $dg && $d['id_daftar_gaji'] == $dg['id_daftar_gaji'] ? 'selected' : '' ?>><?= e(namaPeriode($d)) ?></option><?php endforeach; ?>
        </select></form>
        <?php endif; ?>
        <button type="button" onclick="window.print()" class="btn btn-soft">Export</button>
        <form method="POST" id="formPostingJurnal">
            <?= csrf() ?>
            <input type="hidden" name="posting_jurnal" value="1">
            <button type="button" id="btnPostingJurnal" class="btn btn-toska" <?= $jg && $jg['status'] !== 'Posted' && isStaf() ? '' : 'disabled' ?>><?= ($jg['status'] ?? '') === 'Posted' ? 'Sudah Diposting' : 'Posting Jurnal' ?></button>
        </form>
    </div>
</div>

<?php if (!$jg): ?>
    <div class="alert alert-warning">Jurnal dibuat otomatis setelah daftar gaji <strong>disetujui</strong>.<?= $dg ? ' Status sekarang: ' . e($dg['status']) . '.' : ' Belum ada daftar gaji.' ?></div>
<?php else: ?>
<div class="panel-card">
    <div class="panel-title">Informasi Jurnal</div>
    <div class="row g-3 small">
        <?php foreach (['No Jurnal' => $jg['no_jurnal'], 'Tanggal' => tglId($jg['tanggal']), 'Dasar Dokumen' => $dg['no_daftar_gaji'], 'Status' => $jg['status']] as $label => $isi): ?>
        <div class="col-md-3"><label class="text-muted d-block mb-1"><?= $label ?></label><input type="text" class="form-control form-control-sm bg-light fw-bold" value="<?= e($isi) ?>" readonly></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8"><div class="panel-card">
        <div class="panel-title">Jurnal Gaji</div>
        <table class="table-mbr">
            <thead><tr><th>Kode</th><th>Nama Akun</th><th class="text-end">Debit</th><th class="text-end">Kredit</th></tr></thead>
            <tbody>
            <?php foreach ($baris as $r): ?>
                <tr><td class="fw-bold"><?= e($r['kode_akun']) ?></td><td><?= e($r['nama_akun']) ?></td>
                    <td class="text-end"><?= $r['debit'] > 0 ? formatAngka($r['debit']) : '-' ?></td>
                    <td class="text-end"><?= $r['kredit'] > 0 ? formatAngka($r['kredit']) : '-' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="2">Total</td><td class="text-end"><?= formatAngka(array_sum(array_column($baris, 'debit'))) ?></td><td class="text-end"><?= formatAngka(array_sum(array_column($baris, 'kredit'))) ?></td></tr></tfoot>
        </table>
    </div></div>
    <div class="col-lg-4"><div class="panel-card">
        <div class="panel-title">Distribusi Biaya Gaji</div>
        <?php foreach (LABEL_BIAYA as $k => $label): $persen = $total_biaya > 0 ? round($biaya[$k] / $total_biaya * 100, 1) : 0; ?>
        <div class="mb-4">
            <div class="d-flex justify-content-between small fw-semibold mb-1"><span><?= e($label) ?></span><span style="color: var(--toska-btn);"><?= $persen ?>%</span></div>
            <div class="progress" style="height: 10px; border-radius: 6px; background: #e2e8f0;"><div class="progress-bar" style="width: <?= $persen ?>%; background-color: var(--toska-btn);"></div></div>
            <div class="small text-muted mt-1"><?= formatRp($biaya[$k]) ?></div>
        </div>
        <?php endforeach; ?>
    </div></div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnPosting = document.getElementById('btnPostingJurnal');
    const formPosting = document.getElementById('formPostingJurnal');

    if (btnPosting && formPosting) {
        btnPosting.addEventListener('click', function () {
            const jalankanSubmit = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Memposting....',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                formPosting.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Posting Jurnal?',
                    desc: 'Jurnal akan diposting ke Buku Besar dan tidak bisa diubah lagi.',
                    summary: [
                        { label: 'No Jurnal', value: <?= json_encode($jg['no_jurnal'] ?? '-') ?> },
                        { label: 'Dasar Dokumen', value: <?= json_encode($dg['no_daftar_gaji'] ?? '-') ?> },
                        { label: 'Total', value: <?= json_encode(formatRp($jg['total_debit'] ?? 0)) ?> }
                    ],
                    buttons: [
                        {
                            label: 'Posting',
                            style: 'sia-btn-toska',
                            onClick: jalankanSubmit
                        },
                        {
                            label: 'Periksa Lagi',
                            style: 'sia-btn-netral'
                        }
                    ]
                });
            } else {
                jalankanSubmit();
            }
        });
    }
});
</script>
<?php include 'includes/footer.php'; ?>