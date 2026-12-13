<?php
require __DIR__ . '/../config/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('Metode tidak valid.', false);
if (!pin_valid($_POST['pin'] ?? '')) kembali('PIN admin salah. Data tidak dihapus.', false);

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) kembali('ID tidak valid.', false);

try {
    $s = $conn->prepare('DELETE FROM mahasiswa WHERE id = ?');
    $s->bind_param('i', $id);
    $s->execute();
    kembali($s->affected_rows ? 'Mahasiswa berhasil dihapus.' : 'Data tidak ditemukan.', (bool)$s->affected_rows);
} catch (mysqli_sql_exception $e) {
    kembali('Gagal menghapus: ' . $e->getMessage(), false);
}