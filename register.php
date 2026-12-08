<?php
require __DIR__ . '/config/koneksi.php';
$judul = 'Daftar';
$error = '';
$nama = $email = $no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($nama === '' || $email === '' || $no_hp === '' || $pass === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!preg_match('/^[0-9+]{8,15}$/', $no_hp)) {
        $error = 'No. HP harus berupa angka dan memiliki 8-15 digit angka.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM pelanggan WHERE email = ?");
        $cek->execute([$email]);
        if ($cek->fetchColumn() > 0) {
            $error = 'Email sudah terdaftar.';
        } else {
            $ins = $pdo->prepare("INSERT INTO pelanggan (nama, email, no_hp, password) VALUES (?,?,?,?)");
            $ins->execute([$nama, $email, $no_hp, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Pendaftaran berhasil, silakan login.');
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
    }
}
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h4 class="mb-3">Daftar Pelanggan</h4>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama" class="form-control" value="<?= e($nama) ?>" >
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" >
          </div>
          <div class="mb-3">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($no_hp) ?>" >
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" >
          </div>
          <div class="mb-3">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="password2" class="form-control" >
          </div>
          <button class="btn btn-success w-100">Daftar</button>
        </form>
        <p class="text-center mt-3 mb-0">Sudah punya akun? <a href="<?= BASE_URL ?>/login.php">Login</a></p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
