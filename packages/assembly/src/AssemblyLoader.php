<?php

namespace Acidtumbleweed\Phpxe\Assembly;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\SerializedImporter;

/**
 * Loads assemblies by name from a build directory (e.g. "index" -> build/index.pxe, "com/card" -> build/com/card.pxe).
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
        private readonly IAssemblyImporter $importer = new SerializedImporter(),
        private readonly ?string $apcuPrefix = null
    ) {}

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

    public function Load(string $name): Assembly
    {
        if (isset($this->loaded[$name]))
            return $this->loaded[$name];

        $useApcu = $this->apcuPrefix !== null && function_exists('apcu_enabled') && apcu_enabled();
        $key = $this->apcuPrefix . $name;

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

        if ($useApcu)
            apcu_store($key, $assembly);

        return $this->loaded[$name] = $assembly;
    }

    /**
     * Convenience: load an assembly and return a ready-to-use context for it.
     */
    public function Context(string $name): Context
    {
        return $this->Load($name)->CreateContext($this);
    }
}
