<?php

namespace Acidtumbleweed\Jetson\Compiler\Stack;

/**
 * A stack that holds onto primarily instructions so that
 * the compiler/runtime can process them.
 */
final class CompilerStack implements IStackMap
{
    /**
     * Used to manage the state of each stack.
     * @var array
     */
    private array $_map = [];

    /**
     * The primary constructor for the CompilerStack, which initializes its map.
     */
    public function __construct()
    {
        $this->_InitializeMap();
    }

    /**
     * @inheritDoc
     */
    public function Push(string|int $key, string|int $id, mixed $entry): bool
    {
        $arr = &$this->_map[(int)$key];
        if ($this->IsEnd($key, $id)) return false;
        $arr []= new CompilerStackEntry($id, CompilerStacks::from($key), $entry);
        return true;
    }

    /**
     * @inheritDoc
     */
    public function Pop(string|int $key): CompilerStackEntry|false
    {
        $arr = &$this->_map[(int)$key];
        if (empty($arr)) return false;
        return array_pop($arr);
    }

    /**
     * @inheritDoc
     */
    function IsEnd(string|int $key, int|string $id): bool
    {
        $entry = $this->Peek($key);

        if ($entry === false)
            return false;

        $entryId = $entry->id;

        if (is_int($id) && is_int($entryId))
            return $id == $entryId;

        elseif (is_string($id) && is_string($entryId))
            return strcmp($id, $entryId) == 0;

        return false;
    }

    /**
     * @inheritDoc
     */
    function Peek(string|int $key): CompilerStackEntry|false
    {
        $collection = &$this->_map[$key];

        if (count($collection) == 0)
            return false;

        return end($collection)[1];
    }

    /**
     * @inheritDoc
     */
    function PeekLevel(int|string $key, int $level): CompilerStackEntry|false
    {
        if ($level < 0)
            return false;

        elseif ($level == 0)
            return $this->Peek($key);

        $collection = &$this->_map[$key];

        if ($level >= count($collection))
            return false;

        return $collection[count($collection)-(1+$level)];
    }

    /**
     * @inheritDoc
     */
    function Count(string|int $key): int
    {
        $collection = &$this->_map[$key];

        return count($collection);
    }

    /**
     * Initialized the mapping of compiler stacks.
     * @return void
     */
    private function _InitializeMap(): void
    {
        $this->_map[CompilerStacks::Array->value] = [];
    }
}
