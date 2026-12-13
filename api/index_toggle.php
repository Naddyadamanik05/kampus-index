<?php
require __DIR__ . '/../config/fungsi.php';
header('Content-Type: application/json; charset=utf-8');
set_time_limit(300);

function balas(bool $ok, string $msg, int $kode = 200): void {
    http_response_code($kode);
    echo json_encode(['ok' => $ok, 'msg' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') balas(false, 'Metode tidak valid.', 405);
if (!pin_valid($_POST['pin'] ?? '')) balas(false, 'PIN admin salah.', 403);

$aksi = $_POST['aksi'] ?? '';
if (!in_array($aksi, ['matikan', 'nyalakan'], true)) balas(false, 'Aksi tidak dikenal.', 400);

// Kalau 'nama' diisi, hanya index itu yang diproses. Kalau kosong, semua index.
$satu = $_POST['nama'] ?? '';
if ($satu !== '' && !isset(INDEKS[$satu])) balas(false, 'Nama index tidak dikenal.', 400);
$target = $satu !== '' ? [$satu => INDEKS[$satu]] : INDEKS;

try {
    $mulai = microtime(true);
    $ada = daftar_indeks($conn);
    $jumlah = 0;
    foreach ($target as $nama => $sqlBuat) {
        if ($aksi === 'matikan' && isset($ada[$nama])) {
            $conn->query("DROP INDEX `$nama` ON mahasiswa");
            $jumlah++;
        } elseif ($aksi === 'nyalakan' && !isset($ada[$nama])) {
            $conn->query($sqlBuat);
            $jumlah++;
        }
    }
    $dtk = round(microtime(true) - $mulai, 2);
    $kata = $aksi === 'matikan' ? 'dimatikan' : 'dinyalakan';
    if ($jumlah === 0) balas(true, ($satu ?: 'Semua index') . ' sudah ' . ($aksi === 'matikan' ? 'nonaktif.' : 'aktif.'));
    balas(true, ($satu ? "Index $satu $kata" : "$jumlah index $kata") . " dalam $dtk detik.");
} catch (Throwable $e) {
    balas(false, 'Gagal: ' . $e->getMessage(), 500);
}