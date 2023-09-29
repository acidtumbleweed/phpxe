<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by an array.
 */
abstract class ArrayVariable implements IVariable
{
    protected ?array $value;

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return void
     */
    protected function __set_state_parent(array $arr): void
    {
        $this->value = $arr['value'];
    }

    /**
     * @inheritDoc
     */
    public function HasValue(): bool
    {
        return $this->value != null;
    }

    /**
     * @inheritDoc
     */
    public function GetValue(): ?array
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function TrySet(string $input): bool
    {
        $potential = json_decode($input);

        if (!is_array($potential))
            return false;

        $this->value = $potential;

        return true;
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
     * Returns the number of elements in the array.
     * @return int
     */
    public function Count(): int
    {
        return count($this->value);
    }

    /**
     * Retrieves the element in this array at the specified index.
     * @param int $index
     * @return mixed
     */
    public function ElementAt(int $index): mixed
    {
        if (!$this->HasValue())
            return null;

        return $this->value[$index];
    }

    /**
     * A utility method that invokes a callable for each element in the array. The callable should have this signature:
     * function callback(int $index, mixed $element)
     * @param callable $callback
     * @return bool
     */
    public function ForEach(callable $callback): bool
    {
        if (!$this->HasValue())
            return true;

        $i = 0;

        foreach ($this->value as $element)
        {
            if (false === $callback($i++, $element))
                return false;
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function Compile(IAssemblyContext $asm): string
    {
        return implode('', $this->value);
    }
}
