<?php
require_once '../lib.php'; need('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {           // UPDATE status / DELETE pesanan
    $id = (int)($_POST['id_order'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'status' && in_array($_POST['status'] ?? '', STATUSES) && in_array($_POST['status_payment'] ?? '', ['Belum Bayar', 'Lunas'])) {
        q('UPDATE orders SET status=?, status_payment=? WHERE id_order=?', 'ssi', [$_POST['status'], $_POST['status_payment'], $id]);
        go('admin-pesanan.php', 'Pesanan ' . kode($id) . ' berhasil diperbarui.');
    }
    if (($_POST['aksi'] ?? '') === 'hapus') {              // order_detail ikut terhapus (ON DELETE CASCADE)
        q('DELETE FROM orders WHERE id_order=?', 'i', [$id]);
        go('admin-pesanan.php', 'Pesanan ' . kode($id) . ' berhasil dihapus.');
    }
    go('admin-pesanan.php', 'Aksi tidak valid.', 'danger');
}

$cari = trim($_GET['cari'] ?? ''); $fs = $_GET['status'] ?? '';
$rows = q("SELECT o.*, c.name_customer FROM orders o JOIN customer c USING(id_customer)
           WHERE (?='' OR o.status=?) AND (c.name_customer LIKE CONCAT('%',?,'%') OR CONCAT('LK',LPAD(o.id_order,3,'0')) LIKE CONCAT('%',?,'%'))
           ORDER BY o.id_order DESC", 'ssss', [$fs, $fs, $cari, $cari]);
$ln = lines(array_column($rows, 'id_order'));
page_top('Kelola Pesanan', 'admin', 'admin-pesanan.php'); ?>
<main class="container py-5">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="fw-bold mb-0">Kelola Pesanan</h1>
    <a href="admin-pesanan-baru.php" class="btn btn-primary px-4">+ Pesanan Baru</a>
  </div>
  <?php flash(); ?>
  <form class="row g-2 mb-3" method="get">
    <div class="col-md-6"><input class="form-control" name="cari" value="<?= h($cari) ?>" placeholder="Cari nama pelanggan atau ID (LK001)"></div>
    <div class="col-md-3"><select class="form-select" name="status"><option value="">Semua Status</option>
      <?php foreach (STATUSES as $s) echo '<option' . ($fs === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Cari</button></div>
  </form>
  <div class="card shadow-sm rounded-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Berat</th><th>Total</th><th>Status</th><th>Bayar</th><th class="text-end">Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $o) : $L = $ln[$o['id_order']] ?? [];
    $data = ['id' => $o['id_order'], 'kode' => kode($o['id_order']), 'nama' => $o['name_customer'], 'tgl' => date('d-m-Y', strtotime($o['order_date'])),
             'alamat' => $o['destination'], 'catatan' => $o['notes'] ?: '-', 'estimasi' => $o['estimated_date'] ? date('d-m-Y', strtotime($o['estimated_date'])) : '-',
             'metode' => $o['method_payment'], 'status' => $o['status'], 'bayar' => $o['status_payment'], 'total' => rp($o['total_price']), 'lines' => $L]; ?>
    <tr><td><?= kode($o['id_order']) ?></td><td><?= h($o['name_customer']) ?></td>
      <td><?= h(implode(', ', array_column($L, 'layanan'))) ?></td><td><?= kg($o['weight']) ?></td><td><?= rp($o['total_price']) ?></td>
      <td><?= badge($o['status']) ?></td><td><?= bayar($o['status_payment']) ?></td>
      <td class="text-end"><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detail" data-o="<?= h(json_encode($data)) ?>">Detail</button></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>'; ?>
  </tbody></table></div></div>
</main>

<div class="modal fade" id="detail" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title fw-bold" id="mTitle"></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="row mb-3">
      <div class="col-md-6"><p class="mb-1"><strong>Pelanggan:</strong> <span id="mNama"></span></p><p class="mb-1"><strong>Tanggal:</strong> <span id="mTgl"></span></p>
        <p class="mb-1"><strong>Estimasi selesai:</strong> <span id="mEst"></span></p></div>
      <div class="col-md-6"><p class="mb-1"><strong>Alamat:</strong> <span id="mAlamat"></span></p><p class="mb-1"><strong>Catatan:</strong> <span id="mCatatan"></span></p>
        <p class="mb-1"><strong>Pembayaran:</strong> <span id="mMetode"></span></p></div>
    </div>
    <table class="table table-sm"><thead><tr><th>Layanan</th><th>Berat</th><th>Harga/kg</th><th class="text-end">Subtotal</th></tr></thead><tbody id="mLines"></tbody>
      <tfoot><tr><th colspan="3">Total</th><th class="text-end" id="mTotal"></th></tr></tfoot></table>
    <form method="post" class="row g-2 align-items-end">
      <input type="hidden" name="aksi" value="status"><input type="hidden" name="id_order" id="fId">
      <div class="col-md-5"><label class="form-label">Status pesanan</label><select class="form-select" name="status" id="fStatus"><?php foreach (STATUSES as $s) echo "<option>$s</option>"; ?></select></div>
      <div class="col-md-4"><label class="form-label">Pembayaran</label><select class="form-select" name="status_payment" id="fBayar"><option>Belum Bayar</option><option>Lunas</option></select></div>
      <div class="col-md-3"><button class="btn btn-primary w-100">Simpan</button></div>
    </form>
  </div>
  <div class="modal-footer justify-content-between">
    <form method="post" onsubmit="return confirm('Hapus pesanan ini beserta semua item layanannya?')">
      <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_order" id="dId"><button class="btn btn-outline-danger">Hapus Pesanan</button></form>
    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
  </div>
</div></div></div>
<?php page_end(); ?>
<script>
document.getElementById("detail").addEventListener("show.bs.modal", e => {
  const o = JSON.parse(e.relatedTarget.dataset.o), $ = id => document.getElementById(id);
  $("mTitle").textContent = "Detail Pesanan " + o.kode; $("mNama").textContent = o.nama; $("mTgl").textContent = o.tgl;
  $("mEst").textContent = o.estimasi; $("mAlamat").textContent = o.alamat; $("mCatatan").textContent = o.catatan;
  $("mMetode").textContent = o.metode; $("mTotal").textContent = o.total;
  $("fId").value = $("dId").value = o.id; $("fStatus").value = o.status; $("fBayar").value = o.bayar;
  $("mLines").replaceChildren(...o.lines.map(l => { const tr = document.createElement("tr");
    [l.layanan, l.berat, l.harga, l.subtotal].forEach((v, i) => { const td = document.createElement("td"); td.textContent = v; if (i == 3) td.className = "text-end"; tr.append(td); }); return tr; }));
});
</script></body></html>
