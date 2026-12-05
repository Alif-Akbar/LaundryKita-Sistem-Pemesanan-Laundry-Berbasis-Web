<?php
require_once '../lib.php';
need('admin');
$layanan = q('SELECT id_service, service_type, price_per_kg FROM service ORDER BY id_service');
$pelanggan = q('SELECT id_customer, name_customer, address FROM customer ORDER BY name_customer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // CREATE: 1 pesanan + banyak item layanan
  $berat = array_filter(array_map('floatval', $_POST['berat'] ?? []), fn($w) => $w > 0);   // [id_service => kg]
  $idc = (int) ($_POST['id_customer'] ?? 0);
  $dest = trim($_POST['destination'] ?? '');
  $st = $_POST['status'] ?? '';
  $met = $_POST['method_payment'] ?? '';
  $pay = $_POST['status_payment'] ?? '';
  if (!$berat || !$idc || $dest === '' || !in_array($st, STATUSES) || !in_array($met, ['Tunai', 'Transfer', 'QRIS']) || !in_array($pay, ['Belum Bayar', 'Lunas']))
    go('admin-pesanan-baru.php', 'Data belum lengkap: pilih pelanggan, isi alamat, dan isi berat minimal satu layanan.', 'danger');

  mysqli_begin_transaction($koneksi);
  try {
    $harga = array_column($layanan, 'price_per_kg', 'id_service');
    $tw = 0;
    $tp = 0;
    $items = [];
    foreach ($berat as $ids => $w) {
      if (!isset($harga[$ids]))
        continue;
      $sub = (int) round($w * $harga[$ids]);
      $tw += $w;
      $tp += $sub;
      $items[] = [$ids, $w, (int) $harga[$ids], $sub];
    }
    $est = ($_POST['estimated_date'] ?? '') ?: null;
    $cat = trim($_POST['notes'] ?? '') ?: null;
    q('INSERT INTO orders (id_customer,id_admin,order_date,weight,total_price,status,destination,method_payment,status_payment,notes,estimated_date)
           VALUES (?,?,CURDATE(),?,?,?,?,?,?,?,?)', 'iidissssss', [$idc, $_SESSION['id'], $tw, $tp, $st, $dest, $met, $pay, $cat, $est]);
    $idOrder = mysqli_insert_id($koneksi);
    foreach ($items as [$ids, $w, $hg, $sub])
      q('INSERT INTO order_detail (id_order,id_service,weight_kg,price_per_kg,subtotal) VALUES (?,?,?,?,?)', 'iidii', [$idOrder, $ids, $w, $hg, $sub]);
    mysqli_commit($koneksi);
  } catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    go('admin-pesanan-baru.php', 'Gagal menyimpan: ' . $e->getMessage(), 'danger');
  }
  go('admin-pesanan.php', 'Pesanan ' . kode($idOrder) . ' berhasil dicatat (' . rp($tp) . ').');
}
page_top('Pesanan Baru', 'admin', 'admin-pesanan-baru.php'); ?>
<main class="container py-5">
  <h1 class="fw-bold mb-4">Catat Pesanan Baru</h1>
  <?php flash(); ?>
  <form method="post" class="row g-4">
    <div class="col-lg-7">
      <div class="card shadow-sm rounded-4">
        <div class="card-body p-4">
          <div class="mb-3"><label class="form-label">Pelanggan</label>
            <select class="form-select" name="id_customer" id="cust" required>
              <option value="">- pilih pelanggan -</option>
              <?php foreach ($pelanggan as $c)
                echo '<option value="' . $c['id_customer'] . '" data-alamat="' . h($c['address']) . '">' . h($c['name_customer']) . '</option>'; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">Alamat tujuan</label><textarea class="form-control"
              name="destination" id="dest" rows="2" required></textarea></div>
          <label class="form-label">Layanan &amp; berat (kosongkan / 0 jika tidak dipakai)</label>
          <?php foreach ($layanan as $l): ?>
            <div class="row g-2 align-items-center mb-2">
              <div class="col-7"><?= h($l['service_type']) ?> <small class="text-muted">-
                  <?= rp($l['price_per_kg']) ?>/kg</small></div>
              <div class="col-5">
                <div class="input-group"><input type="number" class="form-control berat"
                    name="berat[<?= $l['id_service'] ?>]" data-n="<?= h($l['service_type']) ?>"
                    data-p="<?= $l['price_per_kg'] ?>" min="0" step="0.1" placeholder="0"><span
                    class="input-group-text">Kg</span></div>
              </div>
            </div>
          <?php endforeach; ?>
          <div class="row g-3 mt-2">
            <div class="col-md-6"><label class="form-label">Estimasi selesai</label><input type="date"
                class="form-control" name="estimated_date"></div>
            <div class="col-md-6"><label class="form-label">Status awal</label><select class="form-select"
                name="status"><?php foreach (STATUSES as $s)
                  echo "<option>$s</option>"; ?></select></div>
            <div class="col-md-6"><label class="form-label">Metode bayar</label><select class="form-select"
                name="method_payment">
                <option>Tunai</option>
                <option>Transfer</option>
                <option>QRIS</option>
              </select></div>
            <div class="col-md-6"><label class="form-label">Status bayar</label><select class="form-select"
                name="status_payment">
                <option>Belum Bayar</option>
                <option>Lunas</option>
              </select></div>
            <div class="col-12"><label class="form-label">Catatan</label><textarea class="form-control" name="notes"
                rows="2" maxlength="255"></textarea></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm rounded-4">
        <div class="card-body p-4">
          <h5 class="fw-bold">Ringkasan</h5>
          <div id="ringkas" class="text-muted mb-3">Belum ada layanan dipilih.</div>
          <hr>
          <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span id="total">Rp0</span></div>
          <button class="btn btn-primary w-100 mt-4">Simpan Pesanan</button>
        </div>
      </div>
    </div>
  </form>
</main>
<?php page_end(); ?>
<script>
  const rp = n => "Rp" + n.toLocaleString("id-ID");
  document.getElementById("cust").addEventListener("change", e => document.getElementById("dest").value = e.target.selectedOptions[0].dataset.alamat || "");
  function hitung() {
    let total = 0, html = "";
    document.querySelectorAll(".berat").forEach(i => {
      const w = parseFloat(i.value) || 0; if (w > 0) {
        const s = Math.round(w * i.dataset.p); total += s;
        html += `<div class="d-flex justify-content-between"><span>${i.dataset.n} (${w} Kg)</span><span>${rp(s)}</span></div>`;
      }
    });
    document.getElementById("ringkas").innerHTML = html || "Belum ada layanan dipilih."; document.getElementById("total").textContent = rp(total);
  }
  document.querySelectorAll(".berat").forEach(i => i.addEventListener("input", hitung));
</script>
</body>

</html>