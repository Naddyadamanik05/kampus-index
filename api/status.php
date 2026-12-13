<?php
require __DIR__ . '/../config/fungsi.php';
header('Content-Type: application/json; charset=utf-8');
$hasil = cek_fitur($conn);
$n = ['normal' => 0, 'lambat' => 0, 'down' => 0];
foreach ($hasil as $x) $n[$x['status']]++;
echo json_encode(['html' => html_status($hasil), 'waktu' => date('H.i.s')] + $n);