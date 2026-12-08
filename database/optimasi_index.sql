-- Jalankan SATU KALI pada database sia_mbr_payroll yang sudah aktif.
-- Indeks ini mempercepat pencarian absensi, jam kerja TKL, detail gaji,
-- antrean persetujuan, dan dokumen berdasarkan periode.
-- Jika indeks dengan nama yang sama sudah ada, lewati baris tersebut.

CREATE INDEX idx_absensi_karyawan_tanggal_status
    ON absensi (id_karyawan, tanggal, status_verifikasi);

CREATE INDEX idx_tkl_karyawan_tanggal_status
    ON jam_kerja_tkl (id_karyawan, tanggal, status);

CREATE INDEX idx_detail_gaji_daftar_karyawan
    ON detail_gaji (id_daftar_gaji, id_karyawan);

CREATE INDEX idx_daftar_gaji_periode_id
    ON daftar_gaji (id_periode, id_daftar_gaji);

CREATE INDEX idx_persetujuan_status_jenis
    ON persetujuan_gaji (status, jenis_dokumen, id_daftar_gaji);

CREATE INDEX idx_pembayaran_status
    ON pembayaran_gaji (status);

CREATE INDEX idx_jurnal_daftar_status
    ON jurnal_gaji (id_daftar_gaji, status, id_jurnal);

CREATE INDEX idx_karyawan_status_jenis
    ON karyawan (status, jenis_pegawai);
