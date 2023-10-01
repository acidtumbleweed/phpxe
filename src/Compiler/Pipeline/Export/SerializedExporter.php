<?php

namespace Acidtumbleweed\Jetson\Compiler\Pipeline\Export;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Compiler\Pipeline\IAssemblyExporter;

/**
 * Exports Assemblies to a serialized '.jet' Assembly file that can be later unsterilized back to an Assembly.
 */
final class SerializedExporter implements IAssemblyExporter
{
    /**
     * @inheritDoc
     */
    function ExportAssembly(Assembly $asm, string $filePath): bool
    {
        $encoded = gzencode(serialize($asm));
        if($encoded === false)
            return false;
        return file_put_contents($filePath . '.jam', $encoded) !== false;
    }
}
