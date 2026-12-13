<?php
// Fungsi bersama + tampilan (header/footer). Dipanggil dari semua halaman.
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/koneksi.php';

const INDEKS = [
    'idx_nim'     => 'CREATE UNIQUE INDEX idx_nim ON mahasiswa (nim)',
    'idx_email'   => 'CREATE UNIQUE INDEX idx_email ON mahasiswa (email)',
    'idx_jurusan' => 'CREATE INDEX idx_jurusan ON mahasiswa (jurusan)',
    'idx_ipk'     => 'CREATE INDEX idx_ipk ON mahasiswa (ipk)',
];

function env(string $k): string {
    static $e = null;
    if ($e === null) $e = parse_ini_file(__DIR__ . '/../.env');
    return (string)($e[$k] ?? '');
}
function pin_valid($pin): bool {
    $asli = env('ADMIN_PIN');
    return $asli !== '' && hash_equals($asli, (string)$pin);
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function angka($n): string { return number_format((float)$n, 0, ',', '.'); }
function ms($v): string { return number_format((float)$v, 2, '.', '') . ' ms'; }

// Jalankan query. Pakai prepared statement kalau ada parameter. Return [baris, waktu_ms]
function q(mysqli $c, string $sql, string $types = '', array $p = []): array {
    $t = microtime(true);
    if ($types === '') {
        $res = $c->query($sql);
        $rows = ($res instanceof mysqli_result) ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } else {
        $s = $c->prepare($sql);
        $s->bind_param($types, ...$p);
        $s->execute();
        $res = $s->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $s->close();
    }
    return [$rows, (microtime(true) - $t) * 1000];
}

// Index yang ada di tabel mahasiswa: nama => [kolom[], unik, cardinality]
function daftar_indeks(mysqli $c): array {
    [$r] = q($c, 'SHOW INDEX FROM mahasiswa');
    $o = [];
    foreach ($r as $x) {
        $n = $x['Key_name'];
        $o[$n]['kolom'][] = $x['Column_name'];
        $o[$n]['unik'] = !$x['Non_unique'];
        $o[$n]['card'] = $x['Cardinality'];
    }
    return $o;
}

// Query yang dipantau & diuji: [nama, keterangan, index, sql, tipe, parameter]
function fitur(): array {
    return [
        ['Cari dari NIM', 'Pencarian 1 mahasiswa, mis. 0000075000', 'idx_nim',
            'SELECT * FROM mahasiswa WHERE nim = ?', 's', ['0000075000']],
        ['Cari dari email', 'Pencarian 1 mahasiswa, mis. mhs75000@kampus.ac.id', 'idx_email',
            'SELECT * FROM mahasiswa WHERE email = ?', 's', ['mhs75000@kampus.ac.id']],
        ['Filter jurusan', 'Jumlah mahasiswa jurusan Informatika', 'idx_jurusan',
            'SELECT COUNT(*) AS total FROM mahasiswa WHERE jurusan = ?', 's', ['Informatika']],
        ['Filter IPK', 'Jumlah mahasiswa ber-IPK 3.50', 'idx_ipk',
            'SELECT COUNT(*) AS total FROM mahasiswa WHERE ipk = CAST(? AS DECIMAL(3,2))', 's', ['3.50']],
    ];
}

function cek_fitur(mysqli $c): array {
    $ada = daftar_indeks($c);
    [, $t] = q($c, 'SELECT 1');
    $hasil = [['nama' => 'Koneksi database', 'desc' => 'Website terhubung ke MySQL server', 'idx' => null,
        'aktif' => null, 'status' => 'normal', 'ms' => $t, 'ket' => 'Terhubung']];
    foreach (fitur() as [$nama, $desc, $idx, $sql, $tp, $pr]) {
        $row = ['nama' => $nama, 'desc' => $desc, 'idx' => $idx, 'aktif' => isset($ada[$idx])];
        try {
            [, $t] = q($c, $sql, $tp, $pr);
            [$ex] = q($c, 'EXPLAIN ' . $sql, $tp, $pr);
            $x = $ex[0] ?? [];
            $type = $x['type'] ?? '-';
            $key = $x['key'] ?? null;
            $row['ms'] = $t;
            $row['status'] = ($type === 'ALL') ? 'lambat' : 'normal';
            $row['ket'] = ($key ? "Memakai index $key" : 'Tanpa index (full table scan)')
                . " · type: $type · ±" . angka($x['rows'] ?? 0) . ' baris diperiksa';
        } catch (Throwable $err) {
            $row += ['ms' => 0, 'status' => 'down', 'ket' => $err->getMessage()];
        }
        $hasil[] = $row;
    }
    return $hasil;
}

function html_status(array $hasil): string {
    $nama = ['normal' => 'Normal', 'lambat' => 'Lambat', 'down' => 'Down'];
    $o = '';
    foreach ($hasil as $r) {
        $idx = $r['idx']
            ? '<code>' . h($r['idx']) . '</code> <span class="tag ' . ($r['aktif'] ? 'on' : 'off') . '">' . ($r['aktif'] ? 'aktif' : 'nonaktif') . '</span>'
            : '<span class="muted">tidak perlu index</span>';
        if ($r['idx']) {
            $aksi = $r['aktif']
                ? '<button class="btn bahaya kecil" type="button" onclick="ubahIndex(\'matikan\',\'' . h($r['idx']) . '\')">Matikan index</button>'
                : '<button class="btn garis kecil" type="button" onclick="ubahIndex(\'nyalakan\',\'' . h($r['idx']) . '\')">Nyalakan index</button>';
        } else {
            $aksi = '<span class="muted">-</span>';
        }
        $o .= '<tr><td><b>' . h($r['nama']) . '</b><small>' . h($r['desc']) . '</small></td>'
            . '<td>' . $idx . '</td>'
            . '<td><span class="st ' . $r['status'] . '"><i></i>' . $nama[$r['status']] . '</span></td>'
            . '<td class="num">' . ms($r['ms']) . '</td>'
            . '<td class="ket">' . h($r['ket']) . '</td>'
            . '<td style="white-space:nowrap">' . $aksi . '</td></tr>';
    }
    return $o;
}

function bar_list(array $rows): string {
    $max = max(array_map(fn($r) => (int)$r['total'], $rows) ?: [1]);
    $o = '';
    foreach ($rows as $r) {
        $w = $max ? round($r['total'] / $max * 100) : 0;
        $o .= '<div class="bl"><span>' . h($r['label']) . '</span><div class="track"><i style="width:' . $w . '%"></i></div><b>' . angka($r['total']) . '</b></div>';
    }
    return $o;
}

function kembali(string $pesan, bool $ok): void {
    header('Location: ../mahasiswa.php?' . http_build_query(['pesan' => $pesan, 'ok' => $ok ? 1 : 0]));
    exit;
}

function kepala(string $judul, string $aktif): void {
    $nav = ['index' => ['index.php', 'Dashboard'], 'mahasiswa' => ['mahasiswa.php', 'Data Mahasiswa'], 'uji' => ['uji-index.php', 'Uji Indexing']];
    ?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($judul) ?> · Database Kampus</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#10283d;--teal:#0f766e;--teal2:#14b8a6;--bg:#eef4f3;--line:#d8e5e2;--muted:#5a7084;--amber:#b45309;--red:#b91c1c}
*{box-sizing:border-box}
body{margin:0;font-family:"Plus Jakarta Sans","Segoe UI",system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.5}
a{color:var(--teal)}
:focus-visible{outline:3px solid var(--teal2);outline-offset:2px}
.top{position:sticky;top:0;z-index:5;background:#fff;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;padding:12px 32px}
.brand b{display:block;font-size:19px;font-weight:800}.brand span{color:var(--muted);font-size:13px}
nav{display:flex;gap:4px;background:var(--bg);border:1px solid var(--line);padding:5px;border-radius:12px}
nav a{padding:9px 18px;border-radius:8px;text-decoration:none;color:var(--muted);font-weight:600;font-size:14px}
nav a.on{background:#fff;color:var(--teal);box-shadow:0 1px 4px #10283d1a}
.hero{background:linear-gradient(120deg,var(--ink) 0%,#0c5a63 55%,var(--teal) 100%);color:#fff;padding:52px 32px 120px}
.hero h1{margin:0 0 10px;font-size:clamp(26px,4vw,38px);font-weight:800;letter-spacing:-.02em;max-width:760px}
.hero p{margin:0;max-width:640px;color:#d6efec}
main{max-width:1280px;margin:-78px auto 40px;padding:0 24px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:22px 26px;margin-bottom:20px;box-shadow:0 6px 20px #10283d12}
.card h2{margin:0 0 4px;font-size:20px}.card .sub{color:var(--muted);margin:0 0 16px;font-size:14px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-bottom:20px}
.stats .card{margin:0}.stats small{color:var(--muted);font-size:13px}
.stats b{display:block;font-size:30px;font-weight:800;margin:4px 0;letter-spacing:-.02em}
.scroll{overflow-x:auto}
table.t{width:100%;border-collapse:collapse;font-size:14px}
.t th{text-align:left;color:var(--muted);font-weight:600;padding:10px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
.t td{padding:12px;border-bottom:1px solid #edf3f1;vertical-align:top}
.t tr:last-child td{border-bottom:0}
.t td small{display:block;color:var(--muted);font-size:12.5px}
.t .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums;font-weight:600}
.t .ket{color:var(--muted);font-size:13px}
code{font-family:Consolas,monospace;font-size:12.5px;background:#e6f3f1;color:#0b5a54;padding:2px 7px;border-radius:6px}
.muted{color:var(--muted)}
.tag{font-size:12px;font-weight:600;margin-left:4px}.tag.on{color:var(--teal)}.tag.off{color:var(--red)}
.st{display:inline-flex;align-items:center;gap:7px;font-weight:700}
.st i{width:10px;height:10px;border-radius:50%;background:var(--teal2)}
.st.lambat{color:var(--amber)}.st.lambat i{background:#f59e0b}
.st.down{color:var(--red)}.st.down i{background:#ef4444}
.badges{display:flex;gap:8px;flex-wrap:wrap}
.badges span{padding:6px 14px;border-radius:99px;font-weight:700;font-size:13px;border:1px solid var(--line)}
.b-n{background:#e0f5f1;color:#0b5a54}.b-l{background:#fef3c7;color:var(--amber)}.b-d{background:#fee2e2;color:var(--red)}
.head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}
.baris{display:flex;gap:10px;align-items:center;flex-wrap:wrap;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin-top:12px;background:#f8fbfa}
.baris b{margin-right:4px}
input,select{font:inherit;padding:9px 12px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--ink);min-width:0}
.btn{font:inherit;font-weight:700;cursor:pointer;border:1px solid var(--teal);background:var(--teal);color:#fff;padding:9px 18px;border-radius:10px}
.btn:hover{background:#0b5f58}
.btn.garis{background:#fff;color:var(--teal)}.btn.garis:hover{background:#e6f3f1}
.btn.bahaya{background:#fff;color:var(--red);border-color:#f3b4b4}.btn.bahaya:hover{background:#fee2e2}
.btn.kecil{padding:5px 12px;font-size:13px}
.ok{color:var(--teal);font-weight:600}.bad{color:var(--red);font-weight:600}
.grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px}
.grid3 .card{margin:0}
.bl{display:grid;grid-template-columns:minmax(90px,170px) 1fr 70px;gap:12px;align-items:center;padding:5px 0;font-size:14px}
.bl b{text-align:right;color:var(--teal);font-variant-numeric:tabular-nums}
.track{height:9px;background:#e4eeec;border-radius:9px;overflow:hidden}
.track i{display:block;height:100%;background:linear-gradient(90deg,var(--teal),var(--teal2));border-radius:9px}
.filter{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;align-items:end}
.filter label,.form label{font-size:13px;font-weight:600;color:var(--muted);display:block}
.filter input,.filter select,.form input{width:100%;margin-top:4px}
.info{background:#e6f3f1;border:1px solid #bfe0da;border-radius:12px;padding:12px 18px;display:flex;gap:6px 22px;flex-wrap:wrap;font-size:14px}
.info b{color:#0b5a54}
.pager{display:flex;gap:6px;flex-wrap:wrap;margin-top:16px}
.pager a,.pager span{padding:7px 13px;border:1px solid var(--line);border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;background:#fff}
.pager .on{background:var(--teal);color:#fff;border-color:var(--teal)}
.flash{padding:12px 18px;border-radius:12px;margin-bottom:20px;font-weight:600}
.flash.ok{background:#dff5ef;color:#0b5a54}.flash.bad{background:#fee2e2;color:var(--red)}
dialog{border:0;border-radius:16px;padding:0;width:min(520px,92vw);box-shadow:0 20px 60px #10283d55}
dialog::backdrop{background:#10283d99}
.form{padding:24px 26px;display:grid;gap:12px}.form h3{margin:0 0 4px;font-size:20px}
.form .dua{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form .aksi{display:flex;justify-content:flex-end;gap:10px;margin-top:6px}
.kosong{text-align:center;color:var(--muted);padding:34px 0}
footer{text-align:center;color:var(--muted);font-size:13px;padding:10px 0 34px}
@media(max-width:700px){.top{padding:12px 16px}.hero{padding:36px 18px 110px}main{padding:0 12px}.card{padding:18px}}
</style></head><body>
<header class="top">
  <div class="brand"><b>Database Kampus</b><span>100.000 data mahasiswa · MySQL · uji indexing</span></div>
  <nav><?php foreach ($nav as $k => [$url, $nama]): ?><a href="<?= $url ?>" class="<?= $k === $aktif ? 'on' : '' ?>"><?= $nama ?></a><?php endforeach; ?></nav>
</header>
<section class="hero">
  <h1>Seberapa cepat 100.000 mahasiswa bisa dicari?</h1>
  <p>Bandingkan pencarian memakai B-Tree index dengan membaca seluruh tabel (full table scan), langsung dari database di server.</p>
</section>
<main>
<?php
}

function kaki(): void { ?>
</main>
<footer>Tugas Database Indexing · Naddya Damanik · data dummy untuk keperluan kuliah</footer>
</body></html>
<?php }