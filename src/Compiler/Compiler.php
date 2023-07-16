<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ChildrenPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\IfPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\VariableGroupPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\VariablePattern;

/**
 * The Compiler is the main object used to compile Jetson markup into an assembly that
 * can later be used to execute the instructions generated from to it.
 */
final class Compiler
{
    /**
     * Maintains an associative mapping to patterns registered to the compiler.
     * @var array
     */
    private array $_patterns = [];

    /**
     * Keeps a handle on all appended compiler task states
     * @var array
     */
    private array $_jobStates = [];

    /**
     * For each compiler task state, represents the file in which it should be exported
     * @var array
     */
    private array $_jobExports = [];

    /**
     * The primary constructor for Compiler objects that spins up the Module & Component Services.
     */
    public function __construct()
    {
        $this->_RegisterCorePatterns();
    }

    /**
     * Attempts to parse the provided source into an assembly object. Returns the Assembly if it
     * succeeds or false otherwise.
     * @param string $src
     * @return Assembly|false
     */
    public function ParseFromSource(string $src): Assembly|false
    {
        $task = new CompilerTask($src, $this->_patterns);

        if ($task->Run() == InstructionResult::Pass)
            return $task->State()->Assembly();

        return false;
    }

    /**
     * Appends a job to parse source into an assembly. Once ParseJobs is invoked, all the appended jobs
     * will process until they are completed.
     * @param string $src
     * @param string $file
     * @return $this
     */
    public function PushJob(string $src, string $file): Compiler
    {
        array_unshift($this->_jobStates , new CompilerTask($src, $this->_patterns));
        array_unshift($this->_jobExports , $file);
        return $this;
    }

    /**
     * Processes all the pushed jobs and stores a report on the results.
     * @return void
     */
    public function ParseJobs(): void
    {
        $last = count($this->_jobStates);

        for ($i=$last; $i>0; --$i)
        {
            $task = $this->_jobStates[$i];
            $file = $this->_jobExports[$i];

            if ($task instanceof CompilerTask)
            {
                $result = $task->Run(false);

                if ($result != InstructionResult::Pending)
                {
                    $task->State()->
                            Assembly()->
                                ExportPhp($file);

                    array_pop($this->_jobStates);
                    array_pop($this->_jobExports);
                }
            }
            else
            {
                array_pop($this->_jobStates);
                array_pop($this->_jobExports);
            }
        }
    }

    /**
     * Registers the core patterns and also all patterns defined by any modules via the Module service.
     * @return void
     */
    private function _RegisterCorePatterns(): void
    {
        $this->_patterns['if'] = new IfPattern();
        $this->_patterns['children'] = new ChildrenPattern();
        $this->_patterns['var'] = new VariablePattern();
        $this->_patterns['var_group'] = new VariableGroupPattern();
    }
}
