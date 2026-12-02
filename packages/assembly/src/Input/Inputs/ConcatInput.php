<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * Several inputs joined into one value, e.g. the attribute value "btn [Theme] (class)".
 */
final class ConcatInput implements IInput
{
    use RestoresState;

    /**
     * @param IInput[] $inputs
     */
    public function __construct(
        private array $inputs
    ) {}

    /** @return IInput[] */
    public function Inputs(): array { return $this->inputs; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $values = [];
        $hasHtml = false;
        foreach ($this->inputs as $input)
        {
            $value = $input->Resolve($ctx, $strict);
            if ($value !== null)
            {
                $values[] = $value;
                $hasHtml = $hasHtml || $value instanceof HtmlVariable;
            }
        }

        if (!$hasHtml)
            return new StringVariable(implode('', array_map('strval', $values)));

        // Mixing trusted markup with text: escape the text parts so the result is safe markup.
        return new HtmlVariable(implode('', array_map([Variables::class, 'Escape'], $values)));
    }
}
