<?php
session_start();
include('includes/config.php');
error_reporting(0); // bisa dihapus saat debugging

if(isset($_POST['login'])) {

    // Ambil data dari form
    $email = trim($_POST['email']); // email dari input form
    $password_input = $_POST['password'];

    // Hash password sesuai database (MD5)
    $password = md5($password_input);

    // Query ke database
    $sql = "SELECT * FROM users WHERE email=? AND password=?";
    $stmt = mysqli_prepare($koneksidb, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $email, $password);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if($user) {
        // Simpan session
        $_SESSION['alogin'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Redirect berdasarkan role
        if($user['role'] == 'admin') {
            header('Location: /rental_eria/admin/dashboard.php');
            exit();
        } elseif($user['role'] == 'petugas') {
            header('Location: /rental_eria/petugas/dashboard.php');
            exit();
        } else {
            echo "<script>alert('Role user tidak dikenal!');</script>";
        }
    } else {
        echo "<script>alert('Email atau password salah!');</script>";
    }
}
?>

<!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rental Mobil | Login</title>
<link rel="stylesheet" href="css/font-awesome.min.css">
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-page bk-img" style="background-image: url(img/bg-login.webp);">
    <div class="form-content">
        <div class="container">
            <div class="row">
                <div class="col-md-6 col-md-offset-3">
                    <h1 class="text-center text-bold text-light mt-4x">Sign in</h1>
                    <div class="well row pt-2x pb-3x bk-light">
                        <div class="col-md-8 col-md-offset-2">
                            <form method="post">
                                <label class="text-uppercase text-sm">Email</label>
                                <input type="text" placeholder="Email" name="email" class="form-control mb" required>

                                <label class="text-uppercase text-sm">Password</label>
                                <input type="password" placeholder="Password" name="password" class="form-control mb" required>

                                <button class="btn btn-primary btn-block" name="login" type="submit">LOGIN</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Scripts -->
<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
</body>
</html>