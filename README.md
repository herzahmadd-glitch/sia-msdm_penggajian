# SIA MBR — Siklus Penggajian (Payroll)

Aplikasi PHP Native & MySQL/MariaDB.

## Cara Menjalankan
1. Taruh folder `sia-mbr-penggajian` di `htdocs` (XAMPP/Laragon/MAMP).
2. Pakai database `sia_mbr_payroll` yang sudah ada. Kalau belum ada, import `database/sia_mbr_payroll.sql`.
   Kolom yang kurang ditambahkan otomatis saat aplikasi pertama dibuka. Backup dulu databasenya.
3. Buka `http://localhost/sia-mbr-penggajian/`.

## Akun (ubah di `config/pengguna.php`)
| Username | Password | Tugas |
|---|---|---|
| staf | staf123 | input data, hitung gaji, posting jurnal, ajukan & catat pembayaran |
| manajer | manajer123 | setujui / tolak daftar gaji dan pembayaran |

## Alur
Master karyawan → Absensi / Jam Kerja TKL → Periode → Daftar Gaji (Buat, Hitung Otomatis, Ajukan)
→ Persetujuan (manajer) → Jurnal (Posting) → Pembayaran (Ajukan) → Persetujuan (manajer)
→ Pembayaran (Catat Dibayar) → daftar gaji "Dibayar", periode "Selesai".

## Asumsi Perhitungan (ubah di `config/aturan.php`)
- Tetap: gaji pokok + tunjangan Rp500.000 + lembur (upah/jam = gaji pokok/173; jam pertama 1,5x, berikutnya 2x).
- Alpha: dipotong gaji pokok/22 per hari. Terlambat, Izin, Sakit: tidak dipotong.
- TKL: jam normal x tarif + jam lembur x tarif x 1,5 (dari menu Jam Kerja TKL).
- BPJS pegawai: Kesehatan 1% (batas upah 12 juta), JHT 2%, JP 1% (batas 11.086.300).
- PPh 21: disetahunkan dengan tarif Pasal 17, PTKP TK/0. Bukan metode TER bulanan.
- Distribusi biaya: TKL → BTKL; pegawai Tetap Produksi/QC → Overhead Pabrik; lainnya → Administrasi.
- Iuran BPJS bagian perusahaan dan jurnal kas saat pembayaran belum dicatat.
# sia-msdm_penggajian
