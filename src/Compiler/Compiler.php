<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Logging\CompileLog;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ChildrenPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\IfPattern;
use Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\VariableGroupPattern;
use Acidtumbleweed\Jetson\Shared\Component\ComponentService;
use Exception;
use Monolog\Level;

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
    private array $patterns = [];

    /**
     * Maintains an associative mapping to input type as defined by their patterns.
     * @var array
     */
    private array $inputs = [];

    /**
     * Keeps a handle on all appended compiler task states
     * @var array
     */
    private array $jobTasks = [];

    /**
     * For each compiler task state, represents the file in which it should be exported
     * @var array
     */
    private array $jobFiles = [];

    /**
     * The primary logging interface for this specific task.
     * @var CompileLog
     */
    private CompileLog $log;

    /**
     * The primary constructor for Compiler objects that spins up the Module & Component Services.
     */
    public function __construct(string $root = __DIR__)
    {
        // TODO: Should have a better known place to put these?
        $this->log = new CompileLog("$root/COMPILE_LOGS.log");

        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Compiler::__construct()');
        {
            $this->log->Log(Level::Notice, "Creating a new compiler instance, beginning pattern registration.");

            ComponentService::Initialize();

            // TODO: Do we need to do this per compiler?
            $this->_RegisterCorePatterns();
            $this->_RegisterExternalPatterns();
        }
        $this->log->Leave();
    }

    /**
     * Attempts to parse the provided source into an assembly object. Returns the Assembly if it
     * succeeds or false otherwise.
     * @param string $src
     * @return Assembly|false
     */
    public function ParseFromSource(string $src): Assembly|false
    {
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Compiler::ParseFromSource()');
        {
            $this->log->BeginProfile(Level::Debug, "Markup Compilation");

            try
            {
                $task = new CompilerTask($this->log, $src, $this->patterns);

                if ($task->Run() == InstructionResult::Pass)
                {
                    $this->log->EndProfile();

                    return $this->log->Leave($task->State()->Assembly());
                }
            }
            catch (Exception $ex)
            {
                $this->log->EndProfile();

                return $this->log->LeaveMessage(Level::Emergency, "Exception caught when performing a compilation task", false);
            }

            $this->log->EndProfile();
        }
        return $this->log->LeaveMessage(Level::Warning, "Nothing was compiled", false);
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
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Compiler::PushJob()');
        {
            $len = strlen($src);
            $this->log->Log(Level::Notice, "Compiling source markup into file: $file - length = $len");
            $this->jobTasks[] = new CompilerTask($this->log, $src, $this->patterns);
            $this->jobFiles[] = $file;
        }
        return $this->log->Leave($this);
    }

    /**
     * Processes all the pushed jobs and stores a report on the results.
     * @return bool
     * @throws Exception
     */
    public function ParseJobs(): bool
    {
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Compiler::ParseJobs()');
        {
            $completed = 0;

            // Iterate jobs and tick them til completion, pop any that finish until the jobs are done
            do {
                // Reset with each iteration, the first pending task will set this to false
                $progress = true;

                for ($i = 0; $i < count($this->jobTasks); ++$i)
                {
                    $mask = 1 << $i;

                    // If this task is already complete, ignore it
                    if ($completed & $mask)
                        continue;

                    $task = $this->jobTasks[$i];

                    if (!$task instanceof CompilerTask)
                        return $this->log->LogInstruction(Level::Error, false, 'Invalid task submitted to the compiler');

                    $this->log->Log(Level::Debug, "Attempting to run the task at index $i...");

                    switch ($task->Run(false))
                    {
                        case InstructionResult::Pass:
                            if (!$task->State()->Assembly()->ExportPhp($this->jobFiles[$i]))
                                return $this->log->LogInstruction(Level::Error, false, "Failed to write to file {$this->jobFiles[$i]}");
                            else
                            {
                                $this->log->Log(Level::Notice, "Completed the task and exported for index $i");
                                $completed |= $mask;
                            }
                            break;

                        case InstructionResult::Fail:
                        case InstructionResult::Exception:
                            return $this->log->LogInstruction(Level::Error, false, "Failure/exception occurred while running compiler task at index $i");

                        default:
                            $progress = false;
                            break;
                    }
                }
            } while (!$progress);
        }
        return $this->log->Leave();
    }

    /**
     * Registers the core patterns and also all patterns defined by any modules via the Module service.
     * @return void
     */
    private function _RegisterCorePatterns(): void
    {
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Compiler::_RegisterCorePatterns()');
        {
            $this->log->Log(Level::Debug, "Registering the reserved patterns for [if, children, var_group]");

            // These are all the reserved keywords for jetson usage
            $this->patterns['if'] = new IfPattern();
            $this->patterns['children'] = new ChildrenPattern();
            $this->patterns['var_group'] = new VariableGroupPattern();
        }
        $this->log->Leave();
    }

    /**
     * Registers any plugins provided to the compiler from the user.
     * @return void
     */
    private function _RegisterExternalPatterns(): void
    {
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Compiler::_RegisterExternalPatterns()');
        {
            // TODO: Pull in all of the plugins defined by the user
        }
        $this->log->Leave();
    }
}
