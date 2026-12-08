<?php
catat_kunjungan();
$peran = $_SESSION['role'] ?? '';
// Tandai menu yang sedang dibuka
$aktif = function ($path) {
    $s = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return substr($s, -strlen($path)) === $path ? ' active' : '';
};
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'Futsal Rental') ?> - Futsal Rental</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,800&display=swap" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
 <link rel="icon" type="image/png" href="assets/img/logo.png">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark navbar-futsal sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL . ($peran === 'admin' ? '/admin/dashboard.php' : '/index.php') ?>">
      <i class="bi bi-dribbble"></i> Futsal Rental
    </a>
    <?php if (empty($navbar_polos)): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        <?php if ($peran === 'admin'): ?>
          <li class="nav-item"><a class="nav-link<?= $aktif('/admin/dashboard.php') ?>" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link<?= $aktif('/admin/lapangan.php') ?>" href="<?= BASE_URL ?>/admin/lapangan.php">Lapangan</a></li>
          <li class="nav-item"><a class="nav-link<?= $aktif('/admin/booking.php') ?>" href="<?= BASE_URL ?>/admin/booking.php">Booking</a></li>
          <li class="nav-item"><a class="nav-link<?= $aktif('/admin/pelanggan.php') ?>" href="<?= BASE_URL ?>/admin/pelanggan.php">Pelanggan</a></li>
          <li class="nav-item"><a class="nav-link<?= $aktif('/admin/aktivitas.php') ?>" href="<?= BASE_URL ?>/admin/aktivitas.php">Aktivitas</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link<?= $aktif('/index.php') ?>" href="<?= BASE_URL ?>/index.php">Sewa Lapangan</a></li>
          <?php if ($peran === 'pelanggan'): ?>
            <li class="nav-item"><a class="nav-link<?= $aktif('/pelanggan/booking.php') ?>" href="<?= BASE_URL ?>/pelanggan/booking.php">Booking</a></li>
            <li class="nav-item"><a class="nav-link<?= $aktif('/pelanggan/riwayat.php') ?>" href="<?= BASE_URL ?>/pelanggan/riwayat.php">Riwayat Saya</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <?php if ($peran): ?>
          <li class="nav-item"><span class="navbar-text me-3">
            <i class="bi bi-person-circle"></i> <?= e($_SESSION['nama']) ?> (<?= e($peran) ?>)
          </span></li>
          <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link<?= $aktif('/login.php') ?>" href="<?= BASE_URL ?>/login.php">Masuk</a></li>
          <li class="nav-item"><a class="btn btn-success ms-lg-2" href="<?= BASE_URL ?>/register.php">Daftar</a></li>
        <?php endif; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</nav>

<?php if (isset($hero_judul)): ?>
<section class="hero">
  <div class="container">
    <h1><?= e($hero_judul) ?></h1>
    <?php if (!empty($hero_sub)): ?><p><?= e($hero_sub) ?></p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<main class="container py-4 flex-grow-1">
<?php tampil_flash(); ?>
