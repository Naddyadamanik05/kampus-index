<?php
require __DIR__ . '/config/fungsi.php';

// ---- Ambil filter ----
$f = [];
foreach (['nim', 'nama', 'email', 'jurusan', 'angkatan', 'ipk_min', 'ipk_max'] as $k) $f[$k] = trim($_GET[$k] ?? '');
$perIn = (int)($_GET['per'] ?? 25);
$per = in_array($perIn, [10, 25, 50, 100], true) ? $perIn : 25;
$hal = max(1, (int)($_GET['hal'] ?? 1));
$like = fn($v) => addcslashes($v, '%_\\');

$w = []; $t = ''; $p = [];
if ($f['nim'] !== '')      { $w[] = 'nim LIKE ?';    $t .= 's'; $p[] = $like($f['nim']) . '%'; }
if ($f['nama'] !== '')     { $w[] = 'nama LIKE ?';   $t .= 's'; $p[] = '%' . $like($f['nama']) . '%'; }
if ($f['email'] !== '')    { $w[] = 'email LIKE ?';  $t .= 's'; $p[] = $like($f['email']) . '%'; }
if ($f['jurusan'] !== '')  { $w[] = 'jurusan = ?';   $t .= 's'; $p[] = $f['jurusan']; }
if (ctype_digit($f['angkatan'])) { $w[] = 'angkatan = ?'; $t .= 'i'; $p[] = (int)$f['angkatan']; }
if (is_numeric($f['ipk_min'])) { $w[] = 'ipk >= CAST(? AS DECIMAL(3,2))'; $t .= 's'; $p[] = $f['ipk_min']; }
if (is_numeric($f['ipk_max'])) { $w[] = 'ipk <= CAST(? AS DECIMAL(3,2))'; $t .= 's'; $p[] = $f['ipk_max']; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

// ---- Query hitung + data ----
[$rc, $msHitung] = q($conn, "SELECT COUNT(*) AS total FROM mahasiswa $where", $t, $p);
$total = (int)$rc[0]['total'];
$halaman = max(1, (int)ceil($total / $per));
$hal = min($hal, $halaman);
$sqlData = "SELECT * FROM mahasiswa $where ORDER BY id DESC LIMIT ? OFFSET ?";
$tData = $t . 'ii';
$pData = array_merge($p, [$per, ($hal - 1) * $per]);
[$baris, $msData] = q($conn, $sqlData, $tData, $pData);
[$ex] = q($conn, 'EXPLAIN ' . $sqlData, $tData, $pData);
$ex = $ex[0] ?? [];
[$daftarJur] = q($conn, 'SELECT DISTINCT jurusan FROM mahasiswa ORDER BY jurusan');

function url_hal(int $n): string {
    return '?' . http_build_query(array_merge(array_diff_key($_GET, ['pesan' => 1, 'ok' => 1]), ['hal' => $n]));
}

kepala('Data Mahasiswa', 'mahasiswa');
?>
<?php if (!empty($_GET['pesan'])): ?>
  <div class="flash <?= !empty($_GET['ok']) ? 'ok' : 'bad' ?>"><?= h($_GET['pesan']) ?></div>
<?php endif; ?>

<form class="card" method="get">
  <div class="filter">
    <label>NIM (awalan)<input name="nim" value="<?= h($f['nim']) ?>" placeholder="0000075000"></label>
    <label>Nama<input name="nama" value="<?= h($f['nama']) ?>" placeholder="Mahasiswa 75"></label>
    <label>Email (awalan)<input name="email" value="<?= h($f['email']) ?>" placeholder="mhs75000@"></label>
    <label>Jurusan
      <select name="jurusan"><option value="">Semua</option>
        <?php foreach ($daftarJur as $j): ?><option <?= $f['jurusan'] === $j['jurusan'] ? 'selected' : '' ?>><?= h($j['jurusan']) ?></option><?php endforeach; ?>
      </select></label>
    <label>Angkatan<input name="angkatan" value="<?= h($f['angkatan']) ?>" placeholder="2020" inputmode="numeric"></label>
    <label>IPK min<input name="ipk_min" value="<?= h($f['ipk_min']) ?>" placeholder="2.00" inputmode="decimal"></label>
    <label>IPK maks<input name="ipk_max" value="<?= h($f['ipk_max']) ?>" placeholder="4.00" inputmode="decimal"></label>
    <label>Per halaman
      <select name="per"><?php foreach ([10, 25, 50, 100] as $o): ?><option <?= $per === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></label>
    <div style="display:flex;gap:8px"><button class="btn" type="submit">Cari</button><a class="btn garis" style="text-decoration:none" href="mahasiswa.php">Reset</a></div>
  </div>
</form>

<div class="info" style="margin-bottom:20px">
  <span>Ditemukan <b><?= angka($total) ?></b> mahasiswa</span>
  <span>Query data: <b><?= ms($msData) ?></b></span>
  <span>Query hitung: <b><?= ms($msHitung) ?></b></span>
  <span>Index dipakai: <b><?= h($ex['key'] ?? 'tidak ada') ?></b></span>
  <span>Tipe akses: <b><?= h($ex['type'] ?? '-') ?></b></span>
  <span>Perkiraan baris diperiksa: <b><?= angka($ex['rows'] ?? 0) ?></b></span>
</div>

<section class="card">
  <div class="head" style="margin-bottom:12px">
    <div><h2>Data mahasiswa</h2><p class="sub" style="margin:0">Halaman <?= $hal ?> dari <?= angka($halaman) ?></p></div>
    <button class="btn" type="button" onclick="tambah()">Tambah mahasiswa</button>
  </div>
  <div class="scroll">
  <table class="t">
    <thead><tr><th>NIM</th><th>Nama</th><th>Email</th><th>Jurusan</th><th>Angkatan</th><th style="text-align:right">IPK</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($baris as $m): ?>
      <tr>
        <td><b><?= h($m['nim']) ?></b></td><td><?= h($m['nama']) ?></td><td><?= h($m['email']) ?></td>
        <td><?= h($m['jurusan']) ?></td><td><?= h($m['angkatan']) ?></td><td class="num"><?= h($m['ipk']) ?></td>
        <td style="white-space:nowrap">
          <button class="btn garis kecil" type="button" data-m="<?= h(json_encode($m)) ?>" onclick="ubah(this)">Edit</button>
          <form method="post" action="api/hapus.php" style="display:inline" data-nama="<?= h($m['nama']) ?>" onsubmit="return hapus(this)">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="pin" value="">
            <button class="btn bahaya kecil" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$baris): ?><tr><td colspan="7" class="kosong">Tidak ada mahasiswa yang cocok. Ubah atau reset filter.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>

  <div class="pager">
    <?php
    $tampil = array_unique(array_filter([1, $hal - 2, $hal - 1, $hal, $hal + 1, $hal + 2, $halaman], fn($x) => $x >= 1 && $x <= $halaman));
    sort($tampil);
    if ($hal > 1) echo '<a href="' . h(url_hal($hal - 1)) . '">‹ Sebelumnya</a>';
    $prev = 0;
    foreach ($tampil as $n) {
        if ($n - $prev > 1) echo '<span>…</span>';
        echo $n === $hal ? '<span class="on">' . $n . '</span>' : '<a href="' . h(url_hal($n)) . '">' . $n . '</a>';
        $prev = $n;
    }
    if ($hal < $halaman) echo '<a href="' . h(url_hal($hal + 1)) . '">Berikutnya ›</a>';
    ?>
  </div>
</section>

<dialog id="dlg">
  <form class="form" method="post" action="api/simpan.php">
    <h3 id="judul">Tambah mahasiswa</h3>
    <input type="hidden" name="id" id="f_id">
    <div class="dua">
      <label>NIM (10 digit)<input name="nim" id="f_nim" maxlength="10" pattern="\d{10}" required></label>
      <label>Angkatan<input name="angkatan" id="f_angkatan" type="number" min="1990" max="2100" required></label>
    </div>
    <label>Nama<input name="nama" id="f_nama" maxlength="50" required></label>
    <label>Email<input name="email" id="f_email" type="email" maxlength="80" required></label>
    <div class="dua">
      <label>Jurusan<input name="jurusan" id="f_jurusan" list="dafJur" maxlength="40" required></label>
      <label>IPK<input name="ipk" id="f_ipk" type="number" step="0.01" min="0" max="4" required></label>
    </div>
    <label>PIN admin<input name="pin" type="password" autocomplete="off" required></label>
    <div class="aksi"><button class="btn garis" type="button" onclick="dlg.close()">Batal</button><button class="btn" type="submit">Simpan</button></div>
  </form>
</dialog>
<datalist id="dafJur"><?php foreach ($daftarJur as $j): ?><option value="<?= h($j['jurusan']) ?>"><?php endforeach; ?></datalist>

<script>
const dlg = document.getElementById('dlg'), $ = id => document.getElementById(id);
function tambah() {
  dlg.querySelector('form').reset(); $('f_id').value = '';
  $('judul').textContent = 'Tambah mahasiswa'; dlg.showModal();
}
function ubah(btn) {
  const m = JSON.parse(btn.dataset.m);
  $('f_id').value = m.id; $('f_nim').value = m.nim; $('f_nama').value = m.nama; $('f_email').value = m.email;
  $('f_jurusan').value = m.jurusan; $('f_angkatan').value = m.angkatan; $('f_ipk').value = m.ipk;
  $('judul').textContent = 'Edit mahasiswa'; dlg.showModal();
}
function hapus(form) {
  if (!confirm('Hapus ' + form.dataset.nama + '?')) return false;
  const pin = prompt('Masukkan PIN admin untuk menghapus:');
  if (!pin) return false;
  form.pin.value = pin; return true;
}
</script>
<?php kaki(); ?>