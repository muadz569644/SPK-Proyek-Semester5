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
            margin: 20px; 
            font-size: 12px; 
        }
        .header { 
            text-align: center; 
            border-bottom: 2px solid #333; 
            padding-bottom: 10px; 
            margin-bottom: 20px; 
        }
        .header h1 { 
            color: #2c3e50; 
            margin: 0; 
            font-size: 18px; 
        }
        .header p { 
            color: #7f8c8d; 
            margin: 5px 0; 
        }
        .summary { 
            background: #f8f9fa; 
            padding: 15px; 
            margin-bottom: 15px; 
            border-radius: 5px; 
            border: 1px solid #ddd; 
            font-size: 11px;
        }
        .table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
            font-size: 10px;
        }
        .table th, .table td { 
            border: 1px solid #ddd; 
            padding: 6px; 
            text-align: left; 
        }
        .table th { 
            background-color: #34495e; 
            color: white; 
            font-weight: bold; 
        }
        .priority-1 { background-color: #d4edda; }
        .priority-2 { background-color: #fff3cd; }
        .priority-3 { background-color: #d1ecf1; }
        .footer { 
            margin-top: 20px; 
            text-align: center; 
            color: #7f8c8d; 
            font-size: 10px; 
            border-top: 1px solid #ddd; 
            padding-top: 10px; 
        }
        .badge { 
            padding: 2px 6px; 
            border-radius: 3px; 
            color: white; 
            font-size: 9px; 
            font-weight: bold; 
        }
        .bg-success { background-color: #28a745; }
        .bg-warning { background-color: #ffc107; color: #000; }
        .bg-info { background-color: #17a2b8; }
        .bg-secondary { background-color: #6c757d; }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN PRIORITAS PERBAIKAN FASILITAS KAMPUS</h1>
        <p>Sistem Penunjang Keputusan - Metode Simple Additive Weighting (SAW)</p>
        <p>Tanggal: <?php echo date('d F Y'); ?></p>
    </div>

    <div class="summary">
        <h3 style="font-size: 14px; margin: 0 0 10px 0;">📊 Ringkasan Hasil</h3>
        <p style="margin: 5px 0;"><strong>Prioritas Utama:</strong> <?php echo $hasil_terbaru[0]['nama_fasilitas'] ?? '-'; ?> (Skor: <?php echo $hasil_terbaru[0]['skor_akhir'] ?? '0'; ?>)</p>
        <p style="margin: 5px 0;"><strong>Total Fasilitas:</strong> <?php echo count($hasil_terbaru); ?> fasilitas</p>
        <p style="margin: 5px 0;"><strong>Metode:</strong> Simple Additive Weighting (SAW)</p>
        <p style="margin: 5px 0;"><strong>Dibuat oleh:</strong> <?php echo $_SESSION['admin_name']; ?></p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th width="10%">Ranking</th>
                <th width="25%">Fasilitas</th>
                <th width="10%">Skor</th>
                <th width="15%">Kepentingan</th>
                <th width="15%">Pengguna</th>
                <th width="15%">Biaya</th>
                <th width="10%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($hasil_terbaru as $hasil): ?>
            <?php 
                $priority_class = 'priority-' . min($hasil['ranking'], 3);
                $badge_color = ($hasil['ranking'] == 1) ? 'success' : 
                              (($hasil['ranking'] == 2) ? 'warning' : 
                              (($hasil['ranking'] == 3) ? 'info' : 'secondary'));
            ?>
            <tr class="<?php echo $priority_class; ?>">
                <td>
                    <span class="badge bg-<?php echo $badge_color; ?>">
                        #<?php echo $hasil['ranking']; ?>
                    </span>
                </td>
                <td><strong><?php echo $hasil['nama_fasilitas']; ?></strong></td>
                <td><?php echo $hasil['skor_akhir']; ?></td>
                <td><?php echo $hasil['tingkat_kepentingan']; ?>/5</td>
                <td><?php echo number_format($hasil['jumlah_pengguna'], 0, ',', '.'); ?> orang</td>
                <td>Rp <?php echo number_format($hasil['biaya_perbaikan'], 0, ',', '.'); ?></td>
                <td>
                    <?php 
                        if($hasil['ranking'] == 1) echo 'UTAMA';
                        elseif($hasil['ranking'] <= 3) echo 'MENENGAH';
                        else echo 'RENDAH';
                    ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>SPK Fasilitas Kampus &copy; <?php echo date('Y'); ?></p>
        <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?></p>
        <p>Halaman 1 dari 1</p>
    </div>
</body>
</html>
<?php exit; ?>