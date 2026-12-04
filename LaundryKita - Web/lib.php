<?php
// lib.php - helper bersama (koneksi, session, tampilan) untuk semua halaman
require_once __DIR__ . '/CUSTOMER/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();

const STATUSES = ['Menunggu', 'Diproses', 'Dicuci', 'Disetrika', 'Selesai'];

function h($s)    { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n)   { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function kode($i) { return '#LK' . str_pad($i, 3, '0', STR_PAD_LEFT); }
function kg($n)   { return rtrim(rtrim(number_format((float)$n, 2, ',', ''), '0'), ',') . ' Kg'; }

// Jalankan query dengan prepared statement; kembalikan semua baris (array asosiatif)
function q($sql, $types = '', $params = []) {
    global $koneksi;
    $st = mysqli_prepare($koneksi, $sql);
    if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
}

function need($role) {           // proteksi halaman: harus login sebagai $role
    if (($_SESSION['role'] ?? '') !== $role) { header('Location: ../index.php'); exit; }
}
function go($page, $msg, $t = 'success') {   // redirect + pesan (Post/Redirect/Get)
    header('Location: ' . $page . '?' . http_build_query(['msg' => $msg, 't' => $t])); exit;
}
function flash() {
    $m = $_GET['msg'] ?? ''; if ($m === '') return;
    $t = (($_GET['t'] ?? '') === 'danger') ? 'danger' : 'success';
    echo '<div class="alert alert-' . $t . ' alert-dismissible fade show">' . h($m)
       . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
function badge($s) {
    $c = ['Menunggu' => 'bg-secondary', 'Diproses' => 'bg-primary', 'Dicuci' => 'bg-warning text-dark',
          'Disetrika' => 'bg-warning text-dark', 'Selesai' => 'bg-success'][$s] ?? 'bg-secondary';
    return '<span class="badge ' . $c . '">' . h($s) . '</span>';
}
function bayar($s) { return '<span class="badge ' . ($s === 'Lunas' ? 'bg-success' : 'bg-danger') . '">' . h($s) . '</span>'; }
function steps($status) {        // indikator tahapan pesanan (CSS .order-steps dari style.css)
    $i = array_search($status, STATUSES); $o = '<ol class="order-steps mt-4 mb-3">';
    foreach (STATUSES as $k => $s) {
        $c = ($status === 'Selesai' || $k < $i) ? 'done' : ($k === $i ? 'current' : '');
        $o .= '<li class="' . $c . '" data-step="' . ($k + 1) . '"' . ($k === $i ? ' aria-current="step"' : '') . '>' . $s . '</li>';
    }
    return $o . '</ol>';
}
// Ambil item layanan (order_detail) untuk daftar id_order, dikelompokkan per pesanan
function lines($ids) {
    $out = []; if (!$ids) return $out;
    $in = implode(',', array_map('intval', $ids));
    foreach (q("SELECT d.id_order, s.service_type, d.weight_kg, d.price_per_kg, d.subtotal
                FROM order_detail d JOIN service s USING(id_service) WHERE d.id_order IN ($in) ORDER BY d.id_order_detail") as $r)
        $out[$r['id_order']][] = ['layanan' => $r['service_type'], 'berat' => kg($r['weight_kg']),
                                  'harga' => rp($r['price_per_kg']), 'subtotal' => rp($r['subtotal'])];
    return $out;
}

function page_top($title, $role, $active) {
    $menu = $role === 'admin'
        ? ['admin.php' => 'Dashboard', 'admin-pesanan.php' => 'Pesanan', 'admin-pesanan-baru.php' => 'Pesanan Baru', 'admin-pelanggan.php' => 'Pelanggan']
        : ['customer.php' => 'Beranda', 'status-pesanan.php' => 'Pesanan Saya', 'profil.php' => 'Profil'];
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
       . '<title>LaundryKita - ' . h($title) . '</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
       . '<link rel="stylesheet" href="../CSS/style.css"></head><body>'
       . '<nav class="navbar navbar-expand-lg bg-white shadow-sm"><div class="container">'
       . '<a class="navbar-brand fw-bold" href="' . ($role === 'admin' ? 'admin.php' : 'customer.php') . '">LaundryKita</a>'
       . ($role === 'admin' ? '<span class="badge badge-yellow ms-2">Admin</span>' : '')
       . '<button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu" aria-label="Buka menu navigasi"><span class="navbar-toggler-icon"></span></button>'
       . '<div class="collapse navbar-collapse" id="navbarMenu"><ul class="navbar-nav ms-auto">';
    foreach ($menu as $href => $label)
        echo '<li class="nav-item"><a class="nav-link' . ($active === $href ? ' active' : '') . '" href="' . $href . '">' . $label . '</a></li>';
    echo '<li class="nav-item ms-lg-2"><a class="btn btn-outline-danger btn-sm mt-1" href="../logout.php">Keluar</a></li></ul></div></div></nav>';
}
function page_end() {
    echo '<footer class="text-center py-4 bg-white"><p class="mb-0 text-muted">© 2026 LaundryKita — Sistem Pemesanan Laundry</p></footer>'
       . '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
}
