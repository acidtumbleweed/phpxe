<?php

namespace Acidtumbleweed\Phpxe\Compiler\Instruction;

use Acidtumbleweed\Phpxe\Compiler\Logging\CompileLog;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\ChildrenPattern;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\Collection\IsAtPattern;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\Collection\IsFirstPattern;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\Collection\IsLastPattern;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\ForEachPattern;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\IfPattern;
use Acidtumbleweed\Phpxe\Compiler\Instruction\Patterns\VariableGroupPattern;
use Exception;
use Monolog\Level;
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
    public function Register(string $key, string $type, CompileLog $log): bool
    {
        $log->Enter(Level::Debug, 'Acidtumbleweed\Phpxe\Compiler\Pattern\PatternService::Register()');
        {
            $class = new ReflectionClass($type);

            if (!$class->implementsInterface(IPattern::class))
            {
                unset($class);

                return $log->LeaveMessage(Level::Error, "The class of type $type does not properly implement IPattern", false);
            }

            $potential = $class->newInstance();

            unset($class);

            if (!$potential instanceof IPattern)
                return $log->LeaveMessage(Level::Error, "The instance of type $type does not properly implement IPattern, something went wrong", false);

            $this->patterns[$key] = $potential;
        }
        return $log->Leave();
    }

    /**
     * Registers phpxe's core instruction patterns that are supported by default.
     * @throws ReflectionException
     */
    public function RegisterCorePatterns(CompileLog $log): bool
    {
        // These are all the reserved keywords for jetson usage
        return $this->Register('if', IfPattern::class, $log) &&
            $this->Register('children', ChildrenPattern::class, $log) &&
            $this->Register('vars', VariableGroupPattern::class, $log) &&
            $this->Register('foreach', ForEachPattern::class, $log) &&
            $this->Register('is_first', IsFirstPattern::class, $log) &&
            $this->Register('is_last', IsLastPattern::class, $log) &&
            $this->Register('is_at', IsAtPattern::class, $log);
    }
}