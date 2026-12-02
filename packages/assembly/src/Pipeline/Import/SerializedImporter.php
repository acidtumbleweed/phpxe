<?php

namespace Acidtumbleweed\Phpxe\Assembly\Pipeline\Import;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;

/**
 * Serializes an Assembly to a .jet (phpxe Assembly) file.
 */
final class SerializedImporter implements IAssemblyImporter
{
    /**
     * @inheritDoc
     */
    public function ImportAssembly(string $filePath): Assembly|false
    {
        $contents = file_get_contents($filePath . '.jam');

        if ($contents === false)
            return false;

        $potential = unserialize(gzdecode($contents));

        if ($potential instanceof Assembly)
            return $potential;

        return false;
    }
}
