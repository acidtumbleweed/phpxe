<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\IAssemblyContext;
use Acidtumbleweed\Phpxe\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Phpxe\Assembly\Input\IInputStatic;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\InputArrayVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;

final class InputSequentialMixed implements IInputDynamic
{
    private IntVariable $handle;

    private ?ArrayVariable $array = null;

    /**
     * @param IInputDynamic[]|IInputStatic[] $inputs
     */
    public function __construct(
        private readonly array $inputs
    )
    {
        $this->handle = new IntVariable();
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new InputSequentialMixed($arr['inputs']);
    }

    /**
     * @inheritDoc
     */
    function GetHandle(): IVariable
    {
        return $this->handle;
    }

    /**
     * @inheritDoc
     */
    function GetValue(IAssemblyContext $asm): IVariable|bool
    {
        if ($this->array != null)
            return $this->array;

        $arr = [];

        foreach ($this->inputs as $input)
        {
            if ($input instanceof IInputDynamic)
                $arr []= $input->GetValue($asm);
            elseif ($input instanceof IInputStatic)
                $arr []= $input->GetStatic();
            else
                return false;
        }

        $this->array = new InputArrayVariable($arr);

        return $this->array;
    }
}
