<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();
$judul = 'Data Pelanggan';

$data = $pdo->query(
    "SELECT p.*, COUNT(b.id_booking) AS jumlah_booking
     FROM pelanggan p
     LEFT JOIN booking b ON b.id_pelanggan = p.id_pelanggan
     GROUP BY p.id_pelanggan
     ORDER BY p.created_at DESC"
)->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-3">Data Pelanggan</h4>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-stack">
      <thead class="table-light">
        <tr><th>#</th><th>Nama</th><th>Email</th><th>No. HP</th><th>Jumlah Booking</th><th>Terdaftar</th></tr>
      </thead>
      <tbody>
        <?php foreach ($data as $p): ?>
          <tr>
            <td><?= $p['id_pelanggan'] ?></td>
            <td><?= e($p['nama']) ?></td>
            <td><?= e($p['email']) ?></td>
            <td><?= e($p['no_hp']) ?></td>
            <td><span class="badge bg-success"><?= $p['jumlah_booking'] ?></span></td>
            <td><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pelanggan terdaftar.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
