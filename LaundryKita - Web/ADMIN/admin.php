<?php
require_once '../lib.php'; need('admin');
$s = q("SELECT COUNT(*) total,
               SUM(status IN ('Diproses','Dicuci','Disetrika')) proses,
               SUM(status='Menunggu') menunggu,
               SUM(status='Selesai') selesai,
               (SELECT COUNT(*) FROM customer) pelanggan FROM orders")[0];
$terbaru = q("SELECT o.id_order, o.status, o.total_price, c.name_customer
              FROM orders o JOIN customer c USING(id_customer) ORDER BY o.id_order DESC LIMIT 5");
$ids = array_column($terbaru, 'id_order'); $ln = lines($ids);
page_top('Admin', 'admin', 'admin.php'); ?>
<main class="container py-5">
  <h1 class="fw-bold mb-1">Dashboard Admin</h1>
  <p class="text-muted mb-4">Halo, <?= h($_SESSION['name']) ?>.</p>
  <div class="row g-3 mb-5">
<?php foreach ([['Total Pesanan', $s['total']], ['Menunggu', $s['menunggu']], ['Sedang Diproses', $s['proses']], ['Selesai', $s['selesai']], ['Pelanggan', $s['pelanggan']]] as [$l, $n]) : ?>
    <div class="col-6 col-md"><div class="card shadow-sm rounded-4 text-center"><div class="card-body">
      <h2 class="fw-bold mb-0"><?= (int)$n ?></h2><small class="text-muted"><?= $l ?></small></div></div></div>
<?php endforeach; ?>
  </div>
  <h2 class="fw-bold mb-3">Pesanan Terbaru</h2>
  <div class="card shadow-sm rounded-4"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>ID Pesanan</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th></tr></thead><tbody>
<?php foreach ($terbaru as $o) : ?>
    <tr><td><?= kode($o['id_order']) ?></td><td><?= h($o['name_customer']) ?></td>
      <td><?= h(implode(', ', array_column($ln[$o['id_order']] ?? [], 'layanan'))) ?></td>
      <td><?= rp($o['total_price']) ?></td><td><?= badge($o['status']) ?></td></tr>
<?php endforeach; if (!$terbaru) echo '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada pesanan.</td></tr>'; ?>
  </tbody></table></div></div>
</main>
<?php page_end(); ?></body></html>
