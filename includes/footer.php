</main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Modal Pop-up SIA -->
<div id="siaPopup" class="sia-backdrop" style="display: none;" aria-hidden="true">
  <div class="sia-dialog" role="dialog" aria-modal="true">
    <div id="siaPopupIcon" class="sia-badge"></div>
    <h4 id="siaPopupTitle" class="sia-title"></h4>
    <p id="siaPopupDesc" class="sia-desc"></p>

    <div id="siaPopupSummary" class="sia-summary" style="display: none;"></div>

    <div id="siaPopupInputWrap" class="sia-input-wrap" style="display: none;">
      <label id="siaPopupInputLabel" for="siaPopupInput" class="sia-input-label"></label>
      <textarea id="siaPopupInput" class="sia-textarea" rows="2" placeholder=""></textarea>
    </div>

    <div id="siaPopupActions" class="sia-actions"></div>
  </div>
</div>

<!-- Form tersembunyi untuk aksi tolak pengajuan -->
<form id="siaFormTolak" method="POST" action="" style="display: none;">
  <input type="hidden" name="id_pengajuan" id="siaTolakId">
  <input type="hidden" name="alasan_tolak" id="siaTolakAlasan">
  <input type="hidden" name="aksi_tolak" value="1">
</form>

<script>
  const toastEl = document.getElementById('liveToast');
  if (toastEl && typeof bootstrap !== 'undefined') {
    setTimeout(function () {
      bootstrap.Toast.getOrCreateInstance(toastEl).hide();
    }, 6000);
  }

  function showSiaPopup(opts) {
    opts = opts || {};
    const backdrop = document.getElementById('siaPopup');
    const iconEl = document.getElementById('siaPopupIcon');
    const titleEl = document.getElementById('siaPopupTitle');
    const descEl = document.getElementById('siaPopupDesc');
    const summaryEl = document.getElementById('siaPopupSummary');
    const inputWrap = document.getElementById('siaPopupInputWrap');
    const inputLabel = document.getElementById('siaPopupInputLabel');
    const inputEl = document.getElementById('siaPopupInput');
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

    if (opts.input) {
      inputWrap.style.display = 'block';
      inputLabel.textContent = opts.input.label || 'Catatan';
      inputEl.placeholder = opts.input.placeholder || '';
      inputEl.value = opts.input.value || '';
      inputEl.style.borderColor = '#cbd5e1';
    } else {
      inputWrap.style.display = 'none';
      inputEl.value = '';
      inputEl.style.borderColor = '#cbd5e1';
    }

    actionsEl.innerHTML = '';
    (opts.buttons || []).forEach(function (btnCfg) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'sia-btn ' + (btnCfg.style || 'sia-btn-netral');
      btn.textContent = btnCfg.label;
      btn.addEventListener('click', function () {
        const val = inputEl.value.trim();
        if (btnCfg.required && !val) {
          inputEl.focus();
          inputEl.style.borderColor = '#dc2626';
          return;
        }
        inputEl.style.borderColor = '#cbd5e1';
        if (typeof btnCfg.onClick === 'function') {
          btnCfg.onClick(val);
        }
        if (btnCfg.close !== false) {
          hideSiaPopup();
        }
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
    const backdrop = document.getElementById('siaPopup');

    if (backdrop) {
      backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) {
          hideSiaPopup();
        }
      });
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && backdrop && backdrop.style.display === 'flex') {
        hideSiaPopup();
      }
    });

    // Tangkap banner alert bawaan jika ada dan ubah jadi pop-up
    const alertCandidates = document.querySelectorAll('.alert, [role="alert"], .flash-message, .notif-banner');
    alertCandidates.forEach(function (el) {
      if (el.closest('#siaPopup')) return;
      const rawText = (el.innerText || '').replace(/×/g, '').trim();
      if (!rawText) return;

      const isFail =
        el.classList.contains('alert-danger') ||
        el.classList.contains('alert-warning') ||
        el.classList.contains('is-error') ||
        el.classList.contains('is-warning') ||
        /gagal|error|salah|ditolak|tidak valid|tidak dihapus|dinonaktifkan|riwayat/i.test(rawText);

      el.style.display = 'none';

      showSiaPopup({
        variant: isFail ? 'danger' : 'success',
        icon: isFail ? '✕' : '✓',
        title: isFail ? 'Gagal!' : 'Berhasil!',
        desc: rawText,
        buttons: [
          {
            label: isFail ? 'Kembali ke Daftar' : 'Kembali ke Daftar',
            style: isFail ? 'sia-btn-merah' : 'sia-btn-toska'
          }
        ]
      });
    });

    // Otomatis tangkap tombol dengan class .btn-hapus-data
    document.querySelectorAll('.btn-hapus-data').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const nama = this.dataset.nama || 'data ini';
        const url = this.dataset.url || '';
        const formSelector = this.dataset.form || '';

        showSiaPopup({
          variant: 'danger',
          icon: '🗑',
          title: 'Hapus data?',
          desc: 'Yakin ingin menghapus "' + nama + '"? Data yang dihapus tidak bisa dikembalikan.',
          buttons: [
            { label: 'Batal', style: 'sia-btn-netral' },
            {
              label: 'Hapus',
              style: 'sia-btn-merah',
              onClick: function () {
                if (formSelector) {
                  const targetForm = document.querySelector(formSelector);
                  if (targetForm) targetForm.submit();
                  return;
                }
                if (url) {
                  window.location.href = url;
                }
              }
            }
          ]
        });
      });
    });

    // Otomatis tangkap tombol dengan class .btn-tolak-pengajuan
    document.querySelectorAll('.btn-tolak-pengajuan').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = this.dataset.id || '';
        const noDoc = this.dataset.nodoc || '-';
        const periode = this.dataset.periode || '-';
        const nominal = this.dataset.nominal || '-';
        const actionUrl = this.dataset.action || window.location.href;

        showSiaPopup({
          variant: 'danger',
          icon: '✕',
          title: 'Tolak Pengajuan?',
          desc: 'Dokumen akan dikembalikan ke petugas.',
          summary: [
            { label: 'No Dokumen', value: noDoc },
            { label: 'Periode', value: periode },
            { label: 'Nominal', value: nominal }
          ],
          input: {
            label: 'Alasan Penolakan',
            placeholder: 'Tulis alasan penolakan...'
          },
          buttons: [
            { label: 'Batal', style: 'sia-btn-netral' },
            {
              label: 'Tolak',
              style: 'sia-btn-merah',
              required: true,
              onClick: function (alasan) {
                const formTolak = document.getElementById('siaFormTolak');
                document.getElementById('siaTolakId').value = id;
                document.getElementById('siaTolakAlasan').value = alasan;
                formTolak.setAttribute('action', actionUrl);
                formTolak.submit();
              }
            }
          ]
        });
      });
    });
  });
</script>

<?php if (!empty($_SESSION['flash_sukses'])): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    showSiaPopup({
      variant: 'success',
      icon: '✓',
      title: 'Berhasil!',
      desc: <?= json_encode($_SESSION['flash_sukses']) ?>,
      buttons: [{ label: 'Kembali ke Daftar', style: 'sia-btn-toska' }]
    });
  });
</script>
<?php unset($_SESSION['flash_sukses']); endif; ?>

<?php if (!empty($_SESSION['flash_error'])): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    showSiaPopup({
      variant: 'danger',
      icon: '✕',
      title: 'Gagal!',
      desc: <?= json_encode($_SESSION['flash_error']) ?>,
      buttons: [{ label: 'Tutup', style: 'sia-btn-merah' }]
    });
  });
</script>
<?php unset($_SESSION['flash_error']); endif; ?>
</body>
</html>