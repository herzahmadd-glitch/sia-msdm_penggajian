<?php
// ===== ATURAN PERHITUNGAN GAJI — ubah di sini kalau aturan perusahaan/dosen berbeda =====
const TUNJANGAN_TETAP   = 500000;    // per bulan, hanya pegawai Tetap
const PEMBAGI_UPAH_JAM  = 173;       // upah per jam = gaji pokok / 173
const LEMBUR_JAM_PERTAMA = 1.5;      // pengali jam lembur pertama per hari
const LEMBUR_JAM_LANJUT  = 2.0;      // pengali jam lembur berikutnya
const HARI_KERJA_SEBULAN = 22;       // Alpha dipotong gaji pokok / 22 per hari
const PENGALI_LEMBUR_TKL = 1.5;      // TKL: jam lembur x tarif x 1,5

// Iuran BPJS yang dipotong dari pegawai (dasar: gaji pokok + tunjangan)
const BPJS_KES_PERSEN = 0.01;  const BPJS_KES_BATAS = 12000000;
const BPJS_JHT_PERSEN = 0.02;
const BPJS_JP_PERSEN  = 0.01;  const BPJS_JP_BATAS  = 11086300;

// PPh 21 disederhanakan: disetahunkan, tarif Pasal 17, semua pegawai dianggap TK/0
const PTKP_SETAHUN = 54000000;
const BIAYA_JABATAN_PERSEN = 0.05;  const BIAYA_JABATAN_MAKS = 6000000;

// Departemen yang gaji pegawai Tetap-nya masuk Biaya Overhead Pabrik (TKL selalu masuk BTKL)
const DEPARTEMEN_PABRIK = ['Produksi', 'QC'];
