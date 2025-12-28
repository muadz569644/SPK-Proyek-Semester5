<?php
session_start();
require_once 'config/database.php';

// Cek apakah sudah login
if(!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$conn = connectDB();

// AMBIL DATA HASIL TERBARU
$hasil_terbaru = $conn->query("
    SELECT h.*, f.nama_fasilitas, f.jumlah_pengguna, f.biaya_perbaikan 
    FROM hasil_perhitungan h 
    JOIN fasilitas f ON h.fasilitas_id = f.id 
    WHERE h.tanggal_hitung = (SELECT MAX(tanggal_hitung) FROM hasil_perhitungan)
    ORDER BY h.ranking
")->fetchAll();

// AMBIL RIWAYAT PERHITUNGAN
$riwayat = $conn->query("
    SELECT DISTINCT tanggal_hitung 
    FROM hasil_perhitungan 
    ORDER BY tanggal_hitung DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - SPK Fasilitas Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="hitung-prioritas.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-calculator"></i> Hitung Prioritas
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
                <h2>📈 Laporan Hasil Perhitungan</h2>
                <p class="text-muted">Analisis dan visualisasi hasil prioritas perbaikan fasilitas</p>
            </div>
        </div>

        <?php if(count($hasil_terbaru) == 0): ?>
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                <h4>Belum ada hasil perhitungan!</h4>
                <p>Silakan lakukan perhitungan prioritas terlebih dahulu.</p>
                <a href="hitung-prioritas.php" class="btn btn-primary">
                    <i class="fas fa-calculator"></i> Hitung Prioritas
                </a>
            </div>
        <?php else: ?>
            <!-- Action Buttons -->
            <div class="row mb-4">
                <div class="col">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <!-- MENGHAPUS EXPORT PDF DAN EXCEL -->
                                <div class="col-md-6">
                                    <a href="hitung-prioritas.php" class="btn btn-primary w-100 mb-2">
                                        <i class="fas fa-redo"></i> Hitung Ulang
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="dashboard.php" class="btn btn-secondary w-100 mb-2">
                                        <i class="fas fa-home"></i> Kembali ke Dashboard
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Hasil -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-success">
                        <div class="card-body text-center">
                            <h4>🥇 <?php echo $hasil_terbaru[0]['nama_fasilitas']; ?></h4>
                            <p>Prioritas Utama</p>
                            <small>Skor: <?php echo $hasil_terbaru[0]['skor_akhir']; ?></small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-warning">
                        <div class="card-body text-center">
                            <h4>🥈 <?php echo $hasil_terbaru[1]['nama_fasilitas']; ?></h4>
                            <p>Prioritas Menengah</p>
                            <small>Skor: <?php echo $hasil_terbaru[1]['skor_akhir']; ?></small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <?php if(isset($hasil_terbaru[2])): ?>
                    <div class="card text-white bg-info">
                        <div class="card-body text-center">
                            <h4>🥉 <?php echo $hasil_terbaru[2]['nama_fasilitas']; ?></h4>
                            <p>Prioritas Ketiga</p>
                            <small>Skor: <?php echo $hasil_terbaru[2]['skor_akhir']; ?></small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Grafik Perbandingan Skor -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Grafik Perbandingan Skor Prioritas</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="skorChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-info-circle"></i> Informasi</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Tanggal Perhitungan:</strong><br>
                            <?php echo date('d F Y', strtotime($hasil_terbaru[0]['tanggal_hitung'])); ?></p>
                            
                            <p><strong>Total Fasilitas:</strong><br>
                            <?php echo count($hasil_terbaru); ?> fasilitas</p>
                            
                            <p><strong>Metode:</strong><br>
                            Simple Additive Weighting (SAW)</p>
                            
                            <p><strong>Kriteria:</strong><br>
                            Kepentingan (40%), Pengguna (30%), Biaya (25%), Kondisi (5%)</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Detail Hasil -->
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-table"></i> Detail Hasil Perhitungan</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th>Ranking</th>
                                    <th>Fasilitas</th>
                                    <th>Skor Akhir</th>
                                    <th>Jumlah Pengguna</th>
                                    <th>Biaya Perbaikan</th>
                                    <th>Status Prioritas</th>
                                    <th>Rekomendasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($hasil_terbaru as $hasil): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?php 
                                            if($hasil['ranking'] == 1) echo 'success';
                                            elseif($hasil['ranking'] == 2) echo 'warning';
                                            elseif($hasil['ranking'] == 3) echo 'info';
                                            else echo 'secondary';
                                        ?> fs-6">
                                            #<?php echo $hasil['ranking']; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $hasil['nama_fasilitas']; ?></strong></td>
                                    <td>
                                        <span class="badge bg-primary fs-6">
                                            <?php echo $hasil['skor_akhir']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $hasil['jumlah_pengguna']; ?> orang</td>
                                    <td>Rp <?php echo number_format($hasil['biaya_perbaikan'], 0, ',', '.'); ?></td>
                                    <td>
                                        <?php if($hasil['ranking'] == 1): ?>
                                            <span class="badge bg-success">PRIORITAS UTAMA</span>
                                        <?php elseif($hasil['ranking'] <= 3): ?>
                                            <span class="badge bg-warning">PRIORITAS MENENGAH</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">PRIORITAS RENDAH</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($hasil['ranking'] == 1): ?>
                                            <small class="text-success">
                                                <i class="fas fa-check-circle"></i> Perbaikan segera
                                            </small>
                                        <?php elseif($hasil['ranking'] <= 3): ?>
                                            <small class="text-warning">
                                                <i class="fas fa-clock"></i> Rencanakan perbaikan
                                            </small>
                                        <?php else: ?>
                                            <small class="text-muted">
                                                <i class="fas fa-pause-circle"></i> Ditunda
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Riwayat Perhitungan -->
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Riwayat Perhitungan</h5>
                </div>
                <div class="card-body">
                    <?php if(count($riwayat) > 0): ?>
                        <div class="list-group">
                            <?php foreach($riwayat as $r): ?>
                            <a href="?tanggal=<?php echo $r['tanggal_hitung']; ?>" 
                               class="list-group-item list-group-item-action">
                                <i class="fas fa-calendar me-2"></i>
                                <?php echo date('d F Y', strtotime($r['tanggal_hitung'])); ?>
                                <?php if($r['tanggal_hitung'] == $hasil_terbaru[0]['tanggal_hitung']): ?>
                                    <span class="badge bg-success float-end">Terbaru</span>
                                <?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Belum ada riwayat perhitungan.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- JavaScript untuk Chart -->
            <script>
                // Data untuk chart
                const labels = [<?php echo '"' . implode('","', array_column($hasil_terbaru, 'nama_fasilitas')) . '"'; ?>];
                const skorData = [<?php echo implode(',', array_column($hasil_terbaru, 'skor_akhir')); ?>];
                
                // Warna untuk chart
                const backgroundColors = [
                    '#28a745', '#ffc107', '#17a2b8', '#6c757d', '#343a40',
                    '#007bff', '#6610f2', '#e83e8c', '#fd7e14', '#20c997'
                ];
                
                // Buat chart
                const ctx = document.getElementById('skorChart').getContext('2d');
                const skorChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Skor Prioritas',
                            data: skorData,
                            backgroundColor: backgroundColors,
                            borderColor: backgroundColors,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 1.0,
                                title: {
                                    display: true,
                                    text: 'Skor'
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Fasilitas'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: true,
                                text: 'Perbandingan Skor Prioritas Fasilitas'
                            }
                        }
                    }
                });
            </script>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>