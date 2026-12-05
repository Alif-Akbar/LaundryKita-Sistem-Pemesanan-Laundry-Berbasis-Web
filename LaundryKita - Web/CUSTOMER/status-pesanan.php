<?php
require_once '../lib.php'; need('customer');
$rows = q('SELECT * FROM orders WHERE id_customer=? ORDER BY id_order DESC', 'i', [$_SESSION['id']]);
$ln = lines(array_column($rows, 'id_order'));
page_top('Pesanan Saya', 'customer', 'status-pesanan.php'); ?>
<main class="container py-5">
  <h1 class="fw-bold mb-4">Pesanan Saya</h1>
<?php foreach ($rows as $o) : ?>
  <div class="card shadow-sm rounded-4 mb-4"><div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
      <div><h5 class="fw-bold mb-1">Pesanan <?= kode($o['id_order']) ?></h5><small class="text-muted"><?= date('d-m-Y', strtotime($o['order_date'])) ?></small></div>
      <div><?= badge($o['status']) ?> <?= bayar($o['status_payment']) ?></div>
    </div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-2">
      <thead><tr><th>Layanan</th><th>Berat</th><th>Harga/kg</th><th class="text-end">Subtotal</th></tr></thead><tbody>
<?php foreach ($ln[$o['id_order']] ?? [] as $l) : ?>
      <tr><td><?= h($l['layanan']) ?></td><td><?= $l['berat'] ?></td><td><?= $l['harga'] ?></td><td class="text-end"><?= $l['subtotal'] ?></td></tr>
<?php endforeach; ?>
      </tbody><tfoot><tr><th colspan="3">Total (<?= kg($o['weight']) ?>)</th><th class="text-end"><?= rp($o['total_price']) ?></th></tr></tfoot></table></div>
    <?php if ($o['status'] !== 'Selesai') echo steps($o['status']); ?>
    <p class="text-muted small mb-0">Alamat: <?= h($o['destination']) ?> · Pembayaran: <?= h($o['method_payment']) ?>
      <?php if ($o['estimated_date'] && $o['status'] !== 'Selesai') echo '· Estimasi selesai: ' . date('d-m-Y', strtotime($o['estimated_date'])); ?></p>
  </div></div>
<?php endforeach; if (!$rows) echo '<div class="card shadow-sm rounded-4"><div class="card-body p-4 text-center text-muted">Belum ada pesanan.</div></div>'; ?>
</main>
<?php page_end(); ?></body></html>
