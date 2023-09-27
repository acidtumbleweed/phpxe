<?php

namespace Acidtumbleweed\Jetson\Assembly\Input\Inputs;

use Acidtumbleweed\Jetson\Assembly\Collection\CollectionStackEntry;
use Acidtumbleweed\Jetson\Assembly\Collection\ICollection;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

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
    public function GetValue(IAssemblyContext $asm): IVariable|false
    {
        $collectionEntry = $asm->Stack()->Peek(ProcessStacks::Collection->value);

        if ($collectionEntry === false)
            return false;

        if ($collectionEntry->value instanceof CollectionStackEntry)
            return $collectionEntry->value->Retrieve($this->handle);

        return false;
    }
}