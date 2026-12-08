<?php

declare(strict_types=1);

const VALID_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

/**
 * Ringkas isi file log akses server.
 *
 * @return array{baris_valid:int,baris_tidak_valid:int,status:array<string,int>,endpoint_terlambat:list<array{endpoint:string,rata_rata_ms:float}>,jam_tersibuk:array{rentang:string,jumlah_request:int}}
 */
function summarizeLog(string $path): array
{
    $handle = fopen($path, 'r');
    if ($handle === false) {
        throw new RuntimeException("Tidak bisa membuka file: {$path}");
    }

    $valid = 0;
    $invalid = 0;
    $statusCount = ['2xx' => 0, '4xx' => 0, '5xx' => 0];
    $durasiPerEndpoint = []; // endpoint => [total_ms, jumlah]
    $perJam = [];            // "HH" => jumlah

    while (($line = fgets($handle)) !== false) {
        $parsed = parseLine($line);
        if ($parsed === null) {
            $invalid++;
            continue;
        }

        $valid++;
        [$hour, $endpoint, $status, $durasi] = $parsed;

        $group = intdiv($status, 100) . 'xx';
        if (isset($statusCount[$group])) {
            $statusCount[$group]++;
        }

        $durasiPerEndpoint[$endpoint] ??= [0.0, 0];
        $durasiPerEndpoint[$endpoint][0] += $durasi;
        $durasiPerEndpoint[$endpoint][1]++;

        $perJam[$hour] = ($perJam[$hour] ?? 0) + 1;
    }

    fclose($handle);

    $endpointRata = [];
    foreach ($durasiPerEndpoint as $endpoint => [$total, $count]) {
        $endpointRata[] = [
            'endpoint' => $endpoint,
            'rata_rata_ms' => round($total / $count, 2),
        ];
    }
    usort($endpointRata, static function (array $a, array $b): int {
        return [$b['rata_rata_ms'], $a['endpoint']] <=> [$a['rata_rata_ms'], $b['endpoint']];
    });
    $topEndpoints = array_slice($endpointRata, 0, 3);

    $jamTersibuk = ['rentang' => '-', 'jumlah_request' => 0];
    if ($perJam !== []) {
        $maxJam = null;
        $maxJumlah = -1;
        foreach ($perJam as $jam => $jumlah) {
            if ($jumlah > $maxJumlah || ($jumlah === $maxJumlah && $jam < $maxJam)) {
                $maxJam = $jam;
                $maxJumlah = $jumlah;
            }
        }
        $jamTersibuk = [
            'rentang' => sprintf('%s:00-%s:59', $maxJam, $maxJam),
            'jumlah_request' => $maxJumlah,
        ];
    }

    return [
        'baris_valid' => $valid,
        'baris_tidak_valid' => $invalid,
        'status' => $statusCount,
        'endpoint_terlambat' => $topEndpoints,
        'jam_tersibuk' => $jamTersibuk,
    ];
}

/**
 * Parse satu baris log. Kembalikan [hour, endpoint, status, durasi] atau null bila tidak valid.
 *
 * @return array{0:string,1:string,2:int,3:float}|null
 */
function parseLine(string $line): ?array
{
    $line = trim($line);
    if ($line === '') {
        return null;
    }

    $pattern = '/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2}) ([A-Z]+) (\S+) (\d{3}) (\d+(?:\.\d+)?)ms$/';
    if (preg_match($pattern, $line, $m) !== 1) {
        return null;
    }

    [, $tanggal, $jam, $method, $endpoint, $status, $durasi] = $m;

    [$y, $mo, $d] = array_map('intval', explode('-', $tanggal));
    if (!checkdate($mo, $d, $y)) {
        return null;
    }

    [$h, $i, $s] = array_map('intval', explode(':', $jam));
    if ($h > 23 || $i > 59 || $s > 59) {
        return null;
    }

    if (!in_array($method, VALID_METHODS, true)) {
        return null;
    }

    if (!str_starts_with($endpoint, '/')) {
        return null;
    }

    return [$jam[0] . $jam[1], $endpoint, (int) $status, (float) $durasi];
}

function main(array $argv): int
{
    if (!isset($argv[1])) {
        fwrite(STDERR, "Usage: php log_summary.php <path-log>\n");
        return 1;
    }

    $path = $argv[1];
    if (!is_file($path)) {
        fwrite(STDERR, "File tidak ditemukan: {$path}\n");
        return 1;
    }

    $result = summarizeLog($path);
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

    return 0;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    exit(main($argv));
}
