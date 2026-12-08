<?php
require __DIR__ . '/config/koneksi.php';

if (!empty($_SESSION['role'])) {
    header('Location: ' . BASE_URL . ($_SESSION['role'] === 'pelanggan' 
    ? '/pelanggan/dashboard.php' : '/index.php'));
    exit;
}

$judul = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $st = $pdo->prepare("SELECT * FROM pelanggan WHERE email = ?");
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'pelanggan';
        $_SESSION['id']   = $u['id_pelanggan'];
        $_SESSION['nama'] = $u['nama'];
        catat_login('pelanggan', $u['id_pelanggan'], $u['nama'], $email, true);
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    catat_login('pelanggan', $u['id_pelanggan'] ?? null, $u['nama'] ?? null, $email, false);
    $error = 'Email atau password salah.';
}
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h4 class="mb-1">Masuk</h4>
        <p class="text-secondary small mb-3">Login untuk mulai booking lapangan.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>"  autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" >
          </div>
          <button class="btn btn-success w-100">Masuk</button>
        </form>
        <p class="text-center mt-3 mb-0">Belum punya akun? <a href="<?= BASE_URL ?>/register.php">Daftar</a></p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
