<?php
require_once 'config/koneksi.php';

if (isset($_POST['simpan_absensi'])) {
    wajibStaf('absensi.php');
    $idk = (int)$_POST['id_karyawan'];
    $tgl = $_POST['tanggal'];
    $jm  = $_POST['jam_masuk'] ?: '00:00';
    $jk  = $_POST['jam_keluar'] ?: '00:00';
    $lmb = (float)$_POST['jam_lembur'];
    $ket = trim($_POST['keterangan']);
    $st  = in_array($_POST['status_kehadiran'], ['Hadir','Terlambat','Izin','Sakit','Alpha']) ? $_POST['status_kehadiran'] : 'Hadir';

    if ($st === 'Hadir' || $st === 'Terlambat') {
        $st = strtotime($jm) > strtotime('08:00') ? 'Terlambat' : 'Hadir';
        if ($st === 'Terlambat' && $ket === '') $ket = 'Masuk di atas jam 08:00';
        if ($st === 'Hadir' && $ket === 'Masuk di atas jam 08:00') $ket = '';
    } else {
        $jm = $jk = '00:00'; $lmb = 0;
        if ($ket === 'Masuk di atas jam 08:00') $ket = '';
    }

    if (!val("SELECT 1 FROM karyawan WHERE id_karyawan=? AND status='Aktif'", [$idk])) kembali('absensi.php', 'Pilih karyawan aktif.', 'danger');
    if ($lmb < 0 || $lmb > 12) kembali('absensi.php', 'Jam lembur harus antara 0 dan 12.', 'danger');
    if (val("SELECT 1 FROM absensi WHERE id_karyawan=? AND tanggal=?", [$idk, $tgl])) kembali('absensi.php', 'Karyawan ini sudah diabsen pada tanggal tersebut. Hapus dulu data lamanya kalau mau diganti.', 'danger');
    if (terkunciUntuk($idk, $tgl)) kembali('absensi.php', 'Gaji periode itu sudah diajukan, absensi tidak bisa diubah.', 'danger');

    q("INSERT INTO absensi (id_karyawan, tanggal, status_kehadiran, jam_masuk, jam_keluar, jam_lembur, keterangan, status_verifikasi) VALUES (?,?,?,?,?,?,?,'Terverifikasi')",
      [$idk, $tgl, $st, $jm, $jk, $lmb, $ket]);
    kembali('absensi.php', "Data absensi berhasil disimpan (Status: $st).");
}

if (isset($_POST['verif'])) {
    wajibStaf('absensi.php');
    q("UPDATE absensi SET status_verifikasi='Terverifikasi' WHERE id_absensi=?", [(int)$_POST['verif']]);
    kembali('absensi.php', 'Absensi diverifikasi.');
}

if (isset($_POST['hapus'])) {
    wajibStaf('absensi.php');
    $a = row("SELECT * FROM absensi WHERE id_absensi=?", [(int)$_POST['hapus']]);
    if ($a && terkunciUntuk($a['id_karyawan'], $a['tanggal'])) kembali('absensi.php', 'Gaji periode itu sudah diajukan, absensi tidak bisa dihapus.', 'danger');
    q("DELETE FROM absensi WHERE id_absensi=?", [(int)$_POST['hapus']]);
    kembali('absensi.php', 'Data absensi dihapus.');
}

$per = periodeAktif();
$rentang = [$per['tanggal_mulai'] ?? date('Y-m-01'), $per['tanggal_akhir'] ?? date('Y-m-t')];
$hari_kerja = 0;
for ($t = strtotime($rentang[0]); $t <= strtotime($rentang[1]); $t = strtotime('+1 day', $t)) if (date('N', $t) < 6) $hari_kerja++;
$tot_lembur = val("SELECT COALESCE(SUM(jam_lembur),0) FROM absensi WHERE tanggal BETWEEN ? AND ?", $rentang);
$tot_alpha  = val("SELECT COUNT(*) FROM absensi WHERE status_kehadiran='Alpha' AND tanggal BETWEEN ? AND ?", $rentang);
$tot_peg    = val("SELECT COUNT(*) FROM karyawan WHERE status='Aktif'");
$qk_list    = q("SELECT id_karyawan, NIK, nama FROM karyawan WHERE status='Aktif' ORDER BY NIK");
$periode_sekarang = namaPeriode($per);
$jam_sekarang = date('H:i');
$status_awal  = (strtotime($jam_sekarang) > strtotime('08:00')) ? 'Terlambat' : 'Hadir';

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Absensi</h1>
        <div class="page-header-sub">rekap kehadiran periode <?= $periode_sekarang ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="laporan.php?jenis=absensi&export=excel" class="btn btn-soft">Export</a>
        <a href="#form-absensi" class="btn btn-toska">+ Input Absensi</a>
    </div>
</div>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="panel-card mb-0"><div class="text-muted small">Hari Kerja</div><div class="fs-4 fw-bold mt-1" style="color:var(--toska-dark);"><?= $hari_kerja ?> hari</div><div class="small text-muted"><?= $periode_sekarang ?></div></div></div>
    <div class="col-md-3"><div class="panel-card mb-0"><div class="text-muted small">Total Pegawai</div><div class="fs-4 fw-bold mt-1 text-success"><?= $tot_peg ?> orang</div><div class="small text-muted">Terdaftar aktif</div></div></div>
    <div class="col-md-3"><div class="panel-card mb-0"><div class="text-muted small">Total Jam Lembur</div><div class="fs-4 fw-bold mt-1" style="color:var(--toska-btn);"><?= $tot_lembur ?> jam</div><div class="small text-muted">Semua departemen</div></div></div>
    <div class="col-md-3"><div class="panel-card mb-0"><div class="text-muted small">Alpha</div><div class="fs-4 fw-bold mt-1 text-danger"><?= $tot_alpha ?> hari</div><div class="small text-muted">Perlu konfirmasi</div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="panel-title">Rekap Kehadiran & Lembur</div>
            <div class="table-responsive">
                <table class="table-mbr">
                    <thead>
                        <tr>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Masuk - Keluar</th>
                            <th>Lembur</th>
                            <th>Verifikasi / Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $qa = q("SELECT a.*, k.NIK, k.nama FROM absensi a JOIN karyawan k USING(id_karyawan) WHERE a.tanggal BETWEEN ? AND ? ORDER BY a.tanggal DESC, a.id_absensi DESC", $rentang);
                    if ($qa && mysqli_num_rows($qa) > 0):
                        while ($r = mysqli_fetch_assoc($qa)): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($r['NIK']) ?></td>
                            <td><?= htmlspecialchars($r['nama']) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                            <td>
                                <span class="badge-pill <?= $r['status_kehadiran']=='Hadir'?'st-teal':($r['status_kehadiran']=='Alpha'?'st-red':'st-yellow') ?>">
                                    <?= htmlspecialchars($r['status_kehadiran']) ?>
                                </span>
                            </td>
                            <td><?= substr($r['jam_masuk'],0,5) ?> - <?= substr($r['jam_keluar'],0,5) ?></td>
                            <td class="fw-bold"><?= $r['jam_lembur'] ?> jam</td>
                            <td>
                                <?php if (isStaf()): ?>
                                <form method="POST" class="d-flex gap-1 form-aksi-absensi">
                                    <?= csrf() ?>
                                    <?php if ($r['status_verifikasi'] == 'Draft'): ?>
                                        <button name="verif" value="<?= (int)$r['id_absensi'] ?>" class="btn btn-sm btn-soft py-0 px-2">Verifikasi</button>
                                    <?php else: ?>
                                        <span class="badge-pill st-green">Terverifikasi</span>
                                    <?php endif; ?>
                                    <input type="hidden" name="hapus" value="<?= (int)$r['id_absensi'] ?>">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger py-0 px-2 btn-hapus-absensi"
                                        data-nama="<?= htmlspecialchars($r['nama'] . ' (' . date('d/m/Y', strtotime($r['tanggal'])) . ')', ENT_QUOTES) ?>"
                                    >Hapus</button>
                                </form>
                                <?php else: ?><?= badge($r['status_verifikasi']) ?><?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data absensi. Silakan input melalui form di samping.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4" id="form-absensi">
        <div class="panel-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="panel-title mb-0">Input Absensi</div>
                <button type="button" onclick="isiJamSekarang()" class="btn btn-soft btn-sm py-0 px-2" style="font-size:0.75rem;">Jam Sekarang</button>
            </div>
            <form method="POST" id="formSimpanAbsensi">
                <?= csrf() ?>
                <input type="hidden" name="simpan_absensi" value="1">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Karyawan</label>
                    <select name="id_karyawan" id="id_karyawan" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Karyawan --</option>
                        <?php if ($qk_list): while($k = mysqli_fetch_assoc($qk_list)): ?>
                            <option value="<?= $k['id_karyawan'] ?>"><?= htmlspecialchars($k['NIK'] . ' - ' . $k['nama']) ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Tanggal</label><input type="date" name="tanggal" id="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Jam Masuk</label><input type="time" name="jam_masuk" id="jam_masuk" class="form-control form-control-sm" value="<?= $jam_sekarang ?>" onchange="evaluasiJamMasuk()"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Jam Keluar</label><input type="time" name="jam_keluar" id="jam_keluar" class="form-control form-control-sm" value="17:00" onchange="hitungLembur()"></div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Status Kehadiran <span class="text-warning fw-normal" style="font-size:0.72rem;">(&gt; 08:00 otomatis Terlambat)</span></label>
                    <select name="status_kehadiran" id="status_kehadiran" class="form-select form-select-sm" onchange="cekStatusManual()">
                        <option value="Hadir" <?= $status_awal=='Hadir'?'selected':'' ?>>Hadir</option>
                        <option value="Terlambat" <?= $status_awal=='Terlambat'?'selected':'' ?>>Terlambat</option>
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Alpha">Alpha</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Jam Lembur (Otomatis &gt; 17:00)</label><input type="number" step="0.5" name="jam_lembur" id="jam_lembur" class="form-control form-control-sm" value="0"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Keterangan</label><input type="text" name="keterangan" id="keterangan" class="form-control form-control-sm" value="<?= $status_awal=='Terlambat'?'Masuk di atas jam 08:00':'' ?>" placeholder="opsional"></div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" id="btnBatalAbsensi" class="btn btn-soft btn-sm">Batal</button>
                    <button type="submit" class="btn btn-toska btn-sm" <?= isStaf()?'':'disabled' ?>>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function evaluasiJamMasuk() {
    const masuk = document.getElementById('jam_masuk').value;
    const statusEl = document.getElementById('status_kehadiran');
    const ketEl = document.getElementById('keterangan');
    if (!masuk) return;

    const [jam, menit] = masuk.split(':').map(Number);
    const totalMenitMasuk = (jam * 60) + menit;
    const batasMasuk = 8 * 60; // 08:00

    if (totalMenitMasuk > batasMasuk) {
        statusEl.value = 'Terlambat';
        if (!ketEl.value || ketEl.value === 'Masuk di atas jam 08:00') {
            ketEl.value = 'Masuk di atas jam 08:00';
        }
    } else {
        if (statusEl.value === 'Terlambat') {
            statusEl.value = 'Hadir';
        }
        if (ketEl.value === 'Masuk di atas jam 08:00') {
            ketEl.value = '';
        }
    }
    hitungLembur();
}

function hitungLembur() {
    const st = document.getElementById('status_kehadiran').value;
    if (st !== 'Hadir' && st !== 'Terlambat') {
        document.getElementById('jam_lembur').value = 0;
        return;
    }
    const keluar = document.getElementById('jam_keluar').value;
    if (!keluar) return;
    const [jam, menit] = keluar.split(':').map(Number);
    const totalMenitKeluar = (jam * 60) + menit;
    const batasNormal = 17 * 60; // 17:00
    if (totalMenitKeluar > batasNormal) {
        const selisihJam = ((totalMenitKeluar - batasNormal) / 60).toFixed(1);
        document.getElementById('jam_lembur').value = parseFloat(selisihJam);
    } else {
        document.getElementById('jam_lembur').value = 0;
    }
}

function isiJamSekarang() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    document.getElementById('jam_masuk').value = `${hh}:${mm}`;
    evaluasiJamMasuk();
}

function cekStatusManual() {
    const st = document.getElementById('status_kehadiran').value;
    if (st === 'Izin' || st === 'Sakit' || st === 'Alpha') {
        document.getElementById('jam_masuk').value = '00:00';
        document.getElementById('jam_keluar').value = '00:00';
        document.getElementById('jam_lembur').value = 0;
    } else {
        hitungLembur();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const formSimpan = document.getElementById('formSimpanAbsensi');
    const btnBatal = document.getElementById('btnBatalAbsensi');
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

            const selectKar = document.getElementById('id_karyawan');
            const namaKar = selectKar && selectKar.selectedIndex > 0 ? selectKar.options[selectKar.selectedIndex].text : '-';
            const tgl = document.getElementById('tanggal')?.value || '-';
            const st = document.getElementById('status_kehadiran')?.value || '-';

            const kirimForm = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan Absensi...',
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
                    title: 'Simpan absensi?',
                    desc: 'Pastikan data kehadiran dan lembur sudah sesuai.',
                    summary: [
                        { label: 'Karyawan', value: namaKar },
                        { label: 'Tanggal', value: tgl },
                        { label: 'Status', value: st }
                    ],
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
                    variant: 'warning',
                    icon: '!',
                    title: 'Perubahan belum disimpan',
                    desc: 'Data absensi yang sedang diisi belum disimpan. Batal dan reset isian?',
                    buttons: [
                        {
                            label: 'Simpan',
                            style: 'sia-btn-toska',
                            onClick: function () {
                                formSimpan.requestSubmit ? formSimpan.requestSubmit() : formSimpan.dispatchEvent(new Event('submit', { cancelable: true }));
                            }
                        },
                        {
                            label: 'Batal',
                            style: 'sia-btn-netral',
                            onClick: resetForm
                        }
                    ]
                });
            } else {
                resetForm();
            }
        });
    }

    document.querySelectorAll('.btn-hapus-absensi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formHapus = this.closest('form');
            const namaData = this.dataset.nama || 'data absensi ini';

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'danger',
                    icon: '🗑',
                    title: 'Hapus absensi?',
                    desc: 'Yakin ingin menghapus absensi ' + namaData + '?',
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