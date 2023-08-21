<?php

namespace Acidtumbleweed\Jetson\Assembly\Pipeline\Import;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;

/**
 * Includes a raw PHP file as data representing an Assembly.
 */
final class PhpImporter implements IAssemblyImporter
{
    /**
     * @inheritDoc
     */
    public function ImportAssembly(string $filePath): Assembly|false
    {
        $filePath .= '.php';

        if (!file_exists($filePath))
            return false;

        $data = include $filePath;

        if ($data instanceof Assembly)
            return $data;

        unset($data);

        return false;
    }
}
