<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();
$judul = 'Kelola Booking';

$statusValid = ['menunggu','dikonfirmasi','ditolak','selesai','dibatalkan'];

// Ubah status booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id_booking'] ?? 0);
    $baru = $_POST['status_baru'] ?? '';
    if ($id && in_array($baru, $statusValid, true)) {
        $pdo->prepare("UPDATE booking SET status = ? WHERE id_booking = ?")->execute([$baru, $id]);
        flash('success', "Status booking #$id diubah menjadi $baru.");
    }
    header('Location: ' . BASE_URL . '/admin/booking.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
    exit;
}

$filter = $_GET['status'] ?? '';
$sql = "SELECT b.*, p.nama AS nama_pelanggan, p.no_hp, l.nama_lapangan
        FROM booking b
        JOIN pelanggan p ON p.id_pelanggan = b.id_pelanggan
        JOIN lapangan  l ON l.id_lapangan  = b.id_lapangan";
$params = [];
if (in_array($filter, $statusValid, true)) {
    $sql .= " WHERE b.status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY b.tanggal DESC, b.jam_mulai DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$data = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="mb-0">Kelola Booking</h4>
  <div class="filter-pills">
    <a href="<?= BASE_URL ?>/admin/booking.php" class="btn btn-sm rounded-pill btn-outline-success <?= $filter === '' ? 'active' : '' ?>">Semua</a>
    <?php foreach ($statusValid as $s): ?>
      <a href="<?= BASE_URL ?>/admin/booking.php?status=<?= $s ?>" class="btn btn-sm rounded-pill btn-outline-success <?= $filter === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-stack">
      <thead class="table-light">
        <tr>
          <th>#</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal</th><th>Jam</th>
          <th>Total</th><th>Status</th><th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data as $b): ?>
          <tr>
            <td><?= $b['id_booking'] ?></td>
            <td><?= e($b['nama_pelanggan']) ?><br><small class="text-muted"><?= e($b['no_hp']) ?></small></td>
            <td><?= e($b['nama_lapangan']) ?></td>
            <td><?= e(date('d M Y', strtotime($b['tanggal']))) ?></td>
            <td><?= jam($b['jam_mulai']) ?> - <?= jam($b['jam_selesai']) ?></td>
            <td><?= rupiah($b['total_harga']) ?></td>
            <td><?= badge_status($b['status']) ?></td>
            <td class="text-end">
              <form method="post" class="d-inline">
                <input type="hidden" name="id_booking" value="<?= $b['id_booking'] ?>">
                <?php if ($b['status'] === 'menunggu'): ?>
                  <button name="status_baru" value="dikonfirmasi" class="btn btn-success btn-sm">Konfirmasi</button>
                  <button name="status_baru" value="ditolak" class="btn btn-danger btn-sm">Tolak</button>
                <?php elseif ($b['status'] === 'dikonfirmasi'): ?>
                  <button name="status_baru" value="selesai" class="btn btn-secondary btn-sm">Selesai</button>
                  <button name="status_baru" value="dibatalkan" class="btn btn-outline-danger btn-sm">Batalkan</button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data booking.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
