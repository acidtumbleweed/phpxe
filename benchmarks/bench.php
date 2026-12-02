<?php

/*
 * CLI benchmark: php bench.php [iterations]
 * Run with opcache enabled for the CLI so compiled templates are served from memory, as in PHP-FPM:
 *   php -d opcache.enable_cli=1 bench.php
 */

use Bench\Data;
use Bench\Engines;

require __DIR__ . '/vendor/autoload.php';

$iterations = (int)(array_values(array_filter(array_slice($argv, 1), 'is_numeric'))[0] ?? 2000);
$engines = Engines::NAMES;
$scenarios = ['hello', 'blog', 'table'];

if (!ini_get('opcache.enable_cli'))
    fwrite(STDERR, "warning: opcache.enable_cli is off; run with -d opcache.enable_cli=1\n");

// 1. Compile everything, then measure in a new process started more than opcache.file_update_protection (2s) later:
// opcache refuses to cache files written shortly before the process started, which would make every per-request
// number include PHP's own compile time for engines that include their compiled files on each request.
if (!in_array('--measure', $argv, true))
{
    foreach ($engines as $engine)
        Engines::Prepare($engine);
    sleep((int)ini_get('opcache.file_update_protection') + 1);
    $args = implode(' ', array_map('escapeshellarg', array_slice($argv, 1)));
    passthru(escapeshellarg(PHP_BINARY) . ' -d opcache.enable_cli=' . (int)ini_get('opcache.enable_cli') . ' ' . escapeshellarg(__FILE__) . " $args --measure", $status);
    exit($status);
}

foreach ($scenarios as $scenario)
{
    $expected = null;
    foreach ($engines as $engine)
    {
        $html = Engines::Normalize(Engines::Make($engine)($scenario, Data::For($scenario)));
        $expected ??= $html;
        if ($html !== $expected)
        {
            fwrite(STDERR, "Output mismatch: $engine/$scenario\n--- phpxe\n$expected\n--- $engine\n$html\n");
            exit(1);
        }
    }
    fprintf(STDERR, "%-6s identical output across %d engines (%d bytes)\n", $scenario, count($engines), strlen($expected));
}

$median = function (array $values): float { sort($values); return $values[intdiv(count($values), 2)]; };

// 2. Time it. Each sample is a batch; we report the median batch to filter noise.
$results = [];
foreach ($scenarios as $scenario)
{
    $data = Data::For($scenario);
    $n = $scenario === 'table' ? max(20, intdiv($iterations, 20)) : $iterations;

    foreach ($engines as $engine)
    {
        // Warm: one engine instance renders repeatedly (pure template execution).
        $render = Engines::Make($engine);
        for ($i = 0; $i < 20; ++$i) $render($scenario, $data);
        $samples = [];
        for ($batch = 0; $batch < 7; ++$batch)
        {
            $start = hrtime(true);
            for ($i = 0; $i < $n; ++$i) $render($scenario, $data);
            $samples[] = (hrtime(true) - $start) / $n / 1000;
        }
        $results[$scenario][$engine]['warm'] = $median($samples);

        // Request: a new engine for every render (bootstrap + load compiled template + render).
        $samples = [];
        for ($batch = 0; $batch < 7; ++$batch)
        {
            $start = hrtime(true);
            for ($i = 0; $i < $n; ++$i) Engines::Make($engine)($scenario, $data);
            $samples[] = (hrtime(true) - $start) / $n / 1000;
        }
        $results[$scenario][$engine]['request'] = $median($samples);
    }
}

// 3. Cold: compile from scratch into an empty cache, then render once.
foreach ($engines as $engine)
{
    $samples = [];
    for ($run = 0; $run < 5; ++$run)
    {
        $dir = sys_get_temp_dir() . "/phpxe-bench-cold-$engine-" . bin2hex(random_bytes(4));
        $start = hrtime(true);
        Engines::Prepare($engine, $dir);
        Engines::Make($engine, $dir)('blog', Data::For('blog'));
        $samples[] = (hrtime(true) - $start) / 1e6;
        exec('rm -rf ' . escapeshellarg($dir));
    }
    $results['cold'][$engine] = $median($samples);
}

echo json_encode(['php' => PHP_VERSION, 'iterations' => $iterations, 'results' => $results], JSON_PRETTY_PRINT), "\n";
