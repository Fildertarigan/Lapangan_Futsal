<?php
require __DIR__ . '/config/koneksi.php';
if (($_SESSION['role'] ?? '') === 'admin') { header('Location: ' . BASE_URL . '/admin/dashboard.php'); exit; }

$judul      = 'Sewa Lapangan';
$hero_judul = 'Daftar Lapangan Futsal';
$hero_sub   = 'Pilih lapangan favoritmu, tentukan jam main, lalu booking langsung tanpa ribet.';

// ---- Pencarian & pengurutan ----
$q     = trim($_GET['q'] ?? '');
$jenis = $_GET['jenis'] ?? '';
$urut  = $_GET['urut'] ?? 'nama';
$jenisValid = ['Vinyl', 'Sintetis', 'Parket', 'Semen'];
$urutan = [
    'nama'     => 'nama_lapangan ASC',
    'termurah' => 'harga_per_jam ASC',
    'termahal' => 'harga_per_jam DESC',
];

$sql = "SELECT * FROM lapangan WHERE status = 'aktif'";
$params = [];
if ($q !== '') { $sql .= " AND nama_lapangan LIKE ?"; $params[] = '%' . $q . '%'; }
if (in_array($jenis, $jenisValid, true)) { $sql .= " AND jenis = ?"; $params[] = $jenis; }
$sql .= ' ORDER BY ' . ($urutan[$urut] ?? $urutan['nama']);

$st = $pdo->prepare($sql);
$st->execute($params);
$lapangan = $st->fetchAll();

$isPelanggan = ($_SESSION['role'] ?? '') === 'pelanggan';
require __DIR__ . '/includes/header.php';
?>

<form method="get" class="search-card mb-4">
  <div class="row g-2 align-items-center">
    <div class="col-lg-4">
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Cari nama lapangan" value="<?= e($q) ?>">
      </div>
    </div>
    <div class="col-6 col-lg-2">
      <select name="jenis" class="form-select">
        <option value="">Semua jenis</option>
        <?php foreach ($jenisValid as $j): ?>
          <option value="<?= $j ?>" <?= $jenis === $j ? 'selected' : '' ?>><?= $j ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-lg-3">
      <select name="urut" class="form-select">
        <option value="nama" <?= $urut === 'nama' ? 'selected' : '' ?>>Nama (A-Z)</option>
        <option value="termurah" <?= $urut === 'termurah' ? 'selected' : '' ?>>Harga termurah</option>
        <option value="termahal" <?= $urut === 'termahal' ? 'selected' : '' ?>>Harga termahal</option>
      </select>
    </div>
    <div class="col-12 col-lg-3 d-flex gap-2">
      <button class="btn btn-success flex-grow-1" style="height:3rem"><i class="bi bi-search"></i> Cari lapangan</button>
      <?php if ($q !== '' || $jenis !== '' || $urut !== 'nama'): ?>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-light d-flex align-items-center" title="Reset"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </div>
</form>

<p class="text-secondary mb-3">
  Menampilkan <strong class="text-white"><?= count($lapangan) ?> lapangan</strong> tersedia
</p>

<div class="row g-4">
  <?php foreach ($lapangan as $l): ?>
    <div class="col-sm-6 col-lg-4">
      <div class="lap-card">
        <div class="lap-media">
          <?= foto_html($l['foto'], $l['nama_lapangan']) ?>
          <span class="badge badge-jenis"><?= e($l['jenis']) ?></span>
        </div>
        <div class="lap-body">
          <h5><?= e($l['nama_lapangan']) ?></h5>
          <p class="lap-desk"><?= e($l['deskripsi'] ?: 'Lapangan futsal siap dipakai untuk latihan maupun pertandingan.') ?></p>
          <div class="lap-harga">
            <small>Mulai dari</small><br>
            <strong><?= rupiah($l['harga_per_jam']) ?></strong> <small>/ jam</small>
          </div>
          <?php if ($isPelanggan): ?>
            <a href="<?= BASE_URL ?>/pelanggan/booking.php?lapangan=<?= $l['id_lapangan'] ?>" class="btn btn-success w-100">
              <i class="bi bi-calendar-check"></i> Booking
            </a>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-success w-100">Login untuk Booking</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (!$lapangan): ?>
    <div class="col-12">
      <div class="alert alert-info mb-0">Tidak ada lapangan yang cocok dengan pencarian Anda.</div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
