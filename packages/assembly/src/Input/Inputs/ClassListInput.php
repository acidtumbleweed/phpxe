<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Condition;
use Acidtumbleweed\Phpxe\Assembly\Native\Runtime;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * The merged value of class="..." and any class:name="condition" toggles on the same element:
 *
 *   <a class="nav-link" class:active="{item[section]} eq {section}" class:new="{item[new]}">
 *
 * renders class="nav-link active" when the first condition passes, and so on.
 */
final class ClassListInput implements IInput
{
    use RestoresState;

    /**
     * @param IInput|null              $base    The element's class="..." value, if any.
     * @param array<string, Condition> $toggles Class name => condition that adds it.
     */
    public function __construct(
        private ?IInput $base,
        private array $toggles
    ) {}

    public function Base(): ?IInput { return $this->base; }

    /** @return array<string, Condition> */
    public function Toggles(): array { return $this->toggles; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $classes = $this->base === null ? '' : Runtime::Classes((string)$this->base->Resolve($ctx, $strict));

        foreach ($this->toggles as $name => $condition)
            if ($condition->Test($ctx) && !in_array($name, explode(' ', $classes), true))
                $classes .= ($classes === '' ? '' : ' ') . $name;

        return new StringVariable($classes);
    }
}
