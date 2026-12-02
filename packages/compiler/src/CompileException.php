<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Parser\Node\INode;

/**
 * A compile error, located in the source when possible.
 */
class CompileException extends \RuntimeException
{
    public static function At(string $message, ?INode $node, string $source = ''): self
    {
        $where = $source !== '' ? $source : 'source';
        if ($node !== null)
            $where .= ':' . $node->Position();
        return new self("$message ($where)");
    }
}
