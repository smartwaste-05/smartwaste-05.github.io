<?php
/* SMART WASTE: menyimpan laporan dari website + memberi ringkasan.
   Data tersimpan di data/laporan.data.php (dibuat otomatis, tidak bisa dibuka lewat browser). */
$LOKASI = [];   // opsional: isi dari observasi, contoh ['Lobi Gedung A', 'Kantin FEB'] -> jadi saran di formulir
$BATAS  = 5;    // maksimal laporan per perangkat/IP setiap 10 menit
const F = __DIR__ . '/data/laporan.data.php';
const H = "<?php http_response_code(403); exit; ?>\n";

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out($c, $d) { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function baca() {
    $r = [];
    foreach (@file(F, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $i => $x) {
        if ($i && ($j = json_decode($x, true))) $r[] = $j;
    }
    return $r;
}
if (!is_file(F)) { @mkdir(dirname(F), 0755, true); @file_put_contents(F, H, LOCK_EX); }

$rows = baca();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $h = ['Penuh' => 0, 'Rusak' => 0, 'Butuh perhatian' => 0];
    foreach ($rows as $r) if (empty($r['s']) && isset($h[$r['j']])) $h[$r['j']]++;
    $t = [];
    foreach (array_slice(array_reverse($rows), 0, 8) as $r) $t[] = ['l' => $r['l'], 'j' => $r['j'], 't' => $r['t'], 's' => !empty($r['s'])];
    out(200, ['total' => count($rows), 'hitung' => $h, 'terbaru' => $t, 'lokasi' => $LOKASI]);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['error' => 'Metode tidak diizinkan.']);

$o = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($o !== '' && parse_url($o, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) out(403, ['error' => 'Ditolak.']);

$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
if (!empty($in['web'])) out(200, ['ok' => 1]);            // jebakan bot: kolom tersembunyi terisi
$bersih = function ($s, $n) {
    $s = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', strip_tags((string)$s)));
    return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n);
};
$l = $bersih($in['l'] ?? '', 80);
$k = $bersih($in['k'] ?? '', 200);
$j = $in['j'] ?? '';
if ($l === '' || !in_array($j, ['Penuh', 'Rusak', 'Butuh perhatian'], true)) out(400, ['error' => 'Lokasi dan jenis laporan wajib diisi.']);

$ip = substr(md5(($_SERVER['REMOTE_ADDR'] ?? '') . 'sw'), 0, 10);
$now = time(); $n = 0;
foreach ($rows as $r) if (($r['ip'] ?? '') === $ip && $now - $r['t'] < 600) $n++;
if ($n >= $BATAS) out(429, ['error' => 'Terlalu banyak laporan. Coba lagi beberapa menit lagi.']);

$row = ['id' => bin2hex(random_bytes(4)), 'l' => $l, 'j' => $j, 'k' => $k, 't' => $now, 's' => 0, 'ip' => $ip];
if (@file_put_contents(F, json_encode($row, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX) === false) out(500, ['error' => 'Laporan belum bisa disimpan di server.']);
out(200, ['ok' => 1]);
