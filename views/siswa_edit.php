<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../views/login.php");
    exit;
}

require "../config/koneksi.php";

// Ambil ID siswa dari URL
$id_siswa = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_siswa <= 0) {
    header("Location: siswa_list.php?error=invalid_id");
    exit;
}

// Ambil data siswa berdasarkan ID
$query_siswa = "SELECT siswa.*, kelas.nama_kelas 
                FROM siswa 
                LEFT JOIN kelas ON kelas.id_kelas = siswa.id_kelas 
                WHERE siswa.id_siswa = ?";
$stmt = $koneksi->prepare($query_siswa);
$stmt->bind_param('i', $id_siswa);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: siswa_list.php?error=siswa_not_found");
    exit;
}

$siswa = $result->fetch_assoc();
$stmt->close();

// Format tanggal lahir untuk input date
$tanggal_lahir_formatted = $siswa['tanggal_lahir'] ? date('Y-m-d', strtotime($siswa['tanggal_lahir'])) : '';

// Ambil data kelas untuk dropdown
$getDataKelas = mysqli_query($koneksi, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
$dataKelas = mysqli_fetch_all($getDataKelas, MYSQLI_ASSOC);

include "layouts/header.php";
include "layouts/navbar.php";
?>

<style>
    /* Modern Card Styling */
    .modern-card {
        border: none;
        border-radius: 16px;
        background: linear-gradient(135deg, #ffffff, #f8f9fa);
        box-shadow: 0 10px 30px rgba(13, 110, 253, 0.1);
        padding: 30px;
    }

    /* Section Title */
    .section-title {
        font-weight: 700;
        font-size: 1.5rem;
        color: #0d6efd;
        border-left: 5px solid #0d6efd;
        padding-left: 15px;
        margin-bottom: 1.5rem;
        position: relative;
    }

    .section-title::before {
        content: '';
        position: absolute;
        left: 0;
        bottom: -5px;
        width: 50px;
        height: 3px;
        background: linear-gradient(90deg, #0d6efd, #6ea8fe);
        border-radius: 3px;
    }

    /* Form Controls */
    .form-control,
    .form-select {
        border-radius: 10px;
        border: 1px solid #dee2e6;
        padding: 10px 15px;
        transition: all 0.3s ease;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        transform: translateY(-2px);
    }

    /* Labels */
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px;
    }

    /* Buttons */
    .btn-modern {
        padding: 12px 24px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
    }

    .btn-primary-modern {
        background: linear-gradient(135deg, #0d6efd, #6ea8fe);
        color: white;
    }

    .btn-primary-modern:hover {
        background: linear-gradient(135deg, #0b5ed7, #5c9bfe);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
    }

    .btn-secondary-modern {
        background: linear-gradient(135deg, #6c757d, #adb5bd);
        color: white;
    }

    .btn-secondary-modern:hover {
        background: linear-gradient(135deg, #5c636a, #9ca3af);
        transform: translateY(-2px);
    }

    /* Back Button */
    .back-btn {
        background: linear-gradient(135deg, #ff5fa2, #ff85c1);
        color: white;
        border-radius: 10px;
        padding: 8px 20px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
    }

    .back-btn:hover {
        background: linear-gradient(135deg, #ff4b9b, #ff70b5);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(255, 95, 162, 0.3);
    }

    /* Student Info Card */
    .info-card {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        border-radius: 12px;
        padding: 15px;
        margin-bottom: 20px;
    }

    .info-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
    }

    .info-label {
        font-weight: 600;
        color: #495057;
    }

    .info-value {
        color: #0d6efd;
        font-weight: 500;
    }

    /* Required field indicator */
    .required::after {
        content: ' *';
        color: #dc3545;
    }

    /* Form Groups */
    .form-group {
        margin-bottom: 1.5rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .modern-card {
            padding: 20px;
        }
        
        .section-title {
            font-size: 1.3rem;
        }
    }
</style>

<div class="container" style="padding-top: 90px;">
    <div class="py-4">
        
        <!-- Back Button -->
        <div class="mb-4">
            <a href="siswa_list.php" class="back-btn">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Siswa
            </a>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="modern-card">
                    
                    <!-- Student Information -->
                    <div class="info-card">
                        <div class="info-item">
                            <span class="info-label">NIS:</span>
                            <span class="info-value"><?= htmlspecialchars($siswa['nis']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Nama Siswa:</span>
                            <span class="info-value"><?= htmlspecialchars($siswa['nama_siswa']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Kelas Saat Ini:</span>
                            <span class="info-value"><?= htmlspecialchars($siswa['nama_kelas'] ?? 'Belum ditentukan') ?></span>
                        </div>
                    </div>

                    <!-- Form Title -->
                    <div class="section-title">Edit Data Siswa</div>
                    
                    <!-- Edit Form -->
                    <form action="../controllers/siswa/siswa_update.php" method="POST">
                        <!-- Hidden field untuk ID siswa -->
                        <input type="hidden" name="id_siswa" value="<?= $siswa['id_siswa'] ?>">
                        
                        <div class="row">
                            <!-- NIS -->
                            <div class="col-md-6 form-group">
                                <label class="form-label required">NIS</label>
                                <input type="text" 
                                       class="form-control" 
                                       name="nis" 
                                       value="<?= htmlspecialchars($siswa['nis']) ?>" 
                                       required
                                       placeholder="Masukkan NIS">
                                <div class="form-text">Nomor Induk Siswa (tidak boleh duplikat)</div>
                            </div>

                            <!-- Nama Lengkap -->
                            <div class="col-md-6 form-group">
                                <label class="form-label required">Nama Lengkap</label>
                                <input type="text" 
                                       class="form-control" 
                                       name="nama_siswa" 
                                       value="<?= htmlspecialchars($siswa['nama_siswa']) ?>" 
                                       required
                                       placeholder="Masukkan Nama Siswa">
                            </div>
                        </div>

                        <div class="row">
                            <!-- Jenis Kelamin -->
                            <div class="col-md-6 form-group">
                                <label class="form-label required">Jenis Kelamin</label>
                                <select class="form-select" name="jenis_kelamin" required>
                                    <option value="L" <?= ($siswa['jenis_kelamin'] == 'L' || $siswa['jenis_kelamin'] == 'Laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= ($siswa['jenis_kelamin'] == 'P' || $siswa['jenis_kelamin'] == 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            
                            <!-- Tanggal Lahir -->
                            <div class="col-md-6 form-group">
                                <label class="form-label required">Tanggal Lahir</label>
                                <input type="date" 
                                       class="form-control" 
                                       name="tanggal_lahir" 
                                       value="<?= $tanggal_lahir_formatted ?>" 
                                       required>
                            </div>
                        </div>

                        <!-- Alamat -->
                        <div class="form-group">
                            <label class="form-label required">Alamat</label>
                            <textarea class="form-control" 
                                      name="alamat" 
                                      rows="3" 
                                      placeholder="Masukkan alamat lengkap" 
                                      required><?= htmlspecialchars($siswa['alamat']) ?></textarea>
                        </div>

                        <!-- Kelas -->
                        <div class="form-group">
                            <label class="form-label required">Kelas</label>
                            <select class="form-select" name="id_kelas" required>
                                <option value="" disabled>Pilih kelas...</option>
                                <?php foreach ($dataKelas as $kelas): ?>
                                    <option value="<?= $kelas['id_kelas'] ?>" 
                                        <?= ($siswa['id_kelas'] == $kelas['id_kelas']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($kelas['nama_kelas']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-flex gap-3 mt-4">
                            <button type="submit" class="btn btn-primary-modern btn-modern flex-grow-1">
                                <i class="bi bi-check-circle me-2"></i> Simpan Perubahan
                            </button>
                            <a href="siswa_list.php" class="btn btn-secondary-modern btn-modern">
                                <i class="bi bi-x-circle me-2"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validasi form sebelum submit
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    
    form.addEventListener('submit', function(e) {
        // Validasi NIS minimal 3 karakter
        const nisInput = form.querySelector('input[name="nis"]');
        if (nisInput.value.length < 3) {
            e.preventDefault();
            alert('NIS minimal 3 karakter');
            nisInput.focus();
            return false;
        }
        
        // Validasi Nama minimal 3 karakter
        const namaInput = form.querySelector('input[name="nama_siswa"]');
        if (namaInput.value.length < 3) {
            e.preventDefault();
            alert('Nama minimal 3 karakter');
            namaInput.focus();
            return false;
        }
        
        // Validasi Tanggal Lahir (tidak boleh lebih dari hari ini)
        const tglLahirInput = form.querySelector('input[name="tanggal_lahir"]');
        const today = new Date().toISOString().split('T')[0];
        if (tglLahirInput.value > today) {
            e.preventDefault();
            alert('Tanggal lahir tidak boleh lebih dari hari ini');
            tglLahirInput.focus();
            return false;
        }
        
        return true;
    });
});
</script>

<?php include "layouts/scripts.php"; ?>
<?php include "layouts/footer.php"; ?>