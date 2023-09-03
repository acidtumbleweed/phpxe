<?php

namespace Acidtumbleweed\Jetson\Assembly\Stack;

/**
 * A stack that the compiler uses to manage a reference to the order in which elements that can have children
 * are processed in addition to their children.
 */
final class ProcessStack implements IProcessStack
{
    /**
     * Used to manage the state of each stack.
     * @var array
     */
    private array $_map = [];

    /**
     * Keeps track of the last stack that was pushed to.
     * @var ProcessStacks[]
     */
    private array $_typeStack = [];

    /**
     * Keeps track of the last type that was popped in the prior tick.
     * @var ProcessStacks|false
     */
    private ProcessStacks|false $_lastPoppedType = false;

    /**
     * The primary constructor for the CompilerStack, which initializes its map.
     */
    public function __construct()
    {
        $this->_InitializeMap();
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        // We should never actually save a stack to the assembly.
        // This is just a failsafe so that our exports work without this breaking it.
        return new ProcessStack();
    }

    /**
     * @inheritDoc
     */
    public function Push(string|int $key, string|int $id, mixed $entry): bool
    {
        $stack = ProcessStacks::from($key);
        $this->_map[(int)$key] []= new ProcessStackEntry($id, $stack, $entry);
        $this->_typeStack []= $stack;
        return true;
    }

    /**
     * @inheritDoc
     */
    public function Pop(string|int $key): ProcessStackEntry|false
    {
        if (empty($this->_map[(int)$key])) return false;
        $this->_lastPoppedType = array_pop($this->_typeStack);
        return array_pop($this->_map[(int)$key]);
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
    function Peek(string|int $key): ProcessStackEntry|false
    {
        if (!isset($this->_map[$key]))
            return false;

        $count = count($this->_map[$key]);

        if ($count == 0)
            return false;

        return $this->_map[$key][$count-1];
    }

    /**
     * @inheritDoc
     */
    function PeekLevel(int|string $key, int $level): ProcessStackEntry|false
    {
        if ($level < 0)
            return false;

        elseif ($level == 0)
            return $this->Peek($key);

        $count = count($this->_map[$key]);

        if ($level >= $count)
            return false;

        return $this->_map[$key][$count-(1+$level)];
    }

    /**
     * @inheritDoc
     */
    function Count(string|int $key): int
    {
        return count($this->_map[$key]);
    }

    /**
     * Initialized the mapping of compiler stacks.
     * @return void
     */
    private function _InitializeMap(): void
    {
        $this->_map[ProcessStacks::Array->value] = [];
    }

    /**
     * @inheritDoc
     */
    function LastStack(): ProcessStacks|false
    {
        if (count($this->_typeStack) == 0)
            return false;

        $last = array_key_last($this->_typeStack);

        if ($last == null)
            return false;

        return $this->_typeStack[$last];
    }

    /**
     * @inheritDoc
     */
    function LastPoppedStack(): ProcessStacks|false
    {
        return $this->_lastPoppedType;
    }
}
