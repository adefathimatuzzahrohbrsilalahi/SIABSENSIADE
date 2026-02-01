<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: ../views/login.php");
  exit;
}

require "../config/koneksi.php";

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q !== '') {
  $sql = "SELECT siswa.id_siswa, siswa.nis, siswa.nama_siswa, siswa.jenis_kelamin, 
                 siswa.tanggal_lahir, siswa.alamat, kelas.nama_kelas
          FROM siswa
          INNER JOIN kelas ON kelas.id_kelas = siswa.id_kelas
          WHERE siswa.nis LIKE ? OR siswa.nama_siswa LIKE ?
          ORDER BY siswa.nama_siswa ASC";
  $stmt = $koneksi->prepare($sql);
  $like = '%' . $q . '%';
  $stmt->bind_param('ss', $like, $like);
  $stmt->execute();
  $result = $stmt->get_result();
  $dataSiswa = $result->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
} else {
  $getDataSiswa = mysqli_query($koneksi, "
    SELECT siswa.id_siswa, siswa.nis, siswa.nama_siswa, siswa.jenis_kelamin, 
           siswa.tanggal_lahir, siswa.alamat, kelas.nama_kelas
    FROM siswa
    INNER JOIN kelas ON kelas.id_kelas = siswa.id_kelas
    ORDER BY siswa.nama_siswa ASC
  ");
  $dataSiswa = mysqli_fetch_all($getDataSiswa, MYSQLI_ASSOC);
}

// Handle delete request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Cek apakah siswa ada sebelum dihapus
    $check_query = "SELECT id_siswa FROM siswa WHERE id_siswa = ?";
    $check_stmt = $koneksi->prepare($check_query);
    $check_stmt->bind_param('i', $delete_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Delete siswa
        $delete_query = "DELETE FROM siswa WHERE id_siswa = ?";
        $delete_stmt = $koneksi->prepare($delete_query);
        $delete_stmt->bind_param('i', $delete_id);
        
        if ($delete_stmt->execute()) {
            $success_message = "Data siswa berhasil dihapus.";
            // Refresh halaman untuk menampilkan data terbaru
            header("Location: siswa_list.php?success=delete");
            exit;
        } else {
            $error_message = "Gagal menghapus data siswa.";
        }
        $delete_stmt->close();
    } else {
        $error_message = "Siswa tidak ditemukan.";
    }
    $check_stmt->close();
}

// Tampilkan pesan sukses
if (isset($_GET['success']) && $_GET['success'] == 'delete') {
    $success_message = "Data siswa berhasil dihapus.";
}

include "layouts/header.php";
include "layouts/navbar.php";
?>

<style>
  /* ===== BACKGROUND ===== */
  body {
    background: linear-gradient(135deg, #fff0f6, #ffe4ef);
  }

  /* ===== CARD ===== */
  .card-modern {
    border: none;
    border-radius: 24px;
    padding: 28px;
    background: #ffffff;
    box-shadow: 0 15px 35px rgba(255, 105, 180, 0.18);
  }

  /* ===== TITLE ===== */
  h4 {
    color: #d63384;
    letter-spacing: 0.3px;
  }

  /* ===== TABLE ===== */
  .table-modern {
    border-radius: 16px;
    overflow: hidden;
  }

  .table-modern thead th {
    background: linear-gradient(135deg, #ff5fa2, #ff85c1);
    color: #fff;
    border: none;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
  }

  .table-modern tbody tr {
    vertical-align: middle;
    transition: 0.2s ease;
  }

  .table-modern tbody tr:hover {
    background-color: #fff0f6 !important;
  }

  .table-striped>tbody>tr:nth-of-type(odd) {
    background-color: #fff7fb;
  }

  /* ===== BUTTON ===== */
  .btn-modern {
    border-radius: 14px;
    padding: 8px 18px;
    background: linear-gradient(135deg, #ff5fa2, #ff85c1);
    border: none;
    color: white;
    font-weight: 500;
    box-shadow: 0 6px 14px rgba(255, 95, 162, 0.35);
  }

  .btn-modern:hover {
    background: linear-gradient(135deg, #ff85c1, #ff5fa2);
    color: white;
    transform: translateY(-1px);
  }

  /* ===== FORM ===== */
  .form-control {
    border-radius: 14px;
    border: 1px solid #ffb6d5;
  }

  .form-control:focus {
    border-color: #ff5fa2;
    box-shadow: 0 0 0 0.18rem rgba(255, 95, 162, 0.25);
  }

  .btn-outline-secondary {
    border-radius: 14px;
    border-color: #ff85c1;
    color: #ff5fa2;
  }

  .btn-outline-secondary:hover {
    background-color: #ff5fa2;
    color: #fff;
  }

  /* ===== ACTION BUTTONS ===== */
  .btn-action {
    padding: 5px 12px;
    border-radius: 10px;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s ease;
  }

  .btn-edit {
    background: linear-gradient(135deg, #36d1dc, #5b86e5);
    color: white;
    border: none;
  }

  .btn-edit:hover {
    background: linear-gradient(135deg, #2aa9b2, #4a6fcc);
    color: white;
    transform: translateY(-2px);
  }

  .btn-delete {
    background: linear-gradient(135deg, #ff416c, #ff4b2b);
    color: white;
    border: none;
  }

  .btn-delete:hover {
    background: linear-gradient(135deg, #e63e5c, #e64528);
    color: white;
    transform: translateY(-2px);
  }

  .action-buttons {
    display: flex;
    gap: 8px;
  }

  /* ===== ALERT MESSAGES ===== */
  .alert-success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    border: none;
    border-radius: 12px;
    color: #155724;
    border-left: 4px solid #28a745;
  }

  .alert-danger {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    border: none;
    border-radius: 12px;
    color: #721c24;
    border-left: 4px solid #dc3545;
  }

  /* Modal confirmation */
  .modal-confirm {
    border-radius: 16px;
    border: none;
  }

  .modal-confirm .modal-header {
    background: linear-gradient(135deg, #ff5fa2, #ff85c1);
    color: white;
    border-radius: 16px 16px 0 0;
    border: none;
  }

  .modal-confirm .modal-body {
    padding: 25px;
  }

  .modal-confirm .modal-footer {
    border: none;
    padding: 15px 25px;
  }

  .btn-confirm-delete {
    background: linear-gradient(135deg, #ff416c, #ff4b2b);
    border: none;
    color: white;
    border-radius: 12px;
    padding: 8px 20px;
  }

  .btn-confirm-delete:hover {
    background: linear-gradient(135deg, #e63e5c, #e64528);
  }

  .btn-cancel {
    background: linear-gradient(135deg, #6c757d, #495057);
    border: none;
    color: white;
    border-radius: 12px;
    padding: 8px 20px;
  }

  .btn-cancel:hover {
    background: linear-gradient(135deg, #5a6268, #343a40);
  }
</style>

<div class="container" style="padding-top: 90px;">
  <div class="py-4">
    
    <!-- Alert Messages -->
    <?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i>
      <?php echo $success_message; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      <?php echo $error_message; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="card-modern">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">Daftar Siswa</h4>
        <a class="btn btn-modern" href="siswa_add.php">
          <i class="bi bi-plus-circle me-1"></i> Tambah Siswa
        </a>
      </div>

      <div class="row mb-3">
        <div class="col-md-4">
          <form method="get" action="">
            <div class="input-group">
              <input type="text" name="q" class="form-control"
                     placeholder="Cari nama atau NIS..."
                     value="<?php echo htmlspecialchars($q); ?>">
              <button class="btn btn-outline-secondary" type="submit">Cari</button>
              <?php if ($q !== ''): ?>
                <a class="btn btn-outline-secondary"
                   href="<?php echo basename($_SERVER['PHP_SELF']); ?>">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-modern table-striped align-middle">
          <thead>
            <tr>
              <th style="width:100px;">NIS</th>
              <th>Nama</th>
              <th style="width:80px;">JK</th>
              <th style="width:100px;">Tgl Lahir</th>
              <th>Alamat</th>
              <th style="width:100px;">Kelas</th>
              <th style="width:120px;">Aksi</th>
            </tr>
          </thead>
         <tbody>
            <?php if (count($dataSiswa) === 0): ?>
              <tr>
                <td colspan="7" class="text-center py-4">
                  <i class="bi bi-people display-4 text-muted mb-3 d-block"></i>
                  <span class="text-muted">Tidak ada data siswa.</span>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($dataSiswa as $row): 
                // Format tanggal lahir
                $tgl_lahir = $row['tanggal_lahir'] ? date('d/m/Y', strtotime($row['tanggal_lahir'])) : '-';
              ?>
              <tr>
                <td><?= htmlspecialchars($row['nis']); ?></td>
                <td><?= htmlspecialchars($row['nama_siswa']); ?></td>
                <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                <td><?= $tgl_lahir; ?></td>
                <td>
                  <?php 
                    $alamat = $row['alamat'] ?? '-';
                    if (strlen($alamat) > 30) {
                      echo htmlspecialchars(substr($alamat, 0, 30)) . '...';
                    } else {
                      echo htmlspecialchars($alamat);
                    }
                  ?>
                </td>
                <td><?= htmlspecialchars($row['nama_kelas']); ?></td>
                <td>
                  <div class="action-buttons">
                    <!-- Edit Button (optional - uncomment jika diperlukan) -->
                    <!-- 
                    <a href="siswa_edit.php?id=<?= $row['id_siswa'] ?>" 
                      class="btn btn-action btn-edit" 
                      title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    -->
                    
                    <!-- Delete Button with confirmation modal -->
                    <button type="button" 
                            class="btn btn-action btn-delete" 
                            data-bs-toggle="modal" 
                            data-bs-target="#deleteModal<?= $row['id_siswa'] ?>"
                            title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
              
              <!-- Delete Confirmation Modal - Pindah di luar row tapi tetap di dalam foreach -->
              <div class="modal fade" id="deleteModal<?= $row['id_siswa'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-confirm">
                  <div class="modal-content">
                    <div class="modal-header">
                      <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        Konfirmasi Hapus
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                      <div class="text-center mb-3">
                        <i class="bi bi-trash text-danger display-4"></i>
                      </div>
                      <p class="text-center">
                        Apakah Anda yakin ingin menghapus data siswa ini?
                      </p>
                      <div class="alert alert-warning text-center">
                        <strong><?= htmlspecialchars($row['nama_siswa']) ?></strong><br>
                        NIS: <?= htmlspecialchars($row['nis']) ?><br>
                        Kelas: <?= htmlspecialchars($row['nama_kelas']) ?>
                      </div>
                      <p class="text-center text-muted small">
                        <i class="bi bi-info-circle me-1"></i>
                        Data yang sudah dihapus tidak dapat dikembalikan.
                      </p>
                    </div>
                    <div class="modal-footer justify-content-center">
                      <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Batal
                      </button>
                      <a href="?delete_id=<?= $row['id_siswa'] ?>&q=<?= urlencode($q) ?>" 
                        class="btn btn-confirm-delete">
                        <i class="bi bi-check-circle me-1"></i> Ya, Hapus
                      </a>
                    </div>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include "layouts/scripts.php"; ?>
<?php include "layouts/footer.php"; ?>