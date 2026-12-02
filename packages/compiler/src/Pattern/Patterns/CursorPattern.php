<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\CursorInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <is_first>, <is_last>, <is_at index="2"> (all support "not").
 */
final class CursorPattern implements IPattern
{
    public function __construct(
        private readonly int $kind
    ) {}

    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        $index = $this->kind === CursorInstruction::AT ? $ctx->RequireAttributeInput($element, 'index') : null;
        return new CursorInstruction($this->kind, $element->HasAttribute('not'), $index);
    }
}
