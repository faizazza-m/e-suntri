<?php
// Usage: php docs/sdlc/generate_testing.php
require __DIR__ . '/../../vendor/autoload.php';

$html = file_get_contents(__DIR__ . '/testing_whitebox_blackbox_suntri.html');

$options = new Dompdf\Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$canvas = $dompdf->getCanvas();
$font = $dompdf->getFontMetrics()->get_font('DejaVu Sans', 'normal');
$canvas->page_text(500, 810, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0.4, 0.4, 0.4]);

$out = __DIR__ . '/Laporan_Pengujian_WhiteBox_BlackBox_SUNTRI.pdf';
file_put_contents($out, $dompdf->output());
echo "OK: $out (" . filesize($out) . " bytes)\n";
