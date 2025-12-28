<?php
session_start();
require_once 'config/database.php';

// Cek apakah sudah login
if(!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$conn = connectDB();

// AMBIL DATA KRITERIA
$kriteria = $conn->query("SELECT * FROM kriteria")->fetchAll();

// AMBIL DATA FASILITAS
$fasilitas = $conn->query("SELECT * FROM fasilitas")->fetchAll();

// FUNGSI HITUNG SAW
function hitungSAW($fasilitas, $kriteria) {
    $hasil = [];
    
    // Cari nilai max/min untuk normalisasi
    $max_kepentingan = max(array_column($fasilitas, 'tingkat_kepentingan'));
    $max_pengguna = max(array_column($fasilitas, 'jumlah_pengguna'));
    $min_biaya = min(array_column($fasilitas, 'biaya_perbaikan'));
    $max_kondisi = max(array_column($fasilitas, 'kondisi_existing'));
    
    foreach($fasilitas as $f) {
        // Normalisasi
        $norm_kepentingan = $f['tingkat_kepentingan'] / $max_kepentingan;
        $norm_pengguna = $f['jumlah_pengguna'] / $max_pengguna;
        $norm_biaya = $min_biaya / $f['biaya_perbaikan'];
        $norm_kondisi = $f['kondisi_existing'] / $max_kondisi;
        
        // Pembobotan
        $skor_kepentingan = $norm_kepentingan * 0.40;
        $skor_pengguna = $norm_pengguna * 0.30;
        $skor_biaya = $norm_biaya * 0.25;
        $skor_kondisi = $norm_kondisi * 0.05;
        
        // Skor Akhir
        $skor_akhir = $skor_kepentingan + $skor_pengguna + $skor_biaya + $skor_kondisi;
        
        $hasil[] = [
            'id' => $f['id'],
            'nama' => $f['nama_fasilitas'],
            'skor_akhir' => round($skor_akhir, 3),
            'detail' => [
                'kepentingan' => round($skor_kepentingan, 3),
                'pengguna' => round($skor_pengguna, 3),
                'biaya' => round($skor_biaya, 3),
                'kondisi' => round($skor_kondisi, 3)
            ]
        ];
    }
    
    // Urutkan dari skor tertinggi
    usort($hasil, function($a, $b) {
        return $b['skor_akhir'] <=> $a['skor_akhir'];
    });
    
    return $hasil;
}

// PROSES HITUNG JIKA ADA DATA
$hasil_perhitungan = [];
if(count($fasilitas) > 0) {
    $hasil_perhitungan = hitungSAW($fasilitas, $kriteria);
    
    // SIMPAN HASIL KE DATABASE (opsional)
    foreach($hasil_perhitungan as $index => $hasil) {
        $ranking = $index + 1;
        $query = "INSERT INTO hasil_perhitungan (fasilitas_id, skor_akhir, ranking, tanggal_hitung) 
                  VALUES (:fasilitas_id, :skor, :ranking, CURDATE())";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':fasilitas_id', $hasil['id']);
        $stmt->bindParam(':skor', $hasil['skor_akhir']);
        $stmt->bindParam(':ranking', $ranking);
        $stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hitung Prioritas - SPK Fasilitas Kampus</title>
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
                <a href="data-fasilitas.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-building"></i> Data Fasilitas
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
                <h2>🧮 Hitung Prioritas Perbaikan</h2>
                <p class="text-muted">Sistem akan menghitung ranking prioritas menggunakan metode SAW</p>
            </div>
        </div>

        <!-- Info Kriteria -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Kriteria Penilaian</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach($kriteria as $k): ?>
                    <div class="col-md-3">
                        <div class="border p-3 rounded">
                            <h6><?php echo $k['nama_kriteria']; ?></h6>
                            <small class="text-muted">Bobot: <?php echo ($k['bobot'] * 100); ?>%</small><br>
                            <small class="text-muted">Jenis: 
                                <span class="badge bg-<?php echo $k['jenis'] == 'benefit' ? 'success' : 'danger'; ?>">
                                    <?php echo $k['jenis']; ?>
                                </span>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if(count($fasilitas) == 0): ?>
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                <h4>Belum ada data fasilitas!</h4>
                <p>Silakan tambah data fasilitas terlebih dahulu sebelum melakukan perhitungan.</p>
                <a href="data-fasilitas.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Tambah Data Fasilitas
                </a>
            </div>
        <?php else: ?>
            <!-- Hasil Perhitungan -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Hasil Perhitungan Prioritas</h5>
                </div>
                <div class="card-body">
                    <!-- Ranking -->
                    <div class="row mb-4">
                        <?php foreach($hasil_perhitungan as $index => $hasil): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card <?php echo $index == 0 ? 'border-success' : ''; ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5>
                                                <?php if($index == 0): ?>
                                                    🥇 
                                                <?php elseif($index == 1): ?>
                                                    🥈
                                                <?php elseif($index == 2): ?>
                                                    🥉
                                                <?php else: ?>
                                                    <?php echo $index + 1; ?>.
                                                <?php endif; ?>
                                                <?php echo $hasil['nama']; ?>
                                            </h5>
                                            <div class="text-success">
                                                <strong>Skor: <?php echo $hasil['skor_akhir']; ?></strong>
                                            </div>
                                            <small class="text-muted">
                                                Kepentingan: <?php echo $hasil['detail']['kepentingan']; ?> | 
                                                Pengguna: <?php echo $hasil['detail']['pengguna']; ?> | 
                                                Biaya: <?php echo $hasil['detail']['biaya']; ?> |
                                                Kondisi: <?php echo $hasil['detail']['kondisi']; ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-<?php 
                                                if($index == 0) echo 'success';
                                                elseif($index == 1) echo 'warning';
                                                elseif($index == 2) echo 'info';
                                                else echo 'secondary';
                                            ?> fs-6">
                                                Ranking <?php echo $index + 1; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Tabel Detail -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead class="table-dark">
                                <tr>
                                    <th>Ranking</th>
                                    <th>Fasilitas</th>
                                    <th>Skor Akhir</th>
                                    <th>Detail Perhitungan</th>
                                    <th>Rekomendasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($hasil_perhitungan as $index => $hasil): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?php 
                                            if($index == 0) echo 'success';
                                            elseif($index == 1) echo 'warning';
                                            elseif($index == 2) echo 'info';
                                            else echo 'secondary';
                                        ?> fs-6">
                                            #<?php echo $index + 1; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $hasil['nama']; ?></strong></td>
                                    <td>
                                        <span class="badge bg-primary fs-6">
                                            <?php echo $hasil['skor_akhir']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            Kepentingan: <?php echo $hasil['detail']['kepentingan']; ?><br>
                                            Pengguna: <?php echo $hasil['detail']['pengguna']; ?><br>
                                            Biaya: <?php echo $hasil['detail']['biaya']; ?><br>
                                            Kondisi: <?php echo $hasil['detail']['kondisi']; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if($index == 0): ?>
                                            <span class="badge bg-success">PRIORITAS UTAMA</span>
                                        <?php elseif($index < 3): ?>
                                            <span class="badge bg-warning">PRIORITAS MENENGAH</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">PRIORITAS RENDAH</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="row mt-4">
                <div class="col text-center">
                    <a href="data-fasilitas.php" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Kembali ke Data Fasilitas
                    </a>
                    <a href="laporan.php" class="btn btn-primary">
                        <i class="fas fa-file-pdf"></i> Lihat Laporan Lengkap
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>