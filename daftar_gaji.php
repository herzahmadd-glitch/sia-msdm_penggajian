<?php
require_once 'config/koneksi.php';

// Pilih dokumen: lewat ?id, ?id_periode, atau periode aktif
if (isset($_GET['id'])) {
    $dg = ambilDokumen((int)$_GET['id']);
    $periode = $dg ? row("SELECT * FROM periode_gaji WHERE id_periode=?", [$dg['id_periode']]) : periodeAktif();
} else {
    $periode = isset($_GET['id_periode']) ? row("SELECT * FROM periode_gaji WHERE id_periode=?", [(int)$_GET['id_periode']]) : periodeAktif();
    $dg = $periode ? dokumenPeriode($periode['id_periode']) : null;
}
$idp  = $periode['id_periode'] ?? 0;
$url  = "daftar_gaji.php?id_periode=$idp";

if (!empty($_POST['buat_dokumen'])) {
    wajibStaf($url);
    if (!$periode) kembali('periode_gaji.php', 'Buat periode gaji dulu.', 'danger');
    if (!$dg) {
        $no = sprintf('GJ-%04d%02d-0001', $periode['tahun'], $periode['bulan']);
        q("INSERT INTO daftar_gaji (id_periode, no_daftar_gaji, tanggal, status) VALUES (?,?,CURDATE(),'Draft')", [$idp, $no]);
    }
    kembali($url, 'Daftar gaji dibuat. Klik Hitung Otomatis untuk mengisinya.');
}

if ($dg) $dg = sinkronDokumen($dg['id_daftar_gaji']);
$id_dg    = (int)($dg['id_daftar_gaji'] ?? 0);
$terkunci = !bisaDiubah($dg);
$bisa     = !$terkunci && isStaf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibStaf($url);
    if ($terkunci) kembali($url, 'Daftar gaji sudah diajukan/disetujui dan terkunci.', 'danger');

    if (!empty($_POST['hitung_otomatis'])) {
        $n = 0; $lewat = [];
        foreach (rows("SELECT * FROM karyawan WHERE status='Aktif'") as $k) {
            if (val("SELECT 1 FROM detail_gaji WHERE id_daftar_gaji=? AND id_karyawan=?", [$id_dg, $k['id_karyawan']])) continue;
            $g = hitungKaryawan($k, $dg);
            if ($g) { simpanDetail($id_dg, $k['id_karyawan'], $g, 0); $n++; }
            else $lewat[] = $k['nama'];
        }
        sinkronDokumen($id_dg);
        $pesan = "Hitung otomatis selesai: $n pegawai ditambahkan, rincian lain sudah disamakan dengan data terbaru.";
        if ($lewat) $pesan .= ' Dilewati (TKL tanpa jam kerja): ' . implode(', ', $lewat) . '.';
        kembali($url, $pesan, $lewat ? 'warning' : 'success');
    }

    if (!empty($_POST['simpan_detail'])) {
        $idk = (int)$_POST['id_karyawan'];
        if (!val("SELECT 1 FROM karyawan WHERE id_karyawan=? AND status='Aktif'", [$idk])) kembali($url, 'Pilih karyawan aktif.', 'danger');
        if (empty($_POST['mode_edit']) && val("SELECT 1 FROM detail_gaji WHERE id_daftar_gaji=? AND id_karyawan=?", [$id_dg, $idk]))
            kembali($url, 'Karyawan ini sudah ada di daftar gaji. Gunakan tombol Edit.', 'danger');
        $angka = array_map(fn($f) => (float)($_POST[$f] ?? 0), ['gaji_pokok', 'tunjangan', 'lembur', 'potongan_lain']);
        if (min($angka) < 0) kembali($url, 'Angka tidak boleh negatif.', 'danger');
        simpanDetail($id_dg, $idk, lengkapiGaji(...$angka), 1);
        sinkronDokumen($id_dg);
        kembali($url, 'Rincian gaji disimpan. PPh 21 dan BPJS dihitung otomatis.');
    }

    if (!empty($_POST['reset_detail'])) {
        q("UPDATE detail_gaji SET manual=0 WHERE id_detail_gaji=? AND id_daftar_gaji=?", [(int)$_POST['reset_detail'], $id_dg]);
        sinkronDokumen($id_dg);
        kembali($url, 'Rincian dikembalikan ke hitungan otomatis.');
    }

    if (!empty($_POST['hapus_detail'])) {
        q("DELETE FROM detail_gaji WHERE id_detail_gaji=? AND id_daftar_gaji=?", [(int)$_POST['hapus_detail'], $id_dg]);
        sinkronDokumen($id_dg);
        kembali($url, 'Rincian pegawai dihapus dari daftar gaji.');
    }

    if (!empty($_POST['ajukan_persetujuan'])) {
        if (!val("SELECT COUNT(*) FROM detail_gaji WHERE id_daftar_gaji=?", [$id_dg]))
            kembali($url, 'Belum ada rincian gaji. Klik Hitung Otomatis dulu.', 'danger');
        q("UPDATE daftar_gaji SET status='Menunggu Persetujuan', tanggal=CURDATE() WHERE id_daftar_gaji=?", [$id_dg]);
        q("DELETE FROM persetujuan_gaji WHERE id_daftar_gaji=? AND jenis_dokumen='Daftar Gaji'", [$id_dg]);
        q("INSERT INTO persetujuan_gaji (id_daftar_gaji, jenis_dokumen, tanggal, status, catatan) VALUES (?, 'Daftar Gaji', CURDATE(), 'Menunggu Persetujuan', '')", [$id_dg]);
        kembali($url, 'Daftar gaji diajukan untuk persetujuan.');
    }
    kembali($url);
}

$periode_list = rows("SELECT * FROM periode_gaji ORDER BY tahun DESC, bulan DESC");
$detail = $dg ? rows("SELECT dt.*, k.NIK, k.nama FROM detail_gaji dt JOIN karyawan k USING(id_karyawan) WHERE dt.id_daftar_gaji=? ORDER BY k.NIK", [$id_dg]) : [];
$catatan = $dg ? row("SELECT status, catatan FROM persetujuan_gaji WHERE id_daftar_gaji=? AND jenis_dokumen='Daftar Gaji' ORDER BY id_persetujuan DESC LIMIT 1", [$id_dg]) : null;
$karyawan_list = [];
foreach (rows("SELECT * FROM karyawan WHERE status='Aktif' ORDER BY NIK") as $k) {
    $k['hit'] = $dg ? hitungKaryawan($k, $dg) : null;
    $karyawan_list[] = $k;
}
$kolom = ['gaji_pokok', 'tunjangan', 'lembur', 'bruto', 'pph21', 'bpjs', 'potongan_lain', 'gaji_bersih'];
$tahap = !$dg || !$detail ? 1 : ($terkunci ? 3 : 2);

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="page-header-title">Daftar Gaji</h1>
        <div class="page-header-sub">periode <?= e(namaPeriode($periode)) ?></div>
    </div>
    <div class="d-flex gap-2">
        <form method="GET">
            <select name="id_periode" class="form-select" onchange="this.form.submit()">
                <?php foreach ($periode_list as $p): ?>
                    <option value="<?= $p['id_periode'] ?>" <?= $p['id_periode'] == $idp ? 'selected' : '' ?>><?= e(namaPeriode($p)) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($dg): ?>
        <button type="button" class="btn btn-toska" id="btn-tambah" data-bs-toggle="modal" data-bs-target="#modalDetailGaji" <?= $bisa ? '' : 'disabled' ?>>+ Tambah Rincian Pegawai</button>
        <?php endif; ?>
    </div>
</div>

<?php if (!$dg): ?>
<div class="panel-card text-center py-5">
    <p class="text-muted">Belum ada daftar gaji untuk <?= e(namaPeriode($periode)) ?>.</p>
    <?php if ($periode): ?>
        <form method="POST"><?= csrf() ?><button name="buat_dokumen" value="1" class="btn btn-toska" <?= isStaf() ? '' : 'disabled' ?>>Buat Daftar Gaji</button></form>
    <?php else: ?><a href="periode_gaji.php" class="btn btn-toska">Buat Periode Gaji dulu</a><?php endif; ?>
</div>
<?php else: ?>

<div class="panel-card py-2 mb-3">
    <div class="d-flex flex-wrap gap-4 align-items-center small">
        <?php foreach (['GJ-1 Hitung gaji', 'GJ-2 Tinjau & potongan', 'GJ-3 Ajukan persetujuan'] as $i => $t): ?>
            <span class="<?= $i + 1 <= $tahap ? 'fw-bold' : 'text-muted' ?>"><span class="badge rounded-pill <?= $i + 1 <= $tahap ? 'bg-success' : 'bg-secondary' ?> me-1"><?= $i + 1 ?></span> <?= $t ?></span>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($dg['status'] === 'Ditolak'): ?>
    <div class="alert alert-danger small">Ditolak<?= !empty($catatan['catatan']) ? ': ' . e($catatan['catatan']) : '' ?>. Perbaiki datanya lalu ajukan lagi.</div>
<?php endif; ?>

<div class="panel-card">
    <div class="panel-title">Informasi Dokumen</div>
    <div class="row g-3 small">
        <?php foreach (['No Daftar Gaji' => $dg['no_daftar_gaji'], 'Tanggal' => tglId($dg['tanggal']), 'Periode Gaji' => namaPeriode($periode), 'Status' => $dg['status']] as $label => $isi): ?>
        <div class="col-md-3"><label class="text-muted d-block mb-1"><?= $label ?></label><input type="text" class="form-control form-control-sm bg-light fw-bold" value="<?= e($isi) ?>" readonly></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel-card">
    <div class="panel-title">Detail Gaji Karyawan</div>
    <div class="table-responsive">
        <table class="table-mbr">
            <thead><tr><th>Karyawan</th><th>Gaji Pokok</th><th>Tunjangan</th><th>Lembur</th><th>Bruto</th><th>PPh 21</th><th>BPJS</th><th>Pot. Alpha/Lain</th><th>Gaji Bersih</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($detail as $r): ?>
                <tr>
                    <td class="fw-bold"><?= e($r['nama']) ?> <small class="text-muted">(<?= e($r['NIK']) ?>)</small><?= $r['manual'] ? ' <span class="badge-pill st-yellow">manual</span>' : '' ?></td>
                    <?php foreach ($kolom as $c): ?><td><?= formatAngka($r[$c]) ?></td><?php endforeach; ?>
                    <td>
                        <form method="POST" class="d-flex gap-1 form-aksi-detail">
                            <?= csrf() ?>
                            <a href="slip_gaji.php?id=<?= $r['id_detail_gaji'] ?>" target="_blank" class="btn btn-sm btn-soft py-0 px-2">Slip</a>
                            <?php if ($bisa): ?>
                                <button type="button" class="btn btn-sm btn-soft py-0 px-2 btn-edit" data-id="<?= $r['id_karyawan'] ?>"
                                        data-v="<?= e(json_encode([$r['gaji_pokok'], $r['tunjangan'], $r['lembur'], $r['potongan_lain']])) ?>">Edit</button>
                                <?php if ($r['manual']): ?><button name="reset_detail" value="<?= $r['id_detail_gaji'] ?>" class="btn btn-sm btn-soft py-0 px-2">Otomatis</button><?php endif; ?>
                                <input type="hidden" name="hapus_detail" value="<?= (int)$r['id_detail_gaji'] ?>">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger py-0 px-2 btn-hapus-detail"
                                    data-nama="<?= htmlspecialchars($r['nama'] . ' (' . $r['NIK'] . ')', ENT_QUOTES) ?>"
                                >Hapus</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$detail): ?><tr><td colspan="10" class="text-center text-muted py-4">Belum ada rincian. Klik "Hitung Otomatis".</td></tr><?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>Total (<?= count($detail) ?> pegawai)</td>
                    <?php foreach ($kolom as $c): ?><td><?= formatAngka(array_sum(array_column($detail, $c))) ?></td><?php endforeach; ?>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <form method="POST" id="formAksiDaftarGaji" class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
        <?= csrf() ?>
        <input type="hidden" name="hitung_otomatis" id="inputHitungOtomatis" value="">
        <input type="hidden" name="ajukan_persetujuan" id="inputAjukanPersetujuan" value="">
        <button type="button" id="btnHitungOtomatis" class="btn btn-soft btn-sm" <?= $bisa ? '' : 'disabled' ?>>Hitung Otomatis</button>
        <button type="button" id="btnAjukanPersetujuan" class="btn btn-toska btn-sm" <?= $bisa && $detail ? '' : 'disabled' ?>>Ajukan Persetujuan</button>
    </form>
</div>

<div class="modal fade" id="modalDetailGaji" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="formDetailGaji" class="modal-content">
            <?= csrf() ?>
            <input type="hidden" name="simpan_detail" value="1">
            <input type="hidden" name="mode_edit" id="mode_edit" value="">
            <div class="modal-header"><h6 class="modal-title fw-bold">Rincian Gaji Pegawai</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12">
                    <label class="form-label small">Karyawan</label>
                    <select name="id_karyawan" id="pilih_kar_dg" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Karyawan --</option>
                        <?php foreach ($karyawan_list as $k): $h = $k['hit']; ?>
                            <option value="<?= $k['id_karyawan'] ?>" data-v="<?= e(json_encode($h ? [$h['gaji_pokok'], $h['tunjangan'], $h['lembur'], $h['potongan_lain']] : [0, 0, 0, 0])) ?>"><?= e($k['NIK'] . ' - ' . $k['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php foreach (['gaji_pokok' => 'Gaji Pokok', 'tunjangan' => 'Tunjangan', 'lembur' => 'Lembur', 'potongan_lain' => 'Potongan Alpha/Lain'] as $f => $label): ?>
                    <div class="col-6"><label class="form-label small"><?= $label ?></label><input type="number" min="0" step="any" name="<?= $f ?>" id="in_<?= $f ?>" class="form-control form-control-sm" value="0" required></div>
                <?php endforeach; ?>
                <div class="col-12 form-text">PPh 21, BPJS, dan gaji bersih dihitung otomatis.</div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-toska btn-sm">Simpan</button></div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('pilih_kar_dg');
    const formDetail = document.getElementById('formDetailGaji');
    const formAksi = document.getElementById('formAksiDaftarGaji');
    const inputHitung = document.getElementById('inputHitungOtomatis');
    const inputAjukan = document.getElementById('inputAjukanPersetujuan');
    const btnHitung = document.getElementById('btnHitungOtomatis');
    const btnAjukan = document.getElementById('btnAjukanPersetujuan');
    let sudahKonfirmasiDetail = false;

    function isi(v) {
        ['gaji_pokok','tunjangan','lembur','potongan_lain'].forEach((f, i) => {
            const el = document.getElementById('in_' + f);
            if (el) el.value = v[i];
        });
    }

    if (sel) {
        sel.addEventListener('change', () => {
            const v = sel.options[sel.selectedIndex]?.dataset?.v;
            isi(v ? JSON.parse(v) : [0,0,0,0]);
        });
    }

    const btnTambah = document.getElementById('btn-tambah');
    if (btnTambah && sel) {
        btnTambah.addEventListener('click', () => {
            document.getElementById('mode_edit').value = '';
            sel.value = '';
            isi([0,0,0,0]);
        });
    }

    document.querySelectorAll('.btn-edit').forEach(b => b.addEventListener('click', () => {
        document.getElementById('mode_edit').value = '1';
        if (sel) sel.value = b.dataset.id;
        isi(JSON.parse(b.dataset.v));
        const modalEl = document.getElementById('modalDetailGaji');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }));

    if (formDetail) {
        formDetail.addEventListener('submit', function (e) {
            if (sudahKonfirmasiDetail) return;
            if (!formDetail.checkValidity()) {
                formDetail.reportValidity();
                return;
            }
            e.preventDefault();

            const kirimDetail = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan Gaji...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                sudahKonfirmasiDetail = true;
                formDetail.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Simpan rincian gaji?',
                    desc: 'PPh 21, BPJS, dan gaji bersih akan dihitung ulang.',
                    buttons: [
                        { label: 'Simpan', style: 'sia-btn-toska', onClick: kirimDetail },
                        { label: 'Periksa Lagi', style: 'sia-btn-netral' }
                    ]
                });
            } else {
                kirimDetail();
            }
        });
    }

    if (btnHitung && formAksi && inputHitung && inputAjukan) {
        btnHitung.addEventListener('click', function () {
            inputAjukan.value = '';
            inputHitung.value = '1';
            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'loading',
                    loading: true,
                    title: 'Menghitung Gaji...',
                    desc: 'Mohon tunggu sebentar.'
                });
            }
            formAksi.submit();
        });
    }

    if (btnAjukan && formAksi && inputHitung && inputAjukan) {
        btnAjukan.addEventListener('click', function () {
            const kirimAjukan = function () {
                inputHitung.value = '';
                inputAjukan.value = '1';
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Mengajukan...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                formAksi.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Ajukan persetujuan?',
                    desc: 'Daftar gaji akan dikirim ke Manajer Keuangan untuk ditinjau.',
                    summary: [
                        { label: 'No Dokumen', value: <?= json_encode($dg['no_daftar_gaji'] ?? '-') ?> },
                        { label: 'Periode', value: <?= json_encode(namaPeriode($periode)) ?> },
                        { label: 'Total Bersih', value: <?= json_encode(formatRp(array_sum(array_column($detail, 'gaji_bersih')))) ?> }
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

    document.querySelectorAll('.btn-hapus-detail').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formHapus = this.closest('form');
            const namaData = this.dataset.nama || 'pegawai ini';

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'danger',
                    icon: '🗑',
                    title: 'Keluarkan dari daftar gaji?',
                    desc: 'Yakin ingin mengeluarkan ' + namaData + ' dari daftar gaji?',
                    buttons: [
                        { label: 'Batal', style: 'sia-btn-netral' },
                        {
                            label: 'Hapus',
                            style: 'sia-btn-merah',
                            onClick: function () {
                                if (formHapus) formHapus.submit();
                            }
                        }
                    ]
                });
            } else if (formHapus) {
                formHapus.submit();
            }
        });
    });
});
</script>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>