<?php

namespace Acidtumbleweed\Phpxe\Assembly;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;

/**
 * Loads assemblies by name from a build directory (e.g. "index" -> build/index.php, "com/card" -> build/com/card.php).
 * If the build contains a runtime.php (plugin runtime classes and services), it is loaded too.
 *
 * Loaded assemblies are memoized for the lifetime of the loader and, when APCu is available and a cache prefix is
 * given, cached across requests. Paths are resolved at runtime, so a build directory can be moved or deployed freely.
 */
final class AssemblyLoader
{
    /** @var array<string, Assembly> */
    private array $loaded = [];

    public function __construct(
        private readonly string $root,
        private readonly IAssemblyImporter $importer = new PhpImporter(),
        private readonly ?string $apcuPrefix = null
    )
    {
        // The build bundles plugin runtime classes and services; load them so this folder is all a site needs.
        $runtime = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . 'runtime.php';
        if (is_file($runtime))
            require_once $runtime;
    }

    public function Root(): string
    {
        return $this->root;
    }

    /**
     * Makes an in-memory assembly available under a name (useful for tests and for compiling on the fly).
     */
    public function Register(string $name, Assembly $assembly): void
    {
        $this->loaded[$name] = $assembly;
    }

    /**
     * Loads an assembly by name: "index", "blog/post", "com/card". A name is one or more non-empty segments separated
     * by "/"; no segment starts with "." and none holds "\\", ":" or a control character (so never "..", a hidden file,
     * an absolute path or a drive letter). Anything else is refused before a file is touched, so a name taken from a
     * request (Context($_GET['page'])) can't reach a file outside the build.
     */
    public function Load(string $name): Assembly
    {
        if (isset($this->loaded[$name]))
            return $this->loaded[$name];

        if (!self::IsValidName($name))
            throw new AssemblyException("'$name' isn't an assembly name: it must be a relative path inside the build, without '..' or hidden segments.");

        $useApcu = $this->apcuPrefix !== null && function_exists('apcu_enabled') && apcu_enabled();
        // Every build rewrites files in the build folder, which changes its modification time, so entries from an
        // older build are never served.
        $key = $this->apcuPrefix . @filemtime($this->root) . ':' . $name;

        if ($useApcu)
        {
            $cached = apcu_fetch($key, $hit);
            if ($hit && $cached instanceof Assembly)
                return $this->loaded[$name] = $cached;
        }

        $path = rtrim($this->root, '/\\') . DIRECTORY_SEPARATOR . $name;
        $assembly = $this->importer->ImportAssembly($path);
        if ($assembly === false)
            throw new AssemblyException("Failed to load assembly '$name' from '$path'.");

        // A natively compiled assembly holds a closure, which can't be stored in APCu; opcache already keeps it
        // in shared memory.
        if ($useApcu && $assembly->Native() === null)
            apcu_store($key, $assembly);

        return $this->loaded[$name] = $assembly;
    }

    /**
     * Whether a name can be loaded from the build folder (see Load).
     */
    public static function IsValidName(string $name): bool
    {
        return preg_match('~^(?:[^/\\\\:.\x00-\x1f][^/\\\\:\x00-\x1f]*)(?:/[^/\\\\:.\x00-\x1f][^/\\\\:\x00-\x1f]*)*$~D', $name) === 1;
    }

    /**
     * Convenience: load an assembly and return a ready-to-use context for it.
     */
    public function Context(string $name): Context
    {
        return $this->Load($name)->CreateContext($this);
    }
}
