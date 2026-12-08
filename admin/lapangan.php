<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();
$judul = 'Kelola Lapangan';

/**
 * Validasi & simpan foto yang diupload.
 * Return: nama file baru, null jika tidak ada upload, atau false jika gagal ($err terisi).
 */
function proses_upload_foto(array $f, &$err) {
    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;

    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $err = 'Ukuran foto terlalu besar (maksimal ' . FOTO_MAKS_MB . ' MB).'; return false;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $err = 'Upload foto gagal (kode error ' . (int)$f['error'] . ').'; return false;
    }
    if ($f['size'] > FOTO_MAKS_MB * 1024 * 1024) {
        $err = 'Ukuran foto maksimal ' . FOTO_MAKS_MB . ' MB.'; return false;
    }

  
    $info = @getimagesize($f['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($ekstensi[$info['mime']])) {
        $err = 'Format foto harus JPG, PNG, atau WEBP.'; return false;
    }

    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0775, true)) {
        $err = 'Folder uploads/lapangan tidak bisa dibuat. Buat manual lalu coba lagi.'; return false;
    }

    $nama = 'lap_' . bin2hex(random_bytes(8)) . '.' . $ekstensi[$info['mime']];
    if (!@move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $nama)) {
        $err = 'Foto gagal disimpan ke server.'; return false;
    }
    return $nama;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Jika file melebihi post_max_size, PHP mengosongkan $_POST
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('danger', 'Ukuran upload terlalu besar. Gunakan foto maksimal ' . FOTO_MAKS_MB . ' MB.');
        header('Location: ' . BASE_URL . '/admin/lapangan.php');
        exit;
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id    = (int)($_POST['id_lapangan'] ?? 0);
        $nama  = trim($_POST['nama_lapangan'] ?? '');
        $jenis = $_POST['jenis'] ?? 'Sintetis';
        $harga = (int)($_POST['harga_per_jam'] ?? 0);
        $desk  = trim($_POST['deskripsi'] ?? '');
        $stat  = $_POST['status'] ?? 'aktif';
        $hapusFoto = !empty($_POST['hapus_foto']);

        if ($nama === '' || $harga <= 0 ||
            !in_array($jenis, ['Vinyl','Sintetis','Parket','Semen'], true) ||
            !in_array($stat, ['aktif','nonaktif'], true)) {
            flash('danger', 'Data lapangan tidak valid.');
        } else {
            $err = '';
            $fotoBaru = proses_upload_foto($_FILES['foto'] ?? [], $err);

            if ($fotoBaru === false) {
                flash('danger', $err);
            } elseif ($id) {
                $st = $pdo->prepare("SELECT foto FROM lapangan WHERE id_lapangan = ?");
                $st->execute([$id]);
                $fotoLama = $st->fetchColumn();

                $fotoAkhir = $fotoLama;
                if ($fotoBaru)      $fotoAkhir = $fotoBaru;   // ganti foto
                elseif ($hapusFoto) $fotoAkhir = null;        // hapus foto

                $pdo->prepare("UPDATE lapangan SET nama_lapangan=?, jenis=?, harga_per_jam=?, deskripsi=?, foto=?, status=? WHERE id_lapangan=?")
                    ->execute([$nama, $jenis, $harga, $desk, $fotoAkhir, $stat, $id]);

                if ($fotoLama && $fotoLama !== $fotoAkhir) hapus_file_foto($fotoLama);
                flash('success', 'Lapangan diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO lapangan (nama_lapangan, jenis, harga_per_jam, deskripsi, foto, status) VALUES (?,?,?,?,?,?)")
                    ->execute([$nama, $jenis, $harga, $desk, $fotoBaru, $stat]);
                flash('success', 'Lapangan ditambahkan.');
            }
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id_lapangan'] ?? 0);
        $st = $pdo->prepare("SELECT foto FROM lapangan WHERE id_lapangan = ?");
        $st->execute([$id]);
        $fotoLama = $st->fetchColumn();
        try {
            $pdo->prepare("DELETE FROM lapangan WHERE id_lapangan = ?")->execute([$id]);
            hapus_file_foto($fotoLama);
            flash('success', 'Lapangan dihapus.');
        } catch (PDOException $ex) {
            // Sudah punya riwayat booking -> nonaktifkan saja
            $pdo->prepare("UPDATE lapangan SET status='nonaktif' WHERE id_lapangan = ?")->execute([$id]);
            flash('warning', 'Lapangan sudah punya riwayat booking sehingga tidak dihapus, statusnya diubah menjadi nonaktif.');
        }
    }
    header('Location: ' . BASE_URL . '/admin/lapangan.php');
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM lapangan WHERE id_lapangan = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}

$data = $pdo->query("SELECT * FROM lapangan ORDER BY id_lapangan")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-bold"><?= $edit ? 'Edit Lapangan' : 'Tambah Lapangan' ?></div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="aksi" value="simpan">
          <input type="hidden" name="id_lapangan" value="<?= $edit['id_lapangan'] ?? 0 ?>">

          <div class="mb-3">
            <label class="form-label">Foto Lapangan</label>
            <div class="mb-2" id="boxPreview">
              <?php if (!empty($edit['foto']) && is_file(UPLOAD_DIR . '/' . $edit['foto'])): ?>
                <img src="<?= e(foto_url($edit['foto'])) ?>" class="foto-preview" id="imgPreview" alt="Foto saat ini">
              <?php else: ?>
                <img src="" class="foto-preview d-none" id="imgPreview" alt="Pratinjau">
                <div class="foto-preview lap-foto-kosong" id="kosongPreview"><i class="bi bi-image"></i><span>Belum ada foto</span></div>
              <?php endif; ?>
            </div>
            <input type="file" name="foto" id="inputFoto" class="form-control" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG, atau WEBP. Maksimal <?= FOTO_MAKS_MB ?> MB. Rasio 16:10 paling pas.</div>
            <?php if (!empty($edit['foto'])): ?>
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hapusFoto">
                <label class="form-check-label" for="hapusFoto">Hapus foto saat ini</label>
              </div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label class="form-label">Nama Lapangan</label>
            <input type="text" name="nama_lapangan" class="form-control" value="<?= e($edit['nama_lapangan'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Jenis</label>
            <select name="jenis" class="form-select">
              <?php foreach (['Vinyl','Sintetis','Parket','Semen'] as $j): ?>
                <option <?= ($edit['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= $j ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Harga per Jam (Rp)</label>
            <input type="number" name="harga_per_jam" class="form-control" min="1000" step="1000"
                   value="<?= e($edit['harga_per_jam'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($edit['deskripsi'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="aktif" <?= ($edit['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
              <option value="nonaktif" <?= ($edit['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
          <button class="btn btn-success">Simpan</button>
          <?php if ($edit): ?><a href="<?= BASE_URL ?>/admin/lapangan.php" class="btn btn-outline-light">Batal</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-bold">Daftar Lapangan</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabel-stack">
          <thead class="table-light">
            <tr><th>Foto</th><th>Nama</th><th>Jenis</th><th>Harga/Jam</th><th>Status</th><th class="text-end">Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($data as $l): ?>
              <tr>
                <td><?= foto_html($l['foto'], $l['nama_lapangan'], 'lap-thumb') ?></td>
                <td><?= e($l['nama_lapangan']) ?></td>
                <td><?= e($l['jenis']) ?></td>
                <td><?= rupiah($l['harga_per_jam']) ?></td>
                <td><span class="badge bg-<?= $l['status'] === 'aktif' ? 'success' : 'secondary' ?>"><?= e($l['status']) ?></span></td>
                <td class="text-end text-nowrap">
                  <a href="<?= BASE_URL ?>/admin/lapangan.php?edit=<?= $l['id_lapangan'] ?>" class="btn btn-outline-success btn-sm">Edit</a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus lapangan ini?')">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_lapangan" value="<?= $l['id_lapangan'] ?>">
                    <button class="btn btn-outline-danger btn-sm">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$data): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Belum ada lapangan.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
// Pratinjau foto sebelum disimpan
document.getElementById('inputFoto').addEventListener('change', function () {
  const file = this.files[0];
  const img = document.getElementById('imgPreview');
  const kosong = document.getElementById('kosongPreview');
  if (!file) return;
  if (file.size > <?= FOTO_MAKS_MB ?> * 1024 * 1024) {
    alert('Ukuran foto maksimal <?= FOTO_MAKS_MB ?> MB.');
    this.value = '';
    return;
  }
  img.src = URL.createObjectURL(file);
  img.classList.remove('d-none');
  if (kosong) kosong.classList.add('d-none');
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
