<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern;

use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ChildrenPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ForEachPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\IfPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\VariableGroupPattern;
use Exception;
use ReflectionClass;
use ReflectionException;

final class PatternService implements IPatternService
{
    /**
     * Maintains an associative mapping to patterns registered to the compiler.
     * @var array
     */
    private array $patterns = [];

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function __construct()
    {
        if ($this->_RegisterCorePatterns())
            throw new Exception('[Jetson] Failed to register core instruction patterns.');
    }

    /**
     * @inheritDoc
     */
    public function HasPattern(string $key): bool
    {
        return array_key_exists($key, $this->patterns);
    }

    /**
     * @inheritDoc
     */
    public function GetPattern(string $key): object
    {
        return $this->patterns[$key];
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function Register(string $key, string $type): bool
    {
        $class = new ReflectionClass($type);

        if (!$class->implementsInterface(IPattern::class))
        {
            unset($class);
            return false;
        }

        $potential = $class->newInstance();

        unset($class);

        if ($potential instanceof IPattern)
        {
            $this->patterns[$key] = $potential;

            return true;
        }

        return false;
    }

    /**
     * Registers Jetson's core instruction patterns that are supported by default.
     * @throws ReflectionException
     */
    private function _RegisterCorePatterns(): bool
    {
        // These are all the reserved keywords for jetson usage
        return $this->Register('if', IfPattern::class) &&
            $this->Register('children', ChildrenPattern::class) &&
            $this->Register('vars', VariableGroupPattern::class) &&
            $this->Register('foreach', ForEachPattern::class);
    }
}