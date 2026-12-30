<?php
require 'config.php'; need_login();
$rows = db()->query("SELECT h.peringkat, p.nama, h.skor FROM hasil_ranking h JOIN provider p ON p.id=h.provider_id ORDER BY h.peringkat")->fetchAll();

$data = [['HASIL LAPORAN RANKING PROVIDER WI-FI'], ['Tanggal: ' . date('d-m-Y H:i')], ['Pengguna: ' . $_SESSION['user']], [], ['Peringkat', 'Provider', 'Skor Akhir']];
foreach ($rows as $r) $data[] = [(int)$r['peringkat'], $r['nama'], round((float)$r['skor'], 4)];
if ($rows) $data[] = ['Rekomendasi: ' . $rows[0]['nama']];

$xml = fn($s) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
$sheet = '';
foreach ($data as $i => $baris) {
    $sheet .= '<row r="' . ($i + 1) . '">';
    foreach ($baris as $j => $v) {
        $ref = chr(65 + $j) . ($i + 1);
        $sheet .= is_string($v) ? "<c r=\"$ref\" t=\"inlineStr\"><is><t>{$xml($v)}</t></is></c>" : "<c r=\"$ref\"><v>$v</v></c>";
    }
    $sheet .= '</row>';
}
$h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$ns = 'http://schemas.openxmlformats.org';
$files = [
 '[Content_Types].xml' => "$h<Types xmlns=\"$ns/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/></Types>",
 '_rels/.rels' => "$h<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
 'xl/workbook.xml' => "$h<workbook xmlns=\"$ns/spreadsheetml/2006/main\" xmlns:r=\"$ns/officeDocument/2006/relationships\"><sheets><sheet name=\"Ranking\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
 'xl/_rels/workbook.xml.rels' => "$h<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>",
 'xl/worksheets/sheet1.xml' => "$h<worksheet xmlns=\"$ns/spreadsheetml/2006/main\"><cols><col min=\"1\" max=\"3\" width=\"18\" customWidth=\"1\"/></cols><sheetData>$sheet</sheetData></worksheet>",
];

// ZIP tanpa kompresi, supaya tidak perlu ekstensi php_zip
$zip = ''; $dir = '';
foreach ($files as $nama => $isi) {
    $info = pack('vvvvvVVVvv', 20, 0, 0, 0, 33, crc32($isi), strlen($isi), strlen($isi), strlen($nama), 0);
    $dir .= "PK\x01\x02" . pack('v', 20) . $info . pack('vvvVV', 0, 0, 0, 0, strlen($zip)) . $nama;
    $zip .= "PK\x03\x04" . $info . $nama . $isi;
}
$zip .= $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($dir), strlen($zip), 0);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="laporan_ranking_provider.xlsx"');
echo $zip;
