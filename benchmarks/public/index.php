<?php

/*
 * HTTP endpoint for the benchmarks: /?e=twig&s=blog, or /?store=apcu for phpxe with a given assembly store.
 */

use Bench\Data;
use Bench\Engines;
use Bench\Stores;

require __DIR__ . '/../vendor/autoload.php';

$scenario = $_GET['s'] ?? 'blog';
$data = Data::For($scenario);

if (isset($_GET['store']))
{
    $ctx = Stores::Loader($_GET['store'])->Context($scenario);
    foreach ($data as $name => $value)
        $ctx->Set($name, $value);
    $ctx->Execute();
}
else
    echo Engines::Make($_GET['e'] ?? 'phpxe')($scenario, $data);
