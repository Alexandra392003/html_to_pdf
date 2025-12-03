<?php
// ========================================
// HTML to PDF Converter - InfinityFree
// ========================================

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    die(json_encode(['error' => 'Use POST method']));
}

require __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

try {
    $html = file_get_contents('php://input');
    
    if (empty($html)) {
        throw new Exception('No HTML provided');
    }
    
    if (strlen($html) > 5 * 1024 * 1024) {
        throw new Exception('HTML too large (max 5MB)');
    }
    
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('chroot', realpath(__DIR__));
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    $output = $dompdf->output();
    $base64 = base64_encode($output);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'pdf_base64' => $base64,
        'file' => 'data:application/pdf;base64,' . $base64,
        'filename' => 'oferta_' . date('Ymd_His') . '.pdf',
        'size_bytes' => strlen($output)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>