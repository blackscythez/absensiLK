<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /proyek_absensi/index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$today = date("Y-m-d");
$now = date("Y-m-d H:i:s");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['clock_in'])) {
        // --- PERUBAHAN DI SINI ---
        // Ambil tipe absen dari value tombol yang diklik ('kantor' atau 'wfh')
        $tipe_absen = mysqli_real_escape_string($conn, $_POST['clock_in']);

        $sql_check = "SELECT id FROM absences WHERE user_id = '$user_id' AND DATE(check_in) = '$today'";
        $result_check = mysqli_query($conn, $sql_check);
        if (mysqli_num_rows($result_check) == 0) {
            // Simpan tipe absen yang dipilih ke database
            $sql = "INSERT INTO absences (user_id, type, check_in) VALUES ('$user_id', '$tipe_absen', '$now')";
            mysqli_query($conn, $sql);
        }
    } 
    elseif (isset($_POST['clock_out'])) {
        $sql = "UPDATE absences SET check_out = '$now' WHERE user_id = '$user_id' AND DATE(check_in) = '$today'";
        mysqli_query($conn, $sql);
    }
}

header("Location: /proyek_absensi/dashboard.php");
exit();
?>