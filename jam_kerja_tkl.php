<?php
require_once 'config/koneksi.php';

if (isset($_POST['simpan_tkl'])) {
    wajibStaf('jam_kerja_tkl.php');
    $idk = (int)($_POST['id_karyawan'] ?? 0);
    $tgl = $_POST['tanggal'];
    $jn = (float)$_POST['jam_normal']; $jl = (float)$_POST['jam_lembur']; $tarif = (float)$_POST['tarif'];
    if (!val("SELECT 1 FROM karyawan WHERE id_karyawan=? AND jenis_pegawai='TKL' AND status='Aktif'", [$idk])) kembali('jam_kerja_tkl.php', 'Pilih karyawan TKL yang aktif.', 'danger');
    if ($jn < 0 || $jl < 0 || $jn + $jl <= 0 || $tarif <= 0) kembali('jam_kerja_tkl.php', 'Jam kerja dan tarif harus lebih dari 0.', 'danger');
    $sudah = (float)val("SELECT COALESCE(SUM(jam_normal+jam_lembur),0) FROM jam_kerja_tkl WHERE id_karyawan=? AND tanggal=?", [$idk, $tgl]);
    if ($sudah + $jn + $jl > 24) kembali('jam_kerja_tkl.php', 'Total jam pada tanggal itu melebihi 24 jam.', 'danger');
    if (terkunciUntuk($idk, $tgl)) kembali('jam_kerja_tkl.php', 'Gaji periode itu sudah diajukan, jam kerja tidak bisa diubah.', 'danger');
    q("INSERT INTO jam_kerja_tkl (id_karyawan, tanggal, no_pesanan, jam_normal, jam_lembur, tarif, biaya_tkl, status) VALUES (?,?,?,?,?,?,?,'Terverifikasi')",
      [$idk, $tgl, trim($_POST['no_pesanan']), $jn, $jl, $tarif, $jn * $tarif + $jl * $tarif * PENGALI_LEMBUR_TKL]);
    kembali('jam_kerja_tkl.php', 'Jam kerja TKL tersimpan dan akan masuk ke perhitungan gaji.');
}

if (isset($_POST['hapus'])) {
    wajibStaf('jam_kerja_tkl.php');
    $t = row("SELECT * FROM jam_kerja_tkl WHERE id_jam_tkl=?", [(int)$_POST['hapus']]);
    if ($t && terkunciUntuk($t['id_karyawan'], $t['tanggal'])) kembali('jam_kerja_tkl.php', 'Gaji periode itu sudah diajukan, data tidak bisa dihapus.', 'danger');
    q("DELETE FROM jam_kerja_tkl WHERE id_jam_tkl=?", [(int)$_POST['hapus']]);
    kembali('jam_kerja_tkl.php', 'Data jam kerja dihapus.');
}

$per = periodeAktif();
$rentang = [$per['tanggal_mulai'] ?? date('Y-m-01'), $per['tanggal_akhir'] ?? date('Y-m-t')];
$sum_tkl = row("SELECT COALESCE(SUM(jam_normal),0) as jn, COALESCE(SUM(jam_lembur),0) as jl, COALESCE(SUM(biaya_tkl),0) as bt FROM jam_kerja_tkl WHERE tanggal BETWEEN ? AND ?", $rentang);
$tkl_list = rows("SELECT id_karyawan, NIK, nama FROM karyawan WHERE jenis_pegawai='TKL' AND status='Aktif' ORDER BY NIK");
$daftar_tkl = rows("SELECT t.*, k.NIK, k.nama FROM jam_kerja_tkl t JOIN karyawan k USING(id_karyawan) WHERE t.tanggal BETWEEN ? AND ? ORDER BY t.tanggal, t.id_jam_tkl", $rentang);
$periode_sekarang = namaPeriode($per);

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Jam Kerja TKL</h1>
        <div class="page-header-sub">tenaga kerja langsung &bull; periode <?= e($periode_sekarang) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="laporan.php?jenis=biaya_tkl&export=excel" class="btn btn-soft">Export</a>
        <a href="#form-tkl" class="btn btn-toska">+ Catat Jam Kerja</a>
    </div>
</div>

<!-- 3 Kartu KPI -->
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="panel-card mb-0"><div class="text-muted small">Total Jam Normal</div><div class="fs-3 fw-bold mt-1" style="color:var(--toska-dark);"><?= formatAngka($sum_tkl['jn']) ?> jam</div><div class="small text-muted">Pegawai TKL</div></div></div>
    <div class="col-md-4"><div class="panel-card mb-0"><div class="text-muted small">Total Jam Lembur</div><div class="fs-3 fw-bold mt-1" style="color:var(--toska-btn);"><?= formatAngka($sum_tkl['jl']) ?> jam</div><div class="small text-muted">Tarif 1,5x</div></div></div>
    <div class="col-md-4"><div class="panel-card mb-0"><div class="text-muted small">Total Biaya TKL</div><div class="fs-3 fw-bold mt-1 text-success"><?= formatRp($sum_tkl['bt']) ?></div><div class="small text-muted">Dibebankan ke produksi (BTKL)</div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="panel-title">Daftar Jam Kerja Tenaga Kerja Langsung</div>
            <div class="table-responsive">
                <table class="table-mbr">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Karyawan TKL</th>
                            <th>No Pesanan Produksi</th>
                            <th>Jam Normal</th>
                            <th>Jam Lembur</th>
                            <th>Tarif/Jam</th>
                            <th>Biaya TKL</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($daftar_tkl): foreach ($daftar_tkl as $r): ?>
                        <tr>
                            <td><?= tglId($r['tanggal']) ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($r['nama']) ?> <small class="text-muted">(<?= e($r['NIK']) ?>)</small></td>
                            <td><?= htmlspecialchars($r['no_pesanan']) ?></td>
                            <td><?= (float)$r['jam_normal'] ?></td>
                            <td><?= (float)$r['jam_lembur'] ?></td>
                            <td><?= formatAngka($r['tarif']) ?></td>
                            <td class="fw-bold"><?= formatAngka($r['biaya_tkl']) ?></td>
                            <td><span class="badge-pill <?= $r['status']=='Terverifikasi'?'st-green':'st-gray' ?>"><?= e($r['status']) ?></span></td>
                            <td>
                                <?php if (isStaf()): ?>
                                <form method="POST" class="form-hapus-tkl">
                                    <?= csrf() ?>
                                    <input type="hidden" name="hapus" value="<?= (int)$r['id_jam_tkl'] ?>">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger py-0 px-2 btn-hapus-tkl"
                                        data-nama="<?= htmlspecialchars($r['nama'] . ' (' . tglId($r['tanggal']) . ')', ENT_QUOTES) ?>"
                                    >Hapus</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Belum ada data jam kerja TKL pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4" id="form-tkl">
        <div class="panel-card">
            <div class="panel-title">Catat Jam Kerja TKL</div>
            <?php if (!$tkl_list): ?><div class="alert alert-warning small py-2">Belum ada karyawan TKL aktif. <a href="karyawan.php">Tambahkan dulu di Master Karyawan</a> dengan jenis TKL.</div><?php endif; ?>
            <form method="POST" id="formSimpanTkl">
                <?= csrf() ?>
                <input type="hidden" name="simpan_tkl" value="1">
                <div class="mb-2"><label class="form-label small fw-semibold">Tanggal</label><input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Karyawan TKL</label>
                    <select name="id_karyawan" class="form-select form-select-sm" required>
                        <?php foreach ($tkl_list as $k): ?>
                            <option value="<?= (int)$k['id_karyawan'] ?>"><?= e($k['NIK'] . ' - ' . $k['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">No Pesanan Produksi</label><input type="text" name="no_pesanan" class="form-control form-control-sm" value="PR-<?= date('Ym') ?>-0001" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Jam Normal</label><input type="number" step="0.5" min="0" name="jam_normal" class="form-control form-control-sm" value="8" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Jam Lembur</label><input type="number" step="0.5" min="0" name="jam_lembur" class="form-control form-control-sm" value="2" required></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tarif per Jam</label><input type="number" min="1" name="tarif" class="form-control form-control-sm" value="35000" required></div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" id="btnBatalTkl" class="btn btn-soft btn-sm">Batal</button>
                    <button type="submit" class="btn btn-toska btn-sm" <?= isStaf() && $tkl_list ? '' : 'disabled' ?>>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formSimpan = document.getElementById('formSimpanTkl');
    const btnBatal = document.getElementById('btnBatalTkl');
    let sudahKonfirmasiSimpan = false;
    let formDiubah = false;

    if (formSimpan) {
        formSimpan.addEventListener('input', function () {
            formDiubah = true;
        });
        formSimpan.addEventListener('change', function () {
            formDiubah = true;
        });

        formSimpan.addEventListener('submit', function (e) {
            if (sudahKonfirmasiSimpan) return;
            if (!formSimpan.checkValidity()) {
                formSimpan.reportValidity();
                return;
            }
            e.preventDefault();

            const jn = parseFloat(formSimpan.querySelector('[name="jam_normal"]')?.value || '0');
            const jl = parseFloat(formSimpan.querySelector('[name="jam_lembur"]')?.value || '0');
            const tarif = parseFloat(formSimpan.querySelector('[name="tarif"]')?.value || '0');

            if (isNaN(jn) || isNaN(jl) || jn < 0 || jl < 0 || (jn + jl) <= 0 || isNaN(tarif) || tarif <= 0) {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'warning',
                        icon: '⚠',
                        title: 'Data belum lengkap',
                        desc: 'Jam kerja dan tarif harus lebih dari 0.',
                        buttons: [{ label: 'Lengkapi Data', style: 'sia-btn-toska' }]
                    });
                }
                return;
            }

            const kirimForm = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan Data...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                sudahKonfirmasiSimpan = true;
                formSimpan.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Simpan jam kerja?',
                    desc: 'Pastikan data jam kerja TKL sudah sesuai.',
                    buttons: [
                        {
                            label: 'Simpan',
                            style: 'sia-btn-toska',
                            onClick: kirimForm
                        },
                        {
                            label: 'Periksa Lagi',
                            style: 'sia-btn-netral'
                        }
                    ]
                });
            } else {
                kirimForm();
            }
        });
    }

    if (btnBatal && formSimpan) {
        btnBatal.addEventListener('click', function () {
            const resetForm = function () {
                formSimpan.reset();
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
                    title: 'Batalkan Perubahan?',
                    desc: 'Data yang anda ubah akan terhapus dan kembali ke semula.',
                    buttons: [
                        {
                            label: 'Batalkan',
                            style: 'sia-btn-merah',
                            onClick: resetForm
                        },
                        {
                            label: 'Lanjut Ubah',
                            style: 'sia-btn-netral'
                        }
                    ]
                });
            } else {
                resetForm();
            }
        });
    }

    document.querySelectorAll('.btn-hapus-tkl').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formHapus = this.closest('form');
            const namaData = this.dataset.nama || 'data jam kerja ini';

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'danger',
                    icon: '🗑',
                    title: 'Hapus data jam kerja?',
                    desc: 'Yakin ingin menghapus ' + namaData + '? Data yang dihapus tidak bisa dikembalikan.',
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
<?php include 'includes/footer.php'; ?>