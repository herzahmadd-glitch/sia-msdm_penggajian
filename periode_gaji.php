<?php
require_once 'config/koneksi.php';

$err_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_periode'])) {
    wajibStaf('periode_gaji.php');
    $kd  = trim($_POST['kode_periode'] ?? '');
    $bln = (int)($_POST['bulan'] ?? 0);
    $thn = (int)($_POST['tahun'] ?? 0);
    $tm  = trim($_POST['tanggal_mulai'] ?? '');
    $ta  = trim($_POST['tanggal_akhir'] ?? '');
    $tb  = trim($_POST['tanggal_bayar'] ?? '');
    $st  = trim($_POST['status'] ?? 'Draft');

    $allowed_status = ['Draft', 'Berjalan', 'Selesai'];
    if (!in_array($st, $allowed_status, true)) {
        $st = 'Draft';
    }

    if ($kd === '' || $bln < 1 || $bln > 12 || $thn < 2000) {
        $err_msg = 'Kode periode, bulan, dan tahun wajib diisi dengan benar.';
    } elseif ($tm > $ta) {
        $err_msg = 'Tanggal mulai tidak boleh setelah tanggal akhir.';
    } else {
        // Cek duplikat: (bulan + tahun) ATAU kode_periode
        $stmtCek = mysqli_prepare(
            $conn,
            "SELECT 1 FROM periode_gaji WHERE (bulan = ? AND tahun = ?) OR kode_periode = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtCek, 'iis', $bln, $thn, $kd);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);

        if ($resCek && mysqli_num_rows($resCek) > 0) {
            $err_msg = 'Periode ' . namaBulan($bln) . ' ' . $thn . ' (atau kode ' . $kd . ') sudah ada.';
        } else {
            $stmtIns = mysqli_prepare(
                $conn,
                "INSERT INTO periode_gaji (kode_periode, bulan, tahun, tanggal_mulai, tanggal_akhir, tanggal_bayar, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtIns, 'siissss', $kd, $bln, $thn, $tm, $ta, $tb, $st);

            if (mysqli_stmt_execute($stmtIns)) {
                setFlash("Periode gaji baru berhasil disimpan.");
                header("Location: periode_gaji.php");
                exit;
            }
            $err_msg = 'Gagal menyimpan: ' . mysqli_error($conn);
        }
    }
}

$bln_now       = (int)date('n');
$thn_now       = (int)date('Y');
$tgl_awal_now  = date('Y-m-01');
$tgl_akhir_now = date('Y-m-t');
$tgl_bayar_now = date('Y-m-28');

include 'includes/header.php';
?>

<div id="alert-area">
    <?php if ($err_msg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err_msg) ?></div>
    <?php endif; ?>
</div>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="page-header-title">Periode Gaji</h1>
        <div class="page-header-sub">atur periode perhitungan dan pembayaran</div>
    </div>
    <button type="button" id="btn-buka-form" class="btn btn-toska">+ Buat Periode</button>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="table-responsive">
                <table class="table-mbr">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Periode</th>
                            <th>Tgl Mulai</th>
                            <th>Tgl Akhir</th>
                            <th>Tgl Bayar</th>
                            <th>Pegawai</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $qp = mysqli_query(
                        $conn,
                        "SELECT p.*,
                            (SELECT COUNT(*) FROM detail_gaji dt
                               JOIN daftar_gaji d ON dt.id_daftar_gaji = d.id_daftar_gaji
                              WHERE d.id_periode = p.id_periode) AS jml_pegawai
                         FROM periode_gaji p
                         ORDER BY p.tahun DESC, p.bulan DESC"
                    );
                    while ($qp && ($r = mysqli_fetch_assoc($qp))):
                        $tgl_akhir = $r['tanggal_akhir'] ?? ($r['tanggal_selesai'] ?? null);
                        $id_p = (int)($r['id_periode'] ?? 0);
                    ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($r['kode_periode'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(namaBulan((int)$r['bulan'])) ?> <?= (int)$r['tahun'] ?></td>
                            <td><?= tglId($r['tanggal_mulai'] ?? null) ?></td>
                            <td><?= tglId($tgl_akhir) ?></td>
                            <td><?= tglId($r['tanggal_bayar'] ?? null) ?></td>
                            <td><?= (int)$r['jml_pegawai'] ?></td>
                            <td>
                                <span class="badge-pill <?= $r['status'] === 'Berjalan' ? 'st-yellow' : ($r['status'] === 'Selesai' ? 'st-teal' : 'st-gray') ?>">
                                    <?= htmlspecialchars($r['status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="daftar_gaji.php?id_periode=<?= $id_p ?>" class="btn btn-sm btn-soft py-0 px-2">
                                    <?= $r['status'] === 'Selesai' ? 'Lihat' : 'Buka' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4" id="form-periode">
        <div class="panel-card">
            <div class="panel-title">Buat Periode Gaji</div>
            <form method="POST" id="form-buat-periode">
                <?= csrf() ?>
                <input type="hidden" name="simpan_periode" value="1">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kode Periode</label>
                    <input type="text" name="kode_periode" class="form-control form-control-sm" value="PG-<?= date('Ym') ?>" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Bulan</label>
                        <select name="bulan" class="form-select form-select-sm">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $m === $bln_now ? 'selected' : '' ?>><?= namaBulan($m) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Tahun</label>
                        <input type="number" name="tahun" class="form-control form-control-sm" value="<?= $thn_now ?>" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= $tgl_awal_now ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal Akhir</label>
                        <input type="date" name="tanggal_akhir" class="form-control form-control-sm" value="<?= $tgl_akhir_now ?>" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tanggal Pembayaran</label>
                    <input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="<?= $tgl_bayar_now ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="Draft">Draft</option>
                        <option value="Berjalan" selected>Berjalan</option>
                    </select>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" id="btn-batal-periode" class="btn btn-soft btn-sm">Batal</button>
                    <button type="submit" class="btn btn-toska btn-sm" <?= isStaf()?'':'disabled' ?>>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formWrapper = document.getElementById('form-periode');
    const formEl = document.getElementById('form-buat-periode');
    const btnBuka = document.getElementById('btn-buka-form');
    const btnBatal = document.getElementById('btn-batal-periode');
    const alertArea = document.getElementById('alert-area');
    let sudahKonfirmasi = false;

    if (btnBuka && formWrapper) {
        btnBuka.addEventListener('click', function () {
            formWrapper.style.display = '';
            formWrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    if (btnBatal && formEl && formWrapper) {
        btnBatal.addEventListener('click', function () {
            formEl.reset();
            if (alertArea) {
                alertArea.innerHTML = '';
            }
            formWrapper.style.display = 'none';
        });
    }

    if (formEl) {
        formEl.addEventListener('submit', function (e) {
            if (sudahKonfirmasi) return;
            e.preventDefault();

            const kode = (formEl.querySelector('[name="kode_periode"]')?.value || '').trim();
            const tahun = parseInt(formEl.querySelector('[name="tahun"]')?.value || '0', 10);
            const tglMulai = formEl.querySelector('[name="tanggal_mulai"]')?.value || '';
            const tglAkhir = formEl.querySelector('[name="tanggal_akhir"]')?.value || '';
            const tglBayar = formEl.querySelector('[name="tanggal_bayar"]')?.value || '';

            if (!kode || !tahun || tahun < 2000 || !tglMulai || !tglAkhir || !tglBayar) {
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

            if (tglMulai > tglAkhir) {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'danger',
                        icon: '✕',
                        title: 'Gagal!',
                        desc: 'Tanggal mulai tidak boleh setelah tanggal akhir.',
                        buttons: [{ label: 'Tutup', style: 'sia-btn-merah' }]
                    });
                }
                return;
            }

            const kirimForm = function () {
                if (typeof showSiaPopup === 'function') {
                    showSiaPopup({
                        variant: 'loading',
                        loading: true,
                        title: 'Menyimpan...',
                        desc: 'Mohon tunggu sebentar.'
                    });
                }
                sudahKonfirmasi = true;
                formEl.submit();
            };

            if (typeof showSiaPopup === 'function') {
                showSiaPopup({
                    variant: 'info',
                    icon: '?',
                    title: 'Simpan Periode Gaji?',
                    desc: 'Pastikan pencatatan tanggal sudah benar!',
                    summary: [
                        { label: 'Kode Periode', value: kode },
                        { label: 'Tgl Mulai', value: tglMulai },
                        { label: 'Tgl Akhir', value: tglAkhir }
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
});
</script>

<?php include 'includes/footer.php'; ?>