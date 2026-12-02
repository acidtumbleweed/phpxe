<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <is_first>, <is_last> and <is_at index="2"> (each optionally with "not") inside a <foreach>.
 */
final class CursorInstruction extends InstructionArray
{
    use RestoresState;

    public const FIRST = 0;
    public const LAST = 1;
    public const AT = 2;

    public function __construct(
        private int $kind,
        private bool $not = false,
        private ?IInput $index = null
    ) {}

    public function Kind(): int { return $this->kind; }

    public function IsNegated(): bool { return $this->not; }

    public function Index(): ?IInput { return $this->index; }

    public function Process(Context $ctx): void
    {
        $cursor = $ctx->Loop() ?? throw new AssemblyException('<is_first>, <is_last> and <is_at> must be used inside a <foreach>.');

        $match = match ($this->kind)
        {
            self::FIRST => $cursor->IsFirst(),
            self::LAST => $cursor->IsLast(),
            self::AT => $cursor->index === (int)(string)$this->index?->Resolve($ctx),
        };

        if ($match !== $this->not)
            $ctx->ExecuteInstructions($this->children);
    }
}
