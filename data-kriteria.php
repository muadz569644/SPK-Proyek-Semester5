    <?php
session_start();
require_once 'config/database.php';

// Cek apakah sudah login
if(!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$conn = connectDB();

// PROSES UPDATE BOBOT KRITERIA
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_bobot'])) {
    foreach($_POST['bobot'] as $kriteria_id => $bobot_baru) {
        $query = "UPDATE kriteria SET bobot = :bobot WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':bobot', $bobot_baru);
        $stmt->bindParam(':id', $kriteria_id);
        $stmt->execute();
    }
    $success = "Bobot kriteria berhasil diupdate!";
}

// AMBIL DATA KRITERIA
$kriteria = $conn->query("SELECT * FROM kriteria ORDER BY id")->fetchAll();

// HITUNG TOTAL BOBOT
$total_bobot = $conn->query("SELECT SUM(bobot) as total FROM kriteria")->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kriteria - SPK Fasilitas Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-tools"></i> SPK FASILITAS KAMPUS
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Halo, <?php echo $_SESSION['admin_name']; ?>
                </span>
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col">
                <h2>📊 Data Kriteria Penilaian</h2>
                <p class="text-muted">Kelola kriteria dan bobot untuk perhitungan prioritas</p>
            </div>
        </div>

        <!-- Notifikasi -->
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Info Total Bobot -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Bobot</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Total Bobot Saat Ini:</strong> 
                            <span class="badge bg-<?php echo ($total_bobot == 1.0) ? 'success' : 'danger'; ?>">
                                <?php echo $total_bobot; ?> (<?php echo $total_bobot * 100; ?>%)
                            </span>
                        </p>
                        <small class="text-muted">
                            <?php if($total_bobot == 1.0): ?>
                                ✅ Total bobot sudah tepat 100%
                            <?php else: ?>
                                ⚠️ Total bobot harus 1.0 (100%). Saat ini <?php echo $total_bobot * 100; ?>%
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Keterangan Jenis Kriteria:</strong></p>
                        <span class="badge bg-success me-2">Benefit</span> Semakin besar semakin baik
                        <span class="badge bg-danger ms-3">Cost</span> Semakin kecil semakin baik
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Update Bobot -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-sliders-h"></i> Kelola Kriteria & Bobot</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead class="table-dark">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kriteria</th>
                                    <th>Jenis</th>
                                    <th>Deskripsi</th>
                                    <th>Bobot (%)</th>
                                    <th>Bobot (Decimal)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach($kriteria as $k): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <strong><?php echo $k['nama_kriteria']; ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $k['jenis'] == 'benefit' ? 'success' : 'danger'; ?>">
                                            <?php echo strtoupper($k['jenis']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo $k['deskripsi']; ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo $k['bobot'] * 100; ?>%</strong>
                                    </td>
                                    <td>
                                        <input type="number" 
                                               name="bobot[<?php echo $k['id']; ?>]" 
                                               value="<?php echo $k['bobot']; ?>" 
                                               step="0.01"
                                               min="0"
                                               max="1"
                                               class="form-control form-control-sm"
                                               style="width: 100px;"
                                               required>
                                        <small class="text-muted">0.01 - 1.0</small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <button type="submit" name="update_bobot" class="btn btn-success">
                            <i class="fas fa-save"></i> Update Bobot Kriteria
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Panduan Bobot -->
        <div class="card mt-4">
            <div class="card-header bg-warning">
                <h5 class="mb-0"><i class="fas fa-lightbulb"></i> Panduan Penentuan Bobot</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Kriteria yang Digunakan:</h6>
                        <ul>
                            <li><strong>Tingkat Kepentingan (40%)</strong> - Seberapa vital fasilitas untuk operasional kampus</li>
                            <li><strong>Jumlah Pengguna (30%)</strong> - Dampak terhadap banyaknya mahasiswa/dosen</li>
                            <li><strong>Biaya Perbaikan (25%)</strong> - Efisiensi anggaran (cost = semakin murah semakin baik)</li>
                            <li><strong>Kondisi Existing (5%)</strong> - Tingkat kerusakan saat ini</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Tips:</h6>
                        <ul>
                            <li>Total semua bobot harus 1.0 (100%)</li>
                            <li>Bobot tertinggi untuk kriteria paling penting</li>
                            <li>Cost criteria sudah otomatis dibalik dalam perhitungan</li>
                            <li>Simpan perubahan sebelum melakukan perhitungan</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>