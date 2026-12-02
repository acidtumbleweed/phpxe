<?php

namespace Acidtumbleweed\Phpxe\Compiler\Export;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;

/**
 * Writes assemblies as PHP files (*.php) that return the assembly. Pair with opcache for the fastest loads.
 */
final class PhpExporter implements IAssemblyExporter
{
    public function ExportAssembly(Assembly $assembly, string $path): void
    {
        Files::Write($path . PhpImporter::EXTENSION, "<?php\n\nreturn " . var_export($assembly, true) . ";\n");
    }

    public function Importer(): IAssemblyImporter
    {
        return new PhpImporter();
    }
}
