<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../views/login.php");
    exit;
}

require "../config/koneksi.php";

// Ambil parameter kelas
$selected_kelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : 10;

// Ambil parameter tanggal (default hari ini)
$selected_date = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Cek apakah tanggal yang dipilih adalah hari ini
$is_today = ($selected_date == date('Y-m-d'));

// Mapping angka ke format kelas di database
$kelas_mapping = [
    10 => 'X%',
    11 => 'XI%',
    12 => 'XII%'
];

$kelas_pattern = $kelas_mapping[$selected_kelas] ?? 'X%';

// Query jumlah siswa berdasarkan kelas
$query_siswa = "SELECT COUNT(s.id_siswa) as totalSiswa 
                FROM siswa s
                INNER JOIN kelas k ON s.id_kelas = k.id_kelas 
                WHERE k.nama_kelas LIKE ?";

$stmt_siswa = $koneksi->prepare($query_siswa);
$stmt_siswa->bind_param('s', $kelas_pattern);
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
                  WHERE k.nama_kelas LIKE ?";

$stmt_absensi = $koneksi->prepare($query_absensi);
$stmt_absensi->bind_param("ss", $selected_date, $kelas_pattern);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();
$dataAbsensi = $result_absensi->fetch_assoc();

// Query untuk mendapatkan daftar tanggal yang ada absensinya (untuk dropdown)
$query_dates = "SELECT DISTINCT DATE_FORMAT(tanggal, '%Y-%m-%d') as tanggal_format,
                DATE_FORMAT(tanggal, '%d %M %Y') as tanggal_display,
                CASE WHEN tanggal = CURDATE() THEN 'Hari Ini' 
                     ELSE DATE_FORMAT(tanggal, '%d/%m/%Y') 
                END as label,
                tanggal  -- TAMBAHKAN INI
                FROM absensi a
                INNER JOIN siswa s ON a.id_siswa = s.id_siswa
                INNER JOIN kelas k ON s.id_kelas = k.id_kelas
                WHERE k.nama_kelas LIKE ?
                ORDER BY tanggal DESC
                LIMIT 10";

$stmt_dates = $koneksi->prepare($query_dates);
$stmt_dates->bind_param('s', $kelas_pattern);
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
  }

  .kelas-tab {
    padding: 10px 20px;
    border-radius: 12px;
    margin: 0 5px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
  }

  .kelas-tab:hover {
    background: rgba(255, 79, 154, 0.1);
  }

  .kelas-tab.active {
    background: linear-gradient(135deg, #ff2f92, #ff77c8);
    color: white !important;
    box-shadow: 0 4px 12px rgba(255, 47, 146, 0.3);
  }

  .date-filter-container {
    background: rgba(255,255,255,0.9);
    border-radius: 16px;
    padding: 15px;
    margin-bottom: 20px;
    box-shadow: 0 5px 15px rgba(255, 79, 154, 0.2);
  }

  .date-filter-form {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
  }

  .date-filter-form label {
    font-weight: 600;
    color: #c2185b;
    margin-bottom: 0;
  }

  .date-filter-form input[type="date"] {
    border-radius: 12px;
    border: 1px solid #ffb6d5;
    padding: 8px 12px;
    width: 200px;
  }

  .date-filter-form input[type="date"]:focus {
    border-color: #ff5fa2;
    box-shadow: 0 0 0 0.25rem rgba(255, 95, 162, 0.3);
    outline: none;
  }

  .date-history {
    background: rgba(255,255,255,0.9);
    border-radius: 16px;
    padding: 15px;
    margin-top: 20px;
    box-shadow: 0 5px 15px rgba(255, 79, 154, 0.2);
  }

  .date-history h6 {
    color: #c2185b;
    font-weight: 600;
    margin-bottom: 10px;
  }

  .date-list {
    list-style: none;
    padding: 0;
    margin: 0;
    max-height: 200px;
    overflow-y: auto;
  }

  .date-list li {
    padding: 8px 12px;
    margin-bottom: 5px;
    border-radius: 8px;
    background: #fff0f6;
    transition: all 0.3s ease;
  }

  .date-list li:hover {
    background: #ffe3f0;
    transform: translateX(5px);
  }

  .date-list a {
    text-decoration: none;
    color: #d63384;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .date-list .badge {
    background: linear-gradient(135deg, #ff2f92, #ff77c8);
    border-radius: 12px;
    padding: 3px 8px;
    font-size: 0.75rem;
  }

  .stat-card,
  .summary-card {
    border-radius: 22px;
    border: none;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(6px);
    box-shadow: 0 18px 45px rgba(255, 79, 154, 0.35);
    position: relative;
    overflow: hidden;
    transition: all 0.35s ease;
  }

  .stat-card::after,
  .summary-card::after {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 22px;
    padding: 2px;
    background: linear-gradient(135deg, #ff2f92, #ff8fd1);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
            mask-composite: exclude;
  }

  .stat-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 28px 65px rgba(255, 47, 146, 0.55);
  }

  .stat-card h6 {
    font-weight: 600;
    letter-spacing: 0.4px;
    color: #b1005d;
  }

  .stat-card h2 {
    font-size: 2.2rem;
    font-weight: 800;
    background: linear-gradient(135deg, #ff2f92, #ff77c8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .stat-icon {
    position: absolute;
    right: 18px;
    bottom: 18px;
    font-size: 3.4rem;
    opacity: 0.18;
    color: #ff2f92 !important;
  }

  .summary-card h5 {
    font-weight: 700;
    background: linear-gradient(135deg, #ff2f92, #ff77c8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .summary-card p {
    font-size: 0.95rem;
    color: #6b2c4c;
    line-height: 1.7;
  }

  .summary-card i {
    color: #ff2f92;
  }

  .btn-date-filter {
    background: linear-gradient(135deg, #ff5fa2, #ff85c1);
    border: none;
    color: white;
    border-radius: 12px;
    padding: 8px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
  }

  .btn-date-filter:hover {
    background: linear-gradient(135deg, #ff3d91, #ff6fb6);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 95, 162, 0.3);
  }

  .btn-today {
    background: linear-gradient(135deg, #36d1dc, #5b86e5);
    border: none;
    color: white;
    border-radius: 12px;
    padding: 8px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
  }

  .btn-today:hover {
    background: linear-gradient(135deg, #2aa9b2, #4a6fcc);
    transform: translateY(-2px);
  }
</style>

<div class="container" style="padding-top: 90px;">
  <div class="py-4">
    
    <!-- Tabs Kelas -->
    <div class="kelas-tabs d-flex justify-content-center mb-4">
      <a href="dashboard.php?kelas=10&tanggal=<?= $selected_date ?>" class="kelas-tab <?= $selected_kelas == 10 ? 'active' : 'text-dark' ?>">
        <i class="bi bi-1-circle me-1"></i> Kelas 10
      </a>
      <a href="dashboard.php?kelas=11&tanggal=<?= $selected_date ?>" class="kelas-tab <?= $selected_kelas == 11 ? 'active' : 'text-dark' ?>">
        <i class="bi bi-2-circle me-1"></i> Kelas 11
      </a>
      <a href="dashboard.php?kelas=12&tanggal=<?= $selected_date ?>" class="kelas-tab <?= $selected_kelas == 12 ? 'active' : 'text-dark' ?>">
        <i class="bi bi-3-circle me-1"></i> Kelas 12
      </a>
    </div>
    
    <!-- Filter Tanggal -->
    <div class="date-filter-container">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0" style="color: #d63384;">
          <i class="bi bi-mortarboard-fill me-2"></i>
          Dashboard Kelas <?= $selected_kelas ?>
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
      <h6><i class="bi bi-clock-history me-2"></i>Riwayat Absensi</h6>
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
        <a href="absensi_take.php" class="btn" style="background: linear-gradient(135deg, #ff5fa2, #ff85c1); color: white; border-radius: 12px;">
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