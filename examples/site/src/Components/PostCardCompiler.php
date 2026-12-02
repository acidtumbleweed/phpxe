<?php

namespace App\Components;

use Acidtumbleweed\Phpxe\Compiler\Component\ICompilerComponent;

/**
 * Compile-time half of <post-card>. Only used by `composer build`; it can be excluded from deployment.
 */
final class PostCardCompiler extends PostCard implements ICompilerComponent
{
    public static function Template(): string
    {
        return file_get_contents(__DIR__ . '/../../components/post-card.html');
    }
}
