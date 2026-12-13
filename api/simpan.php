<?php
require __DIR__ . '/../config/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('Metode tidak valid.', false);
if (!pin_valid($_POST['pin'] ?? '')) kembali('PIN admin salah.', false);

$id       = (int)($_POST['id'] ?? 0);
$nim      = trim($_POST['nim'] ?? '');
$nama     = trim($_POST['nama'] ?? '');
$email    = trim($_POST['email'] ?? '');
$jurusan  = trim($_POST['jurusan'] ?? '');
$angkatan = (int)($_POST['angkatan'] ?? 0);
$ipk      = (float)str_replace(',', '.', $_POST['ipk'] ?? '');

if (!preg_match('/^\d{10}$/', $nim))                          kembali('NIM harus 10 digit angka.', false);
if ($nama === '' || mb_strlen($nama) > 50)                    kembali('Nama wajib diisi (maksimal 50 karakter).', false);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 80) kembali('Format email tidak valid.', false);
if ($jurusan === '' || mb_strlen($jurusan) > 40)              kembali('Jurusan wajib diisi (maksimal 40 karakter).', false);
if ($angkatan < 1990 || $angkatan > 2100)                     kembali('Angkatan harus antara 1990 dan 2100.', false);
if ($ipk < 0 || $ipk > 4)                                     kembali('IPK harus antara 0.00 dan 4.00.', false);

try {
    if ($id > 0) {
        $s = $conn->prepare('UPDATE mahasiswa SET nim=?, nama=?, email=?, jurusan=?, angkatan=?, ipk=? WHERE id=?');
        $s->bind_param('ssssidi', $nim, $nama, $email, $jurusan, $angkatan, $ipk, $id);
        $s->execute();
        kembali("Data $nama berhasil diperbarui.", true);
    }
    $s = $conn->prepare('INSERT INTO mahasiswa (nim, nama, email, jurusan, angkatan, ipk) VALUES (?,?,?,?,?,?)');
    $s->bind_param('ssssid', $nim, $nama, $email, $jurusan, $angkatan, $ipk);
    $s->execute();
    kembali("Mahasiswa $nama berhasil ditambahkan.", true);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) kembali('NIM atau email sudah dipakai mahasiswa lain.', false);
    kembali('Gagal menyimpan: ' . $e->getMessage(), false);
}