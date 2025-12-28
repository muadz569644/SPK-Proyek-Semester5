<?php
session_start();
require_once 'config/database.php';

// Cek apakah sudah login
if(!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$conn = connectDB();

// Hitung statistik
$total_fasilitas = $conn->query("SELECT COUNT(*) as total FROM fasilitas")->fetch()['total'];
$total_dana = $conn->query("SELECT SUM(biaya_perbaikan) as total FROM fasilitas")->fetch()['total'];
$total_pengguna = $conn->query("SELECT SUM(jumlah_pengguna) as total FROM fasilitas")->fetch()['total'];

// Ambil hasil perhitungan terbaru untuk prioritas utama
$prioritas_utama = $conn->query("
    SELECT f.nama_fasilitas, h.skor_akhir, f.biaya_perbaikan 
    FROM hasil_perhitungan h 
    JOIN fasilitas f ON h.fasilitas_id = f.id 
    WHERE h.tanggal_hitung = (SELECT MAX(tanggal_hitung) FROM hasil_perhitungan)
    AND h.ranking = 1
    LIMIT 1
")->fetch();

// Ambil fasilitas dengan kondisi terburuk
$kondisi_terburuk = $conn->query("
    SELECT nama_fasilitas, kondisi_existing 
    FROM fasilitas 
    WHERE kondisi_existing >= 4 
    ORDER BY kondisi_existing DESC 
    LIMIT 3
")->fetchAll();

// Ambil fasilitas dengan biaya tertinggi
$biaya_tertinggi = $conn->query("
    SELECT nama_fasilitas, biaya_perbaikan 
    FROM fasilitas 
    ORDER BY biaya_perbaikan DESC 
    LIMIT 3
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SPK Fasilitas Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --success: #4cc9f0;
            --warning: #f72585;
            --info: #7209b7;
        }
        
        .stat-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .priority-badge {
            background: linear-gradient(45deg, #ff9a00, #ff5e00);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .menu-card {
            border-radius: 15px;
            border: none;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            height: 100%;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .menu-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 15px;
        }
        
        .progress-ring {
            width: 80px;
            height: 80px;
        }
        
        .condition-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .condition-1 { background: #28a745; color: white; }
        .condition-2 { background: #20c997; color: white; }
        .condition-3 { background: #ffc107; color: #212529; }
        .condition-4 { background: #fd7e14; color: white; }
        .condition-5 { background: #dc3545; color: white; }
    </style>
</head>
<body style="background-color: #f8f9fa;">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="fas fa-tools me-2"></i> SPK FASILITAS KAMPUS
            </a>
            <div class="navbar-nav ms-auto align-items-center">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <div class="me-2">
                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                <i class="fas fa-user text-primary"></i>
                            </div>
                        </div>
                        <div>
                            <div class="fw-bold"><?php echo $_SESSION['admin_name']; ?></div>
                            <small class="opacity-75">Administrator</small>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-home me-2"></i> Dashboard</a></li>
                        <li><a class="dropdown-item" href="data-fasilitas.php"><i class="fas fa-building me-2"></i> Data Fasilitas</a></li>
                        <li><a class="dropdown-item" href="data-kriteria.php"><i class="fas fa-sliders-h me-2"></i> Data Kriteria</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Header Welcome -->
        <div class="dashboard-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="fw-bold">Selamat Datang, <?php echo explode(' ', $_SESSION['admin_name'])[0]; ?>! 👋</h1>
                    <p class="mb-0 opacity-75">Sistem Pendukung Keputusan Prioritas Perbaikan Fasilitas Kampus</p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="priority-badge">
                        <i class="fas fa-bolt me-1"></i> SISTEM AKTIF
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistik Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card bg-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">Total Fasilitas</h6>
                                <h2 class="fw-bold text-primary"><?php echo $total_fasilitas; ?></h2>
                                <small class="text-muted">fasilitas tercatat</small>
                            </div>
                            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                <i class="fas fa-building"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card bg-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">Total Dana</h6>
                                <h2 class="fw-bold text-success">Rp <?php echo number_format($total_dana/1000000, 0, ',', '.'); ?>JT</h2>
                                <small class="text-muted">dibutuhkan</small>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10 text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card bg-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">Total Pengguna</h6>
                                <h2 class="fw-bold text-warning"><?php echo number_format($total_pengguna, 0, ',', '.'); ?></h2>
                                <small class="text-muted">orang terdampak</small>
                            </div>
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card bg-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">Prioritas Utama</h6>
                                <?php if($prioritas_utama): ?>
                                    <h2 class="fw-bold text-danger"><?php echo $prioritas_utama['nama_fasilitas']; ?></h2>
                                    <small class="text-muted">Skor: <?php echo $prioritas_utama['skor_akhir']; ?></small>
                                <?php else: ?>
                                    <h2 class="fw-bold text-muted">-</h2>
                                    <small class="text-muted">Belum ada perhitungan</small>
                                <?php endif; ?>
                            </div>
                            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                                <i class="fas fa-flag"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row g-4">
            <!-- Menu Utama -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 pb-0">
                        <h5 class="fw-bold mb-0"><i class="fas fa-rocket text-primary me-2"></i> Menu Utama Sistem</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <a href="data-fasilitas.php" class="text-decoration-none">
                                    <div class="menu-card p-4 text-center">
                                        <div class="menu-icon bg-primary bg-opacity-10 text-primary">
                                            <i class="fas fa-building"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Data Fasilitas</h5>
                                        <p class="text-muted small">Kelola data fasilitas kampus</p>
                                        <span class="badge bg-primary">CRUD</span>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4">
                                <a href="data-kriteria.php" class="text-decoration-none">
                                    <div class="menu-card p-4 text-center">
                                        <div class="menu-icon bg-info bg-opacity-10 text-info">
                                            <i class="fas fa-sliders-h"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Data Kriteria</h5>
                                        <p class="text-muted small">Atur kriteria & bobot penilaian</p>
                                        <span class="badge bg-info">Konfigurasi</span>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4">
                                <a href="hitung-prioritas.php" class="text-decoration-none">
                                    <div class="menu-card p-4 text-center">
                                        <div class="menu-icon bg-success bg-opacity-10 text-success">
                                            <i class="fas fa-calculator"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Hitung Prioritas</h5>
                                        <p class="text-muted small">Proses perhitungan metode SAW</p>
                                        <span class="badge bg-success">SAW Method</span>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4">
                                <a href="laporan.php" class="text-decoration-none">
                                    <div class="menu-card p-4 text-center">
                                        <div class="menu-icon bg-warning bg-opacity-10 text-warning">
                                            <i class="fas fa-chart-bar"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Laporan & Analisis</h5>
                                        <p class="text-muted small">Lihat hasil dan visualisasi</p>
                                        <span class="badge bg-warning">Analytics</span>
                                    </div>
                                </a>
                            </div>
                            
                            <!-- MENU YANG DIHAPUS:
                            <div class="col-md-4">
                                <a href="export-pdf-simple.php" class="text-decoration-none">
                                    <div class="menu-card p-4 text-center">
                                        <div class="menu-icon bg-danger bg-opacity-10 text-danger">
                                            <i class="fas fa-file-pdf"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Export PDF</h5>
                                        <p class="text-muted small">Download laporan PDF</p>
                                        <span class="badge bg-danger">Export</span>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4">
                                <a href="export-excel-fixed.php" class="text-decoration-none">
                                    <div class="menu-card p-4 text-center">
                                        <div class="menu-icon bg-secondary bg-opacity-10 text-secondary">
                                            <i class="fas fa-file-excel"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">Export Excel</h5>
                                        <p class="text-muted small">Download data Excel</p>
                                        <span class="badge bg-secondary">Spreadsheet</span>
                                    </div>
                                </a>
                            </div>
                            -->
                        </div>
                    </div>
                </div>

                <!-- Fasilitas dengan Kondisi Terburuk -->
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="fw-bold mb-0"><i class="fas fa-exclamation-triangle text-danger me-2"></i> Fasilitas Perlu Perhatian</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($kondisi_terburuk) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fasilitas</th>
                                            <th>Kondisi</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($kondisi_terburuk as $fasilitas): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $fasilitas['nama_fasilitas']; ?></td>
                                            <td>
                                                <span class="condition-badge condition-<?php echo $fasilitas['kondisi_existing']; ?>">
                                                    <?php echo $fasilitas['kondisi_existing']; ?>/5
                                                </span>
                                            </td>
                                            <td>
                                                <?php if($fasilitas['kondisi_existing'] >= 5): ?>
                                                    <span class="badge bg-danger">Darurat</span>
                                                <?php elseif($fasilitas['kondisi_existing'] >= 4): ?>
                                                    <span class="badge bg-warning">Kritis</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="data-fasilitas.php" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i> Periksa
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <p class="text-muted">Semua fasilitas dalam kondisi baik</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar - Quick Stats -->
            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="fw-bold mb-0"><i class="fas fa-bolt text-warning me-2"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="data-fasilitas.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-plus-circle me-2"></i> Tambah Fasilitas Baru
                            </a>
                            <a href="hitung-prioritas.php" class="btn btn-success btn-lg">
                                <i class="fas fa-calculator me-2"></i> Hitung Prioritas
                            </a>
                            <a href="laporan.php" class="btn btn-info btn-lg">
                                <i class="fas fa-chart-line me-2"></i> Lihat Laporan
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Fasilitas dengan Biaya Tertinggi -->
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="fw-bold mb-0"><i class="fas fa-money-bill-wave text-success me-2"></i> Biaya Perbaikan Tertinggi</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($biaya_tertinggi) > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach($biaya_tertinggi as $index => $fasilitas): ?>
                                <div class="list-group-item border-0 px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="fw-bold mb-1"><?php echo $fasilitas['nama_fasilitas']; ?></h6>
                                            <small class="text-muted">
                                                Rp <?php echo number_format($fasilitas['biaya_perbaikan']/1000000, 1, ',', '.'); ?> JT
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo $index == 0 ? 'danger' : ($index == 1 ? 'warning' : 'secondary'); ?>">
                                            #<?php echo $index + 1; ?>
                                        </span>
                                    </div>
                                    <div class="progress mt-2" style="height: 8px;">
                                        <div class="progress-bar bg-<?php echo $index == 0 ? 'danger' : ($index == 1 ? 'warning' : 'secondary'); ?>" 
                                             style="width: <?php echo 100 - ($index * 20); ?>%">
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">Belum ada data fasilitas</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- System Info -->
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="fw-bold mb-0"><i class="fas fa-info-circle text-info me-2"></i> Informasi Sistem</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="fas fa-calculator text-primary me-2"></i>
                                <strong>Metode:</strong> Simple Additive Weighting (SAW)
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-filter text-success me-2"></i>
                                <strong>Kriteria:</strong> 4 kriteria penilaian
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-database text-warning me-2"></i>
                                <strong>Database:</strong> MySQL
                            </li>
                            <li>
                                <i class="fas fa-code text-info me-2"></i>
                                <strong>Teknologi:</strong> PHP, Bootstrap 5
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-5 py-3 text-center text-muted border-top">
        <div class="container">
            <small>
                <i class="fas fa-tools me-1"></i> SPK Fasilitas Kampus &copy; <?php echo date('Y'); ?> | 
                Sistem Pendukung Keputusan Prioritas Perbaikan
            </small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>