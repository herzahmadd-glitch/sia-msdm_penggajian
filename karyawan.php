<?php
require_once 'config/koneksi.php';

$tab  = $_GET['tab'] ?? 'karyawan';
$cari = trim($_GET['cari'] ?? '');

if (isset($_POST['simpan_karyawan'])) {
    wajibStaf('karyawan.php');
    $id    = (int)($_POST['id_karyawan'] ?? 0);
    $nik   = trim($_POST['NIK'] ?? '');
    $nama  = trim($_POST['nama'] ?? '');
    $jenis = ($_POST['jenis_pegawai'] ?? '') === 'TKL' ? 'TKL' : 'Tetap';
    $gp    = (float)($_POST['gaji_pokok'] ?? 0);
    $status = ($_POST['status'] ?? '') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
    $balik = $id ? "karyawan.php?edit=$id" : 'karyawan.php';

    if ($nik === '' || $nama === '') kembali($balik, 'NIK dan nama wajib diisi.', 'danger');
    if ($gp < 0 || ($jenis === 'Tetap' && $gp <= 0)) kembali($balik, 'Gaji pokok pegawai Tetap harus lebih dari 0.', 'danger');
    if (val("SELECT 1 FROM karyawan WHERE NIK=? AND id_karyawan<>?", [$nik, $id])) kembali($balik, "NIK $nik sudah dipakai.", 'danger');

    $isi = [$nik, $nama, (int)$_POST['id_jabatan'], $jenis, $gp, $status, trim($_POST['no_rekening'] ?? '')];
    if ($id) {
        q("UPDATE karyawan SET NIK=?, nama=?, id_jabatan=?, jenis_pegawai=?, gaji_pokok=?, status=?, no_rekening=? WHERE id_karyawan=?", array_merge($isi, [$id]));
    } else {
        q("INSERT INTO karyawan (NIK, nama, id_jabatan, jenis_pegawai, gaji_pokok, status, no_rekening) VALUES (?,?,?,?,?,?,?)", $isi);
    }
    kembali('karyawan.php', "Data karyawan $nama tersimpan.");
}

if (isset($_POST['simpan_jabatan'])) {
    wajibStaf('karyawan.php?tab=jabatan');
    $nj = trim($_POST['nama_jabatan'] ?? '');
    if ($nj === '') kembali('karyawan.php?tab=jabatan', 'Nama jabatan wajib diisi.', 'danger');
    q("INSERT INTO jabatan (nama_jabatan, departemen, keterangan) VALUES (?,?,?)", [$nj, $_POST['departemen'], trim($_POST['keterangan'] ?? '')]);
    kembali('karyawan.php?tab=jabatan', 'Jabatan tersimpan.');
}

if (isset($_POST['hapus'])) {
    wajibStaf('karyawan.php');
    $id = (int)$_POST['hapus'];
    $riwayat = val("SELECT (SELECT COUNT(*) FROM detail_gaji WHERE id_karyawan=?) + (SELECT COUNT(*) FROM absensi WHERE id_karyawan=?)
                         + (SELECT COUNT(*) FROM jam_kerja_tkl WHERE id_karyawan=?)", [$id, $id, $id]);
    if ($riwayat > 0) {
        q("UPDATE karyawan SET status='Nonaktif' WHERE id_karyawan=?", [$id]);
        kembali('karyawan.php', 'Karyawan punya riwayat absensi/gaji, jadi tidak dihapus tetapi dinonaktifkan.', 'warning');
    }
    q("DELETE FROM karyawan WHERE id_karyawan=?", [$id]);
    kembali('karyawan.php', 'Karyawan dihapus.');
}

$edit = isset($_GET['edit']) ? row("SELECT * FROM karyawan WHERE id_karyawan=?", [(int)$_GET['edit']]) : null;
$jabatan_list = rows("SELECT * FROM jabatan ORDER BY id_jabatan");
$dept_list = array_unique(array_merge(array_column($jabatan_list, 'departemen'), ['Produksi', 'QC', 'Gudang & Logistik', 'Akuntansi & Keuangan', 'MSDM & Umum']));
$nik_baru = sprintf('EMP-%03d', 1 + (int)val("SELECT MAX(CAST(SUBSTRING(NIK,5) AS UNSIGNED)) FROM karyawan WHERE NIK LIKE 'EMP-%'"));

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="page-header-title">Master Karyawan & Jabatan</h1>
        <div class="page-header-sub">data induk pegawai dan jabatan</div>
    </div>
    <div class="d-flex gap-2">
        <a href="laporan.php?jenis=karyawan&export=excel" class="btn btn-soft">Export</a>
        <a href="karyawan.php?tab=karyawan#form-karyawan" class="btn btn-toska">+ Tambah Karyawan</a>
    </div>
</div>

<div class="d-flex gap-2 mb-3">
    <a href="karyawan.php?tab=karyawan" class="btn btn-sm <?= $tab=='karyawan'?'btn-toska':'btn-soft' ?>">Karyawan</a>
    <a href="karyawan.php?tab=jabatan" class="btn btn-sm <?= $tab=='jabatan'?'btn-toska':'btn-soft' ?>">Jabatan</a>
</div>

<?php if ($tab === 'jabatan'): ?>
<div class="row g-4">
    <div class="col-lg-8"><div class="panel-card">
        <div class="panel-title">Daftar Master Jabatan & Departemen</div>
        <table class="table-mbr">
            <thead><tr><th>ID</th><th>Nama Jabatan</th><th>Departemen</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php foreach ($jabatan_list as $j): ?>
                <tr><td class="fw-bold"><?= sprintf('JAB-%02d', $j['id_jabatan']) ?></td><td class="fw-semibold"><?= e($j['nama_jabatan']) ?></td>
                    <td><span class="badge-pill st-teal"><?= e($j['departemen']) ?></span></td><td class="text-muted"><?= e($j['keterangan']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <div class="col-lg-4"><div class="panel-card">
        <div class="panel-title">Form Jabatan</div>
        <form method="POST" id="formJabatan">
            <?= csrf() ?>
            <input type="hidden" name="simpan_jabatan" value="1">
            <div class="mb-2"><label class="form-label small fw-semibold">Nama Jabatan</label><input type="text" name="nama_jabatan" class="form-control form-control-sm" required></div>
            <div class="mb-2"><label class="form-label small fw-semibold">Departemen</label>
                <select name="departemen" class="form-select form-select-sm">
                    <?php foreach ($dept_list as $d): ?><option><?= e($d) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3"><label class="form-label small fw-semibold">Keterangan</label><input type="text" name="keterangan" class="form-control form-control-sm"></div>
            <button type="submit" class="btn btn-toska w-100" <?= isStaf()?'':'disabled' ?>>Simpan</button>
        </form>
    </div></div>
</div>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-8"><div class="panel-card">
        <form method="GET" class="d-flex gap-2 mb-3">
            <input type="text" name="cari" class="form-control form-control-sm" placeholder="Cari nama / NIK ..." value="<?= e($cari) ?>">
            <button type="submit" class="btn btn-soft btn-sm px-3">Filter</button>
        </form>
        <div class="table-responsive">
        <table class="table-mbr">
            <thead><tr><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Jenis</th><th>Gaji Pokok</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach (rows("SELECT k.*, j.nama_jabatan FROM karyawan k JOIN jabatan j USING(id_jabatan)
                                 WHERE k.NIK LIKE ? OR k.nama LIKE ? ORDER BY k.id_karyawan", ["%$cari%", "%$cari%"]) as $r): ?>
                <tr>
                    <td class="fw-bold"><?= e($r['NIK']) ?></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['nama_jabatan']) ?></td>
                    <td><span class="badge-pill <?= $r['jenis_pegawai']=='Tetap'?'st-teal':'st-yellow' ?>"><?= e($r['jenis_pegawai']) ?></span></td>
                    <td class="fw-semibold"><?= $r['jenis_pegawai']=='TKL' ? '<span class="text-muted">per jam</span>' : formatAngka($r['gaji_pokok']) ?></td>
                    <td><?= badge($r['status']) ?></td>
                    <td>
                        <?php if (isStaf()): ?>
                        <form method="POST" class="d-flex gap-1 form-hapus-karyawan">
                            <?= csrf() ?>
                            <input type="hidden" name="hapus" value="<?= (int)$r['id_karyawan'] ?>">
                            <a href="karyawan.php?edit=<?= $r['id_karyawan'] ?>" class="btn btn-sm btn-soft py-0 px-2">Edit</a>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger py-0 px-2 btn-hapus-karyawan"
                                data-nama="<?= htmlspecialchars($r['nama'] . ' (' . $r['NIK'] . ')', ENT_QUOTES) ?>"
                            >Hapus</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div></div>

    <div class="col-lg-4" id="form-karyawan"><div class="panel-card">
        <div class="panel-title"><?= $edit ? 'Edit Data Karyawan' : 'Form Karyawan' ?></div>
        <form method="POST" id="formKaryawan">
            <?= csrf() ?>
            <input type="hidden" name="simpan_karyawan" value="1">
            <input type="hidden" name="id_karyawan" value="<?= $edit['id_karyawan'] ?? 0 ?>">
            <div class="mb-2"><label class="form-label small fw-semibold">NIK</label><input type="text" name="NIK" class="form-control form-control-sm" value="<?= e($edit['NIK'] ?? $nik_baru) ?>" required></div>
            <div class="mb-2"><label class="form-label small fw-semibold">Nama Lengkap</label><input type="text" name="nama" class="form-control form-control-sm" value="<?= e($edit['nama'] ?? '') ?>" required></div>
            <div class="mb-2"><label class="form-label small fw-semibold">Jabatan</label>
                <select name="id_jabatan" class="form-select form-select-sm">
                    <?php foreach ($jabatan_list as $j): ?>
                        <option value="<?= $j['id_jabatan'] ?>" <?= ($edit['id_jabatan'] ?? 0) == $j['id_jabatan'] ? 'selected' : '' ?>><?= e($j['nama_jabatan'] . ' (' . $j['departemen'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2"><label class="form-label small fw-semibold">Jenis Pegawai</label>
                <select name="jenis_pegawai" class="form-select form-select-sm">
                    <option value="Tetap" <?= ($edit['jenis_pegawai'] ?? '') == 'Tetap' ? 'selected' : '' ?>>Tetap</option>
                    <option value="TKL" <?= ($edit['jenis_pegawai'] ?? '') == 'TKL' ? 'selected' : '' ?>>TKL (Tenaga Kerja Langsung)</option>
                </select>
            </div>
            <div class="mb-2"><label class="form-label small fw-semibold">Gaji Pokok</label><input type="number" min="0" name="gaji_pokok" class="form-control form-control-sm" value="<?= e($edit['gaji_pokok'] ?? 6000000) ?>" required><div class="form-text">TKL dibayar dari menu Jam Kerja TKL, bukan dari angka ini.</div></div>
            <div class="mb-2"><label class="form-label small fw-semibold">No. Rekening</label><input type="text" name="no_rekening" class="form-control form-control-sm" value="<?= e($edit['no_rekening'] ?? 'BCA - ') ?>"></div>
            <div class="mb-3"><label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="Aktif" <?= ($edit['status'] ?? '') == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="Nonaktif" <?= ($edit['status'] ?? '') == 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="karyawan.php" class="btn btn-soft btn-sm">Batal</a>
                <button type="submit" class="btn btn-toska btn-sm" <?= isStaf()?'':'disabled' ?>>Simpan</button>
            </div>
        </form>
    </div></div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formKaryawan = document.getElementById('formKaryawan');
    const formJabatan = document.getElementById('formJabatan');
    let konfirmasiKaryawan = false;
    let konfirmasiJabatan = false;

    if (formKaryawan) {
        formKaryawan.addEventListener('submit', function (e) {
            if (konfirmasiKaryawan) return;
            e.preventDefault();

            const nik = (formKaryawan.querySelector('[name="NIK"]')?.value || '').trim();
            const nama = (formKaryawan.querySelector('[name="nama"]')?.value || '').trim();
            const jenis = formKaryawan.querySelector('[name="jenis_pegawai"]')?.value || 'Tetap';
            const gp = parseFloat(formKaryawan.querySelector('[name="gaji_pokok"]')?.value || '0');

            if (!nik || !nama) {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'warning',
                        icon: '⚠',
                        title: 'Data belum lengkap',
                        desc: 'Mohon untuk melengkapi data yang kosong.',
                        buttons: [{ label: 'Lengkapi Data', style: 'sia-btn-toska' }]
                    });
                }
                return;
            }

            if (isNaN(gp) || gp < 0 || (jenis === 'Tetap' && gp <= 0)) {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'warning',
                        icon: '⚠',
                        title: 'Data belum lengkap',
                        desc: 'Gaji pokok pegawai Tetap harus lebih dari 0.',
                        buttons: [{ label: 'Lengkapi Data', style: 'sia-btn-toska' }]
                    });
                }
                return;
            }

            const kirimKaryawan = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                konfirmasiKaryawan = true;
                formKaryawan.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Simpan Data Karyawan?',
                    desc: 'Pastikan semua data karyawan sudah benar.',
                    summary: [
                        { label: 'NIK', value: nik },
                        { label: 'Nama', value: nama },
                        { label: 'Jenis', value: jenis }
                    ],
                    buttons: [
                        {
                            label: 'Simpan',
                            style: 'sia-btn-toska',
                            onClick: kirimKaryawan
                        },
                        {
                            label: 'Periksa Lagi',
                            style: 'sia-btn-netral'
                        }
                    ]
                });
            } else {
                kirimKaryawan();
            }
        });
    }

    if (formJabatan) {
        formJabatan.addEventListener('submit', function (e) {
            if (konfirmasiJabatan) return;
            e.preventDefault();

            const namaJabatan = (formJabatan.querySelector('[name="nama_jabatan"]')?.value || '').trim();
            if (!namaJabatan) {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'warning',
                        icon: '⚠',
                        title: 'Data belum lengkap',
                        desc: 'Nama jabatan wajib diisi.',
                        buttons: [{ label: 'Lengkapi Data', style: 'sia-btn-toska' }]
                    });
                }
                return;
            }

            const kirimJabatan = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                konfirmasiJabatan = true;
                formJabatan.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Simpan Jabatan?',
                    desc: 'Pastikan data jabatan sudah benar.',
                    summary: [
                        { label: 'Nama Jabatan', value: namaJabatan }
                    ],
                    buttons: [
                        {
                            label: 'Simpan',
                            style: 'sia-btn-toska',
                            onClick: kirimJabatan
                        },
                        {
                            label: 'Periksa Lagi',
                            style: 'sia-btn-netral'
                        }
                    ]
                });
            } else {
                kirimJabatan();
            }
        });
    }

    document.querySelectorAll('.btn-hapus-karyawan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formHapus = this.closest('form');
            const namaKaryawan = this.dataset.nama || 'karyawan ini';

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'danger',
                    icon: '🗑',
                    title: 'Hapus Data Karyawan?',
                    desc: 'Yakin ingin menghapus ' + namaKaryawan + '?',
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