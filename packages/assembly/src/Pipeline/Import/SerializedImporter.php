<?php

namespace Acidtumbleweed\Phpxe\Assembly\Pipeline\Import;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;

/**
 * Reads gzip-compressed, serialized assemblies (*.pxe). Only load files produced by your own build.
 */
final class SerializedImporter implements IAssemblyImporter
{
    public const EXTENSION = '.pxe';

    public function ImportAssembly(string $path): Assembly|false
    {
        $file = $path . self::EXTENSION;
        if (!is_file($file))
            return false;

        $contents = file_get_contents($file);
        $decoded = $contents === false ? false : gzdecode($contents);
        if ($decoded === false)
            return false;

        $assembly = unserialize($decoded);
        return $assembly instanceof Assembly ? $assembly : false;
    }
}
