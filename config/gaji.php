<?php
// Mesin hitung & sinkronisasi: dipakai bersama oleh semua halaman.

function periodeAktif() {
    // Satu query dengan prioritas yang sama: periode berjalan saat ini,
    // lalu periode berstatus Berjalan terbaru, lalu periode terbaru.
    return row("SELECT * FROM periode_gaji
                ORDER BY CASE
                    WHEN status='Berjalan' AND CURDATE() BETWEEN tanggal_mulai AND tanggal_akhir THEN 0
                    WHEN status='Berjalan' THEN 1
                    ELSE 2
                END, tahun DESC, bulan DESC
                LIMIT 1");
}
function ambilDokumen($id) {
    return row("SELECT d.*, p.bulan, p.tahun, p.tanggal_mulai, p.tanggal_akhir, p.tanggal_bayar
                FROM daftar_gaji d JOIN periode_gaji p USING(id_periode) WHERE d.id_daftar_gaji=?", [$id]);
}
function dokumenPeriode($idp) {
    $id = val("SELECT id_daftar_gaji FROM daftar_gaji WHERE id_periode=? ORDER BY id_daftar_gaji DESC LIMIT 1", [$idp]);
    return $id ? ambilDokumen($id) : null;
}
// Dokumen periode aktif, sudah disinkronkan
function dokumenAktif() {
    $p = periodeAktif();
    $d = $p ? dokumenPeriode($p['id_periode']) : null;
    return $d ? sinkronDokumen($d['id_daftar_gaji']) : null;
}
function bisaDiubah($d) { return $d && in_array($d['status'], ['Draft', 'Ditolak']); }
function sudahDisetujui($d) { return $d && in_array($d['status'], ['Disetujui', 'Dibayar']); }

// Data kehadiran/TKL tidak boleh diubah kalau gaji pegawai di tanggal itu sudah diajukan
function terkunciUntuk($idk, $tgl) {
    return (bool)val("SELECT 1 FROM detail_gaji dt JOIN daftar_gaji d USING(id_daftar_gaji) JOIN periode_gaji p USING(id_periode)
                      WHERE dt.id_karyawan=? AND ? BETWEEN p.tanggal_mulai AND p.tanggal_akhir
                      AND d.status NOT IN ('Draft','Ditolak') LIMIT 1", [$idk, $tgl]);
}

function pph21Bulanan($bruto, $iuranPensiun) {
    $setahun = $bruto * 12;
    $biayaJabatan = min($setahun * BIAYA_JABATAN_PERSEN, BIAYA_JABATAN_MAKS);
    $pkp = floor(max(0, $setahun - $biayaJabatan - $iuranPensiun * 12 - PTKP_SETAHUN) / 1000) * 1000;
    $pajak = 0; $bawah = 0;
    foreach ([[60000000, .05], [250000000, .15], [500000000, .25], [5000000000, .30], [INF, .35]] as [$atas, $tarif]) {
        if ($pkp > $bawah) $pajak += (min($pkp, $atas) - $bawah) * $tarif;
        $bawah = $atas;
    }
    return round($pajak / 12);
}

// Lengkapi komponen: bruto, BPJS, PPh 21, gaji bersih
function lengkapiGaji($gp, $tunj, $lembur, $potongan) {
    $bruto = $gp + $tunj + $lembur;
    $dasar = $gp + $tunj;
    $jht = $dasar * BPJS_JHT_PERSEN;
    $jp  = min($dasar, BPJS_JP_BATAS) * BPJS_JP_PERSEN;
    $bpjs = round(min($dasar, BPJS_KES_BATAS) * BPJS_KES_PERSEN + $jht + $jp);
    $potongan = min($potongan, max(0, $bruto - $bpjs));
    $pph = pph21Bulanan($bruto - $potongan, $jht + $jp);
    return ['gaji_pokok' => $gp, 'tunjangan' => $tunj, 'lembur' => $lembur, 'bruto' => $bruto,
            'pph21' => $pph, 'bpjs' => $bpjs, 'potongan_lain' => $potongan,
            'gaji_bersih' => max(0, $bruto - $pph - $bpjs - $potongan)];
}

// Hitung gaji satu pegawai dari absensi / jam kerja TKL. null = tidak ada yang dibayar.
function hitungKaryawan($k, $periode) {
    if ($k['status'] !== 'Aktif') return null;
    $rentang = [$k['id_karyawan'], $periode['tanggal_mulai'], $periode['tanggal_akhir']];

    if ($k['jenis_pegawai'] === 'TKL') {
        $t = row("SELECT COUNT(*) n, COALESCE(SUM(jam_normal*tarif),0) normal, COALESCE(SUM(jam_lembur*tarif),0) lembur
                  FROM jam_kerja_tkl WHERE id_karyawan=? AND status='Terverifikasi' AND tanggal BETWEEN ? AND ?", $rentang);
        if (!$t['n']) return null;
        return lengkapiGaji(round($t['normal']), 0, round($t['lembur'] * PENGALI_LEMBUR_TKL), 0);
    }

    // Dikelompokkan per tanggal supaya data dobel tidak dihitung dua kali
    $hari = rows("SELECT MAX(jam_lembur) lembur, MAX(status_kehadiran='Alpha') alpha FROM absensi
                  WHERE id_karyawan=? AND status_verifikasi='Terverifikasi' AND tanggal BETWEEN ? AND ? GROUP BY tanggal", $rentang);
    $upahJam = $k['gaji_pokok'] / PEMBAGI_UPAH_JAM;
    $lembur = 0; $alpha = 0;
    foreach ($hari as $h) {
        $jam = (float)$h['lembur'];
        $lembur += $upahJam * (min($jam, 1) * LEMBUR_JAM_PERTAMA + max(0, $jam - 1) * LEMBUR_JAM_LANJUT);
        $alpha += (int)$h['alpha'];
    }
    return lengkapiGaji((float)$k['gaji_pokok'], TUNJANGAN_TETAP, round($lembur),
                        round($alpha * $k['gaji_pokok'] / HARI_KERJA_SEBULAN));
}

function simpanDetail($id_dg, $idk, array $g, $manual) {
    $isi = [$g['gaji_pokok'], $g['tunjangan'], $g['lembur'], $g['bruto'], $g['pph21'], $g['bpjs'], $g['potongan_lain'], $g['gaji_bersih'], $manual];
    $ada = val("SELECT id_detail_gaji FROM detail_gaji WHERE id_daftar_gaji=? AND id_karyawan=?", [$id_dg, $idk]);
    if ($ada) {
        q("UPDATE detail_gaji SET gaji_pokok=?, tunjangan=?, lembur=?, bruto=?, pph21=?, bpjs=?, potongan_lain=?, gaji_bersih=?, manual=? WHERE id_detail_gaji=?",
          array_merge($isi, [$ada]));
    } else {
        q("INSERT INTO detail_gaji (gaji_pokok,tunjangan,lembur,bruto,pph21,bpjs,potongan_lain,gaji_bersih,manual,id_daftar_gaji,id_karyawan)
           VALUES (?,?,?,?,?,?,?,?,?,?,?)", array_merge($isi, [$id_dg, $idk]));
    }
}

// Samakan dokumen dengan data terbaru. Dokumen yang sudah diajukan tidak dihitung ulang.
function sinkronDokumen($id) {
    $d = ambilDokumen($id);
    if (!$d) return null;

    // Perbaiki status lama yang tidak sama dengan keputusan persetujuan
    if ($d['status'] === 'Menunggu Persetujuan') {
        $st = val("SELECT status FROM persetujuan_gaji WHERE id_daftar_gaji=? AND jenis_dokumen='Daftar Gaji' ORDER BY id_persetujuan DESC LIMIT 1", [$id]);
        if ($st !== 'Menunggu Persetujuan') {
            q("UPDATE daftar_gaji SET status=? WHERE id_daftar_gaji=?", [$st ?: 'Draft', $id]);
            $d['status'] = $st ?: 'Draft';
        }
    }
    if (bisaDiubah($d)) {
        $baris = rows("SELECT dt.id_detail_gaji, dt.manual, k.* FROM detail_gaji dt JOIN karyawan k USING(id_karyawan) WHERE dt.id_daftar_gaji=?", [$id]);
        foreach ($baris as $b) {
            $g = $b['manual'] ? null : hitungKaryawan($b, $d);
            if ($b['status'] !== 'Aktif' || (!$b['manual'] && !$g)) {
                q("DELETE FROM detail_gaji WHERE id_detail_gaji=?", [$b['id_detail_gaji']]);
            } elseif ($g) {
                simpanDetail($id, $b['id_karyawan'], $g, 0);
            }
        }
    }
    // Total header selalu = jumlah rincian (arsip lama tanpa rincian dibiarkan)
    if (bisaDiubah($d) || val("SELECT COUNT(*) FROM detail_gaji WHERE id_daftar_gaji=?", [$id])) {
        q("UPDATE daftar_gaji d,
             (SELECT COALESCE(SUM(bruto),0) b, COALESCE(SUM(pph21+bpjs+potongan_lain),0) p, COALESCE(SUM(gaji_bersih),0) n
              FROM detail_gaji WHERE id_daftar_gaji=?) s
           SET d.total_bruto=s.b, d.total_potongan=s.p, d.total_bersih=s.n WHERE d.id_daftar_gaji=?", [$id, $id]);
    }
    return ambilDokumen($id);
}

// Distribusi biaya berdasarkan jenis pegawai & departemen
function distribusiBiaya($id_dg) {
    // Agregasi dilakukan di database agar tidak mengambil seluruh rincian gaji ke PHP.
    $r = row("SELECT
                COALESCE(SUM(CASE WHEN k.jenis_pegawai='TKL'
                    THEN dt.bruto - dt.potongan_lain ELSE 0 END),0) AS btkl,
                COALESCE(SUM(CASE WHEN k.jenis_pegawai<>'TKL' AND j.departemen IN ('Produksi','QC')
                    THEN dt.bruto - dt.potongan_lain ELSE 0 END),0) AS bop,
                COALESCE(SUM(CASE WHEN k.jenis_pegawai<>'TKL' AND (j.departemen NOT IN ('Produksi','QC') OR j.departemen IS NULL)
                    THEN dt.bruto - dt.potongan_lain ELSE 0 END),0) AS adm
              FROM detail_gaji dt
              JOIN karyawan k USING(id_karyawan)
              LEFT JOIN jabatan j USING(id_jabatan)
              WHERE dt.id_daftar_gaji=?", [$id_dg]);
    return [
        'btkl' => (float)($r['btkl'] ?? 0),
        'bop' => (float)($r['bop'] ?? 0),
        'adm' => (float)($r['adm'] ?? 0),
    ];
}
const LABEL_BIAYA = ['btkl' => 'BTKL → Barang Dalam Proses', 'bop' => 'Biaya Overhead Pabrik', 'adm' => 'Beban Gaji Administrasi'];

// Jurnal dibuat otomatis begitu daftar gaji disetujui
function sinkronJurnal($d) {
    if (!sudahDisetujui($d)) return null;
    $id = $d['id_daftar_gaji'];
    if (!val("SELECT COUNT(*) FROM detail_gaji WHERE id_daftar_gaji=?", [$id])) return null;

    $j = row("SELECT * FROM jurnal_gaji WHERE id_daftar_gaji=? ORDER BY id_jurnal DESC LIMIT 1", [$id]);
    if ($j && $j['status'] === 'Posted' && $j['total_debit'] > 0) return $j;

    if (!$j) {
        $no = sprintf('JU-%04d%02d-%04d', $d['tahun'], $d['bulan'], $id);
        q("INSERT INTO jurnal_gaji (id_daftar_gaji, tanggal, no_jurnal, status, keterangan) VALUES (?, CURDATE(), ?, 'Draft', ?)",
          [$id, $no, 'Jurnal Gaji Periode ' . namaPeriode($d)]);
        $j = row("SELECT * FROM jurnal_gaji WHERE id_daftar_gaji=? ORDER BY id_jurnal DESC LIMIT 1", [$id]);
    }
    $biaya = distribusiBiaya($id);
    $k = row("SELECT SUM(gaji_bersih) n, SUM(pph21) pph, SUM(bpjs) bpjs FROM detail_gaji WHERE id_daftar_gaji=?", [$id]);
    q("DELETE FROM detail_jurnal WHERE id_jurnal=?", [$j['id_jurnal']]);
    $debit = 0; $kredit = 0;
    foreach ([
        ['1-1400', 'Barang Dalam Proses - BTKL', $biaya['btkl'], 0, LABEL_BIAYA['btkl']],
        ['5-2100', 'Biaya Overhead Pabrik - Gaji', $biaya['bop'], 0, LABEL_BIAYA['bop']],
        ['6-1100', 'Beban Gaji Administrasi', $biaya['adm'], 0, LABEL_BIAYA['adm']],
        ['2-1100', 'Utang Gaji', 0, $k['n'], 'Kewajiban Gaji'],
        ['2-1200', 'Utang PPh 21', 0, $k['pph'], 'Kewajiban Pajak'],
        ['2-1300', 'Utang BPJS', 0, $k['bpjs'], 'Kewajiban BPJS'],
    ] as [$kode, $nama, $d_, $k_, $pusat]) {
        q("INSERT INTO detail_jurnal (id_jurnal, kode_akun, nama_akun, debit, kredit, pusat_biaya) VALUES (?,?,?,?,?,?)",
          [$j['id_jurnal'], $kode, $nama, $d_, $k_, $pusat]);
        $debit += $d_; $kredit += $k_;
    }
    q("UPDATE jurnal_gaji SET status='Draft', total_debit=?, total_kredit=? WHERE id_jurnal=?", [$debit, $kredit, $j['id_jurnal']]);
    return row("SELECT * FROM jurnal_gaji WHERE id_jurnal=?", [$j['id_jurnal']]);
}

// Daftar dokumen yang menunggu persetujuan (untuk lonceng, dashboard, halaman persetujuan)
function antreanPersetujuan() {
    return rows("SELECT 'dg' tipe, p.id_persetujuan id, d.no_daftar_gaji no, 'Daftar Gaji' jenis, p.tanggal, d.total_bersih total
                   FROM persetujuan_gaji p JOIN daftar_gaji d USING(id_daftar_gaji)
                  WHERE p.status='Menunggu Persetujuan' AND p.jenis_dokumen='Daftar Gaji'
                 UNION ALL
                 SELECT 'pb', id_pembayaran, no_pembayaran, 'Pembayaran Gaji', tanggal_bayar, total_bayar
                   FROM pembayaran_gaji WHERE status='Menunggu Persetujuan'");
}
