<?php
require __DIR__ . '/config/fungsi.php';

[$r, $tRingkas] = q($conn, 'SELECT COUNT(*) total, COUNT(DISTINCT jurusan) jur, ROUND(AVG(ipk),2) rata, MIN(angkatan) a1, MAX(angkatan) a2 FROM mahasiswa');
$s = $r[0];
[$perAngkatan] = q($conn, 'SELECT angkatan label, COUNT(*) total FROM mahasiswa GROUP BY angkatan ORDER BY angkatan');
[$perJurusan]  = q($conn, 'SELECT jurusan label, COUNT(*) total FROM mahasiswa GROUP BY jurusan ORDER BY total DESC, jurusan LIMIT 10');
$hasil = cek_fitur($conn);
$n = ['normal' => 0, 'lambat' => 0, 'down' => 0];
foreach ($hasil as $x) $n[$x['status']]++;

kepala('Dashboard', 'index');
?>
<div class="stats">
  <div class="card"><small>Total mahasiswa</small><b><?= angka($s['total']) ?></b><small>di tabel mahasiswa</small></div>
  <div class="card"><small>Total jurusan</small><b><?= angka($s['jur']) ?></b><small>jurusan berbeda</small></div>
  <div class="card"><small>Rata-rata IPK</small><b><?= h($s['rata']) ?></b><small>skala 4.00</small></div>
  <div class="card"><small>Rentang angkatan</small><b><?= h($s['a1']) ?>–<?= h($s['a2']) ?></b><small>tahun masuk</small></div>
</div>

<section class="card">
  <div class="head">
    <div>
      <h2>Status fitur</h2>
      <p class="sub">Dicek otomatis tiap 5 detik · terakhir <span id="waktu"><?= date('H.i.s') ?></span></p>
    </div>
    <div class="badges">
      <span class="b-n" id="nNormal"><?= $n['normal'] ?> normal</span>
      <span class="b-l" id="nLambat"><?= $n['lambat'] ?> lambat</span>
      <span class="b-d" id="nDown"><?= $n['down'] ?> down</span>
      <button class="btn garis kecil" id="btnJeda" type="button">Jeda</button>
    </div>
  </div>

  <div class="baris">
    <b>Kontrol index</b>
    <input type="password" id="pin" placeholder="PIN admin" autocomplete="off">
    <button class="btn bahaya" type="button" onclick="ubahIndex('matikan')">Matikan semua index</button>
    <button class="btn garis" type="button" onclick="ubahIndex('nyalakan')">Nyalakan semua index</button>
    <span id="pesan" class="muted">Isi PIN, lalu pakai tombol di sini atau tombol per baris di tabel.</span>
  </div>

  <div class="scroll" style="margin-top:14px">
    <table class="t">
      <thead><tr><th>Fitur</th><th>Index yang dibutuhkan</th><th>Status</th><th style="text-align:right">Waktu</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody id="badan"><?= html_status($hasil) ?></tbody>
    </table>
  </div>
</section>

<div class="grid3">
  <section class="card"><h2>Mahasiswa per angkatan</h2><p class="sub">Jumlah mahasiswa tiap tahun masuk</p><?= bar_list($perAngkatan) ?></section>
  <section class="card"><h2>Mahasiswa per jurusan</h2><p class="sub">10 jurusan dengan mahasiswa terbanyak</p><?= bar_list($perJurusan) ?></section>
</div>

<p class="muted" style="margin-top:20px">Ringkasan dihitung dari seluruh <?= angka($s['total']) ?> baris dalam <?= ms($tRingkas) ?>.</p>

<script>
const $ = id => document.getElementById(id);
let jeda = false;

async function segarkan() {
  if (jeda) return;
  try {
    const d = await (await fetch('api/status.php')).json();
    $('badan').innerHTML = d.html;
    $('nNormal').textContent = d.normal + ' normal';
    $('nLambat').textContent = d.lambat + ' lambat';
    $('nDown').textContent = d.down + ' down';
    $('waktu').textContent = d.waktu;
  } catch (e) {}
}
setInterval(segarkan, 5000);
$('btnJeda').onclick = () => { jeda = !jeda; $('btnJeda').textContent = jeda ? 'Lanjut' : 'Jeda'; };

// aksi: 'matikan' | 'nyalakan'. nama: nama index (kosong = semua index)
async function ubahIndex(aksi, nama = '') {
  if (!$('pin').value) {
    $('pesan').textContent = 'Isi PIN admin dulu.'; $('pesan').className = 'bad';
    $('pin').focus(); return;
  }
  jeda = true;   // hentikan pengecekan otomatis selama proses
  $('pesan').textContent = 'Memproses… (bisa beberapa detik)'; $('pesan').className = 'muted';
  const fd = new FormData();
  fd.append('aksi', aksi); fd.append('pin', $('pin').value); fd.append('nama', nama);
  try {
    const d = await (await fetch('api/index_toggle.php', { method: 'POST', body: fd })).json();
    $('pesan').textContent = d.msg; $('pesan').className = d.ok ? 'ok' : 'bad';
    if (!d.ok) alert(d.msg);
  } catch (e) {
    $('pesan').textContent = 'Gagal menghubungi server.'; $('pesan').className = 'bad';
  }
  jeda = false;
  segarkan();
}
</script>
<?php kaki(); ?>