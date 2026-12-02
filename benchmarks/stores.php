<?php

/*
 * Where should compiled phpxe assemblies live between requests?
 *   php -d opcache.enable_cli=1 -d apc.enable_cli=1 stores.php
 * Each "request" builds a new loader, loads the blog page and its 2 components, and renders it.
 */

use Bench\Data;
use Bench\Engines;
use Bench\Stores;

require __DIR__ . '/vendor/autoload.php';

$iterations = (int)(array_values(array_filter(array_slice($argv, 1), 'is_numeric'))[0] ?? 2000);
if (!in_array('--measure', $argv, true))
{
    // Compile, then measure in a new process (see bench.php for why).
    Engines::Prepare('phpxe');
    Engines::Prepare('phpxe-native');
    sleep((int)ini_get('opcache.file_update_protection') + 1);
    $ini = ' -d opcache.enable_cli=' . (int)ini_get('opcache.enable_cli') . ' -d apc.enable_cli=' . (int)ini_get('apc.enable_cli');
    passthru(escapeshellarg(PHP_BINARY) . $ini . ' ' . escapeshellarg(__FILE__) . ' ' . (int)$iterations . ' --measure', $status);
    exit($status);
}
$data = Data::For('blog');
$names = ['blog', 'com/bench-layout', 'com/post-card'];
$median = function (array $v): float { sort($v); return $v[intdiv(count($v), 2)]; };

$results = [];
foreach (Stores::Names() as $store)
{
    // Prime the cache (first request misses and stores).
    $loader = Stores::Loader($store);
    foreach ($names as $name) $loader->Load($name);

    $load = $total = [];
    for ($batch = 0; $batch < 7; ++$batch)
    {
        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i)
        {
            $loader = Stores::Loader($store);
            foreach ($names as $name) $loader->Load($name);
        }
        $load[] = (hrtime(true) - $start) / $iterations / 1000;

        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i)
        {
            $ctx = Stores::Loader($store)->Context('blog');
            foreach ($data as $k => $v) $ctx->Set($k, $v);
            $ctx->Render();
        }
        $total[] = (hrtime(true) - $start) / $iterations / 1000;
    }
    $results[$store] = ['load' => $median($load), 'request' => $median($total)];
}

$sizes = [
    'php' => array_sum(array_map(fn($n) => filesize(Engines::Cache('phpxe') . "/php/$n.php"), $names)),
    'pxe' => array_sum(array_map(fn($n) => filesize(Engines::Cache('phpxe') . "/pxe/$n.pxe"), $names)),
    'serialized' => array_sum(array_map(fn($n) => strlen(gzdecode(file_get_contents(Engines::Cache('phpxe') . "/pxe/$n.pxe"))), $names)),
];

echo json_encode(['opcache' => (bool)ini_get('opcache.enable_cli'), 'sizes' => $sizes, 'results' => $results], JSON_PRETTY_PRINT), "\n";
