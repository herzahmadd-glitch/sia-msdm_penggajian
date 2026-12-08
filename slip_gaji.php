<?php
require_once 'config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);
$r = row("SELECT dt.*, k.NIK, k.nama, k.no_rekening, j.nama_jabatan, j.departemen, d.no_daftar_gaji, d.status AS status_dok, p.bulan, p.tahun
          FROM detail_gaji dt JOIN karyawan k USING(id_karyawan) JOIN jabatan j USING(id_jabatan)
          JOIN daftar_gaji d USING(id_daftar_gaji) JOIN periode_gaji p USING(id_periode)
          WHERE dt.id_detail_gaji=?", [$id]);

if (!$r) {
    die("Data slip gaji tidak ditemukan.");
}

$periode_label = namaPeriode($r);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - <?= htmlspecialchars($r['NIK']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; font-family: system-ui, -apple-system, sans-serif; }
        .slip-box { max-width: 720px; margin: 30px auto; background: #fff; border-radius: 14px; padding: 36px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        @media print {
            .no-print, .sia-backdrop { display: none !important; }
            body { background: #fff; }
            .slip-box { box-shadow: none; margin: 0; }
        }

        /* Pop-up SIA untuk halaman cetak mandiri */
        .sia-backdrop {
            position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
            display: none; align-items: center; justify-content: center; z-index: 1080; padding: 16px;
        }
        .sia-dialog {
            width: 100%; max-width: 400px; background: #fff; border-radius: 16px;
            padding: 24px; text-align: center; box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
        }
        .sia-badge {
            width: 52px; height: 52px; border-radius: 50%; margin: 0 auto 12px;
            display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 700;
        }
        .sia-badge.info { background: #e0f2fe; color: #0284c7; }
        .sia-badge.loading { background: #eef2ff; color: #2563eb; }
        .sia-badge.success { background: #dcfce7; color: #16a34a; }
        .sia-title { font-size: 18px; font-weight: 700; margin-bottom: 6px; color: #0f172a; }
        .sia-desc { font-size: 13.5px; color: #64748b; margin-bottom: 14px; }
        .sia-summary {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;
            padding: 10px 12px; margin-bottom: 16px; text-align: left; font-size: 12.5px;
        }
        .sia-summary-row { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; }
        .sia-summary-row span { color: #64748b; }
        .sia-summary-row strong { color: #0f172a; }
        .sia-actions { display: flex; gap: 10px; justify-content: center; }
        .sia-btn {
            border: 0; border-radius: 9px; padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .sia-btn-toska { background: #0f766e; color: #fff; }
        .sia-btn-netral { background: #e2e8f0; color: #334155; }
        .sia-spin {
            width: 24px; height: 24px; border: 3px solid #cbd5e1; border-top-color: #2563eb;
            border-radius: 50%; display: inline-block; animation: siaSpin 0.8s linear infinite;
        }
        @keyframes siaSpin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
<div class="text-center mt-4 no-print">
    <button type="button" id="btnCetakSlip" class="btn btn-dark btn-sm px-3">Cetak / Simpan PDF</button>
    <button type="button" onclick="if(window.opener){window.close()}else{history.back()}" class="btn btn-outline-secondary btn-sm px-3">Kembali</button>
</div>

<div class="slip-box">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1" style="color: #0f5257;">SIA MBR &mdash; SIKLUS PENGGAJIAN</h5>
            <div class="text-muted small">Slip Pembayaran Gaji Karyawan &bull; Periode <?= e($periode_label) ?> &bull; Status: <?= e($r['status_dok']) ?></div>
        </div>
        <div class="text-end">
            <div class="fw-bold"><?= htmlspecialchars($r['no_daftar_gaji']) ?></div>
            <div class="text-muted small">Slip #<?= (int)$r['id_detail_gaji'] ?></div>
        </div>
    </div>

    <div class="row small mb-4">
        <div class="col-6">
            <div><strong>NIK:</strong> <?= htmlspecialchars($r['NIK']) ?></div>
            <div><strong>Nama:</strong> <?= htmlspecialchars($r['nama']) ?></div>
            <div><strong>Rekening:</strong> <?= htmlspecialchars($r['no_rekening']) ?></div>
        </div>
        <div class="col-6 text-end">
            <div><strong>Departemen:</strong> <?= htmlspecialchars($r['departemen']) ?></div>
            <div><strong>Jabatan:</strong> <?= htmlspecialchars($r['nama_jabatan']) ?></div>
        </div>
    </div>

    <div class="row g-4 small mb-4">
        <div class="col-6">
            <div class="fw-bold border-bottom pb-1 mb-2" style="color:#0f5257;">PENERIMAAN</div>
            <div class="d-flex justify-content-between mb-1"><span>Gaji Pokok</span><span><?= formatRp($r['gaji_pokok']) ?></span></div>
            <div class="d-flex justify-content-between mb-1"><span>Tunjangan</span><span><?= formatRp($r['tunjangan']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Upah Lembur</span><span><?= formatRp($r['lembur']) ?></span></div>
        </div>
        <div class="col-6">
            <div class="fw-bold border-bottom pb-1 mb-2 text-danger">POTONGAN</div>
            <div class="d-flex justify-content-between mb-1"><span>PPh Pasal 21</span><span><?= formatRp($r['pph21']) ?></span></div>
            <div class="d-flex justify-content-between"><span>BPJS</span><span><?= formatRp($r['bpjs']) ?></span></div>
            <div class="d-flex justify-content-between mt-1"><span>Alpha / Lain</span><span><?= formatRp($r['potongan_lain']) ?></span></div>
        </div>
    </div>

    <div class="p-3 rounded-3 d-flex justify-content-between align-items-center" style="background: #eaf4f4; color: #0f5257;">
        <span class="fw-bold">GAJI BERSIH (TAKE HOME PAY)</span>
        <span class="fs-5 fw-bold"><?= formatRp($r['gaji_bersih']) ?></span>
    </div>
</div>

<div id="siaPopup" class="sia-backdrop" style="display: none;" aria-hidden="true">
    <div class="sia-dialog" role="dialog" aria-modal="true">
        <div id="siaPopupIcon" class="sia-badge"></div>
        <h4 id="siaPopupTitle" class="sia-title"></h4>
        <p id="siaPopupDesc" class="sia-desc"></p>
        <div id="siaPopupSummary" class="sia-summary" style="display: none;"></div>
        <div id="siaPopupActions" class="sia-actions"></div>
    </div>
</div>

<script>
function showSiaPopup(opts) {
    opts = opts || {};
    const backdrop = document.getElementById('siaPopup');
    const iconEl = document.getElementById('siaPopupIcon');
    const titleEl = document.getElementById('siaPopupTitle');
    const descEl = document.getElementById('siaPopupDesc');
    const summaryEl = document.getElementById('siaPopupSummary');
    const actionsEl = document.getElementById('siaPopupActions');
    if (!backdrop) return;

    iconEl.className = 'sia-badge ' + (opts.variant || 'info');
    iconEl.innerHTML = opts.loading ? '<span class="sia-spin"></span>' : (opts.icon || '✓');
    titleEl.textContent = opts.title || '';
    descEl.textContent = opts.desc || '';

    if (Array.isArray(opts.summary) && opts.summary.length > 0) {
        summaryEl.style.display = 'block';
        summaryEl.innerHTML = opts.summary
            .map(function (row) {
                return '<div class="sia-summary-row"><span>' + row.label + '</span><strong>' + row.value + '</strong></div>';
            })
            .join('');
    } else {
        summaryEl.style.display = 'none';
        summaryEl.innerHTML = '';
    }

    actionsEl.innerHTML = '';
    (opts.buttons || []).forEach(function (btnCfg) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sia-btn ' + (btnCfg.style || 'sia-btn-netral');
        btn.textContent = btnCfg.label;
        btn.addEventListener('click', function () {
            if (typeof btnCfg.onClick === 'function') btnCfg.onClick();
            if (btnCfg.close !== false) hideSiaPopup();
        });
        actionsEl.appendChild(btn);
    });

    backdrop.style.display = 'flex';
    backdrop.setAttribute('aria-hidden', 'false');
}

function hideSiaPopup() {
    const backdrop = document.getElementById('siaPopup');
    if (!backdrop) return;
    backdrop.style.display = 'none';
    backdrop.setAttribute('aria-hidden', 'true');
}

document.addEventListener('DOMContentLoaded', function () {
    const btnCetak = document.getElementById('btnCetakSlip');
    if (!btnCetak) return;

    btnCetak.addEventListener('click', function () {
        showSiaPopup({
            variant: 'info',
            icon: '?',
            title: 'Cetak Slip Gaji?',
            desc: 'Pastikan rincian penerimaan dan potongan sudah sesuai.',
            summary: [
                { label: 'Karyawan', value: <?= json_encode($r['nama'] . ' (' . $r['NIK'] . ')') ?> },
                { label: 'Periode', value: <?= json_encode($periode_label) ?> },
                { label: 'Gaji Bersih', value: <?= json_encode(formatRp($r['gaji_bersih'])) ?> }
            ],
            buttons: [
                {
                    label: 'Cetak / PDF',
                    style: 'sia-btn-toska',
                    onClick: function () {
                        showSiaPopup({
                            variant: 'loading',
                            loading: true,
                            title: 'Menyiapkan Slip...',
                            desc: 'Mohon tunggu sebentar.'
                        });
                        setTimeout(function () {
                            hideSiaPopup();
                            window.print();
                        }, 300);
                    }
                },
                { label: 'Batal', style: 'sia-btn-netral' }
            ]
        });
    });
});
</script>
</body>
</html>