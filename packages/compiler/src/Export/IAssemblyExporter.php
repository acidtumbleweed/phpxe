<?php

namespace Acidtumbleweed\Phpxe\Compiler\Export;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;

/**
 * Writes an assembly to disk. $path has no extension; each exporter appends its own and pairs with an importer.
 */
interface IAssemblyExporter
{
    function ExportAssembly(Assembly $assembly, string $path): void;

    /** The runtime importer that reads what this exporter writes. */
    function Importer(): IAssemblyImporter;
}
