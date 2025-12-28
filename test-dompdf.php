<?php
echo "<h2>Test DOMPDF Installation</h2>";

// Cek vendor/autoload.php
if (file_exists('vendor/autoload.php')) {
    echo "✅ vendor/autoload.php FOUND<br>";
    require 'vendor/autoload.php';
    
    // Test create simple PDF
    $dompdf = new Dompdf\Dompdf();
    $dompdf->loadHtml('<h1>Test DOMPDF</h1><p>Working!</p>');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    echo "✅ DOMPDF Class loaded successfully<br>";
    
    // Save test PDF
    $output = $dompdf->output();
    file_put_contents('test-output.pdf', $output);
    echo "✅ Test PDF created: <a href='test-output.pdf' target='_blank'>Download Test PDF</a><br>";
    
} else {
    echo "❌ vendor/autoload.php NOT FOUND<br>";
    echo "Install dengan: <code>composer require dompdf/dompdf</code><br>";
}

// Cek folder structure
echo "<h3>Folder Structure Check:</h3>";
$folders = ['vendor', 'vendor/dompdf', 'vendor/composer'];
foreach($folders as $folder) {
    if (is_dir($folder)) {
        echo "✅ Folder $folder exists<br>";
    } else {
        echo "❌ Folder $folder missing<br>";
    }
}
?>