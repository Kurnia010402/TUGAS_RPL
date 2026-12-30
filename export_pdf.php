<?php
require 'config.php'; need_login();
$rows = db()->query("SELECT h.peringkat, p.nama, h.skor FROM hasil_ranking h JOIN provider p ON p.id=h.provider_id ORDER BY h.peringkat")->fetchAll();

function t($x, $y, $s, $sz = 11, $f = 'F1') {
    $s = preg_replace('/[^\x20-\x7E]/', '', $s);
    return "BT /$f $sz Tf $x $y Td (" . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s) . ") Tj ET\n";
}
$c = t(50, 790, 'HASIL LAPORAN RANKING PROVIDER WI-FI', 14, 'F2');
$y = 770;
foreach (explode("\n", wordwrap('Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi Rumah pada Kampung Kamurang Menggunakan Metode AHP', 85)) as $l) { $c .= t(50, $y, $l, 10); $y -= 14; }
$y -= 14; $c .= t(60, $y, 'Peringkat', 11, 'F2') . t(180, $y, 'Provider', 11, 'F2') . t(420, $y, 'Skor Akhir', 11, 'F2');
foreach ($rows as $r) { $y -= 20; $c .= t(75, $y, (string)$r['peringkat']) . t(180, $y, $r['nama']) . t(420, $y, number_format($r['skor'], 4)); }
if ($rows) $c .= t(50, $y - 30, 'Rekomendasi: ' . $rows[0]['nama'], 11, 'F2');
$c .= t(50, $y - 50, 'Dicetak: ' . date('d-m-Y H:i') . ' oleh ' . $_SESSION['user'], 9);

$o = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
  3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 6 0 R >> >> /Contents 5 0 R >>',
  4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
  5 => '<< /Length ' . strlen($c) . " >>\nstream\n$c\nendstream",
  6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>'];
$pdf = "%PDF-1.4\n"; $off = [];
foreach ($o as $n => $b) { $off[$n] = strlen($pdf); $pdf .= "$n 0 obj\n$b\nendobj\n"; }
$x = strlen($pdf); $pdf .= "xref\n0 7\n0000000000 65535 f \n";
foreach ($off as $v) $pdf .= sprintf("%010d 00000 n \n", $v);
$pdf .= "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="laporan_ranking_provider.pdf"');
echo $pdf;
