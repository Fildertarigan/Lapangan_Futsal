<?php
require __DIR__ . '/../config/koneksi.php';
wajib_pelanggan();
$judul = 'Booking Lapangan';

$lapangan = $pdo->query("SELECT * FROM lapangan WHERE status='aktif' ORDER BY nama_lapangan")->fetchAll();

$id_lap  = (int)($_POST['id_lapangan'] ?? $_GET['lapangan'] ?? ($lapangan[0]['id_lapangan'] ?? 0));
$tanggal = $_POST['tanggal'] ?? $_GET['tanggal'] ?? date('Y-m-d');
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jam_mulai = (int)($_POST['jam_mulai'] ?? 0);
    $durasi    = (int)($_POST['durasi'] ?? 0);
    $catatan   = trim($_POST['catatan'] ?? '');

    $st = $pdo->prepare("SELECT * FROM lapangan WHERE id_lapangan = ? AND status = 'aktif'");
    $st->execute([$id_lap]);
    $lap = $st->fetch();

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);

    if (!$lap) {
        $error = 'Lapangan tidak valid.';
    } elseif (!$d || $d->format('Y-m-d') !== $tanggal) {
        $error = 'Tanggal tidak valid.';
    } elseif ($tanggal < date('Y-m-d')) {
        $error = 'Tanggal booking tidak boleh di masa lalu.';
    } elseif ($durasi < 1 || $durasi > 4) {
        $error = 'Durasi harus 1 sampai 4 jam.';
    } elseif ($jam_mulai < JAM_BUKA || $jam_mulai + $durasi > JAM_TUTUP) {
        $error = 'Di luar jam operasional (' . sprintf('%02d:00', JAM_BUKA) . ' - ' . sprintf('%02d:00', JAM_TUTUP) . ').';
    } elseif ($tanggal === date('Y-m-d') && $jam_mulai <= (int)date('H')) {
        $error = 'Jam yang dipilih sudah lewat.';
    } else {
        $mulai   = sprintf('%02d:00:00', $jam_mulai);
        $selesai = sprintf('%02d:00:00', $jam_mulai + $durasi);
        $total   = $lap['harga_per_jam'] * $durasi;

        try {
            $pdo->beginTransaction();

            // menolak booking jika ada bentrok jam
            $cek = $pdo->prepare(
                "SELECT COUNT(*) FROM booking
                 WHERE id_lapangan = ? AND tanggal = ?
                   AND status IN ('menunggu','dikonfirmasi')
                   AND jam_mulai < ? AND jam_selesai > ?
                 FOR UPDATE"
            );
            $cek->execute([$id_lap, $tanggal, $selesai, $mulai]);

            if ($cek->fetchColumn() > 0) {
                $pdo->rollBack();
                $error = 'Booking DITOLAK: lapangan pada tanggal dan jam tersebut sudah dipesan. Silakan pilih jam atau lapangan lain.';
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO booking (id_pelanggan, id_lapangan, tanggal, jam_mulai, jam_selesai, durasi, total_harga, catatan)
                     VALUES (?,?,?,?,?,?,?,?)"
                );
                $ins->execute([$_SESSION['id'], $id_lap, $tanggal, $mulai, $selesai, $durasi, $total, $catatan ?: null]);
                $pdo->commit();
                flash('success', 'Booking berhasil dibuat dan menunggu konfirmasi admin.');
                header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
                exit;
            }
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Terjadi kesalahan, coba lagi.';
        }
    }
}

// Jadwal yang sudah terisi
$terisi = [];
if ($id_lap) {
    $st = $pdo->prepare(
        "SELECT jam_mulai, jam_selesai, status FROM booking
         WHERE id_lapangan = ? AND tanggal = ? AND status IN ('menunggu','dikonfirmasi')
         ORDER BY jam_mulai"
    );
    $st->execute([$id_lap, $tanggal]);
    $terisi = $st->fetchAll();
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h4 class="mb-3">Form Booking</h4>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <form method="post" id="formBooking">
          <div class="mb-3">
            <label class="form-label">Lapangan</label>
            <select name="id_lapangan" id="id_lapangan" class="form-select" required>
              <?php foreach ($lapangan as $l): ?>
                <option value="<?= $l['id_lapangan'] ?>" <?= $l['id_lapangan'] == $id_lap ? 'selected' : '' ?>>
                  <?= e($l['nama_lapangan']) ?> - <?= e($l['jenis']) ?> (<?= rupiah($l['harga_per_jam']) ?>/jam)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Tanggal</label>
              <input type="date" name="tanggal" id="tanggal" class="form-control"
                     min="<?= date('Y-m-d') ?>" value="<?= e($tanggal) ?>" required>
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label">Jam Mulai</label>
              <select name="jam_mulai" class="form-select" required>
                <?php for ($j = JAM_BUKA; $j < JAM_TUTUP; $j++): ?>
                  <option value="<?= $j ?>" <?= (int)($_POST['jam_mulai'] ?? 0) === $j ? 'selected' : '' ?>><?= sprintf('%02d:00', $j) ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label">Durasi</label>
              <select name="durasi" class="form-select" required>
                <?php for ($d = 1; $d <= 4; $d++): ?>
                  <option value="<?= $d ?>" <?= (int)($_POST['durasi'] ?? 1) === $d ? 'selected' : '' ?>><?= $d ?> jam</option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Catatan (opsional)</label>
            <input type="text" name="catatan" class="form-control" maxlength="255"
                   value="<?= e($_POST['catatan'] ?? '') ?>" placeholder="Misal: nama tim / request bola">
          </div>
          <button class="btn btn-success w-100"><i class="bi bi-calendar-check"></i> Booking Sekarang</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <?php $pilih = null; foreach ($lapangan as $lp) { if ($lp['id_lapangan'] == $id_lap) { $pilih = $lp; break; } } ?>
    <?php if ($pilih): ?>
      <div class="lap-card mb-3" style="height:auto">
        <div class="lap-media">
          <?= foto_html($pilih['foto'], $pilih['nama_lapangan']) ?>
          <span class="badge badge-jenis"><?= e($pilih['jenis']) ?></span>
        </div>
        <div class="lap-body">
          <h5 class="mb-1"><?= e($pilih['nama_lapangan']) ?></h5>
          <p class="lap-desk mb-2"><?= e($pilih['deskripsi']) ?></p>
          <div><strong class="text-success fs-5"><?= rupiah($pilih['harga_per_jam']) ?></strong> <small class="text-secondary">/ jam</small></div>
        </div>
      </div>
    <?php endif; ?>
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-bold">Jadwal Terisi pada <?= e(date('d M Y', strtotime($tanggal))) ?></div>
      <ul class="list-group list-group-flush">
        <?php foreach ($terisi as $t): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><i class="bi bi-clock"></i> <?= jam($t['jam_mulai']) ?> - <?= jam($t['jam_selesai']) ?></span>
            <?= badge_status($t['status']) ?>
          </li>
        <?php endforeach; ?>
        <?php if (!$terisi): ?>
          <li class="list-group-item text-success"><i class="bi bi-check-circle"></i> Semua jam masih kosong.</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</div>

<script>
// Muat ulang jadwal terisi saat lapangan / tanggal diganti
function muatJadwal() {
  const l = document.getElementById('id_lapangan').value;
  const t = document.getElementById('tanggal').value;
  if (l && t) window.location = 'booking.php?lapangan=' + l + '&tanggal=' + t;
}
document.getElementById('id_lapangan').addEventListener('change', muatJadwal);
document.getElementById('tanggal').addEventListener('change', muatJadwal);
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
