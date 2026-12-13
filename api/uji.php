<?php
require __DIR__ . '/../config/fungsi.php';
header('Content-Type: application/json; charset=utf-8');
set_time_limit(180);

$n = in_array((int)($_GET['n'] ?? 5), [3, 5, 10, 20], true) ? (int)$_GET['n'] : 5;

// Rata-rata waktu (ms) dari $n percobaan, setelah 1x pemanasan
function rata(mysqli $c, string $sql, string $tp, array $pr, int $n): float {
    q($c, $sql, $tp, $pr);
    $jumlah = 0;
    for ($i = 0; $i < $n; $i++) { [, $t] = q($c, $sql, $tp, $pr); $jumlah += $t; }
    return $jumlah / $n;
}

try {
    $ada = daftar_indeks($conn);
    $hasil = [];
    foreach (fitur() as [$nama, $desc, $idx, $sql, $tp, $pr]) {
        $aktif = isset($ada[$idx]);
        // Tanpa index: paksa MySQL mengabaikan index (kalau index-nya ada)
        $sqlTanpa = $aktif ? str_replace(' FROM mahasiswa ', " FROM mahasiswa IGNORE INDEX ($idx) ", $sql) : $sql;
        $tanpa  = rata($conn, $sqlTanpa, $tp, $pr, $n);
        $dengan = rata($conn, $sql, $tp, $pr, $n);
        [$e1] = q($conn, 'EXPLAIN ' . $sqlTanpa, $tp, $pr);
        [$e2] = q($conn, 'EXPLAIN ' . $sql, $tp, $pr);
        $hasil[] = [
            'nama' => $nama, 'desc' => $desc, 'idx' => $idx, 'aktif' => $aktif,
            'sql' => str_replace('?', "'" . $pr[0] . "'", $sql),
            'tanpa' => $tanpa, 'dengan' => $dengan,
            'type_tanpa' => $e1[0]['type'] ?? '-', 'rows_tanpa' => (int)($e1[0]['rows'] ?? 0),
            'type_dengan' => $e2[0]['type'] ?? '-', 'rows_dengan' => (int)($e2[0]['rows'] ?? 0),
        ];
    }
    echo json_encode(['ok' => true, 'n' => $n, 'hasil' => $hasil]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}