<?php

namespace Acidtumbleweed\Phpxe\Assembly\Pipeline;

use Acidtumbleweed\Phpxe\Assembly\Assembly;

/**
 * Reads an exported assembly. $path has no extension; each importer appends its own.
 */
interface IAssemblyImporter
{
    function ImportAssembly(string $path): Assembly|false;
}
