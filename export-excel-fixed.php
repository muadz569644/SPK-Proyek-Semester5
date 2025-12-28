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

// Set header untuk Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"laporan_prioritas_" . date('Y-m-d_His') . ".xls\"");
header("Pragma: no-cache");
header("Expires: 0");

// Start output
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Prioritas Perbaikan Fasilitas</title>
</head>
<body>

<table border="1" cellpadding="5" cellspacing="0" width="100%">
    <!-- Header -->
    <tr>
        <th colspan="7" style="background-color: #2c3e50; color: white; font-size: 18px; padding: 15px;">
            LAPORAN PRIORITAS PERBAIKAN FASILITAS KAMPUS
        </th>
    </tr>
    <tr>
        <th colspan="7" style="background-color: #ecf0f1; padding: 10px; font-size: 12px;">
            <strong>Tanggal:</strong> <?php echo date('d F Y'); ?> | 
            <strong>Total Fasilitas:</strong> <?php echo count($hasil_terbaru); ?> | 
            <strong>Prioritas Utama:</strong> <?php echo $hasil_terbaru[0]['nama_fasilitas']; ?> | 
            <strong>Dibuat oleh:</strong> <?php echo $_SESSION['admin_name']; ?>
        </th>
    </tr>
    
    <!-- Column Headers -->
    <tr style="background-color: #34495e; color: white; font-weight: bold;">
        <th width="10%">Ranking</th>
        <th width="25%">Fasilitas</th>
        <th width="10%">Skor Akhir</th>
        <th width="15%">Tingkat Kepentingan</th>
        <th width="15%">Jumlah Pengguna</th>
        <th width="15%">Biaya Perbaikan</th>
        <th width="10%">Status Prioritas</th>
    </tr>
    
    <!-- Data Rows -->
    <?php foreach($hasil_terbaru as $hasil): ?>
    <?php 
        $bg_color = '';
        if($hasil['ranking'] == 1) $bg_color = 'background-color: #d4edda;';
        elseif($hasil['ranking'] == 2) $bg_color = 'background-color: #fff3cd;';
        elseif($hasil['ranking'] == 3) $bg_color = 'background-color: #d1ecf1;';
        else $bg_color = 'background-color: #f8f9fa;';
        
        $status = ($hasil['ranking'] == 1) ? 'PRIORITAS UTAMA' : 
                  (($hasil['ranking'] <= 3) ? 'PRIORITAS MENENGAH' : 'PRIORITAS RENDAH');
    ?>
    <tr style="<?php echo $bg_color; ?>">
        <td align="center" style="font-weight: bold;"><?php echo $hasil['ranking']; ?></td>
        <td><?php echo htmlspecialchars($hasil['nama_fasilitas']); ?></td>
        <td align="center"><?php echo $hasil['skor_akhir']; ?></td>
        <td align="center"><?php echo $hasil['tingkat_kepentingan']; ?>/5</td>
        <td align="center"><?php echo number_format($hasil['jumlah_pengguna'], 0, ',', '.'); ?> orang</td>
        <td>Rp <?php echo number_format($hasil['biaya_perbaikan'], 0, ',', '.'); ?></td>
        <td align="center" style="font-weight: bold;"><?php echo $status; ?></td>
    </tr>
    <?php endforeach; ?>
    
    <!-- Footer -->
    <tr>
        <td colspan="7" style="background-color: #ecf0f1; padding: 10px; text-align: center; font-size: 12px;">
            <strong>Sistem SPK Fasilitas Kampus</strong> | Metode: Simple Additive Weighting (SAW) | 
            Dicetak: <?php echo date('d/m/Y H:i:s'); ?>
        </td>
    </tr>
</table>

</body>
</html>
<?php exit; ?>