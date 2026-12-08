<?php
date_default_timezone_set('Asia/Jakarta');
session_start();

$databaseUrl = trim((string)getenv('DATABASE_URL'));
if ($databaseUrl !== '') {
    $dbParts = parse_url($databaseUrl);
    if (!$dbParts || empty($dbParts['host']) || empty($dbParts['user']) || empty($dbParts['path'])) {
        throw new RuntimeException('DATABASE_URL tidak valid. Periksa Environment Variables Vercel.');
    }
    $host = $dbParts['host'];
    $port = (int)($dbParts['port'] ?? 4000);
    $user = rawurldecode($dbParts['user']);
    $pass = rawurldecode($dbParts['pass'] ?? '');
    $db   = ltrim($dbParts['path'], '/');
} else {
    // Alternatif untuk deployment yang memakai variabel terpisah.
    $host = getenv('DB_HOST') ?: '';
    $port = (int)(getenv('DB_PORT') ?: 4000);
    $user = getenv('DB_USER') ?: '';
    $pass = getenv('DB_PASS') ?: '';
    $db   = getenv('DB_NAME') ?: 'sia_mbr_payroll';
}
if ($host === '' || $user === '' || $db === '') {
    throw new RuntimeException('Konfigurasi database belum lengkap. Atur DATABASE_URL atau DB_HOST/DB_USER/DB_PASS di Environment Variables.');
}
$ca = getenv('DB_CA') ?: null; // opsional: path file cert.pem jika ingin verifikasi CA eksplisit

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function ($e) {
    error_log($e);
    http_response_code(500);
    echo '<div style="font-family:sans-serif;max-width:560px;margin:60px auto"><h3>Terjadi kesalahan</h3><p>'
        . htmlspecialchars($e->getMessage()) . '</p><p><a href="javascript:history.back()">Kembali</a></p></div>';
});

$conn = mysqli_init();
if (!$conn) {
    throw new RuntimeException('Gagal menginisialisasi koneksi MySQLi.');
}

// TiDB Cloud mewajibkan koneksi TLS/SSL
if ($ca && file_exists($ca)) {
    mysqli_ssl_set($conn, null, null, $ca, null, null);
}
mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, MYSQLI_CLIENT_SSL);
mysqli_set_charset($conn, 'utf8mb4');

// ---------- Query dengan parameter ----------
function q($sql, array $p = []) {
    global $conn;
    $st = mysqli_prepare($conn, $sql);
    if ($p) {
        $p = array_values($p);
        mysqli_stmt_bind_param($st, str_repeat('s', count($p)), ...$p);
    }
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    mysqli_stmt_close($st);
    return $res === false ? true : $res;
}
function rows($sql, array $p = []) { return mysqli_fetch_all(q($sql, $p), MYSQLI_ASSOC); }
function row($sql, array $p = [])  { return mysqli_fetch_assoc(q($sql, $p)) ?: null; }
function val($sql, array $p = [])  { $r = mysqli_fetch_row(q($sql, $p)); return $r[0] ?? null; }

// ---------- Format ----------
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function formatRp($angka) { return "Rp " . number_format((float)$angka, 0, ',', '.'); }
function formatAngka($angka) { return number_format((float)$angka, 0, ',', '.'); }
function tglId($v) { return $v ? date('d/m/Y', strtotime($v)) : '-'; }
function namaBulan($bln) {
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $bulan[(int)$bln] ?? '-';
}
function namaPeriode($p) { return $p ? namaBulan($p['bulan']) . ' ' . $p['tahun'] : 'belum ada periode'; }
function kelasStatus($s) {
    if (in_array($s, ['Disetujui', 'Posted', 'Aktif', 'Terverifikasi', 'Hadir'])) return 'st-green';
    if (in_array($s, ['Ditolak', 'Alpha'])) return 'st-red';
    if (in_array($s, ['Dibayar', 'Selesai'])) return 'st-teal';
    if (in_array($s, ['Draft', 'Nonaktif'])) return 'st-gray';
    return 'st-yellow';
}
function badge($s) { return '<span class="badge-pill ' . kelasStatus($s) . '">' . e($s) . '</span>'; }

// ---------- Pesan & redirect ----------
function setFlash($pesan, $tipe = 'success') { $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe]; }
function kembali($url, $pesan = null, $tipe = 'success') {
    if ($pesan) setFlash($pesan, $tipe);
    header("Location: $url");
    exit;
}

// ---------- Login, peran, token form ----------
function pengguna() { return $_SESSION['user'] ?? null; }
function isStaf()    { return (pengguna()['peran'] ?? '') === 'staf'; }
function isManajer() { return (pengguna()['peran'] ?? '') === 'manajer'; }
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
// Hanya Staff MSDM yang boleh menginput / mengubah data
function wajibStaf($url) {
    if (!isStaf()) kembali($url, 'Aksi ini hanya untuk Staff MSDM.', 'danger');
}

$halaman = basename($_SERVER['PHP_SELF']);
if ($halaman !== 'login.php' && !pengguna()) kembali('login.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    kembali($halaman, 'Sesi form kedaluwarsa, silakan ulangi.', 'danger');
}

// ---------- Pemeriksaan skema database (cukup sekali per sesi) ----------
// Pemeriksaan DDL yang dilakukan di setiap halaman menambah latensi database.
// Flag sesi menjaga agar SHOW COLUMNS dan ALTER TABLE tidak dipanggil berulang
// pada setiap navigasi pengguna.
if (empty($_SESSION['_sia_schema_checked'])) {
    function kolom($tabel, $kolom) {
        return mysqli_fetch_assoc(q("SHOW COLUMNS FROM $tabel LIKE '$kolom'"));
    }
    if (!kolom('detail_gaji', 'manual'))       q("ALTER TABLE detail_gaji ADD COLUMN manual TINYINT(1) NOT NULL DEFAULT 0");
    if (!kolom('jurnal_gaji', 'keterangan'))   q("ALTER TABLE jurnal_gaji ADD COLUMN keterangan VARCHAR(255) DEFAULT NULL");
    if (!kolom('jurnal_gaji', 'total_debit'))  q("ALTER TABLE jurnal_gaji ADD COLUMN total_debit DOUBLE NOT NULL DEFAULT 0");
    if (!kolom('jurnal_gaji', 'total_kredit')) q("ALTER TABLE jurnal_gaji ADD COLUMN total_kredit DOUBLE NOT NULL DEFAULT 0");
    $kolomAbsensi = kolom('absensi', 'status_kehadiran');
    if ($kolomAbsensi && str_starts_with($kolomAbsensi['Type'], 'enum')) {
        q("ALTER TABLE absensi MODIFY status_kehadiran VARCHAR(20) NOT NULL DEFAULT 'Hadir'");
    }
    if (val("SELECT COUNT(*) FROM jabatan") == 0) {
        q("INSERT INTO jabatan (nama_jabatan, departemen) VALUES
            ('Manajer Produksi','Produksi'), ('Supervisor QC','QC'), ('Operator Mesin','Produksi'), ('Operator Produksi','Produksi'),
            ('Staf Gudang','Gudang & Logistik'), ('Staf Akuntansi','Akuntansi & Keuangan'), ('Staf MSDM','MSDM & Umum')");
    }
    $_SESSION['_sia_schema_checked'] = 1;
}
require_once __DIR__ . '/aturan.php';
require_once __DIR__ . '/gaji.php';