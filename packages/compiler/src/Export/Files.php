<?php

namespace Acidtumbleweed\Phpxe\Compiler\Export;

use Acidtumbleweed\Phpxe\Compiler\CompileException;

/**
 * @internal
 */
final class Files
{
    /** Writes atomically (temp file + rename) so a running site never reads a half-written assembly. */
    public static function Write(string $file, string $contents): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir))
            throw new CompileException("Can not create directory '$dir'.");

        $temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($temp, $contents) === false || !rename($temp, $file))
        {
            @unlink($temp);
            throw new CompileException("Can not write '$file'.");
        }
    }
}
