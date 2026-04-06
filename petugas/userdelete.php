<?php
session_start();
include('includes/config.php');

if(strlen($_SESSION['alogin'])==0){	
    header('location:index.php');
    exit();
}

if(isset($_GET['email'])){
    
    $email = mysqli_real_escape_string($koneksidb, $_GET['email']);

    $sql = "DELETE FROM users WHERE email = ?";
    $stmt = mysqli_prepare($koneksidb, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);

    if(mysqli_stmt_execute($stmt)){
        echo "<script>alert('User berhasil dihapus');</script>";
        echo "<script>document.location='reg-users.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus user');</script>";
        echo "<script>document.location='reg-users.php';</script>";
    }
}
?>