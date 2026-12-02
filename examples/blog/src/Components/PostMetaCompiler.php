<?php

namespace App\Components;

use Acidtumbleweed\Phpxe\Compiler\Component\ICompilerComponent;

/**
 * Compile-time half of <post-meta>: only says where the template is. Used by `composer build`, not needed in
 * production (its interface lives in the compiler package, which isn't installed there).
 */
final class PostMetaCompiler extends PostMeta implements ICompilerComponent
{
    public static function Template(): string
    {
        return file_get_contents(__DIR__ . '/../../components/post-meta.html');
    }
}
