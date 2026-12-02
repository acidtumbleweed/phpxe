<?php

namespace Bench;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;

/**
 * Reads assemblies from a key/value cache (memcached, Redis...), falling back to another importer on a miss and
 * storing what it loaded. This is the "keep executables in memcache" idea.
 */
final class CacheImporter implements IAssemblyImporter
{
    /**
     * @param callable(string): mixed      $get Returns the cached Assembly, or false/null on a miss.
     * @param callable(string, Assembly): void $set
     */
    public function __construct(
        private $get,
        private $set,
        private IAssemblyImporter $fallback
    ) {}

    public function ImportAssembly(string $path): Assembly|false
    {
        // Include the build's modification time so a rebuild is never served stale (as AssemblyLoader does for APCu).
        $key = 'phpxe:' . md5($path) . ':' . @filemtime(dirname($path));
        $cached = ($this->get)($key);
        if ($cached instanceof Assembly)
            return $cached;

        $assembly = $this->fallback->ImportAssembly($path);
        if ($assembly !== false)
            ($this->set)($key, $assembly);
        return $assembly;
    }
}
