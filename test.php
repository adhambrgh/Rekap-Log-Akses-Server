<?php

declare(strict_types=1);

require __DIR__ . '/log_summary.php';

$failures = 0;

function check(string $label, $expected, $actual): void
{
    global $failures;
    if ($expected === $actual) {
        echo "PASS  {$label}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$label}\n";
    echo "      expected: " . json_encode($expected) . "\n";
    echo "      actual:   " . json_encode($actual) . "\n";
}

// Kasus utama: file contoh dari soal.
$r = summarizeLog(__DIR__ . '/log.txt');
check('baris_valid', 8, $r['baris_valid']);
check('baris_tidak_valid', 1, $r['baris_tidak_valid']);
check('status.2xx', 5, $r['status']['2xx']);
check('status.4xx', 2, $r['status']['4xx']);
check('status.5xx', 1, $r['status']['5xx']);
check('endpoint_terlambat', [
    ['endpoint' => '/api/users', 'rata_rata_ms' => 393.33],
    ['endpoint' => '/api/login', 'rata_rata_ms' => 270.0],
    ['endpoint' => '/api/products', 'rata_rata_ms' => 75.0],
], $r['endpoint_terlambat']);
check('jam_tersibuk', ['rentang' => '08:00-08:59', 'jumlah_request' => 4], $r['jam_tersibuk']);

// Kasus tambahan: durasi desimal, tie-break alfabetis, baris kosong.
$tmp = tempnam(sys_get_temp_dir(), 'logtest');
file_put_contents($tmp, implode("\n", [
    '2026-01-01 05:30:00 GET /a 200 100.5ms',
    '2026-01-01 05:45:00 GET /b 200 200ms',
    '',
    '2026-01-01 05:59:59 GET /b 500 100.5ms',
    '2026-01-01 06:00:00 GET /c 302 50ms',
    'rusak baris ini',
    '2026-13-40 99:99:99 GET /x 200 1ms',
]) . "\n");
$r2 = summarizeLog($tmp);
unlink($tmp);

check('desimal+invalid count', 4, $r2['baris_valid']);
check('desimal: invalid baris', 3, $r2['baris_tidak_valid']);
check('urut rata rata desc', [
    ['endpoint' => '/b', 'rata_rata_ms' => 150.25],
    ['endpoint' => '/a', 'rata_rata_ms' => 100.5],
    ['endpoint' => '/c', 'rata_rata_ms' => 50.0],
], $r2['endpoint_terlambat']);
check('jam tersibuk tie -> jam terawal', ['rentang' => '05:00-05:59', 'jumlah_request' => 3], $r2['jam_tersibuk']);
check('status 3xx tidak masuk grup', ['2xx' => 2, '4xx' => 0, '5xx' => 1], $r2['status']);

echo "\n" . ($failures === 0 ? "SEMUA TEST LULUS\n" : "{$failures} TEST GAGAL\n");
exit($failures === 0 ? 0 : 1);
