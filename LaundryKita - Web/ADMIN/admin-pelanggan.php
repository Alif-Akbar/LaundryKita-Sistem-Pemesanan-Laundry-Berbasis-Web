<?php
require_once '../lib.php';
need('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // CREATE / UPDATE / DELETE pelanggan
  $id = (int) ($_POST['id_customer'] ?? 0);
  try {
    if (($_POST['aksi'] ?? '') === 'simpan') {
      $n = trim($_POST['name_customer'] ?? '');
      $e = trim($_POST['email_customer'] ?? '');
      $hp = trim($_POST['phone'] ?? '') ?: null;
      $al = trim($_POST['address'] ?? '') ?: null;
      $pw = $_POST['password'] ?? '';
      if ($n === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || ($id === 0 && strlen($pw) < 6))
        go('admin-pelanggan.php', 'Data tidak valid: nama wajib, email harus benar, password minimal 6 karakter (pelanggan baru).', 'danger');
      if ($id > 0) {
        q('UPDATE customer SET name_customer=?, email_customer=?, phone=?, address=? WHERE id_customer=?', 'ssssi', [$n, $e, $hp, $al, $id]);
        if ($pw !== '')
          q('UPDATE customer SET password_hash=? WHERE id_customer=?', 'si', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        go('admin-pelanggan.php', "Pelanggan $n berhasil diperbarui.");
      }
      q('INSERT INTO customer (name_customer,email_customer,password_hash,phone,address) VALUES (?,?,?,?,?)', 'sssss', [$n, $e, password_hash($pw, PASSWORD_DEFAULT), $hp, $al]);
      go('admin-pelanggan.php', "Pelanggan $n berhasil ditambahkan.");
    }
    if (($_POST['aksi'] ?? '') === 'hapus') {
      q('DELETE FROM customer WHERE id_customer=?', 'i', [$id]);
      go('admin-pelanggan.php', 'Pelanggan berhasil dihapus.');
    }
  } catch (mysqli_sql_exception $e) {
    go('admin-pelanggan.php', match ($e->getCode()) { 1062 => 'Email sudah terdaftar.', 1451 => 'Pelanggan tidak bisa dihapus karena sudah memiliki pesanan.', default => 'Kesalahan database.'}, 'danger');
  }
}
$rows = q('SELECT c.*, COUNT(o.id_order) jml FROM customer c LEFT JOIN orders o USING(id_customer) GROUP BY c.id_customer ORDER BY c.name_customer');
page_top('Data Pelanggan', 'admin', 'admin-pelanggan.php'); ?>
<main class="container py-5">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="fw-bold mb-0">Data Pelanggan</h1>
    <button class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#form">+ Tambah Pelanggan</button>
  </div>
  <?php flash(); ?>
  <div class="card shadow-sm rounded-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>No. HP</th>
            <th>Alamat</th>
            <th>Pesanan</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $c): ?>
            <tr>
              <td class="fw-bold"><?= h($c['name_customer']) ?></td>
              <td><?= h($c['email_customer']) ?></td>
              <td><?= h($c['phone'] ?? '-') ?></td>
              <td class="text-muted"><?= h($c['address'] ?? '-') ?></td>
              <td><?= (int) $c['jml'] ?> pesanan</td>
              <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#form"
                  data-c="<?= h(json_encode($c)) ?>">Edit</button>
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hapus"
                  data-id="<?= $c['id_customer'] ?>" data-nama="<?= h($c['name_customer']) ?>">Hapus</button>
              </td>
            </tr>
          <?php endforeach;
          if (!$rows)
            echo '<tr><td colspan="6" class="text-center text-muted py-4">Belum ada pelanggan.</td></tr>'; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<div class="modal fade" id="form" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="fTitle">Tambah Pelanggan</h5><button type="button" class="btn-close"
          data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_customer" id="fId">
        <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="name_customer"
            id="fNama" maxlength="100" required></div>
        <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control"
            name="email_customer" id="fEmail" maxlength="100" required></div>
        <div class="mb-3"><label class="form-label">No. HP</label><input class="form-control" name="phone" id="fHp"
            maxlength="20"></div>
        <div class="mb-3"><label class="form-label">Alamat</label><textarea class="form-control" name="address"
            id="fAlamat" rows="2" maxlength="255"></textarea></div>
        <div class="mb-0"><label class="form-label">Password <small class="text-muted" id="fPwNote">(wajib, min. 6
              karakter)</small></label><input type="password" class="form-control" name="password" id="fPw"
            autocomplete="new-password"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary"
          data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="hapus" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Hapus Pelanggan</h5><button type="button" class="btn-close"
          data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_customer"
          id="hId">
        <p class="mb-0">Yakin menghapus <strong id="hNama"></strong>? Pelanggan yang sudah punya pesanan tidak bisa
          dihapus.</p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary"
          data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Ya, Hapus</button></div>
    </form>
  </div>
</div>
<?php page_end(); ?>
<script>
  const $ = id => document.getElementById(id);
  $("form").addEventListener("show.bs.modal", e => {
    const c = e.relatedTarget && e.relatedTarget.dataset.c ? JSON.parse(e.relatedTarget.dataset.c) : null;
    $("fTitle").textContent = c ? "Edit Pelanggan" : "Tambah Pelanggan"; $("fId").value = c ? c.id_customer : "";
    $("fNama").value = c ? c.name_customer : ""; $("fEmail").value = c ? c.email_customer : ""; $("fHp").value = c?.phone ?? ""; $("fAlamat").value = c?.address ?? "";
    $("fPw").value = ""; $("fPw").required = !c; $("fPwNote").textContent = c ? "(kosongkan jika tidak diganti)" : "(wajib, min. 6 karakter)";
  });
  $("hapus").addEventListener("show.bs.modal", e => {$("hId").value = e.relatedTarget.dataset.id; $("hNama").textContent = e.relatedTarget.dataset.nama;});
</script>
</body>

</html>