<?php
/* SMART WASTE: halaman pengelola laporan. WAJIB ganti password di bawah sebelum diupload. */
$PASSWORD = 'GANTI_PASSWORD_INI';
const F = __DIR__ . '/data/laporan.data.php';
const H = "<?php http_response_code(403); exit; ?>\n";
session_start();
header('X-Robots-Tag: noindex');
function baca() {
    $r = [];
    foreach (@file(F, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $i => $x) if ($i && ($j = json_decode($x, true))) $r[] = $j;
    return $r;
}
function tulis($rows) {
    $s = H;
    foreach ($rows as $r) $s .= json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
    file_put_contents(F, $s, LOCK_EX);
}
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if (isset($_POST['pw'])) {
    if ($PASSWORD !== 'GANTI_PASSWORD_INI' && hash_equals($PASSWORD, (string)$_POST['pw'])) {
        session_regenerate_id(true); $_SESSION['ok'] = 1; $_SESSION['tk'] = bin2hex(random_bytes(8));
        header('Location: admin.php'); exit;
    }
    sleep(2); $err = 'Password salah, atau password di admin.php belum diganti.';
}
if (isset($_GET['keluar'])) { session_destroy(); header('Location: admin.php'); exit; }

$css = '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin SMART WASTE</title><style>body{font:16px/1.5 system-ui,sans-serif;margin:0;padding:24px;background:#F2FAF5;color:#0E2A1C}main{max-width:900px;margin:0 auto}h1{color:#0E7C4A}input,button,a.t{font:inherit;padding:10px 16px;border-radius:999px;border:1.5px solid #DCEBE2;background:#fff;color:inherit;text-decoration:none;cursor:pointer}button.p,a.p{background:#0E7C4A;color:#fff;border-color:#0E7C4A}.c{background:#fff;border:1px solid #DCEBE2;border-radius:18px;padding:14px 18px;margin:10px 0;display:grid;gap:4px}.c.s{opacity:.55}small{color:#4C6556}form{display:inline}.e{color:#B3261E}</style>';
if (empty($_SESSION['ok'])) {
    echo $css . '<main><h1>Masuk pengelola</h1><form method="post"><input type="password" name="pw" placeholder="Password" required autofocus> <button class="p">Masuk</button></form>' . (isset($err) ? '<p class="e">' . e($err) . '</p>' : '') . '</main>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['tk'], (string)($_POST['tk'] ?? ''))) {
    $rows = baca();
    foreach ($rows as $i => $r) {
        if (($r['id'] ?? '') !== ($_POST['id'] ?? '')) continue;
        if (($_POST['aksi'] ?? '') === 'selesai') $rows[$i]['s'] = empty($r['s']) ? 1 : 0;
        if (($_POST['aksi'] ?? '') === 'hapus') unset($rows[$i]);
    }
    tulis(array_values($rows)); header('Location: admin.php'); exit;
}

$rows = array_reverse(baca());
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="laporan-smart-waste.csv"');
    $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF"); fputcsv($f, ['Waktu', 'Lokasi', 'Jenis', 'Keterangan', 'Status']);
    foreach ($rows as $r) fputcsv($f, [date('Y-m-d H:i', $r['t'] + 8 * 3600), $r['l'], $r['j'], $r['k'], empty($r['s']) ? 'Belum' : 'Selesai']);
    exit;
}
$tk = e($_SESSION['tk']);
echo $css . '<main><h1>Laporan masuk (' . count($rows) . ')</h1><p><a class="t p" href="?csv=1">Unduh CSV</a> <a class="t" href="?keluar=1">Keluar</a></p>';
if (!$rows) echo '<p>Belum ada laporan.</p>';
foreach ($rows as $r) {
    $b = '<input type="hidden" name="tk" value="' . $tk . '"><input type="hidden" name="id" value="' . e($r['id']) . '">';
    echo '<div class="c' . (empty($r['s']) ? '' : ' s') . '"><b>' . e($r['l']) . '</b> · ' . e($r['j']) . '<small>' . date('d/m/Y H:i', $r['t'] + 8 * 3600) . ' WITA' . ($r['k'] !== '' ? ' · ' . e($r['k']) : '') . '</small>'
        . '<div><form method="post">' . $b . '<button name="aksi" value="selesai">' . (empty($r['s']) ? 'Tandai selesai' : 'Buka lagi') . '</button></form> '
        . '<form method="post" onsubmit="return confirm(\'Hapus laporan ini?\')">' . $b . '<button name="aksi" value="hapus">Hapus</button></form></div></div>';
}
echo '</main>';
