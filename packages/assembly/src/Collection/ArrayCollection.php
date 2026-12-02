<?php

namespace Acidtumbleweed\Phpxe\Assembly\Collection;

use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * Collection over a list of rows (arrays, objects or scalars), e.g. the result of a database query.
 */
final class ArrayCollection implements ICollection
{
    private array $rows;

    public function __construct(iterable $rows)
    {
        $this->rows = is_array($rows) ? array_values($rows) : iterator_to_array($rows, false);
    }

    public function Count(): int
    {
        return count($this->rows);
    }

    public function Field(int $index, string|int $field): ?IVariable
    {
        if (!array_key_exists($index, $this->rows))
            return null;

        $row = $this->rows[$index];

        if ($field === '.')
            $value = $row;
        elseif (is_array($row))
            $value = $row[$field] ?? null;
        elseif (is_object($row))
            $value = $row->$field ?? null;
        else
            return null;

        return $value === null ? null : Variables::From($value);
    }
}
