<?php

namespace Acidtumbleweed\Phpxe\Compiler\Export;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\SerializedImporter;

/**
 * Writes gzip-compressed, serialized assemblies (*.pxe).
 */
final class SerializedExporter implements IAssemblyExporter
{
    public function ExportAssembly(Assembly $assembly, string $path): void
    {
        Files::Write($path . SerializedImporter::EXTENSION, gzencode(serialize($assembly), 9));
    }

    public function Importer(): IAssemblyImporter
    {
        return new SerializedImporter();
    }
}
