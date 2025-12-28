<?php
session_start();
require_once 'config/database.php';

// Cek apakah sudah login
if(!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$conn = connectDB();

// PROSES TAMBAH DATA FASILITAS
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah'])) {
    $nama_fasilitas = $_POST['nama_fasilitas'];
    $tingkat_kepentingan = $_POST['tingkat_kepentingan'];
    $jumlah_pengguna = $_POST['jumlah_pengguna'];
    $biaya_perbaikan = $_POST['biaya_perbaikan'] * 1000000; // Convert ke rupiah penuh
    $kondisi_existing = $_POST['kondisi_existing'];
    
    $query = "INSERT INTO fasilitas (nama_fasilitas, tingkat_kepentingan, jumlah_pengguna, biaya_perbaikan, kondisi_existing) 
              VALUES (:nama, :kepentingan, :pengguna, :biaya, :kondisi)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':nama', $nama_fasilitas);
    $stmt->bindParam(':kepentingan', $tingkat_kepentingan);
    $stmt->bindParam(':pengguna', $jumlah_pengguna);
    $stmt->bindParam(':biaya', $biaya_perbaikan);
    $stmt->bindParam(':kondisi', $kondisi_existing);
    
    if($stmt->execute()) {
        $success = "Data fasilitas berhasil ditambahkan!";
    } else {
        $error = "Gagal menambahkan data fasilitas!";
    }
}

// PROSES HAPUS DATA
if(isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Hapus dulu data di hasil_perhitungan yang terkait
    $query_hapus_hasil = "DELETE FROM hasil_perhitungan WHERE fasilitas_id = :id";
    $stmt_hapus_hasil = $conn->prepare($query_hapus_hasil);
    $stmt_hapus_hasil->bindParam(':id', $id);
    $stmt_hapus_hasil->execute();
    
    // Baru hapus data fasilitas
    $query = "DELETE FROM fasilitas WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    
    if($stmt->execute()) {
        $success = "Data fasilitas berhasil dihapus!";
    } else {
        $error = "Gagal menghapus data fasilitas!";
    }
}

// AMBIL SEMUA DATA FASILITAS
$fasilitas = $conn->query("SELECT * FROM fasilitas ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Fasilitas - SPK Fasilitas Kampus</title>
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
                <h2>🏢 Data Fasilitas Kampus</h2>
                <p class="text-muted">Kelola data fasilitas yang akan dinilai prioritas perbaikannya</p>
            </div>
        </div>

        <!-- Notifikasi -->
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Form Tambah Data -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Tambah Data Fasilitas Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-3">
                            <label class="form-label">Nama Fasilitas</label>
                            <input type="text" name="nama_fasilitas" class="form-control" 
                                   placeholder="Contoh: Perpustakaan, Lab Komputer" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Tingkat Kepentingan</label>
                            <select name="tingkat_kepentingan" class="form-control" required>
                                <option value="">Pilih</option>
                                <option value="1">1 (Rendah)</option>
                                <option value="2">2</option>
                                <option value="3">3 (Sedang)</option>
                                <option value="4">4</option>
                                <option value="5">5 (Tinggi)</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jumlah Pengguna</label>
                            <input type="number" name="jumlah_pengguna" class="form-control" 
                                   placeholder="Orang" min="1" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Biaya Perbaikan (Juta)</label>
                            <input type="number" name="biaya_perbaikan" class="form-control" 
                                   placeholder="Rp" min="1" step="0.1" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Kondisi Saat Ini</label>
                            <select name="kondisi_existing" class="form-control" required>
                                <option value="">Pilih</option>
                                <option value="1">1 (Baik)</option>
                                <option value="2">2</option>
                                <option value="3">3 (Cukup)</option>
                                <option value="4">4</option>
                                <option value="5">5 (Rusak)</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" name="tambah" class="btn btn-success w-100">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Data Fasilitas -->
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-list"></i> Daftar Fasilitas</h5>
            </div>
            <div class="card-body">
                <?php if(count($fasilitas) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Fasilitas</th>
                                    <th>Kepentingan</th>
                                    <th>Jumlah Pengguna</th>
                                    <th>Biaya Perbaikan</th>
                                    <th>Kondisi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach($fasilitas as $data): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <strong><?php echo $data['nama_fasilitas']; ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            if($data['tingkat_kepentingan'] >= 4) echo 'danger';
                                            elseif($data['tingkat_kepentingan'] >= 3) echo 'warning';
                                            else echo 'secondary';
                                        ?>">
                                            <?php echo $data['tingkat_kepentingan']; ?>/5
                                        </span>
                                    </td>
                                    <td>
                                        <i class="fas fa-users text-primary"></i>
                                        <?php echo $data['jumlah_pengguna']; ?> orang
                                    </td>
                                    <td>
                                        <i class="fas fa-money-bill-wave text-success"></i>
                                        Rp <?php echo number_format($data['biaya_perbaikan'], 0, ',', '.'); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            if($data['kondisi_existing'] >= 4) echo 'danger';
                                            elseif($data['kondisi_existing'] >= 3) echo 'warning';
                                            else echo 'success';
                                        ?>">
                                            <?php echo $data['kondisi_existing']; ?>/5
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?hapus=<?php echo $data['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Yakin hapus data ini?')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-building fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada data fasilitas</h5>
                        <p class="text-muted">Silakan tambah data fasilitas menggunakan form di atas</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Navigation Buttons -->
        <div class="row mt-4">
            <div class="col text-center">
                <a href="dashboard.php" class="btn btn-secondary me-2">
                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                </a>
                <a href="hitung-prioritas.php" class="btn btn-primary">
                    <i class="fas fa-calculator"></i> Hitung Prioritas Perbaikan
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>