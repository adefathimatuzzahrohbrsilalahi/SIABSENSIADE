<?php
session_start();
include "../../config/koneksi.php";

// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug: Cek data POST
echo "<pre>";
echo "POST Data:\n";
print_r($_POST);
echo "\nSession user_id: " . ($_SESSION['user_id'] ?? 'NOT SET');
echo "</pre>";

$tanggal = $_POST['tanggal'] ?? null;
$statusList = $_POST['status'] ?? [];
$ketList    = $_POST['keterangan'] ?? [];
$id_siswa_list = $_POST['id_siswa'] ?? [];
$id_user    = $_SESSION['user_id'] ?? null;

// Debug
echo "<p>Tanggal: $tanggal</p>";
echo "<p>Jumlah siswa: " . count($id_siswa_list) . "</p>";
echo "<p>User ID: $id_user</p>";

if (!$tanggal) {
    die("Tanggal wajib diisi");
}

if (empty($id_siswa_list)) {
    die("Tidak ada data siswa yang dikirim");
}

if (!$id_user) {
    die("User ID tidak ditemukan dalam session");
}

$successCount = 0;
$errorCount = 0;

// Gunakan loop berdasarkan index array
for ($i = 0; $i < count($id_siswa_list); $i++) {
    $id_siswa = $id_siswa_list[$i] ?? null;
    $status = $statusList[$i] ?? null;
    $keterangan = $ketList[$i] ?? '';
    
    echo "<hr>";
    echo "<p>Processing siswa #$i: ID=$id_siswa, Status=$status</p>";
    
    // Validasi id_siswa
    if (!$id_siswa || $id_siswa <= 0) {
        echo "<p style='color:orange'>Skipped: id_siswa tidak valid</p>";
        $errorCount++;
        continue;
    }
    
    // Cek apakah siswa ada di database
    $checkQuery = "SELECT id_siswa, nis, nama_siswa FROM siswa WHERE id_siswa = ?";
    $stmtCheck = $koneksi->prepare($checkQuery);
    if (!$stmtCheck) {
        die("Prepare failed: " . $koneksi->error);
    }
    
    $stmtCheck->bind_param("i", $id_siswa);
    if (!$stmtCheck->execute()) {
        die("Execute failed: " . $stmtCheck->error);
    }
    
    $checkResult = $stmtCheck->get_result();
    if ($checkResult->num_rows == 0) {
        echo "<p style='color:red'>Skipped: Siswa dengan ID $id_siswa tidak ditemukan</p>";
        $stmtCheck->close();
        $errorCount++;
        continue;
    }
    
    $siswaData = $checkResult->fetch_assoc();
    echo "<p>Found student: " . $siswaData['nama_siswa'] . " (NIS: " . $siswaData['nis'] . ")</p>";
    $stmtCheck->close();
    
    // Cek apakah sudah ada absensi untuk siswa dan tanggal ini
    $checkAbsenQuery = "SELECT id_absen FROM absensi WHERE id_siswa = ? AND tanggal = ?";
    $stmtAbsen = $koneksi->prepare($checkAbsenQuery);
    if (!$stmtAbsen) {
        die("Prepare failed: " . $koneksi->error);
    }
    
    $stmtAbsen->bind_param("is", $id_siswa, $tanggal);
    if (!$stmtAbsen->execute()) {
        die("Execute failed: " . $stmtAbsen->error);
    }
    
    $absenResult = $stmtAbsen->get_result();
    $isUpdate = ($absenResult->num_rows > 0);
    echo "<p>" . ($isUpdate ? "Data ditemukan, akan diUPDATE" : "Data tidak ditemukan, akan diINSERT") . "</p>";
    
    if ($isUpdate) {
        // Update jika sudah ada
        $query = "UPDATE absensi SET status = ?, keterangan = ?, id_user = ? 
                  WHERE id_siswa = ? AND tanggal = ?";
        $stmt = $koneksi->prepare($query);
        if (!$stmt) {
            die("Prepare failed: " . $koneksi->error);
        }
        $stmt->bind_param("ssiss", $status, $keterangan, $id_user, $id_siswa, $tanggal);
    } else {
        // Insert jika belum ada
        $query = "INSERT INTO absensi (id_siswa, tanggal, status, keterangan, id_user)
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $koneksi->prepare($query);
        if (!$stmt) {
            die("Prepare failed: " . $koneksi->error);
        }
        $stmt->bind_param("isssi", $id_siswa, $tanggal, $status, $keterangan, $id_user);
    }
    
    if (!$stmt->execute()) {
        echo "<p style='color:red'>Execute failed: " . $stmt->error . "</p>";
        $errorCount++;
    } else {
        echo "<p style='color:green'>Success!</p>";
        $successCount++;
    }
    $stmt->close();
    $stmtAbsen->close();
}

echo "<hr><h3>Summary:</h3>";
echo "<p>Success: $successCount records</p>";
echo "<p>Errors: $errorCount records</p>";

if ($successCount > 0) {
    // header("Location: ../../views/dashboard.php?success=1&count=$successCount");
    echo "<p><a href='../../views/dashboard.php'>Kembali ke Dashboard</a></p>";
} else {
    echo "<p style='color:red'>Tidak ada data yang berhasil disimpan</p>";
    echo "<p><a href='../../views/absensi_take.php'>Kembali ke Form Absensi</a></p>";
}

// header("Location: ../../views/dashboard.php?success=1");
// exit;
?>