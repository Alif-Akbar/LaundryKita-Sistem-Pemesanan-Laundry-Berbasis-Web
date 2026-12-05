<?php
// index.php - login (admin / customer) memakai tabel admin & customer
session_start();
require_once __DIR__ . '/CUSTOMER/koneksi.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
    foreach ([['admin', 'admin', 'ADMIN/admin.php'], ['customer', 'customer', 'CUSTOMER/customer.php']] as [$tbl, $role, $to]) {
        $st = mysqli_prepare($koneksi, "SELECT id_$tbl, name_$tbl, password_hash FROM $tbl WHERE email_$tbl = ?");
        mysqli_stmt_bind_param($st, 's', $email); mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $id, $name, $hash);
        if (mysqli_stmt_fetch($st) && password_verify($pass, $hash)) {
            session_regenerate_id(true);
            $_SESSION = ['role' => $role, 'id' => $id, 'name' => $name];
            header('Location: ' . $to); exit;
        }
        mysqli_stmt_close($st);
    }
    $error = 'Email atau password tidak valid.';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - LaundryKita</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="CSS/style.css">
</head>

<body>

    <div class="container">

        <div class="row justify-content-center align-items-center min-vh-100">

            <div class="col-md-5">

                <div class="card border-0 shadow-lg rounded-4">

                    <div class="card-body p-5">

                        <!-- LOGO -->
                        <div class="text-center mb-4">

                            <div class="display-3" role="img" aria-label="Keranjang laundry">
                                🧺
                            </div>

                            <h2 class="fw-bold mt-2">
                                LaundryKita
                            </h2>

                            <p class="text-muted">
                                Sistem Pemesanan Laundry
                            </p>

                        </div>


                        <!-- FORM LOGIN -->
                        <form method="post" action="index.php">

                            <div class="mb-3">

                                <label class="form-label fw-semibold" for="email">
                                    Email
                                </label>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    placeholder="Masukkan email"
                                    required>

                            </div>


                            <div class="mb-3">

                                <label class="form-label fw-semibold" for="password">
                                    Password
                                </label>

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    placeholder="Masukkan password"
                                    required>

                            </div>


                            <div
                                id="errorMessage"
                                class="alert alert-danger <?= $error ? '' : 'd-none' ?>"
                                role="alert">
                                <?= htmlspecialchars($error) ?>
                            </div>


                            <button
                                type="submit"
                                class="btn btn-primary w-100 rounded-3 py-2">

                                Login

                            </button>

                        </form>


                        <!-- INFO AKUN DEMO -->
                        <!-- <div class="mt-4 p-3 rounded-3"
                            style="background-color: #fff8df;">

                            <p class="fw-bold mb-2">
                                🔑 Akun Demo
                            </p>

                            <small class="d-block">
                                <strong>Admin:</strong>
                                admin@laundrykita.com
                            </small>

                            <small class="d-block">
                                Password:
                                admin123
                            </small>

                            <hr>

                            <small class="d-block">
                                <strong>Customer:</strong>
                                Gunakan email apa saja
                            </small>

                            <small class="d-block">
                                Password:
                                bebas
                            </small> -->

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- LOGIN JAVASCRIPT -->
    

</body>

</html>