<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Input\IInputStatic;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StaticArrayVariable;

final class InputSequentialStatic implements IInputStatic
{
    private ArrayVariable $array;

    /**
     * @param IInputStatic[] $inputs
     */
    public function __construct(
        ArrayVariable|array $inputs
    )
    {
        if ($inputs instanceof ArrayVariable)
        {
            $this->array = $inputs;
        }
        else
        {
            $arr = [];

            foreach ($inputs as $input)
                $arr []= $input->GetStatic();

            $this->array = new StaticArrayVariable($arr);
        }
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new InputSequentialStatic($arr['array']);
    }

    /**
     * @inheritDoc
     */
    function GetStatic(): IVariable
    {
        return $this->array;
    }
}
