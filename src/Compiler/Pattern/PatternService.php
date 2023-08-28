<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern;

use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ChildrenPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ForEachPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\IfPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\VariableGroupPattern;
use ReflectionClass;
use ReflectionException;

final class PatternService implements IPatternService
{
    /**
     * Maintains an associative mapping to patterns registered to the compiler.
     * @var array
     */
    private array $patterns = [];

    public function __construct()
    {
        $this->_RegisterCorePatterns();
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

    private function _RegisterCorePatterns(): void
    {
        // These are all the reserved keywords for jetson usage
        $this->patterns['if'] = new IfPattern();
        $this->patterns['children'] = new ChildrenPattern();
        $this->patterns['vars'] = new VariableGroupPattern();
        $this->patterns['foreach'] = new ForEachPattern();
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    function Register(string $key, string $type): bool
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
}