<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['alogin'])==0){
    header('location:index.php');
    exit();
}

if(isset($_GET['email'])){
    $email = mysqli_real_escape_string($koneksidb, $_GET['email']);

    // Password baru default misal "123456"
    $new_password = md5('123456');

    $sql = "UPDATE users SET password=? WHERE email=?";
    $stmt = mysqli_prepare($koneksidb, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $new_password, $email);

    if(mysqli_stmt_execute($stmt)){
        echo "<script>alert('Password berhasil direset menjadi 123456');</script>";
        echo "<script>document.location='user.php';</script>";
    } else {
        echo "<script>alert('Gagal mereset password');</script>";
        echo "<script>document.location='user.php';</script>";
    }
}
?>