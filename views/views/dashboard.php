<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../views/login.php");
    exit;
}

require "../config/koneksi.php";

// Ambil semua data kelas dari database
$query_kelas = "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC";
$result_kelas = mysqli_query($koneksi, $query_kelas);
$kelas_list = mysqli_fetch_all($result_kelas, MYSQLI_ASSOC);

// Ambil parameter kelas (default kelas pertama)
$selected_kelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : ($kelas_list[0]['id_kelas'] ?? 10);

// Cari nama kelas yang dipilih
$selected_kelas_name = '';
foreach ($kelas_list as $kelas) {
    if ($kelas['id_kelas'] == $selected_kelas) {
        $selected_kelas_name = $kelas['nama_kelas'];
        break;
    }
}

// Ambil parameter tanggal (default hari ini)
$selected_date = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Cek apakah tanggal yang dipilih adalah hari ini
$is_today = ($selected_date == date('Y-m-d'));

// Query jumlah siswa berdasarkan kelas
$query_siswa = "SELECT COUNT(s.id_siswa) as totalSiswa 
                FROM siswa s
                INNER JOIN kelas k ON s.id_kelas = k.id_kelas 
                WHERE k.id_kelas = ?";

$stmt_siswa = $koneksi->prepare($query_siswa);
$stmt_siswa->bind_param('i', $selected_kelas);
$stmt_siswa->execute();
$result_siswa = $stmt_siswa->get_result();
$dataSiswa = $result_siswa->fetch_assoc();

// Query absensi berdasarkan tanggal yang dipilih
$query_absensi = "SELECT 
                    COUNT(DISTINCT s.id_siswa) as total_siswa_hari_ini,
                    SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
                    SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS total_izin,
                    SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
                    SUM(CASE WHEN a.status = 'Alfa' THEN 1 ELSE 0 END) AS total_alfa
                  FROM siswa s
                  INNER JOIN kelas k ON s.id_kelas = k.id_kelas
                  LEFT JOIN absensi a ON s.id_siswa = a.id_siswa 
                    AND a.tanggal = ?
                  WHERE k.id_kelas = ?";

$stmt_absensi = $koneksi->prepare($query_absensi);
$stmt_absensi->bind_param("si", $selected_date, $selected_kelas);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();
$dataAbsensi = $result_absensi->fetch_assoc();

// Query untuk mendapatkan daftar tanggal yang ada absensinya (untuk dropdown)
// Query untuk mendapatkan daftar tanggal yang ada absensinya (untuk dropdown) - FIXED
$query_dates = "SELECT 
                DATE_FORMAT(a.tanggal, '%Y-%m-%d') as tanggal_format,
                DATE_FORMAT(a.tanggal, '%d %M %Y') as tanggal_display,
                CASE WHEN a.tanggal = CURDATE() THEN 'Hari Ini' 
                     ELSE DATE_FORMAT(a.tanggal, '%d/%m/%Y') 
                END as label,
                MAX(a.tanggal) as tanggal_order  -- Tambahkan ini untuk ORDER BY
                FROM absensi a
                INNER JOIN siswa s ON a.id_siswa = s.id_siswa
                WHERE s.id_kelas = ?
                GROUP BY DATE_FORMAT(a.tanggal, '%Y-%m-%d'), 
                         DATE_FORMAT(a.tanggal, '%d %M %Y'),
                         CASE WHEN a.tanggal = CURDATE() THEN 'Hari Ini' 
                              ELSE DATE_FORMAT(a.tanggal, '%d/%m/%Y') 
                         END
                ORDER BY tanggal_order DESC
                LIMIT 10";

$stmt_dates = $koneksi->prepare($query_dates);
$stmt_dates->bind_param('i', $selected_kelas);
$stmt_dates->execute();
$result_dates = $stmt_dates->get_result();
$date_list = $result_dates->fetch_all(MYSQLI_ASSOC);

// Query data guru
$query_guru = "SELECT COUNT(id) as totalGuru FROM users WHERE role='guru'";
$result_guru = mysqli_query($koneksi, $query_guru);
$dataGuru = mysqli_fetch_assoc($result_guru);

// Data siswa
$totalSiswa = $dataSiswa['totalSiswa'] ?? 0;

// Data absensi berdasarkan tanggal yang dipilih
$total_siswa_hari_ini = $dataAbsensi['total_siswa_hari_ini'] ?? 0;
$hadir = $dataAbsensi['total_hadir'] ?? 0;
$izin  = $dataAbsensi['total_izin'] ?? 0;
$sakit = $dataAbsensi['total_sakit'] ?? 0;
$alfa  = $dataAbsensi['total_alfa'] ?? 0;

// Data guru
$totalGuru = $dataGuru['totalGuru'] ?? 0;

// Format tanggal untuk display
$display_date = $is_today ? "Hari Ini (" . date('d/m/Y') . ")" : date('d/m/Y', strtotime($selected_date));

// Ringkasan
if ($total_siswa_hari_ini == 0) {
    if ($is_today) {
        $ringkasan = "Belum ada absensi yang tercatat hari ini.";
    } else {
        $ringkasan = "Tidak ada absensi yang tercatat pada tanggal " . date('d/m/Y', strtotime($selected_date)) . ".";
    }
} else {
    $persentase_hadir = $totalSiswa > 0 ? round(($hadir / $totalSiswa) * 100, 1) : 0;
    $ringkasan = "Pada tanggal " . ($is_today ? "hari ini" : date('d/m/Y', strtotime($selected_date))) . 
                 " dari {$totalSiswa} siswa: {$hadir} hadir ({$persentase_hadir}%), {$izin} izin, {$sakit} sakit, dan {$alfa} alfa.";
}

include "layouts/header.php";
include "layouts/navbar.php";
?>

<style>
  body {
    background: linear-gradient(135deg, #ff4f9a, #ff8ccf, #ffd1e8);
    min-height: 100vh;
  }

  .kelas-tabs {
    background: rgba(255,255,255,0.9);
    border-radius: 16px;
    padding: 10px;
    margin-bottom: 20px;
    box-shadow: 0 5px 15px rgba(255, 79, 154, 0.2);
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
  }

  .kelas-tab {
    padding: 10px 20px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 120px;
    text-align: center;
  }

  .kelas-tab:hover {
    background: rgba(255, 79, 154, 0.1);
    transform: translateY(-2px);
  }

  .kelas-tab.active {
    background: linear-gradient(135deg, #ff2f92, #ff77c8);
    color: white !important;
    box-shadow: 0 4px 12px rgba(255, 47, 146, 0.3);
  }

  .kelas-tab.inactive {
    color: #6c757d;
    background: rgba(255,255,255,0.7);
  }

  .kelas-icon {
    font-size: 1.2rem;
    margin-right: 8px;
  }

  /* ... (style lainnya tetap sama) ... */
</style>

<div class="container" style="padding-top: 90px;">
  <div class="py-4">
    
    <!-- Tabs Kelas (Dynamic dari Database) -->
    <div class="kelas-tabs mb-4">
      <?php if (empty($kelas_list)): ?>
        <div class="alert alert-warning w-100 text-center">
          <i class="bi bi-exclamation-triangle me-2"></i>
          Tidak ada data kelas. Silakan tambah kelas terlebih dahulu.
        </div>
      <?php else: ?>
        <?php foreach ($kelas_list as $kelas): 
          $is_active = ($kelas['id_kelas'] == $selected_kelas);
          // Ekstrak angka dari nama kelas untuk icon
          preg_match('/(\d+)/', $kelas['nama_kelas'], $matches);
          $kelas_number = $matches[1] ?? '0';
        ?>
          <a href="dashboard.php?kelas=<?= $kelas['id_kelas'] ?>&tanggal=<?= $selected_date ?>" 
             class="kelas-tab <?= $is_active ? 'active' : 'inactive' ?>"
             title="<?= htmlspecialchars($kelas['nama_kelas']) ?>">
            <i class="bi bi-<?= $kelas_number ?>-circle kelas-icon"></i>
            <span><?= htmlspecialchars($kelas['nama_kelas']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    
    <!-- Filter Tanggal -->
    <div class="date-filter-container">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0" style="color: #d63384;">
          <i class="bi bi-mortarboard-fill me-2"></i>
          Dashboard <?= $selected_kelas_name ? htmlspecialchars($selected_kelas_name) : 'Kelas' ?>
        </h2>
        <span class="badge bg-primary" style="background: linear-gradient(135deg, #ff2f92, #ff77c8);">
          <i class="bi bi-calendar3 me-1"></i> <?= $display_date ?>
        </span>
      </div>
      
      <form method="GET" action="" class="date-filter-form">
        <input type="hidden" name="kelas" value="<?= $selected_kelas ?>">
        
        <label for="tanggal">Pilih Tanggal:</label>
        <input type="date" 
               name="tanggal" 
               id="tanggal" 
               value="<?= $selected_date ?>" 
               max="<?= date('Y-m-d') ?>"
               required>
        
        <button type="submit" class="btn btn-date-filter">
          <i class="bi bi-search me-1"></i> Filter
        </button>
        
        <?php if (!$is_today): ?>
          <a href="dashboard.php?kelas=<?= $selected_kelas ?>&tanggal=<?= date('Y-m-d') ?>" 
             class="btn btn-today">
            <i class="bi bi-arrow-clockwise me-1"></i> Hari Ini
          </a>
        <?php endif; ?>
      </form>
    </div>
    
    <!-- Statistik Cards -->
    <div class="row g-4">
      <div class="col-md-4">
        <div class="stat-card bg-white p-4 h-100">
          <h6 class="text-muted">Jumlah Siswa</h6>
          <h2 class="fw-bold"><?= $totalSiswa ?></h2>
          <i class="bi bi-people-fill text-primary stat-icon"></i>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card bg-white p-4 h-100">
          <h6 class="text-muted">
            <?= $is_today ? 'Absensi Hari Ini' : 'Absensi Tanggal ' . date('d/m/Y', strtotime($selected_date)) ?>
          </h6>
          <h2 class="fw-bold text-success">Hadir: <?= $hadir ?></h2>
          <small class="mt-1 d-block text-secondary">
            Izin: <?= $izin ?> • Sakit: <?= $sakit ?> • Alpha: <?= $alfa ?>
          </small>
          <i class="bi bi-calendar-check stat-icon text-primary"></i>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card bg-white p-4 h-100">
          <h6 class="text-muted">Pengguna Aktif</h6>
          <h2 class="fw-bold"><?= $totalGuru ?> Guru</h2>
          <i class="bi bi-person-badge-fill stat-icon text-primary"></i>
        </div>
      </div>
    </div>
    
    <!-- Riwayat Tanggal -->
    <?php if (!empty($date_list)): ?>
    <div class="date-history">
      <h6><i class="bi bi-clock-history me-2"></i>Riwayat Absensi <?= $selected_kelas_name ? ' - ' . htmlspecialchars($selected_kelas_name) : '' ?></h6>
      <ul class="date-list">
        <?php foreach ($date_list as $date_item): 
          $is_selected = ($date_item['tanggal_format'] == $selected_date);
        ?>
        <li style="<?= $is_selected ? 'background: #ffe3f0; border-left: 4px solid #ff2f92;' : '' ?>">
          <a href="dashboard.php?kelas=<?= $selected_kelas ?>&tanggal=<?= $date_item['tanggal_format'] ?>">
            <span>
              <i class="bi bi-calendar3 me-2"></i>
              <?= $date_item['label'] ?>
            </span>
            <?php if ($date_item['tanggal_format'] == date('Y-m-d')): ?>
              <span class="badge">Hari Ini</span>
            <?php endif; ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <!-- Summary Card -->
    <div class="summary-card bg-white p-4 mt-4">
      <h5 class="fw-bold">
        <i class="bi bi-clock-history me-1"></i>Ringkasan
      </h5>
      <p class="mt-2 mb-0">
        <?= $ringkasan ?>
        <br>
        <?php if ($hadir > 0): ?>
          <span class="text-success">
            <i class="bi bi-check-circle-fill me-1"></i>
            Absensi tanggal <?= $is_today ? 'hari ini' : date('d/m/Y', strtotime($selected_date)) ?> telah dicatat
          </span>
        <?php else: ?>
          <span class="text-warning">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <?= $is_today ? 'Belum ada absensi hari ini' : 'Tidak ada absensi pada tanggal ini' ?>
          </span>
        <?php endif; ?>
      </p>
      
      <?php if ($hadir == 0 && $is_today): ?>
      <div class="mt-3">
        <a href="absensi_take.php?kelas=<?= $selected_kelas ?>" class="btn" style="background: linear-gradient(135deg, #ff5fa2, #ff85c1); color: white; border-radius: 12px;">
          <i class="bi bi-plus-circle me-1"></i> Input Absensi Hari Ini
        </a>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<script>
// Set max date to today
document.addEventListener('DOMContentLoaded', function() {
    var today = new Date().toISOString().split('T')[0];
    document.getElementById("tanggal").setAttribute('max', today);
    
    // Auto-submit ketika tanggal berubah (opsional)
    document.getElementById("tanggal").addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php include "layouts/scripts.php"; ?>
<?php include "layouts/footer.php"; ?>