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
    SELECT h.*, f.nama_fasilitas, f.tingkat_kepentingan, f.jumlah_pengguna, 
           f.biaya_perbaikan, f.kondisi_existing
    FROM hasil_perhitungan h 
    JOIN fasilitas f ON h.fasilitas_id = f.id 
    WHERE h.tanggal_hitung = (SELECT MAX(tanggal_hitung) FROM hasil_perhitungan)
    ORDER BY h.ranking
")->fetchAll();

// Jika belum ada data
if(count($hasil_terbaru) == 0) {
    echo "<script>alert('Belum ada hasil perhitungan!'); window.location='laporan.php';</script>";
    exit;
}

// Set header untuk PDF
header("Content-type: application/pdf");
header("Content-Disposition: attachment; filename=\"laporan_prioritas_" . date('Y-m-d') . ".pdf\"");
header("Pragma: no-cache");
header("Expires: 0");

// HTML content untuk PDF
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Prioritas Perbaikan Fasilitas</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 25px; 
            font-size: 12px; 
            color: #333;
        }
        .header { 
            text-align: center; 
            border-bottom: 3px solid #2c3e50; 
            padding-bottom: 15px; 
            margin-bottom: 25px; 
        }
        .header h1 { 
            color: #2c3e50; 
            margin: 0 0 10px 0; 
            font-size: 22px; 
            font-weight: bold;
        }
        .header p { 
            color: #7f8c8d; 
            margin: 5px 0; 
            font-size: 13px;
        }
        .summary { 
            background: #f8f9fa; 
            padding: 18px; 
            margin-bottom: 20px; 
            border-radius: 8px; 
            border: 1px solid #dee2e6; 
            font-size: 11px;
        }
        .table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px; 
            font-size: 10px;
        }
        .table th, .table td { 
            border: 1px solid #dee2e6; 
            padding: 8px; 
            text-align: left; 
        }
        .table th { 
            background-color: #34495e; 
            color: white; 
            font-weight: bold; 
            text-align: center;
        }
        .priority-1 { background-color: #d4edda; }
        .priority-2 { background-color: #fff3cd; }
        .priority-3 { background-color: #d1ecf1; }
        .footer { 
            margin-top: 25px; 
            text-align: center; 
            color: #6c757d; 
            font-size: 10px; 
            border-top: 1px solid #dee2e6; 
            padding-top: 12px; 
        }
        .badge { 
            display: inline-block;
            padding: 4px 8px; 
            border-radius: 4px; 
            color: white; 
            font-size: 9px; 
            font-weight: bold; 
            text-align: center;
            min-width: 30px;
        }
        .bg-success { background-color: #28a745; }
        .bg-warning { background-color: #ffc107; color: #212529; }
        .bg-info { background-color: #17a2b8; }
        .bg-secondary { background-color: #6c757d; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mb-2 { margin-bottom: 10px; }
        .mt-3 { margin-top: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN PRIORITAS PERBAIKAN FASILITAS KAMPUS</h1>
        <p>Sistem Penunjang Keputusan - Metode Simple Additive Weighting (SAW)</p>
        <p><strong>Tanggal:</strong> <?php echo date('d F Y'); ?></p>
    </div>

    <div class="summary">
        <h3 style="font-size: 15px; margin: 0 0 12px 0; color: #2c3e50;">📊 RINGKASAN HASIL</h3>
        <p style="margin: 6px 0;"><strong>Prioritas Utama:</strong> <?php echo $hasil_terbaru[0]['nama_fasilitas']; ?> (Skor: <?php echo $hasil_terbaru[0]['skor_akhir']; ?>)</p>
        <p style="margin: 6px 0;"><strong>Total Fasilitas:</strong> <?php echo count($hasil_terbaru); ?> fasilitas</p>
        <p style="margin: 6px 0;"><strong>Metode:</strong> Simple Additive Weighting (SAW)</p>
        <p style="margin: 6px 0;"><strong>Dibuat oleh:</strong> <?php echo htmlspecialchars($_SESSION['admin_name']); ?></p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th width="12%">Ranking</th>
                <th width="28%">Fasilitas</th>
                <th width="10%">Skor Akhir</th>
                <th width="12%">Kepentingan</th>
                <th width="15%">Jumlah Pengguna</th>
                <th width="15%">Biaya Perbaikan</th>
                <th width="8%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($hasil_terbaru as $hasil): ?>
            <?php 
                $badge_color = ($hasil['ranking'] == 1) ? 'success' : 
                              (($hasil['ranking'] == 2) ? 'warning' : 
                              (($hasil['ranking'] == 3) ? 'info' : 'secondary'));
                
                $status = ($hasil['ranking'] == 1) ? 'UTAMA' : 
                          (($hasil['ranking'] <= 3) ? 'MENENGAH' : 'RENDAH');
            ?>
            <tr class="priority-<?php echo min($hasil['ranking'], 3); ?>">
                <td class="text-center">
                    <span class="badge bg-<?php echo $badge_color; ?>">
                        #<?php echo $hasil['ranking']; ?>
                    </span>
                </td>
                <td><strong><?php echo htmlspecialchars($hasil['nama_fasilitas']); ?></strong></td>
                <td class="text-center"><?php echo $hasil['skor_akhir']; ?></td>
                <td class="text-center"><?php echo $hasil['tingkat_kepentingan']; ?>/5</td>
                <td class="text-center"><?php echo number_format($hasil['jumlah_pengguna'], 0, ',', '.'); ?> org</td>
                <td class="text-right">Rp <?php echo number_format($hasil['biaya_perbaikan'], 0, ',', '.'); ?></td>
                <td class="text-center"><strong><?php echo $status; ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        <p><strong>SPK Fasilitas Kampus</strong> &copy; <?php echo date('Y'); ?> - Sistem Pendukung Keputusan</p>
        <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?> | Halaman 1 dari 1</p>
        <p style="color: #6c757d; font-size: 9px;">Metode SAW: Normalisasi → Pembobotan → Perangkingan</p>
    </div>
</body>
</html>
<?php exit; ?>