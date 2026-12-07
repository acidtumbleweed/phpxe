<?php

namespace Acidtumbleweed\Phpxe\Compiler\Export;

use Acidtumbleweed\Phpxe\Compiler\CompileException;

/**
 * @internal
 */
final class Files
{
    /** Recursively copies $from into $to (only files ending in $extension, if given). */
    public static function Copy(string $from, string $to, string $extension = ''): void
    {
        if (!is_dir($from))
            throw new CompileException("Directory '$from' does not exist.");

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file)
        {
            if ($file->isDir() || ($extension !== '' && !str_ends_with($file->getFilename(), $extension)))
                continue;
            $relative = substr($file->getPathname(), strlen(rtrim($from, '/\\')) + 1);
            self::Write("$to/$relative", (string)file_get_contents($file->getPathname()));
        }
    }

    /**
     * Writes atomically (temp file + rename) so a running site never reads a half-written assembly. A file that already
     * holds exactly these bytes is left alone (no needless writes; and a read-only copy, such as a packed app's phar,
     * builds when its exported files are already in place).
     */
    public static function Write(string $file, string $contents): void
    {
        if (is_file($file) && filesize($file) === strlen($contents) && file_get_contents($file) === $contents)
            return;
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
