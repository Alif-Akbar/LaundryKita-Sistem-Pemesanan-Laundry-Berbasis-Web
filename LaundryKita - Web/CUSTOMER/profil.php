<?php
require_once '../lib.php';
need('customer');
$id = (int) $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (($_POST['aksi'] ?? '') === 'profil') {                       // UPDATE data diri
      $n = trim($_POST['name_customer'] ?? '');
      $e = trim($_POST['email_customer'] ?? '');
      $hp = trim($_POST['phone'] ?? '') ?: null;
      $al = trim($_POST['address'] ?? '') ?: null;
      if ($n === '' || !filter_var($e, FILTER_VALIDATE_EMAIL))
        go('profil.php', 'Nama wajib diisi dan email harus valid.', 'danger');
      q('UPDATE customer SET name_customer=?, email_customer=?, phone=?, address=? WHERE id_customer=?', 'ssssi', [$n, $e, $hp, $al, $id]);
      $_SESSION['name'] = $n;
      go('profil.php', 'Profil berhasil diperbarui.');
    }
    if (($_POST['aksi'] ?? '') === 'password') {                     // ganti password (wajib password lama)
      $hash = q('SELECT password_hash FROM customer WHERE id_customer=?', 'i', [$id])[0]['password_hash'] ?? '';
      if (!password_verify($_POST['lama'] ?? '', $hash))
        go('profil.php', 'Password lama salah.', 'danger');
      if (strlen($_POST['baru'] ?? '') < 6)
        go('profil.php', 'Password baru minimal 6 karakter.', 'danger');
      if (($_POST['baru'] ?? '') !== ($_POST['ulang'] ?? ''))
        go('profil.php', 'Konfirmasi password tidak sama.', 'danger');
      q('UPDATE customer SET password_hash=? WHERE id_customer=?', 'si', [password_hash($_POST['baru'], PASSWORD_DEFAULT), $id]);
      go('profil.php', 'Password berhasil diganti.');
    }
  } catch (mysqli_sql_exception $e) {
    go('profil.php', $e->getCode() == 1062 ? 'Email sudah dipakai akun lain.' : 'Kesalahan database.', 'danger');
  }
}
$c = q('SELECT * FROM customer WHERE id_customer=?', 'i', [$id])[0] ?? null;
if (!$c) {
  header('Location: ../logout.php');
  exit;
}                    // akun sudah dihapus admin
$st = q('SELECT COUNT(*) n, COALESCE(SUM(total_price),0) t FROM orders WHERE id_customer=?', 'i', [$id])[0];
page_top('Profil', 'customer', 'profil.php'); ?>
<main class="container py-5" style="max-width:820px">
  <h1 class="fw-bold mb-1">Profil Saya</h1>
  <p class="text-muted mb-4"><?= h($c['name_customer']) ?> · <?= (int) $st['n'] ?> pesanan · total belanja
    <?= rp($st['t']) ?></p>
  <?php flash(); ?>
  <div class="card shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
      <h5 class="fw-bold mb-3">Data Diri</h5>
      <form method="post" class="row g-3"><input type="hidden" name="aksi" value="profil">
        <div class="col-md-6"><label class="form-label">Nama lengkap</label><input class="form-control"
            name="name_customer" value="<?= h($c['name_customer']) ?>" maxlength="100" required></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control"
            name="email_customer" value="<?= h($c['email_customer']) ?>" maxlength="100" required></div>
        <div class="col-md-6"><label class="form-label">No. HP</label><input class="form-control" name="phone"
            value="<?= h($c['phone']) ?>" maxlength="20"></div>
        <div class="col-12"><label class="form-label">Alamat</label><textarea class="form-control" name="address"
            rows="2" maxlength="255"><?= h($c['address']) ?></textarea></div>
        <div class="col-12"><button class="btn btn-primary px-4">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
  <div class="card shadow-sm rounded-4">
    <div class="card-body p-4">
      <h5 class="fw-bold mb-3">Ganti Password</h5>
      <form method="post" class="row g-3"><input type="hidden" name="aksi" value="password">
        <div class="col-md-4"><label class="form-label">Password lama</label><input type="password" class="form-control"
            name="lama" autocomplete="current-password" required></div>
        <div class="col-md-4"><label class="form-label">Password baru</label><input type="password" class="form-control"
            name="baru" minlength="6" autocomplete="new-password" required></div>
        <div class="col-md-4"><label class="form-label">Ulangi password baru</label><input type="password"
            class="form-control" name="ulang" minlength="6" autocomplete="new-password" required></div>
        <div class="col-12"><button class="btn btn-outline-primary px-4">Ganti Password</button></div>
      </form>
    </div>
  </div>
</main>
<?php page_end(); ?></body>

</html>