<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * The components an assembly references, addressed by index. Each assembly (including every component template)
 * has its own registry, so indices are only meaningful within the assembly that owns them.
 */
final class ComponentRegistry
{
    use RestoresState;

    /** @var ComponentMetaData[] */
    private array $metadata = [];

    /** @var array<int, Assembly|null> Embedded template assemblies; null = load "com/<name>" at runtime. */
    private array $assemblies = [];

    public function Count(): int
    {
        return count($this->metadata);
    }

    public function Add(ComponentMetaData $metadata, ?Assembly $embedded = null): int
    {
        $this->metadata[] = $metadata;
        $this->assemblies[] = $embedded;
        return count($this->metadata) - 1;
    }

    public function Embed(int $index, Assembly $assembly): void
    {
        $this->MetaData($index);
        $this->assemblies[$index] = $assembly;
    }

    public function MetaData(int $index): ComponentMetaData
    {
        return $this->metadata[$index] ?? throw new AssemblyException("No component registered at index $index.");
    }

    /** The embedded template assembly at $index, or null if it is loaded from "com/<name>". */
    public function Embedded(int $index): ?Assembly
    {
        return $this->assemblies[$index] ?? null;
    }

    public function ResolveAssembly(int $index, ?AssemblyLoader $loader): Assembly
    {
        $embedded = $this->assemblies[$index] ?? null;
        if ($embedded !== null)
            return $embedded;

        $name = $this->MetaData($index)->Name();
        if ($loader === null)
            throw new AssemblyException("Component '$name' is not embedded and no AssemblyLoader was provided to load it.");

        return $loader->Load('com/' . $name);
    }
}
