<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * Markup with inputs spliced in. The compiler merges all adjacent static markup and inline inputs into one of these,
 * so most pages execute as a handful of echo calls. Input values are HTML-escaped (HtmlVariable excepted).
 */
final class HtmlInstruction implements IInstruction
{
    use RestoresState;

    /**
     * @param array<string|IInput> $segments
     */
    public function __construct(
        private array $segments = []
    ) {}

    /** @return array<string|IInput> */
    public function Segments(): array { return $this->segments; }

    public function Append(string|IInput $segment): void
    {
        $last = count($this->segments) - 1;
        if (is_string($segment) && $last >= 0 && is_string($this->segments[$last]))
            $this->segments[$last] .= $segment;
        elseif ($segment !== '')
            $this->segments[] = $segment;
    }

    public function Process(Context $ctx): void
    {
        foreach ($this->segments as $segment)
        {
            if (is_string($segment))
            {
                echo $segment;
                continue;
            }

            $value = $segment->Resolve($ctx);
            if ($value !== null)
                echo Variables::Escape($value);
        }
    }
}
