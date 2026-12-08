<?php
require_once 'config/koneksi.php';

if (isset($_GET['id_daftar_gaji'])) {
    $dg = ambilDokumen((int)$_GET['id_daftar_gaji']);
} elseif (isset($_GET['id_periode'])) {
    $dg = dokumenPeriode((int)$_GET['id_periode']);
} else {
    $dg = dokumenAktif();
    $id_bayar = val("SELECT d.id_daftar_gaji FROM daftar_gaji d JOIN periode_gaji p USING(id_periode) WHERE d.status='Disetujui' ORDER BY p.tahun, p.bulan LIMIT 1");
    if ($id_bayar) $dg = sinkronDokumen($id_bayar);
}

if ($dg) $dg = sinkronDokumen($dg['id_daftar_gaji']);
$id_dg = (int)($dg['id_daftar_gaji'] ?? 0);
$jg = sinkronJurnal($dg);

$terpakai = (float)val("SELECT COALESCE(SUM(total_bayar),0) FROM pembayaran_gaji WHERE id_daftar_gaji=? AND status<>'Ditolak'", [$id_dg]);
$sisa = $dg ? max(0, $dg['total_bersih'] - $terpakai) : 0;
$halangan = '';
if (!$dg) $halangan = 'Belum ada daftar gaji.';
elseif ($dg['status'] === 'Dibayar') $halangan = 'Gaji ' . namaPeriode($dg) . ' sudah lunas dibayar.';
elseif ($dg['status'] !== 'Disetujui') $halangan = 'Daftar gaji belum disetujui (status: ' . $dg['status'] . ').';
elseif (($jg['status'] ?? '') !== 'Posted') $halangan = 'Posting dulu jurnal gajinya di menu Jurnal Gaji.';
elseif ($sisa < 1) $halangan = 'Seluruh gaji bersih sudah diajukan. Tunggu persetujuan lalu klik Catat Dibayar.';

if (isset($_POST['ajukan_bayar'])) {
    wajibStaf('pembayaran_gaji.php');
    if ($halangan) kembali('pembayaran_gaji.php', $halangan, 'danger');
    $tot = (float)$_POST['total_bayar'];
    if ($tot <= 0 || $tot > $sisa) kembali('pembayaran_gaji.php', 'Nominal harus lebih dari 0 dan tidak melebihi sisa ' . formatRp($sisa) . '.', 'danger');
    $no = trim($_POST['no_pembayaran']);
    if (val("SELECT 1 FROM pembayaran_gaji WHERE no_pembayaran=?", [$no])) kembali('pembayaran_gaji.php', "Nomor $no sudah dipakai.", 'danger');
    q("INSERT INTO pembayaran_gaji (no_pembayaran, id_daftar_gaji, tanggal_bayar, rekening_sumber, total_bayar, status, referensi_bank) VALUES (?,?,?,?,?,'Menunggu Persetujuan','')",
      [$no, $id_dg, $_POST['tanggal_bayar'], trim($_POST['rekening_sumber']), $tot]);
    kembali('pembayaran_gaji.php', 'Pengajuan pembayaran gaji dikirim.');
}

if (isset($_POST['catat_bayar'])) {
    wajibStaf('pembayaran_gaji.php');
    $p = row("SELECT * FROM pembayaran_gaji WHERE id_pembayaran=? AND status='Disetujui'", [(int)$_POST['catat_bayar']]);
    $ref = trim($_POST['referensi_bank'] ?? '');
    if (!$p) kembali('pembayaran_gaji.php', 'Pembayaran belum disetujui.', 'danger');
    if ($ref === '') kembali('pembayaran_gaji.php', 'Isi nomor referensi transfer bank.', 'danger');
    q("UPDATE pembayaran_gaji SET status='Dibayar', referensi_bank=? WHERE id_pembayaran=?", [$ref, $p['id_pembayaran']]);

    $d = ambilDokumen($p['id_daftar_gaji']);
    $dibayar = (float)val("SELECT SUM(total_bayar) FROM pembayaran_gaji WHERE id_daftar_gaji=? AND status='Dibayar'", [$d['id_daftar_gaji']]);
    if ($d['status'] === 'Disetujui' && $dibayar >= $d['total_bersih'] - 1) {
        q("UPDATE daftar_gaji SET status='Dibayar' WHERE id_daftar_gaji=?", [$d['id_daftar_gaji']]);
        q("UPDATE periode_gaji SET status='Selesai' WHERE id_periode=?", [$d['id_periode']]);
        kembali('pembayaran_gaji.php', 'Gaji lunas. Daftar gaji berstatus Dibayar dan periode ditutup.');
    }
    kembali('pembayaran_gaji.php', 'Pembayaran dicatat. Sisa belum dibayar: ' . formatRp($d['total_bersih'] - $dibayar) . '.');
}

$tot_dibayar = row("SELECT COALESCE(SUM(total_bayar),0) s, COUNT(*) c FROM pembayaran_gaji WHERE status='Dibayar'");
$tot_tunggu  = row("SELECT COALESCE(SUM(total_bayar),0) s, COUNT(*) c FROM pembayaran_gaji WHERE status='Menunggu Persetujuan'");
$urut = 1 + (int)val("SELECT MAX(CAST(SUBSTRING_INDEX(no_pembayaran,'-',-1) AS UNSIGNED)) FROM pembayaran_gaji");
$no_pb_next = sprintf('PB-%s-%03d', date('Ym'), $urut);
$list = rows("SELECT p.*, d.no_daftar_gaji FROM pembayaran_gaji p JOIN daftar_gaji d USING(id_daftar_gaji) ORDER BY p.id_pembayaran DESC");
$boleh = !$halangan && isStaf();

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Pembayaran Gaji</h1>
        <div class="page-header-sub">pencairan gaji karyawan periode <?= e($dg ? namaPeriode($dg) : namaPeriode(periodeAktif())) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="laporan.php?jenis=pembayaran&export=excel" class="btn btn-soft">Export</a>
        <a href="#form-bayar" class="btn btn-toska">+ Ajukan Pembayaran</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="panel-card mb-0"><div class="text-muted small">Total Dibayar</div><div class="fs-4 fw-bold mt-1" style="color:var(--toska-dark);"><?= formatRp($tot_dibayar['s']) ?></div><div class="small text-muted"><?= $tot_dibayar['c'] ?> transaksi dibayar</div></div></div>
    <div class="col-md-4"><div class="panel-card mb-0"><div class="text-muted small">Total Setor Potongan</div><div class="fs-4 fw-bold mt-1" style="color:var(--toska-dark);"><?= formatRp($dg ? val("SELECT COALESCE(SUM(pph21+bpjs),0) FROM detail_gaji WHERE id_daftar_gaji=?", [$id_dg]) : 0) ?></div><div class="small text-muted">PPh 21 &bull; BPJS pegawai</div></div></div>
    <div class="col-md-4"><div class="panel-card mb-0"><div class="text-muted small">Menunggu Persetujuan</div><div class="fs-4 fw-bold mt-1 text-warning"><?= formatRp($tot_tunggu['s']) ?></div><div class="small text-muted"><?= $tot_tunggu['c'] ?> pengajuan menunggu</div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-4" id="form-bayar"><div class="panel-card">
        <div class="panel-title">Form Pembayaran Gaji</div>
        <?php if ($halangan): ?><div class="alert alert-warning small py-2"><?= e($halangan) ?></div><?php endif; ?>
        <form method="POST" id="formAjukanBayar">
            <?= csrf() ?>
            <input type="hidden" name="ajukan_bayar" value="1">
            <div class="mb-2"><label class="small text-muted">No Pembayaran</label><input type="text" name="no_pembayaran" id="no_pembayaran" class="form-control form-control-sm" value="<?= e($no_pb_next) ?>" required></div>
            <div class="mb-2"><label class="small text-muted">No Daftar Gaji</label><input type="text" class="form-control form-control-sm bg-light fw-bold" value="<?= e($dg['no_daftar_gaji'] ?? '-') ?>" readonly></div>
            <div class="mb-2"><label class="small text-muted">Tanggal Bayar</label><input type="date" name="tanggal_bayar" id="tanggal_bayar" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
            <div class="mb-2"><label class="small text-muted">Rekening Sumber</label><input type="text" name="rekening_sumber" id="rekening_sumber" class="form-control form-control-sm" value="BCA - 1234567890 a.n PT MBR" required></div>
            <div class="mb-3"><label class="small text-muted">Total Dibayar (sisa <?= formatRp($sisa) ?>)</label><input type="number" step="any" min="1" max="<?= $sisa ?>" name="total_bayar" id="total_bayar" class="form-control form-control-sm" value="<?= $sisa ?>" required></div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" id="btnBatalBayar" class="btn btn-soft btn-sm">Batal</button>
                <button type="submit" class="btn btn-toska btn-sm" <?= $boleh ? '' : 'disabled' ?>>Ajukan</button>
            </div>
        </form>
    </div></div>

    <div class="col-lg-8"><div class="panel-card">
        <div class="panel-title">Daftar Pembayaran</div>
        <div class="table-responsive">
        <table class="table-mbr">
            <thead><tr><th>No Bayar</th><th>No Daftar Gaji</th><th>Tanggal</th><th>Total Bayar</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td class="fw-bold"><?= e($r['no_pembayaran']) ?></td><td><?= e($r['no_daftar_gaji']) ?></td>
                    <td><?= tglId($r['tanggal_bayar']) ?></td><td class="fw-bold"><?= formatAngka($r['total_bayar']) ?></td><td><?= badge($r['status']) ?></td>
                    <td>
                        <a href="persetujuan.php?tipe=pb&id=<?= $r['id_pembayaran'] ?>" class="btn btn-sm btn-soft py-0 px-2">Lihat</a>
                        <?php if ($r['status'] === 'Disetujui' && isStaf()): ?>
                        <form method="POST" class="d-flex gap-1 mt-1 form-catat-bayar">
                            <?= csrf() ?>
                            <input type="hidden" name="catat_bayar" value="<?= (int)$r['id_pembayaran'] ?>">
                            <input name="referensi_bank" class="form-control form-control-sm in-ref-bank" placeholder="No. referensi bank" required>
                            <button
                                type="button"
                                class="btn btn-sm btn-toska py-0 px-2 text-nowrap btn-catat-bayar"
                                data-nobayar="<?= htmlspecialchars($r['no_pembayaran'], ENT_QUOTES) ?>"
                                data-nominal="<?= htmlspecialchars(formatRp($r['total_bayar']), ENT_QUOTES) ?>"
                            >Catat Dibayar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan pembayaran.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formBayar = document.getElementById('formAjukanBayar');
    const btnBatal = document.getElementById('btnBatalBayar');
    let sudahKonfirmasiBayar = false;
    let formDiubah = false;

    if (formBayar) {
        formBayar.addEventListener('input', function () {
            formDiubah = true;
        });
        formBayar.addEventListener('change', function () {
            formDiubah = true;
        });

        formBayar.addEventListener('submit', function (e) {
            if (sudahKonfirmasiBayar) return;
            if (!formBayar.checkValidity()) {
                formBayar.reportValidity();
                return;
            }
            e.preventDefault();

            const noBayar = document.getElementById('no_pembayaran')?.value || '-';
            const rekSumber = document.getElementById('rekening_sumber')?.value || '-';
            const totBayar = parseFloat(document.getElementById('total_bayar')?.value || '0');
            const nominalFmt = 'Rp ' + totBayar.toLocaleString('id-ID');

            const kirimAjukan = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Mengajukan...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                sudahKonfirmasiBayar = true;
                formBayar.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Ajukan pembayaran?',
                    desc: 'Pengajuan pembayaran gaji akan dikirim untuk persetujuan.',
                    summary: [
                        { label: 'No Bayar', value: noBayar },
                        { label: 'Rekening', value: rekSumber },
                        { label: 'Nominal', value: nominalFmt }
                    ],
                    buttons: [
                        { label: 'Ajukan', style: 'sia-btn-toska', onClick: kirimAjukan },
                        { label: 'Periksa Lagi', style: 'sia-btn-netral' }
                    ]
                });
            } else {
                kirimAjukan();
            }
        });
    }

    if (btnBatal && formBayar) {
        btnBatal.addEventListener('click', function () {
            const resetForm = function () {
                formBayar.reset();
                formDiubah = false;
            };

            if (!formDiubah) {
                resetForm();
                return;
            }

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'danger',
                    icon: '🗑',
                    title: 'Batalkan pembayaran?',
                    desc: 'Pengajuan pembayaran yang sedang diisi akan dibatalkan.',
                    buttons: [
                        { label: 'Batalkan', style: 'sia-btn-merah', onClick: resetForm },
                        { label: 'Jangan Batalkan', style: 'sia-btn-netral' }
                    ]
                });
            } else {
                resetForm();
            }
        });
    }

    document.querySelectorAll('.btn-catat-bayar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formCatat = this.closest('form');
            const inputRef = formCatat ? formCatat.querySelector('.in-ref-bank') : null;
            const refVal = inputRef ? inputRef.value.trim() : '';

            if (!refVal) {
                if (inputRef) {
                    inputRef.focus();
                    inputRef.reportValidity();
                }
                return;
            }

            const noBayar = this.dataset.nobayar || '-';
            const nominal = this.dataset.nominal || '-';

            const kirimCatat = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                if (formCatat) formCatat.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Catat pembayaran dibayar?',
                    desc: 'Pastikan nomor referensi transfer bank sudah benar.',
                    summary: [
                        { label: 'No Bayar', value: noBayar },
                        { label: 'Nominal', value: nominal },
                        { label: 'Ref Bank', value: refVal }
                    ],
                    buttons: [
                        { label: 'Simpan', style: 'sia-btn-toska', onClick: kirimCatat },
                        { label: 'Periksa Lagi', style: 'sia-btn-netral' }
                    ]
                });
            } else {
                kirimCatat();
            }
        });
    });
});
</script>
<?php include 'includes/footer.php'; ?>