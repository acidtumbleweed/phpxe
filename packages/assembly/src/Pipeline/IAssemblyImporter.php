<?php

namespace Acidtumbleweed\Phpxe\Assembly\Pipeline;

use Acidtumbleweed\Phpxe\Assembly\Assembly;

/**
 * The core interface for all Assembly Importers, a way for users to define a custom
 * method for importing a custom formatted file for a phpxe Assembly.
 * By default, phpxe supports two methods that use built-in PHP methods:
 *  1) serialized: Serializes the Assembly to a .jet file
 *  2) php: Serializes the Assembly to a raw PHP file that can be included as data into another script.
 */
interface IAssemblyImporter
{
    /**
     * Attempts to parse the file into an Assembly object.
     * @param string $filePath
     * @return Assembly|false
     */
    function ImportAssembly(string $filePath): Assembly|false;
}
