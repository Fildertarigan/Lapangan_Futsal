<?php
require __DIR__ . '/../config/koneksi.php';

// Halaman ini tidak ditautkan dari menu publik: admin membukanya langsung lewat URL.
if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$judul = 'Login Admin';
$navbar_polos = true;   // sembunyikan menu publik di halaman ini
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass     = $_POST['password'] ?? '';

    $st = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $st->execute([$username]);
    $u = $st->fetch();

    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'admin';
        $_SESSION['id']   = $u['id_admin'];
        $_SESSION['nama'] = $u['nama'];
        catat_login('admin', $u['id_admin'], $u['nama'], $username, true);
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }
    catat_login('admin', $u['id_admin'] ?? null, $u['nama'] ?? null, $username, false);
    $error = 'Username atau password salah.';
}
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <div class="text-center mb-3">
          <i class="bi bi-shield-lock fs-1 text-success"></i>
          <h4 class="mb-0">Login Admin</h4>
          <p class="text-secondary small mb-0">Khusus pengelola Futsal Rental</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? '') ?>"  autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" >
          </div>
          <button class="btn btn-success w-100">Masuk</button>
        </form>
        <p class="text-center mt-3 mb-0 small"><a href="<?= BASE_URL ?>/index.php">&laquo; Kembali ke website</a></p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
