<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();
$judul = 'Dashboard Admin';

$total_lapangan  = $pdo->query("SELECT COUNT(*) FROM lapangan")->fetchColumn();
$total_pelanggan = $pdo->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();
$menunggu        = $pdo->query("SELECT COUNT(*) FROM booking WHERE status='menunggu'")->fetchColumn();
$pendapatan      = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM booking WHERE status IN ('dikonfirmasi','selesai')")->fetchColumn();

$terbaru = $pdo->query(
    "SELECT b.*, p.nama AS nama_pelanggan, l.nama_lapangan
     FROM booking b
     JOIN pelanggan p ON p.id_pelanggan = b.id_pelanggan
     JOIN lapangan  l ON l.id_lapangan  = b.id_lapangan
     ORDER BY b.created_at DESC LIMIT 8"
)->fetchAll();

// Ringkasan pengunjung (kosong jika tabel statistik belum dibuat)
$visHari = $viewHari = $online = null;
try {
    $r = $pdo->prepare("SELECT COUNT(DISTINCT vid) u, COUNT(*) v FROM kunjungan WHERE tanggal = ?");
    $r->execute([date('Y-m-d')]);
    $r = $r->fetch(); $visHari = (int)$r['u']; $viewHari = (int)$r['v'];
    $o = $pdo->prepare("SELECT COUNT(DISTINCT vid) FROM kunjungan WHERE waktu >= ?");
    $o->execute([date('Y-m-d H:i:s', strtotime('-5 minutes'))]);
    $online = (int)$o->fetchColumn();
} catch (Throwable $ex) {}

require __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">Dashboard</h4>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card stat-card shadow-sm"><div class="card-body">
      <div class="small">Total Lapangan</div><div class="fs-2 fw-bold"><?= $total_lapangan ?></div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card info shadow-sm"><div class="card-body">
      <div class="small">Total Pelanggan</div><div class="fs-2 fw-bold"><?= $total_pelanggan ?></div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card warn shadow-sm"><div class="card-body">
      <div class="small">Booking Menunggu</div><div class="fs-2 fw-bold"><?= $menunggu ?></div>
    </div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card rev shadow-sm"><div class="card-body">
      <div class="small">Pendapatan</div><div class="fs-5 fw-bold"><?= rupiah($pendapatan) ?></div>
    </div></div>
  </div>
</div>

<?php if ($visHari !== null): ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <a href="<?= BASE_URL ?>/admin/aktivitas.php" class="text-decoration-none">
      <div class="card stat-card shadow-sm"><div class="card-body">
        <div class="small">Pengunjung Hari Ini</div>
        <div class="fs-2 fw-bold"><?= $visHari ?></div>
        <div class="small"><?= $viewHari ?> halaman dilihat</div>
      </div></div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a href="<?= BASE_URL ?>/admin/aktivitas.php" class="text-decoration-none">
      <div class="card stat-card info shadow-sm"><div class="card-body">
        <div class="small">Online (5 menit terakhir)</div>
        <div class="fs-2 fw-bold"><?= $online ?></div>
        <div class="small">Lihat aktivitas &rsaquo;</div>
      </div></div>
    </a>
  </div>
</div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <span class="fw-bold">Booking Terbaru</span>
    <a href="<?= BASE_URL ?>/admin/booking.php" class="small">Lihat semua</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-stack">
      <thead class="table-light">
        <tr><th>#</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal</th><th>Jam</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($terbaru as $b): ?>
          <tr>
            <td><?= $b['id_booking'] ?></td>
            <td><?= e($b['nama_pelanggan']) ?></td>
            <td><?= e($b['nama_lapangan']) ?></td>
            <td><?= e(date('d M Y', strtotime($b['tanggal']))) ?></td>
            <td><?= jam($b['jam_mulai']) ?> - <?= jam($b['jam_selesai']) ?></td>
            <td><?= badge_status($b['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$terbaru): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada booking.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
