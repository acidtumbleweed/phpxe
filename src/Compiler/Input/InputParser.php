<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Compiler\Input\Patterns\CollectionItemInputPattern;
use Acidtumbleweed\Jetson\Compiler\Input\Patterns\ComponentAttributeInputPattern;
use Acidtumbleweed\Jetson\Compiler\Input\Patterns\NamedVariableInputPattern;
use Exception;
use ReflectionClass;
use ReflectionException;

/**
 * The InputParser contains a handle to all the registered Input Patterns registered by their pair
 * of open/close characters. For example, an input pattern may be registered with '[]' which tells the parser
 * how and when to determine if an input is present.
 */
final class InputParser implements IInputParser
{
    /**
     * @var IInputPattern[]
     */
    private array $patterns = [];

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function __construct()
    {
        if (!$this->_RegisterCorePatterns())
            throw new Exception('[FATAL] Failed to register core input patterns.');
    }

    /**
     * @inheritDoc
     */
    public function Parse(string $input): IInput|false
    {
        $lastIndex = strlen($input)-1;

        if ($lastIndex < 2) return false;

        $first = $input[0];
        $last = $input[$lastIndex];

        $pattern = $this->GetPattern($first.$last);

        if ($pattern instanceof IInputPattern)
        {
            $handle = substr($input, 1, $lastIndex-1);

            return $pattern->Create($this, $handle);
        }

        return false;
    }

    /**
     * Checks to see if a pattern for the pair of characters exists. All pairs must be two characters only.
     * Example: '[]' '{}' '**'
     * @param string $pattern
     * @return IInputPattern|false
     */
    public function GetPattern(string $pattern): IInputPattern|false
    {
        if (strlen($pattern) != 2)
            return false;

        if (!array_key_exists($pattern, $this->patterns))
            return false;

        return $this->patterns[$pattern];
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function Register(string $name, string $type): bool
    {
        $class = new ReflectionClass($type);

        if (!$class->implementsInterface(IInputPattern::class))
        {
            unset($class);
            return false;
        }

        $potential = $class->newInstance();

        unset($class);

        if ($potential instanceof IInputPattern)
        {
            $this->patterns[$name] = $potential;

            return true;
        }

        return false;
    }

    /**
     * Registers all the reserved patterns that come packaged with Jetson.
     * @return bool
     * @throws ReflectionException
     */
    private function _RegisterCorePatterns(): bool
    {
            // Reserved for collections
        return $this->Register('{}', CollectionItemInputPattern::class)
            // Reserved for component attributes
            && $this->Register('()', ComponentAttributeInputPattern::class)
            // Reserved for named variables
            && $this->Register('[]', NamedVariableInputPattern::class);
    }
}