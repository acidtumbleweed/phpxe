<?php

namespace Acidtumbleweed\Jetson\Compiler\Pipeline\Export;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Compiler\Pipeline\IAssemblyExporter;

/**
 * Exports Assemblies to a raw PHP file that can be later included as an Assembly.
 */
final class PhpExporter implements IAssemblyExporter
{
    /**
     * @inheritDoc
     */
    function ExportAssembly(Assembly $asm, string $filePath): bool
    {
        $filePath .= '.php';

        $potential = var_export($this, true);

        if ($potential == null)
            return false;

        return file_put_contents($filePath, '<?php return ' . $potential . '; ?>') !== false;
    }
}
