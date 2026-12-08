<?php
// ============ Konfigurasi & fungsi bantu ============
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');

// Deteksi otomatis alamat folder project di web server (mis. /futsal)
$_root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$_doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', ($_doc !== '' && strpos($_root, $_doc) === 0) ? rtrim(substr($_root, strlen($_doc)), '/') : '');

$host = 'localhost';
$db   = 'futsal_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}

// Jam operasional
const JAM_BUKA  = 8;   // 08:00
const JAM_TUTUP = 23;  // 23:00

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function jam($t) { return substr($t, 0, 5); }

// ---- Foto lapangan ----
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/lapangan');
define('FOTO_MAKS_MB', 2);

function foto_url($f) {
    return $f ? BASE_URL . '/uploads/lapangan/' . rawurlencode($f) : '';
}
// Tampilkan <img>, atau placeholder hijau jika belum ada foto
function foto_html($f, $alt = '', $kelas = 'lap-foto') {
    if ($f && is_file(UPLOAD_DIR . '/' . $f)) {
        return '<img src="' . e(foto_url($f)) . '" alt="' . e($alt) . '" class="' . e($kelas) . '" loading="lazy">';
    }
    return '<div class="' . e($kelas) . ' lap-foto-kosong"><i class="bi bi-image"></i><span>Belum ada foto</span></div>';
}
function hapus_file_foto($f) {
    if ($f && preg_match('/^lap_[a-f0-9]+\.(jpg|png|webp)$/', $f)) {
        @unlink(UPLOAD_DIR . '/' . $f);
    }
}

function wajib_pelanggan() {
    if (($_SESSION['role'] ?? '') !== 'pelanggan') { header('Location: ' . BASE_URL . '/login.php'); exit; }
}
function wajib_admin() {
    if (($_SESSION['role'] ?? '') !== 'admin') { header('Location: ' . BASE_URL . '/admin/login.php'); exit; }
}

function flash($tipe, $pesan) { $_SESSION['flash'] = [$tipe, $pesan]; }
function tampil_flash() {
    if (!empty($_SESSION['flash'])) {
        [$t, $p] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show" role="alert">'
           . e($p)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

function badge_status($s) {
    $map = [
        'menunggu'     => 'warning text-dark',
        'dikonfirmasi' => 'success',
        'ditolak'      => 'danger',
        'selesai'      => 'info text-dark',
        'dibatalkan'   => 'secondary',
    ];
    return '<span class="badge bg-' . ($map[$s] ?? 'light text-dark') . '">' . e(ucfirst($s)) . '</span>';
}

// ---------- Pelacakan pengunjung & log login ----------
function ip_pengguna() { return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45); }
function ua_pengguna() { return substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255); }

// Catat 1 kunjungan halaman (admin, bot, dan form POST tidak dihitung)
function catat_kunjungan() {
    global $pdo;
    if (($_SESSION['role'] ?? '') === 'admin') return;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    $ua = ua_pengguna();
    if (preg_match('/bot|crawl|spider|slurp/i', $ua)) return;

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
    if (BASE_URL !== '' && strpos($path, BASE_URL) === 0) $path = substr($path, strlen(BASE_URL));
    if ($path === '' || $path === '/') $path = '/index.php';
    if (strpos($path, '/admin/') === 0) return;   // area admin (termasuk login admin) tidak dihitung
    $path = substr($path, 0, 120);

    // Refresh cepat di halaman yang sama (< 30 detik) tidak dihitung dua kali
    $now = time();
    if (isset($_SESSION['_hit'][$path]) && $now - $_SESSION['_hit'][$path] < 30) return;
    $_SESSION['_hit'][$path] = $now;

    // ID pengunjung unik lewat cookie
    $vid = $_COOKIE['vid'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $vid)) {
        $vid = bin2hex(random_bytes(16));
        if (!headers_sent()) {
            setcookie('vid', $vid, ['expires' => $now + 31536000, 'path' => '/', 'httponly' 
            => true, 'samesite' => 'Lax']);
        }
    }

    try {
        $pdo->prepare("INSERT INTO kunjungan (vid, halaman, id_pelanggan, ip, user_agent, tanggal, waktu) VALUES (?,?,?,?,?,?,?)")
            ->execute([
                $vid, $path,
                (($_SESSION['role'] ?? '') === 'pelanggan') ? ($_SESSION['id'] ?? null) : null,
                ip_pengguna(), $ua, date('Y-m-d', $now), date('Y-m-d H:i:s', $now),
            ]);
    } catch (Throwable $ex) { /* tabel belum dibuat: abaikan, jangan ganggu website */ }
}

// Catat percobaan login (berhasil / gagal)
function catat_login($peran, $id, $nama, $identitas, $berhasil) {
    global $pdo;
    try {
        $pdo->prepare("INSERT INTO log_login (peran, id_user, nama, identitas, berhasil, ip, user_agent, waktu) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([
                $peran === 'admin' ? 'admin' : 'pelanggan', $id, $nama,
                substr((string)$identitas, 0, 100), $berhasil ? 1 : 0,
                ip_pengguna(), ua_pengguna(), date('Y-m-d H:i:s'),
            ]);
    } catch (Throwable $ex) { /* abaikan */ }
}

// "Chrome di Windows" dari User-Agent
function info_perangkat($ua) {
    $os = 'OS lain';
    foreach (['Android' => 'Android', 'iPhone|iPad' => 'iOS', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux'] as $re => $n) {
        if (preg_match('/' . $re . '/i', $ua)) { $os = $n; break; }
    }
    $br = 'Browser lain';
    foreach (['Edg' => 'Edge', 'OPR|Opera' => 'Opera', 'Firefox' => 'Firefox', 'Chrome|CriOS' => 'Chrome', 'Safari' => 'Safari'] as $re => $n) {
        if (preg_match('/' . $re . '/i', $ua)) { $br = $n; break; }
    }
    return $br . ' · ' . $os;
}
