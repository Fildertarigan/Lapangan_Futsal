<?php
require __DIR__ . '/../config/koneksi.php';
wajib_pelanggan();
$judul = 'Riwayat Booking';

// Pelanggan membatalkan booking miliknya (hanya yang masih menunggu)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batal'])) {
    $st = $pdo->prepare("UPDATE booking SET status='dibatalkan'
                         WHERE id_booking = ? AND id_pelanggan = ? AND status = 'menunggu'");
    $st->execute([(int)$_POST['batal'], $_SESSION['id']]);
    flash($st->rowCount() ? 'success' : 'danger',
          $st->rowCount() ? 'Booking dibatalkan.' : 'Booking tidak dapat dibatalkan.');
    header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
    exit;
}

$st = $pdo->prepare(
    "SELECT b.*, l.nama_lapangan FROM booking b
     JOIN lapangan l ON l.id_lapangan = b.id_lapangan
     WHERE b.id_pelanggan = ?
     ORDER BY b.tanggal DESC, b.jam_mulai DESC"
);
$st->execute([$_SESSION['id']]);
$data = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Riwayat Booking Saya</h4>
  <a href="<?= BASE_URL ?>/pelanggan/booking.php" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> Booking Baru</a>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-stack">
      <thead class="table-light">
        <tr>
          <th>#</th><th>Lapangan</th><th>Tanggal</th><th>Jam</th>
          <th>Total</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data as $b): ?>
          <tr>
            <td><?= $b['id_booking'] ?></td>
            <td><?= e($b['nama_lapangan']) ?></td>
            <td><?= e(date('d M Y', strtotime($b['tanggal']))) ?></td>
            <td><?= jam($b['jam_mulai']) ?> - <?= jam($b['jam_selesai']) ?> (<?= $b['durasi'] ?> jam)</td>
            <td><?= rupiah($b['total_harga']) ?></td>
            <td><?= badge_status($b['status']) ?></td>
            <td>
              <?php if ($b['status'] === 'menunggu'): ?>
                <form method="post" onsubmit="return confirm('Batalkan booking ini?')">
                  <button name="batal" value="<?= $b['id_booking'] ?>" class="btn btn-outline-danger btn-sm">Batalkan</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada booking.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
