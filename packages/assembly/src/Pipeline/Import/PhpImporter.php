<?php

namespace Acidtumbleweed\Phpxe\Assembly\Pipeline\Import;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;

/**
 * Reads assemblies exported as plain PHP (*.php). With opcache enabled the file is compiled once and kept in shared
 * memory, so loading skips disk reads, decompression and unserialize().
 */
final class PhpImporter implements IAssemblyImporter
{
    public const EXTENSION = '.php';

    public function ImportAssembly(string $path): Assembly|false
    {
        $file = $path . self::EXTENSION;
        if (!is_file($file))
            return false;

        $assembly = include $file;
        return $assembly instanceof Assembly ? $assembly : false;
    }
}
