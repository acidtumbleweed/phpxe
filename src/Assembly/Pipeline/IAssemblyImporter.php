<?php

namespace Acidtumbleweed\Jetson\Assembly\Pipeline;

use Acidtumbleweed\Jetson\Assembly\Assembly;

/**
 * The core interface for all Assembly Importers, a way for users to define a custom
 * method for importing a custom formatted file for a Jetson Assembly.
 * By default, Jetson supports two methods that use built-in PHP methods:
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
