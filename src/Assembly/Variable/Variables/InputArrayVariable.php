<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Exception;

/**
 * A variable represented by an array of IInputs specifically.
 */
class InputArrayVariable extends ArrayVariable
{
    /**
     * @param IInput[] $inputs
     */
    public function __construct(
        array $inputs
    )
    {
        $this->value = $inputs;
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new InputArrayVariable($arr['inputs']);
    }

    /**
     * Returns this variable's string form.
     * @return string
     */
    public function __toString(): string
    {
        if (!$this->HasValue())
            return '';

        return strval($this->value);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function Compile(IAssemblyContext $asm): string
    {
        $compiled = '';
        foreach ($this->value as $input)
        {
            if ($input instanceof IInput)
            {
                $variable = InputFetcher::Fetch($asm, $input);

                if ($variable instanceof IVariable)
                    $compiled .= $variable->Compile($asm);
            }
        }
        return $compiled;
    }
}
