<?php

namespace Acidtumbleweed\Jetson\Compiler\Pipeline;

use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;

/**
 * Represents a Pipeline Registry Entry, mapped by a key which includes its exporter and importer.
 */
final class PipelineEntry
{
    /**
     * @param IAssemblyExporter $exporter The type that can export Assemblies to a file
     * @param IAssemblyImporter $importer The type that can reap files exported by the exporter, and into an Assembly
     */
    function __construct(
        private readonly IAssemblyExporter $exporter,
        private readonly IAssemblyImporter $importer
    ) {}

    /**
     * Returns a handle to the Assembly Exporter for this entry.
     * @return IAssemblyExporter
     */
    public function Exporter(): IAssemblyExporter
    {
        return $this->exporter;
    }

    /**
     * Returns a handle to the Assembly Importer for this entry.
     * @return IAssemblyImporter
     */
    public function Importer(): IAssemblyImporter
    {
        return $this->importer;
    }
}
