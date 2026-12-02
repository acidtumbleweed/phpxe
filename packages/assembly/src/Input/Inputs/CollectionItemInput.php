<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Collection\CollectionStackEntry;
use Acidtumbleweed\Phpxe\Assembly\Collection\ICollection;
use Acidtumbleweed\Phpxe\Assembly\IAssemblyContext;
use Acidtumbleweed\Phpxe\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Phpxe\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * A Collection Item represents a named element of a Collection that is on the stack.
 * For example, if a collection on the stack has an element named "FirstName", you could use this
 * pattern to inject it into your markup:
 * <{FirstName}>
 */
final class CollectionItemInput implements IInputDynamic
{
    public function __construct(
        private readonly IntVariable|StringVariable $handle
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new CollectionItemInput($arr['handle']);
    }

    /**
     * @inheritDoc
     */
    public function GetHandle(): IVariable
    {
        return $this->handle;
    }

    /**
     * @inheritDoc
     */
    public function GetValue(IAssemblyContext $asm): IVariable|bool
    {
        $collectionEntry = $asm->Stack()->Peek(ProcessStacks::Collection->value);

        if ($collectionEntry === false)
            return false;

        if ($collectionEntry->value instanceof CollectionStackEntry)
            return $collectionEntry->value->Retrieve($this->handle);

        return false;
    }
}