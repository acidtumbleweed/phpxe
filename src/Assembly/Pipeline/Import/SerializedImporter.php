<?php

namespace Acidtumbleweed\Jetson\Assembly\Pipeline\Import;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;

/**
 * Serializes an Assembly to a .jet (Jetson Assembly) file.
 */
final class SerializedImporter implements IAssemblyImporter
{
    /**
     * @inheritDoc
     */
    public function ImportAssembly(string $filePath): Assembly|false
    {
        $filePath .= '.jet';

        if (!file_exists($filePath))
            return false;

        $contents = file_get_contents($filePath);

        if ($contents === false)
            return false;

        $potential = unserialize($contents);

        if ($potential instanceof Assembly)
            return $potential;

        return false;
    }
}
