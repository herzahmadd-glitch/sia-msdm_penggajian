-- Database: `sia_mbr_payroll`
CREATE DATABASE IF NOT EXISTS `sia_mbr_payroll` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `sia_mbr_payroll`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- 1. Tabel jabatan
CREATE TABLE `jabatan` (
  `id_jabatan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jabatan` varchar(100) NOT NULL,
  `departemen` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  PRIMARY KEY (`id_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `jabatan` (`id_jabatan`, `nama_jabatan`, `departemen`, `keterangan`) VALUES
(1, 'Manajer Produksi', 'Produksi', 'Kepala divisi produksi'),
(2, 'Staf Akuntansi', 'Akuntansi & Keuangan', 'Pengelola pembukuan & payroll'),
(3, 'Staf Gudang', 'Gudang & Logistik', 'Operasional gudang & logistik'),
(4, 'Supervisor QC', 'QC', 'Pengawas kualitas produk'),
(5, 'Operator Mesin', 'Produksi', 'Tenaga kerja langsung mesin produksi'),
(6, 'Operator Produksi', 'Produksi', 'Tenaga kerja langsung perakitan'),
(7, 'Staf MSDM', 'MSDM & Umum', 'Administrasi SDM dan penggajian');

-- 2. Tabel karyawan
CREATE TABLE `karyawan` (
  `id_karyawan` int(11) NOT NULL AUTO_INCREMENT,
  `NIK` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `id_jabatan` int(11) NOT NULL,
  `jenis_pegawai` enum('Tetap','TKL') NOT NULL DEFAULT 'Tetap',
  `gaji_pokok` double NOT NULL DEFAULT 0,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `no_rekening` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_karyawan`),
  UNIQUE KEY `uq_nik` (`NIK`),
  CONSTRAINT `fk_karyawan_jabatan` FOREIGN KEY (`id_jabatan`) REFERENCES `jabatan` (`id_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `karyawan` (`id_karyawan`, `NIK`, `nama`, `id_jabatan`, `jenis_pegawai`, `gaji_pokok`, `status`, `no_rekening`) VALUES
(1, 'EMP-001', 'Budi Utomo', 1, 'Tetap', 14000000, 'Aktif', 'BCA - 1234567890'),
(2, 'EMP-002', 'Siti Rahma', 2, 'Tetap', 9500000, 'Aktif', 'BCA - 1234567891'),
(3, 'EMP-003', 'Andi Prasetyo', 3, 'Tetap', 7000000, 'Aktif', 'BCA - 1234567892'),
(4, 'EMP-004', 'Dewi Lestari', 4, 'Tetap', 10500000, 'Aktif', 'BCA - 1234567893'),
(5, 'EMP-005', 'Rizky Ramadhan', 5, 'TKL', 6200000, 'Aktif', 'BCA - 1234567894'),
(6, 'EMP-006', 'Maya Anggraini', 6, 'TKL', 6000000, 'Aktif', 'BCA - 1234567895'),
(7, 'EMP-007', 'Joko Santoso', 5, 'TKL', 6100000, 'Aktif', 'BCA - 1234567896'),
(8, 'EMP-008', 'Lina Marlina', 6, 'TKL', 6000000, 'Aktif', 'BCA - 1234567897'),
(9, 'EMP-009', 'Agus Salim', 6, 'TKL', 5900000, 'Aktif', 'BCA - 1234567898'),
(10, 'EMP-010', 'Rina Kartika', 7, 'Tetap', 7500000, 'Aktif', 'BCA - 1234567899');

-- 3. Tabel absensi
CREATE TABLE `absensi` (
  `id_absensi` int(11) NOT NULL AUTO_INCREMENT,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status_kehadiran` enum('Hadir','Izin','Sakit','Alpha') NOT NULL DEFAULT 'Hadir',
  `jam_masuk` time DEFAULT '08:00:00',
  `jam_keluar` time DEFAULT '17:00:00',
  `jam_lembur` double NOT NULL DEFAULT 0,
  `keterangan` varchar(255) DEFAULT NULL,
  `status_verifikasi` enum('Terverifikasi','Draft') NOT NULL DEFAULT 'Terverifikasi',
  PRIMARY KEY (`id_absensi`),
  CONSTRAINT `fk_absensi_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `absensi` (`id_absensi`, `id_karyawan`, `tanggal`, `status_kehadiran`, `jam_masuk`, `jam_keluar`, `jam_lembur`, `keterangan`, `status_verifikasi`) VALUES
(1, 1, '2026-10-20', 'Hadir', '08:00:00', '17:00:00', 0, 'Hadir penuh 22 hari', 'Terverifikasi'),
(2, 2, '2026-10-20', 'Hadir', '08:00:00', '19:00:00', 6, 'Lembur tutup buku', 'Terverifikasi'),
(3, 3, '2026-10-20', 'Hadir', '08:00:00', '20:00:00', 8, 'Lembur bongkar muat', 'Terverifikasi'),
(4, 4, '2026-10-20', 'Hadir', '08:00:00', '18:00:00', 4, 'Inspeksi batch akhir', 'Terverifikasi'),
(5, 5, '2026-10-20', 'Hadir', '08:00:00', '21:00:00', 24, 'Shift lembur mesin', 'Terverifikasi'),
(6, 6, '2026-10-20', 'Hadir', '08:00:00', '20:00:00', 18, 'Lembur perakitan', 'Draft');

-- 4. Tabel jam_kerja_tkl
CREATE TABLE `jam_kerja_tkl` (
  `id_jam_tkl` int(11) NOT NULL AUTO_INCREMENT,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `no_pesanan` varchar(50) NOT NULL,
  `jam_normal` double NOT NULL DEFAULT 0,
  `jam_lembur` double NOT NULL DEFAULT 0,
  `tarif` double NOT NULL DEFAULT 35000,
  `biaya_tkl` double NOT NULL DEFAULT 0,
  `status` enum('Terverifikasi','Draft') NOT NULL DEFAULT 'Terverifikasi',
  PRIMARY KEY (`id_jam_tkl`),
  CONSTRAINT `fk_tkl_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `jam_kerja_tkl` (`id_jam_tkl`, `id_karyawan`, `tanggal`, `no_pesanan`, `jam_normal`, `jam_lembur`, `tarif`, `biaya_tkl`, `status`) VALUES
(1, 5, '2026-10-22', 'PR-202610-0001', 176, 24, 35000, 7420000, 'Terverifikasi'),
(2, 6, '2026-10-22', 'PR-202610-0001', 176, 18, 33000, 6699000, 'Terverifikasi'),
(3, 7, '2026-10-22', 'PR-202610-0002', 180, 32, 33000, 7491000, 'Terverifikasi'),
(4, 8, '2026-10-22', 'PR-202610-0002', 176, 22, 32000, 6688000, 'Terverifikasi'),
(5, 9, '2026-10-22', 'PR-202610-0003', 180, 20, 34000, 7140000, 'Draft');

-- 5. Tabel periode_gaji
CREATE TABLE `periode_gaji` (
  `id_periode` int(11) NOT NULL AUTO_INCREMENT,
  `kode_periode` varchar(30) NOT NULL,
  `bulan` int(11) NOT NULL,
  `tahun` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_akhir` date NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `status` enum('Draft','Berjalan','Selesai') NOT NULL DEFAULT 'Berjalan',
  PRIMARY KEY (`id_periode`),
  UNIQUE KEY `uq_kode_periode` (`kode_periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `periode_gaji` (`id_periode`, `kode_periode`, `bulan`, `tahun`, `tanggal_mulai`, `tanggal_akhir`, `tanggal_bayar`, `status`) VALUES
(1, 'PG-202604', 4, 2026, '2026-04-01', '2026-04-30', '2026-04-30', 'Selesai'),
(2, 'PG-202605', 5, 2026, '2026-05-01', '2026-05-31', '2026-05-31', 'Selesai'),
(3, 'PG-202606', 6, 2026, '2026-06-01', '2026-06-30', '2026-06-30', 'Selesai'),
(4, 'PG-202607', 7, 2026, '2026-07-01', '2026-07-31', '2026-07-31', 'Selesai'),
(5, 'PG-202608', 8, 2026, '2026-08-01', '2026-08-31', '2026-08-31', 'Selesai'),
(6, 'PG-202609', 9, 2026, '2026-09-01', '2026-09-30', '2026-09-30', 'Selesai'),
(7, 'PG-202610', 10, 2026, '2026-10-01', '2026-10-31', '2026-10-28', 'Berjalan');

-- 6. Tabel daftar_gaji
CREATE TABLE `daftar_gaji` (
  `id_daftar_gaji` int(11) NOT NULL AUTO_INCREMENT,
  `no_daftar_gaji` varchar(30) NOT NULL,
  `id_periode` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `dibuat_oleh` varchar(100) NOT NULL DEFAULT 'Staff MSDM',
  `status` enum('Draft','Menunggu Persetujuan','Disetujui','Ditolak','Dibayar') NOT NULL DEFAULT 'Draft',
  `total_bruto` double NOT NULL DEFAULT 0,
  `total_potongan` double NOT NULL DEFAULT 0,
  `total_bersih` double NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_daftar_gaji`),
  UNIQUE KEY `uq_no_daftar_gaji` (`no_daftar_gaji`),
  CONSTRAINT `fk_daftar_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_gaji` (`id_periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `daftar_gaji` (`id_daftar_gaji`, `no_daftar_gaji`, `id_periode`, `tanggal`, `dibuat_oleh`, `status`, `total_bruto`, `total_potongan`, `total_bersih`) VALUES
(1, 'GJ-202604-0001', 1, '2026-04-30', 'Staff MSDM', 'Dibayar', 136500000, 15000000, 121500000),
(2, 'GJ-202605-0001', 2, '2026-05-31', 'Staff MSDM', 'Dibayar', 139200000, 15400000, 123800000),
(3, 'GJ-202606-0001', 3, '2026-06-30', 'Staff MSDM', 'Dibayar', 141000000, 15800000, 125200000),
(4, 'GJ-202607-0001', 4, '2026-07-31', 'Staff MSDM', 'Dibayar', 143100000, 16400000, 126700000),
(5, 'GJ-202608-0001', 5, '2026-08-31', 'Staff MSDM', 'Dibayar', 144800000, 16900000, 127900000),
(6, 'GJ-202609-0001', 6, '2026-09-30', 'Staff MSDM', 'Dibayar', 146900000, 17300000, 129600000),
(7, 'GJ-202610-0001', 7, '2026-10-25', 'Staff MSDM', 'Menunggu Persetujuan', 147375000, 18925000, 128450000);

-- 7. Tabel detail_gaji
CREATE TABLE `detail_gaji` (
  `id_detail_gaji` int(11) NOT NULL AUTO_INCREMENT,
  `id_daftar_gaji` int(11) NOT NULL,
  `id_karyawan` int(11) NOT NULL,
  `gaji_pokok` double NOT NULL DEFAULT 0,
  `tunjangan` double NOT NULL DEFAULT 0,
  `lembur` double NOT NULL DEFAULT 0,
  `bruto` double NOT NULL DEFAULT 0,
  `pph21` double NOT NULL DEFAULT 0,
  `bpjs` double NOT NULL DEFAULT 0,
  `potongan_lain` double NOT NULL DEFAULT 0,
  `gaji_bersih` double NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_detail_gaji`),
  CONSTRAINT `fk_detail_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `detail_gaji` (`id_detail_gaji`, `id_daftar_gaji`, `id_karyawan`, `gaji_pokok`, `tunjangan`, `lembur`, `bruto`, `pph21`, `bpjs`, `potongan_lain`, `gaji_bersih`) VALUES
(1, 7, 1, 14000000, 2000000, 0, 16000000, 1150000, 480000, 0, 14370000),
(2, 7, 2, 9500000, 1200000, 450000, 11150000, 420000, 380000, 0, 10350000),
(3, 7, 3, 7000000, 800000, 520000, 8320000, 150000, 300000, 0, 7870000),
(4, 7, 5, 6200000, 500000, 1260000, 7960000, 120000, 290000, 0, 7550000);

-- 8. Tabel persetujuan_gaji
CREATE TABLE `persetujuan_gaji` (
  `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT,
  `id_daftar_gaji` int(11) NOT NULL,
  `jenis_dokumen` varchar(50) NOT NULL DEFAULT 'Daftar Gaji',
  `approver` varchar(100) NOT NULL DEFAULT 'Manajer Keuangan',
  `tanggal` date NOT NULL,
  `status` enum('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `catatan` text DEFAULT NULL,
  PRIMARY KEY (`id_persetujuan`),
  CONSTRAINT `fk_persetujuan_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `persetujuan_gaji` (`id_persetujuan`, `id_daftar_gaji`, `jenis_dokumen`, `approver`, `tanggal`, `status`, `catatan`) VALUES
(1, 7, 'Daftar Gaji', 'Direktur Keuangan', '2026-10-25', 'Menunggu Persetujuan', 'Menunggu review rincian lembur dan potongan');

-- 9. Tabel pembayaran_gaji
CREATE TABLE `pembayaran_gaji` (
  `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT,
  `no_pembayaran` varchar(30) NOT NULL,
  `id_daftar_gaji` int(11) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `rekening_sumber` varchar(100) NOT NULL,
  `total_bayar` double NOT NULL DEFAULT 0,
  `status` enum('Menunggu Persetujuan','Disetujui','Ditolak','Dibayar') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `referensi_bank` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_pembayaran`),
  CONSTRAINT `fk_pembayaran_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pembayaran_gaji` (`id_pembayaran`, `no_pembayaran`, `id_daftar_gaji`, `tanggal_bayar`, `rekening_sumber`, `total_bayar`, `status`, `referensi_bank`) VALUES
(1, 'PB-202610-001', 7, '2026-10-28', 'BCA - 1234567890 a.n PT MBR', 42300000, 'Menunggu Persetujuan', 'TRF-202610-01'),
(2, 'PB-202610-002', 7, '2026-10-27', 'BCA - 1234567890 a.n PT MBR', 43200000, 'Disetujui', 'TRF-202610-02'),
(3, 'PB-202610-004', 7, '2026-10-28', 'BCA - 1234567890 a.n PT MBR', 20100000, 'Disetujui', 'TRF-202610-03'),
(4, 'PB-202610-003', 7, '2026-10-27', 'BCA - 1234567890 a.n PT MBR', 22850000, 'Ditolak', 'Nomor rekening batch salah');

-- 10. Tabel jurnal_gaji
CREATE TABLE `jurnal_gaji` (
  `id_jurnal` int(11) NOT NULL AUTO_INCREMENT,
  `id_daftar_gaji` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `no_jurnal` varchar(30) NOT NULL,
  `status` enum('Draft','Posted') NOT NULL DEFAULT 'Draft',
  PRIMARY KEY (`id_jurnal`),
  CONSTRAINT `fk_jurnal_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `jurnal_gaji` (`id_jurnal`, `id_daftar_gaji`, `tanggal`, `no_jurnal`, `status`) VALUES
(1, 7, '2026-10-25', 'JG-202610-0001', 'Draft');

-- 11. Tabel detail_jurnal
CREATE TABLE `detail_jurnal` (
  `id_detail_jurnal` int(11) NOT NULL AUTO_INCREMENT,
  `id_jurnal` int(11) NOT NULL,
  `kode_akun` varchar(20) NOT NULL,
  `nama_akun` varchar(100) NOT NULL,
  `debit` double NOT NULL DEFAULT 0,
  `kredit` double NOT NULL DEFAULT 0,
  `pusat_biaya` varchar(100) NOT NULL,
  PRIMARY KEY (`id_detail_jurnal`),
  CONSTRAINT `fk_detail_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `jurnal_gaji` (`id_jurnal`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `detail_jurnal` (`id_detail_jurnal`, `id_jurnal`, `kode_akun`, `nama_akun`, `debit`, `kredit`, `pusat_biaya`) VALUES
(1, 1, '1-1400', 'Barang Dalam Proses - BTKL', 62000000, 0, 'BTKL -> Barang Dalam Proses'),
(2, 1, '5-2100', 'Biaya Overhead Pabrik - Gaji', 38500000, 0, 'Biaya Overhead Pabrik'),
(3, 1, '6-1100', 'Beban Gaji Administrasi', 46875000, 0, 'Beban Gaji Administrasi'),
(4, 1, '2-1100', 'Utang Gaji', 0, 128450000, 'Kewajiban Gaji'),
(5, 1, '2-1200', 'Utang PPh 21', 0, 9200000, 'Kewajiban Pajak'),
(6, 1, '2-1300', 'Utang BPJS', 0, 9725000, 'Kewajiban BPJS');

COMMIT;
