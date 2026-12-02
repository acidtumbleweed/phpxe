<?php

namespace Acidtumbleweed\Phpxe\Tests\Fixtures;

use Acidtumbleweed\Phpxe\Compiler\Component\ICompilerComponent;

/**
 * Compile-time half: extends the runtime class and adds what only the compiler needs.
 */
final class GreetingCompiler extends Greeting implements ICompilerComponent
{
    public static function Template(): string
    {
        return '<p class="greeting"><[Message]></p>';
    }
}
