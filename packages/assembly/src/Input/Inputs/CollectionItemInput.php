<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * {field} - a field of the current <foreach> item ({.} is the item itself).
 */
final class CollectionItemInput implements IInput
{
    use RestoresState;

    public function __construct(
        private string|int $field
    ) {}

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $cursor = $ctx->Cursor();
        if ($cursor === null)
        {
            if ($strict)
                throw new AssemblyException("Collection field '{$this->field}' was used outside of a <foreach>.");
            return null;
        }

        $variable = $cursor->Field($this->field);
        if ($variable === null && $strict)
            throw new AssemblyException("The current collection item has no field '{$this->field}'.");
        return $variable;
    }
}
