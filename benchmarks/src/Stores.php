<?php

namespace Bench;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\SerializedImporter;

/**
 * Ways to store compiled phpxe assemblies between requests. Each Loader() call is what one request would do.
 */
final class Stores
{
    public static function Names(): array
    {
        $names = ['native (opcache)', 'opcache (.php)', 'disk (.pxe)', 'apcu', 'memcached', 'memcached+igbinary', 'redis', 'redis+igbinary'];
        return array_values(array_filter($names, fn($n) => match (true) {
            str_starts_with($n, 'apcu') => function_exists('apcu_enabled') && apcu_enabled(),
            str_starts_with($n, 'memcached') => class_exists(\Memcached::class) && (!str_contains($n, 'igbinary') || \Memcached::HAVE_IGBINARY),
            str_starts_with($n, 'redis') => class_exists(\Redis::class) && (!str_contains($n, 'igbinary') || defined('Redis::SERIALIZER_IGBINARY')),
            default => true,
        }));
    }

    public static function Loader(string $store): AssemblyLoader
    {
        $cache = Engines::Cache('phpxe');
        $pxe = new SerializedImporter();

        return match ($store)
        {
            'native (opcache)' => new AssemblyLoader(Engines::Cache('phpxe-native'), new PhpImporter()),
            'opcache (.php)' => new AssemblyLoader("$cache/php", new PhpImporter()),
            'disk (.pxe)' => new AssemblyLoader("$cache/pxe", $pxe),
            'apcu' => new AssemblyLoader("$cache/pxe", $pxe, 'phpxe:'),
            'memcached', 'memcached+igbinary' => (function () use ($store, $cache, $pxe) {
                $m = new \Memcached($store);                   // persistent connection, like a PHP-FPM worker keeps
                if (!$m->getServerList())
                {
                    $m->addServer('127.0.0.1', 11211);
                    $m->setOption(\Memcached::OPT_COMPRESSION, false);
                    $m->setOption(\Memcached::OPT_BINARY_PROTOCOL, true);
                    if ($store === 'memcached+igbinary')
                        $m->setOption(\Memcached::OPT_SERIALIZER, \Memcached::SERIALIZER_IGBINARY);
                }
                return new AssemblyLoader("$cache/pxe", new CacheImporter(fn($k) => $m->get($store . $k), fn($k, $a) => $m->set($store . $k, $a), $pxe));
            })(),
            'redis', 'redis+igbinary' => (function () use ($store, $cache, $pxe) {
                $r = new \Redis();
                $r->pconnect('127.0.0.1', 6379);
                $r->setOption(\Redis::OPT_SERIALIZER, $store === 'redis' ? \Redis::SERIALIZER_PHP : \Redis::SERIALIZER_IGBINARY);
                return new AssemblyLoader("$cache/pxe", new CacheImporter(fn($k) => $r->get($store . $k), fn($k, $a) => $r->set($store . $k, $a), $pxe));
            })(),
        };
    }
}
