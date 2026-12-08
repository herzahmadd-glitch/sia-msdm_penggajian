<?php
require_once 'config/koneksi.php';

// Samakan dulu status dokumen lama
foreach (rows("SELECT id_daftar_gaji FROM daftar_gaji WHERE status='Menunggu Persetujuan'") as $r) sinkronDokumen($r['id_daftar_gaji']);

if (isset($_POST['keputusan'])) {
    if (!isManajer()) kembali('persetujuan.php', 'Hanya Manajer Keuangan yang boleh menyetujui/menolak.', 'danger');
    $tipe = $_POST['tipe']; $id = (int)$_POST['id_doc'];
    $keputusan = $_POST['keputusan'] === 'Disetujui' ? 'Disetujui' : 'Ditolak';
    $catatan = trim($_POST['catatan'] ?? '');

    if ($tipe === 'dg') {
        $p = row("SELECT * FROM persetujuan_gaji WHERE id_persetujuan=? AND status='Menunggu Persetujuan' AND jenis_dokumen='Daftar Gaji'", [$id]);
        if (!$p) kembali('persetujuan.php', 'Dokumen ini sudah diproses.', 'danger');
        q("UPDATE persetujuan_gaji SET status=?, catatan=?, tanggal=CURDATE() WHERE id_persetujuan=?", [$keputusan, $catatan, $id]);
        q("UPDATE daftar_gaji SET status=? WHERE id_daftar_gaji=?", [$keputusan, $p['id_daftar_gaji']]);
        sinkronJurnal(ambilDokumen($p['id_daftar_gaji']));
    } else {
        $p = row("SELECT * FROM pembayaran_gaji WHERE id_pembayaran=? AND status='Menunggu Persetujuan'", [$id]);
        if (!$p) kembali('persetujuan.php', 'Dokumen ini sudah diproses.', 'danger');
        q("UPDATE pembayaran_gaji SET status=? WHERE id_pembayaran=?", [$keputusan, $id]);
        q("INSERT INTO persetujuan_gaji (id_daftar_gaji, jenis_dokumen, tanggal, status, catatan) VALUES (?, 'Pembayaran Gaji', CURDATE(), ?, ?)",
          [$p['id_daftar_gaji'], $keputusan, $p['no_pembayaran'] . ($catatan !== '' ? ": $catatan" : '')]);
    }
    kembali("persetujuan.php?tipe=$tipe&id=$id", "Dokumen berhasil " . ($keputusan === 'Disetujui' ? 'disetujui.' : 'ditolak.'));
}

$semua = rows("SELECT 'dg' tipe, p.id_persetujuan id, d.no_daftar_gaji no, 'Daftar Gaji' jenis, p.tanggal, d.total_bersih total, p.status
                 FROM persetujuan_gaji p JOIN daftar_gaji d USING(id_daftar_gaji) WHERE p.jenis_dokumen='Daftar Gaji'
               UNION ALL
               SELECT 'pb', id_pembayaran, no_pembayaran, 'Pembayaran Gaji', tanggal_bayar, total_bayar, status FROM pembayaran_gaji");
// Yang menunggu tampil paling atas
usort($semua, fn($a, $b) => [$a['status'] !== 'Menunggu Persetujuan', $b['tanggal']] <=> [$b['status'] !== 'Menunggu Persetujuan', $a['tanggal']]);
$pilih = $semua[0] ?? null;
foreach ($semua as $s) if (($_GET['tipe'] ?? '') === $s['tipe'] && (int)($_GET['id'] ?? 0) === (int)$s['id']) $pilih = $s;
$menunggu = $pilih && $pilih['status'] === 'Menunggu Persetujuan';

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Persetujuan</h1>
        <div class="page-header-sub">daftar gaji dan pembayaran gaji</div>
    </div>
    <a href="laporan.php?jenis=persetujuan&export=excel" class="btn btn-soft">Export</a>
</div>

<div class="row g-4">
    <div class="col-lg-8"><div class="panel-card"><div class="table-responsive">
        <table class="table-mbr">
            <thead><tr><th>No Dokumen</th><th>Jenis</th><th>Diajukan oleh</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($semua as $r): ?>
                <tr>
                    <td class="fw-bold"><?= e($r['no']) ?></td><td><?= e($r['jenis']) ?></td><td>Staff MSDM</td>
                    <td><?= tglId($r['tanggal']) ?></td><td class="fw-bold"><?= formatAngka($r['total']) ?></td><td><?= badge($r['status']) ?></td>
                    <td><a href="persetujuan.php?tipe=<?= $r['tipe'] ?>&id=<?= $r['id'] ?>" class="btn btn-sm btn-soft py-0 px-2">Tinjau</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$semua): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div></div>

    <div class="col-lg-4"><div class="panel-card">
        <div class="panel-title">Detail Pengajuan</div>
        <?php if (!$pilih): ?>
            <div class="text-muted small">Tidak ada dokumen.</div>
        <?php else: ?>
        <form method="POST">
            <?= csrf() ?>
            <input type="hidden" name="tipe" value="<?= $pilih['tipe'] ?>">
            <input type="hidden" name="id_doc" value="<?= $pilih['id'] ?>">
            <?php foreach (['No Dokumen' => $pilih['no'], 'Jenis Dokumen' => $pilih['jenis'], 'Status' => $pilih['status'], 'Total' => formatRp($pilih['total'])] as $label => $isi): ?>
                <div class="mb-2"><label class="small text-muted"><?= $label ?></label><input type="text" class="form-control form-control-sm bg-light fw-bold" value="<?= e($isi) ?>" readonly></div>
            <?php endforeach; ?>
            <?php if ($pilih['tipe'] === 'dg'): ?>
                <a class="small" href="daftar_gaji.php?id=<?= (int)val("SELECT id_daftar_gaji FROM persetujuan_gaji WHERE id_persetujuan=?", [$pilih['id']]) ?>">Lihat rincian daftar gaji</a>
            <?php endif; ?>
            <?php if ($menunggu && isManajer()): ?>
                <div class="mb-3 mt-2"><label class="small text-muted">Catatan Persetujuan</label><input type="text" name="catatan" class="form-control form-control-sm" placeholder="opsional"></div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" name="keputusan" value="Ditolak" class="btn btn-danger btn-sm px-3">Tolak</button>
                    <button type="submit" name="keputusan" value="Disetujui" class="btn btn-toska btn-sm px-3">Setuju</button>
                </div>
            <?php elseif ($menunggu): ?>
                <div class="alert alert-warning small py-2 mt-2 mb-0">Menunggu keputusan Manajer Keuangan. Keluar lalu masuk sebagai <strong>manajer</strong> untuk memproses.</div>
            <?php endif; ?>
        </form>
        <?php endif; ?>
    </div></div>
</div>
<?php include 'includes/footer.php'; ?>
