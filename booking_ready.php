<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('includes/config.php');
include('includes/format_rupiah.php');
include('includes/library.php');

/* =======================
   CEK LOGIN
======================= */
if (strlen($_SESSION['ulogin']) == 0) {
    header("Location: index.php");
    exit;
}

/* =======================
   AMBIL DATA DARI URL
======================= */
$email   = $_SESSION['ulogin'];
$vid     = isset($_GET['vid']) ? intval($_GET['vid']) : 0;
$mulai   = $_GET['mulai'] ?? '';
$selesai = $_GET['selesai'] ?? '';
$driver  = isset($_GET['driver']) ? intval($_GET['driver']) : 0;
$pickup  = $_GET['pickup'] ?? '';

if (!$vid || !$mulai || !$selesai) {
    die("Data tidak lengkap.");
}

/* =======================
   VALIDASI TANGGAL
======================= */
$start  = new DateTime($mulai);
$finish = new DateTime($selesai);

if ($finish < $start) {
    die("Tanggal tidak valid.");
}

$durasi = $start->diff($finish)->days + 1;

/* =======================
   AMBIL BIAYA DRIVER
======================= */
$qDriver = mysqli_query($koneksidb, "SELECT detail FROM tblpages WHERE id='0'");
$rDriver = mysqli_fetch_array($qDriver);
$biayaDriverPerHari = $rDriver['detail'] ?? 0;

$drivercharges = ($driver == 1) ? $biayaDriverPerHari * $durasi : 0;

/* =======================
   AMBIL DATA MOBIL
======================= */
$stmtMobil = $koneksidb->prepare("
    SELECT mobil.*, merek.*
    FROM mobil
    JOIN merek ON merek.id_merek = mobil.id_merek
    WHERE mobil.id_mobil = ?
");
$stmtMobil->bind_param("i", $vid);
$stmtMobil->execute();
$resultMobil = $stmtMobil->get_result();
$mobil = $resultMobil->fetch_assoc();

if (!$mobil) {
    die("Mobil tidak ditemukan.");
}

$totalmobil = $mobil['harga'] * $durasi;
$totalsewa  = $totalmobil + $drivercharges;

/* =======================
   PROSES SIMPAN BOOKING
======================= */
if (isset($_POST['submit'])) {

    $fromdate = $_POST['fromdate'];
    $todate   = $_POST['todate'];
    $pickup   = $_POST['pickup'];
   $driver = isset($_POST['driver']) ? intval($_POST['driver']) : 0;
    $kode   = buatKode("booking", "TRX");
    $status = "Menunggu Pembayaran";
    $tgl    = date('Y-m-d');

    /* =======================
       CEK DOUBLE BOOKING
    ======================= */
    $cek = $koneksidb->prepare("
        SELECT * FROM cek_booking
        WHERE id_mobil = ?
        AND tgl_booking BETWEEN ? AND ?
    ");
    $cek->bind_param("iss", $vid, $fromdate, $todate);
    $cek->execute();
    $cekResult = $cek->get_result();

    if ($cekResult->num_rows > 0) {
        echo "<script>alert('Mobil sudah dibooking pada tanggal tersebut');window.history.back();</script>";
        exit;
    }

    /* =======================
       INSERT BOOKING
    ======================= */
    $stmt = $koneksidb->prepare("
        INSERT INTO booking 
        (kode_booking,id_mobil,tgl_mulai,tgl_selesai,durasi,driver,status,email,pickup,tgl_booking,total_bayar)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "sississsssi",
        $kode,
        $vid,
        $fromdate,
        $todate,
        $durasi,
        $driver,
        $status,
        $email,
        $pickup,
        $tgl,
        $totalsewa
    );

    if ($stmt->execute()) {

        /* SIMPAN KE CEK_BOOKING */
        for ($i = 0; $i < $durasi; $i++) {
            $tglhasil = date("Y-m-d", strtotime($fromdate . " +$i day"));

            $stmtCek = $koneksidb->prepare("
                INSERT INTO cek_booking 
                (kode_booking,id_mobil,tgl_booking,status)
                VALUES (?,?,?,?)
            ");
            $stmtCek->bind_param("siss", $kode, $vid, $tglhasil, $status);
            $stmtCek->execute();
        }

        echo "<script>
                alert('Mobil berhasil disewa');
                window.location.href = 'booking_detail.php?kode=$kode';
              </script>";
        exit;

    } else {
        echo "<script>alert('Terjadi kesalahan, silakan coba lagi');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Mutiara Motor Car Rental</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include('includes/header.php'); ?>

<div class="container">
    <h3 class="text-center">Detail Sewa Mobil</h3>
    <hr>

    <div class="row">
        <div class="col-md-6">
            <img src="admin/img/vehicleimages/<?php echo $mobil['image1']; ?>" class="img-responsive">
            <h4><?php echo $mobil['nama_merek']." ".$mobil['nama_mobil']; ?></h4>
            <p><?php echo format_rupiah($mobil['harga']); ?> / hari</p>
        </div>

        <div class="col-md-6">
            <form method="post">

                <input type="hidden" name="driver" value="<?php echo $driver; ?>">

                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" class="form-control" name="fromdate" value="<?php echo $mulai; ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" class="form-control" name="todate" value="<?php echo $selesai; ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Durasi</label>
                    <input type="text" class="form-control" value="<?php echo $durasi; ?> Hari" readonly>
                </div>

                <div class="form-group">
                    <label>Pickup</label>
                    <input type="text" class="form-control" name="pickup" value="<?php echo htmlspecialchars($pickup); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Total Biaya</label>
                    <input type="text" class="form-control" value="<?php echo format_rupiah($totalsewa); ?>" readonly>
                </div>

                <button type="submit" name="submit" class="btn btn-primary btn-block">
                    Sewa Mobil
                </button>

            </form>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
</body>
</html>