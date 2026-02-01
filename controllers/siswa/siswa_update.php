<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../views/login.php");
    exit;
}

require "../../config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../views/siswa_edit.php?id=" . $_POST['id_siswa'] . "&error=invalid_method");
    exit;
}

// Ambil data dari form
$id_siswa = isset($_POST['id_siswa']) ? intval($_POST['id_siswa']) : 0;
$nis = isset($_POST['nis']) ? trim($_POST['nis']) : '';
$nama_siswa = isset($_POST['nama_siswa']) ? trim($_POST['nama_siswa']) : '';
$jenis_kelamin = isset($_POST['jenis_kelamin']) ? $_POST['jenis_kelamin'] : '';
$tanggal_lahir = isset($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : '';
$alamat = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';
$id_kelas = isset($_POST['id_kelas']) ? intval($_POST['id_kelas']) : 0;

// Validasi input
if ($id_siswa <= 0) {
    header("Location: ../../views/siswa_edit.php?id=" . $id_siswa . "&error=invalid_id");
    exit;
}

if (empty($nis) || empty($nama_siswa) || empty($jenis_kelamin) || empty($tanggal_lahir) || empty($alamat) || $id_kelas <= 0) {
    header("Location: ../../views/siswa_edit.php?id=" . $id_siswa . "&error=empty_fields");
    exit;
}

// Cek apakah NIS sudah digunakan oleh siswa lain
$check_nis = "SELECT id_siswa FROM siswa WHERE nis = ? AND id_siswa != ?";
$stmt_check = $koneksi->prepare($check_nis);
$stmt_check->bind_param('si', $nis, $id_siswa);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    header("Location: ../../views/siswa_edit.php?id=" . $id_siswa . "&error=nis_exists");
    exit;
}
$stmt_check->close();

// Update data siswa
$sql = "UPDATE siswa SET 
        nis = ?,
        nama_siswa = ?,
        jenis_kelamin = ?,
        tanggal_lahir = ?,
        alamat = ?,
        id_kelas = ?
        WHERE id_siswa = ?";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param('sssssii', 
    $nis, 
    $nama_siswa, 
    $jenis_kelamin, 
    $tanggal_lahir, 
    $alamat, 
    $id_kelas,
    $id_siswa
);

if ($stmt->execute()) {
    // Success
    header("Location: ../../views/siswa_list.php?success=update");
} else {
    // Error
    header("Location: ../../views/siswa_edit.php?id=" . $id_siswa . "&error=update_failed");
}

$stmt->close();
$koneksi->close();
exit;