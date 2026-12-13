<?php
require __DIR__ . '/config/fungsi.php';
$indeks = daftar_indeks($conn);
kepala('Uji Indexing', 'uji');
?>
<section class="card">
  <h2>Index pada tabel <code>mahasiswa</code></h2>
  <p class="sub">Cardinality makin besar berarti nilai kolom makin beragam, sehingga index makin efektif.</p>
  <div class="scroll">
  <table class="t">
    <thead><tr><th>Nama index</th><th>Kolom</th><th>Jenis</th><th style="text-align:right">Cardinality</th></tr></thead>
    <tbody>
    <?php foreach ($indeks as $nama => $d): ?>
      <tr>
        <td><code><?= h($nama) ?></code></td>
        <td><?= h(implode(', ', $d['kolom'])) ?></td>
        <td><?= $nama === 'PRIMARY' ? 'Primary key' : ($d['unik'] ? 'Unique' : 'Index biasa') ?></td>
        <td class="num"><?= angka($d['card']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$indeks): ?><tr><td colspan="4" class="kosong">Belum ada index.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</section>

<section class="card">
  <div class="head">
    <div>
      <h2>Perbandingan kecepatan query</h2>
      <p class="sub" style="max-width:640px">Tiap query dijalankan dua kali: <b>tanpa index</b> (memakai <code>IGNORE INDEX</code>, MySQL terpaksa membaca seluruh tabel) dan <b>dengan index</b>. Waktunya rata-rata dari beberapa percobaan.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center">
      <label class="muted" for="n" style="font-size:13px">Percobaan</label>
      <select id="n"><option>3</option><option selected>5</option><option>10</option><option>20</option></select>
      <button class="btn" id="btnUji" type="button">Jalankan uji</button>
    </div>
  </div>
  <div id="hasil" class="kosong">Tekan <b>Jalankan uji</b> untuk melihat hasilnya.</div>
</section>

<script>
const $ = id => document.getElementById(id);
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt = v => v.toFixed(2) + ' ms';

$('btnUji').onclick = async () => {
  $('btnUji').disabled = true;
  $('hasil').className = 'kosong'; $('hasil').textContent = 'Menjalankan uji… tunggu beberapa detik.';
  try {
    const d = await (await fetch('api/uji.php?n=' + $('n').value)).json();
    if (!d.ok) throw new Error(d.msg);
    const maks = Math.max(...d.hasil.map(r => Math.max(r.tanpa, r.dengan)));
    let h = '<div class="scroll"><table class="t"><thead><tr><th>Query</th><th>Tanpa index</th><th>Dengan index</th><th>Hasil</th><th>Tipe akses</th></tr></thead><tbody>';
    for (const r of d.hasil) {
      const kali = r.tanpa / r.dengan;
      const hasil = !r.aktif ? '<span class="bad">Index nonaktif</span>'
        : (kali >= 1.2 ? '<b class="ok">' + kali.toFixed(1) + '× lebih cepat</b>' : '<span class="muted">selisih kecil</span>');
      h += '<tr><td><b>' + esc(r.nama) + '</b><small>' + esc(r.desc) + '</small><code>' + esc(r.sql) + '</code></td>'
        + '<td class="num">' + fmt(r.tanpa) + '<div class="track"><i style="width:' + (r.tanpa / maks * 100) + '%"></i></div></td>'
        + '<td class="num">' + fmt(r.dengan) + '<div class="track"><i style="width:' + (r.dengan / maks * 100) + '%"></i></div></td>'
        + '<td>' + hasil + '</td>'
        + '<td class="ket">Tanpa: ' + esc(r.type_tanpa) + ' (±' + r.rows_tanpa.toLocaleString('id-ID') + ' baris)<br>Dengan: ' + esc(r.type_dengan) + ' (±' + r.rows_dengan.toLocaleString('id-ID') + ' baris)</td></tr>';
    }
    $('hasil').className = ''; $('hasil').innerHTML = h + '</tbody></table></div><p class="muted" style="margin:14px 0 0;font-size:13px">Rata-rata dari ' + d.n + ' percobaan. Hasil bisa sedikit berbeda tiap kali dijalankan.</p>';
  } catch (e) {
    $('hasil').className = 'kosong bad'; $('hasil').textContent = 'Uji gagal: ' + e.message;
  }
  $('btnUji').disabled = false;
};
</script>
<?php kaki(); ?>