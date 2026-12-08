<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();
$judul = 'Aktivitas & Statistik';

function ambil(PDO $pdo, $sql, array $p = []) {
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st;
}

// Pastikan tabel statistik sudah dibuat
$tabelAda = true;
try {
    $pdo->query("SELECT 1 FROM kunjungan LIMIT 1");
    $pdo->query("SELECT 1 FROM log_login LIMIT 1");
} catch (Throwable $ex) { $tabelAda = false; }

if (!$tabelAda) {
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="alert alert-warning">
      <strong>Tabel statistik belum ada.</strong> Buka phpMyAdmin, klik database Anda, tab <em>SQL</em>,
      lalu jalankan isi file <code>database/update_tracking.sql</code>. Setelah itu refresh halaman ini.
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$hari      = date('Y-m-d');
$tujuhHari = date('Y-m-d', strtotime('-6 days'));
$awalBulan = date('Y-m-01');

$sHari  = ambil($pdo, "SELECT COUNT(*) v, COUNT(DISTINCT vid) u FROM kunjungan WHERE tanggal = ?", [$hari])->fetch();
$sMinggu= ambil($pdo, "SELECT COUNT(*) v, COUNT(DISTINCT vid) u FROM kunjungan WHERE tanggal >= ?", [$tujuhHari])->fetch();
$sBulan = ambil($pdo, "SELECT COUNT(*) v, COUNT(DISTINCT vid) u FROM kunjungan WHERE tanggal >= ?", [$awalBulan])->fetch();
$sTotal = ambil($pdo, "SELECT COUNT(*) v, COUNT(DISTINCT vid) u FROM kunjungan")->fetch();

// Online = ada aktivitas dalam 5 menit terakhir
$batasOnline = date('Y-m-d H:i:s', strtotime('-5 minutes'));
$online     = (int)ambil($pdo, "SELECT COUNT(DISTINCT vid) FROM kunjungan WHERE waktu >= ?", [$batasOnline])->fetchColumn();
$onlineNama = ambil($pdo,
    "SELECT DISTINCT p.nama FROM kunjungan k JOIN pelanggan p ON p.id_pelanggan = k.id_pelanggan
     WHERE k.waktu >= ? ORDER BY p.nama", [$batasOnline])->fetchAll(PDO::FETCH_COLUMN);

// Grafik 14 hari terakhir
$awal14 = date('Y-m-d', strtotime('-13 days'));
$map = [];
foreach (ambil($pdo, "SELECT tanggal, COUNT(*) v, COUNT(DISTINCT vid) u FROM kunjungan WHERE tanggal >= ? GROUP BY tanggal", [$awal14]) as $r) {
    $map[$r['tanggal']] = $r;
}
$grafik = []; $maks = 1;
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $v = (int)($map[$d]['v'] ?? 0); $u = (int)($map[$d]['u'] ?? 0);
    $grafik[] = ['tgl' => $d, 'v' => $v, 'u' => $u];
    $maks = max($maks, $v);
}

// Halaman terpopuler
$label = [
    '/index.php' => 'Beranda / Daftar Lapangan', '/login.php' => 'Login', '/register.php' => 'Daftar Akun',
    '/pelanggan/booking.php' => 'Form Booking', '/pelanggan/riwayat.php' => 'Riwayat Booking',
];
$populer = ambil($pdo,
    "SELECT halaman, COUNT(*) v, COUNT(DISTINCT vid) u FROM kunjungan GROUP BY halaman ORDER BY v DESC LIMIT 8")->fetchAll();

// Log login + filter + pagination
$fp = $_GET['peran'] ?? '';
$fh = $_GET['hasil'] ?? '';
$where = []; $params = [];
if (in_array($fp, ['admin', 'pelanggan'], true)) { $where[] = 'peran = ?'; $params[] = $fp; } else { $fp = ''; }
if ($fh === 'berhasil') $where[] = 'berhasil = 1';
elseif ($fh === 'gagal') $where[] = 'berhasil = 0';
else $fh = '';
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perHal   = 15;
$totalLog = (int)ambil($pdo, "SELECT COUNT(*) FROM log_login $w", $params)->fetchColumn();
$totalHal = max(1, (int)ceil($totalLog / $perHal));
$hal      = min(max(1, (int)($_GET['hal'] ?? 1)), $totalHal);
$offset   = ($hal - 1) * $perHal;
$log = ambil($pdo, "SELECT * FROM log_login $w ORDER BY waktu DESC, id_log DESC LIMIT $perHal OFFSET $offset", $params)->fetchAll();

$loginHariIni = (int)ambil($pdo, "SELECT COUNT(*) FROM log_login WHERE berhasil = 1 AND waktu >= ?", [$hari . ' 00:00:00'])->fetchColumn();
$gagalHariIni = (int)ambil($pdo, "SELECT COUNT(*) FROM log_login WHERE berhasil = 0 AND waktu >= ?", [$hari . ' 00:00:00'])->fetchColumn();

function url_hal($n, $fp, $fh) {
    return BASE_URL . '/admin/aktivitas.php?' . http_build_query(['peran' => $fp, 'hasil' => $fh, 'hal' => $n]);
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="mb-0">Aktivitas &amp; Statistik</h4>
  <span class="text-secondary small"><i class="bi bi-info-circle"></i> Kunjungan admin tidak dihitung</span>
</div>

<!-- Ringkasan -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card stat-card shadow-sm"><div class="card-body">
      <div class="small">Hari ini</div>
      <div class="fs-2 fw-bold"><?= (int)$sHari['u'] ?> <span class="fs-6 fw-normal text-secondary">pengunjung</span></div>
      <div class="small"><?= (int)$sHari['v'] ?> halaman dilihat</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card info shadow-sm"><div class="card-body">
      <div class="small">7 hari terakhir</div>
      <div class="fs-2 fw-bold"><?= (int)$sMinggu['u'] ?> <span class="fs-6 fw-normal text-secondary">pengunjung</span></div>
      <div class="small"><?= (int)$sMinggu['v'] ?> halaman dilihat</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card warn shadow-sm"><div class="card-body">
      <div class="small">Bulan ini</div>
      <div class="fs-2 fw-bold"><?= (int)$sBulan['u'] ?> <span class="fs-6 fw-normal text-secondary">pengunjung</span></div>
      <div class="small"><?= (int)$sBulan['v'] ?> halaman dilihat</div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card rev shadow-sm"><div class="card-body">
      <div class="small">Total semua waktu</div>
      <div class="fs-2 fw-bold"><?= (int)$sTotal['u'] ?> <span class="fs-6 fw-normal text-secondary">pengunjung</span></div>
      <div class="small"><?= (int)$sTotal['v'] ?> halaman dilihat</div>
    </div></div>
  </div>
</div>

<div class="row g-4 mb-4">
  <!-- Grafik -->
  <div class="col-lg-8">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between gap-2">
        <span class="fw-bold">Kunjungan 14 Hari Terakhir</span>
        <span class="small text-secondary">
          <span class="legend-dot bar-v"></span> Halaman dilihat
          <span class="legend-dot bar-u ms-2"></span> Pengunjung unik
        </span>
      </div>
      <div class="card-body">
        <div class="chart14">
          <?php foreach ($grafik as $g): ?>
            <div class="col-hari" title="<?= e(date('d M Y', strtotime($g['tgl']))) ?>: <?= $g['v'] ?> dilihat, <?= $g['u'] ?> unik">
              <div class="bars">
                <div class="bar bar-v" style="height:<?= round($g['v'] / $maks * 100) ?>%"></div>
                <div class="bar bar-u" style="height:<?= round($g['u'] / $maks * 100) ?>%"></div>
              </div>
              <div class="lbl"><?= date('d', strtotime($g['tgl'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="text-center small text-secondary mt-1">Tanggal (<?= e(date('M Y')) ?>)</div>
      </div>
    </div>
  </div>

  <!-- Online sekarang -->
  <div class="col-lg-4">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white fw-bold">
        <span class="dot-online"></span> Online Sekarang
      </div>
      <div class="card-body">
        <div class="fs-1 fw-bold lh-1"><?= $online ?></div>
        <div class="text-secondary small mb-3">pengunjung aktif dalam 5 menit terakhir</div>
        <div class="small text-secondary mb-1">Pelanggan yang sedang login:</div>
        <?php if ($onlineNama): ?>
          <?php foreach ($onlineNama as $n): ?>
            <span class="badge badge-jenis me-1 mb-1"><i class="bi bi-person-fill"></i> <?= e($n) ?></span>
          <?php endforeach; ?>
        <?php else: ?>
          <span class="text-secondary small">Tidak ada.</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Halaman terpopuler -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white fw-bold">Halaman Paling Sering Dibuka</div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-stack">
      <thead class="table-light"><tr><th>Halaman</th><th class="text-end">Dilihat</th><th class="text-end">Pengunjung Unik</th></tr></thead>
      <tbody>
        <?php foreach ($populer as $p): ?>
          <tr>
            <td><?= e($label[$p['halaman']] ?? $p['halaman']) ?> <small class="text-secondary"><?= e($p['halaman']) ?></small></td>
            <td class="text-end"><?= (int)$p['v'] ?></td>
            <td class="text-end"><?= (int)$p['u'] ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$populer): ?>
          <tr><td colspan="3" class="text-center text-muted py-4">Belum ada data kunjungan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Riwayat login -->
<div class="card shadow-sm">
  <div class="card-header bg-white">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-bold">Riwayat Login
        <span class="badge bg-success ms-1"><?= $loginHariIni ?> berhasil hari ini</span>
        <?php if ($gagalHariIni): ?><span class="badge bg-danger"><?= $gagalHariIni ?> gagal hari ini</span><?php endif; ?>
      </span>
      <form method="get" class="d-flex flex-wrap gap-2">
        <select name="peran" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
          <option value="">Semua peran</option>
          <option value="admin" <?= $fp === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="pelanggan" <?= $fp === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
        </select>
        <select name="hasil" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
          <option value="">Semua hasil</option>
          <option value="berhasil" <?= $fh === 'berhasil' ? 'selected' : '' ?>>Berhasil</option>
          <option value="gagal" <?= $fh === 'gagal' ? 'selected' : '' ?>>Gagal</option>
        </select>
      </form>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-stack">
      <thead class="table-light">
        <tr><th>Waktu</th><th>Peran</th><th>Pengguna</th><th>Hasil</th><th>IP</th><th>Perangkat</th></tr>
      </thead>
      <tbody>
        <?php foreach ($log as $l): ?>
          <tr>
            <td class="text-nowrap"><?= e(date('d M Y H:i', strtotime($l['waktu']))) ?></td>
            <td><span class="badge bg-<?= $l['peran'] === 'admin' ? 'warning text-dark' : 'info text-dark' ?>"><?= e(ucfirst($l['peran'])) ?></span></td>
            <td>
              <?php if ($l['nama']): ?><?= e($l['nama']) ?><br><?php endif; ?>
              <small class="text-secondary"><?= e($l['identitas']) ?></small>
            </td>
            <td><span class="badge bg-<?= $l['berhasil'] ? 'success' : 'danger' ?>"><?= $l['berhasil'] ? 'Berhasil' : 'Gagal' ?></span></td>
            <td><?= e($l['ip']) ?></td>
            <td><small><?= e(info_perangkat((string)$l['user_agent'])) ?></small></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$log): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat login.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalHal > 1): ?>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
      <small class="text-secondary">Halaman <?= $hal ?> dari <?= $totalHal ?> (<?= $totalLog ?> catatan)</small>
      <div class="btn-group btn-group-sm">
        <a class="btn btn-outline-success <?= $hal <= 1 ? 'disabled' : '' ?>" href="<?= e(url_hal($hal - 1, $fp, $fh)) ?>">&laquo; Sebelumnya</a>
        <a class="btn btn-outline-success <?= $hal >= $totalHal ? 'disabled' : '' ?>" href="<?= e(url_hal($hal + 1, $fp, $fh)) ?>">Berikutnya &raquo;</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
