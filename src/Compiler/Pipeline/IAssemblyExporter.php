<?php

namespace Acidtumbleweed\Jetson\Compiler\Pipeline;

use Acidtumbleweed\Jetson\Assembly\Assembly;

/**
 * The core interface for all Assembly Exporter objects, which defines unique methods to save Assemblies to
 * custom file types.
 */
interface IAssemblyExporter
{
    /**
     * Attempts to export the specified Assembly to the provided file path.
     * @param Assembly $asm
     * @param string $filePath
     * @return bool
     */
    function ExportAssembly(Assembly $asm, string $filePath): bool;
}
