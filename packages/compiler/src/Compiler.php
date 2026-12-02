<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Phpxe\Compiler\Component\ComponentService;
use Acidtumbleweed\Phpxe\Compiler\Component\IComponentService;
use Acidtumbleweed\Phpxe\Parser\Input\IInputParser;
use Acidtumbleweed\Phpxe\Parser\Input\InputParser;
use Acidtumbleweed\Phpxe\Compiler\Logging\CompileLog;
use Acidtumbleweed\Phpxe\Compiler\Instruction\IPatternService;
use Acidtumbleweed\Phpxe\Compiler\Instruction\PatternService;
use Acidtumbleweed\Phpxe\Compiler\Pipeline\IAssemblyExporter;
use Acidtumbleweed\Phpxe\Compiler\Pipeline\IPipelineService;
use Acidtumbleweed\Phpxe\Compiler\Pipeline\PipelineEntry;
use Acidtumbleweed\Phpxe\Compiler\Stats\CompileTaskStats;
use Exception;
use Monolog\Level;
use ReflectionClass;
use ReflectionException;

/**
 * The Compiler is the main object used to compile phpxe markup into an assembly that
 * can later be used to execute the instructions generated from to it.
 */
final class Compiler implements ICompiler, IPipelineService
{
    /**
     * @var CompilerConfiguration
     */
    private CompilerConfiguration $configuration;

    /**
     * @var CompileTaskStats
     */
    private CompileTaskStats $stats;

    /**
     * @var IInputParser
     */
    private IInputParser $inputParser;

    /**
     * @var IComponentService
     */
    private IComponentService $componentService;

    /**
     * @var IPatternService
     */
    private IPatternService $patternService;

    /**
     * @var PipelineEntry[]
     */
    private array $pipelines = [];

    /**
     * The primary logging interface for this specific task.
     * @var CompileLog
     */
    private CompileLog $log;

    /**
     * @var CompilerJob[]
     */
    private array $jobs = [];

    /**
     * The primary constructor for Compiler objects that spins up the Module & Component Services.
     * @throws Exception
     */
    public function __construct(string $root, string $configurationFile)
    {
        $this->configuration = new CompilerConfiguration(
            $this,
            $this->patternService = new PatternService(),
            $this->inputParser = new InputParser(),
            $this->componentService = new ComponentService(),
            $root,
            $configurationFile
        );

        $this->log = new CompileLog($this->configuration->ExportLogDirectory() . date('m-d-Y_hia') . '.log');

        $this->log->Log(Level::Alert, "Welcome to phpxe, prepare to take flight.");

        $this->stats = new CompileTaskStats();

        $this->patternService->RegisterCorePatterns($this->log);
    }

    /**
     * @inheritDoc
     */
    public function Configuration(): CompilerConfiguration
    {
        return $this->configuration;
    }

    /**
     * @inheritDoc
     */
    function Stats(): CompileTaskStats
    {
        return $this->stats;
    }

    /**
     * @inheritDoc
     */
    function HasPipeline(string $key): bool
    {
        return array_key_exists($key, $this->pipelines);
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function RegisterPipeline(string $key, string $exporterClass, string $importerClass): bool
    {
        if ($this->HasPipeline($key))
            return false;

        $refExporter = new ReflectionClass($exporterClass);
        $refImporter = new ReflectionClass($importerClass);

        if (!($refImporter->implementsInterface(IAssemblyImporter::class) && $refExporter->implementsInterface(IAssemblyExporter::class)))
        {
            unset($refImporter);
            unset($refExporter);

            return false;
        }

        $this->pipelines[$key] = new PipelineEntry($refExporter->newInstance(), $refImporter->newInstance());

        unset($refImporter);
        unset($refExporter);

        return true;
    }

    /**
     * @inheritDoc
     */
    public function GetPipeline(string $key): PipelineEntry|false
    {
        if (!$this->HasPipeline($key))
            return false;

        return $this->pipelines[$key];
    }

    /**
     * @inheritDoc
     */
    public function CompileSource(string $src, string $exporter = 'serialized'): Assembly|false
    {
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Phpxe\Compiler\Compiler::ParseFromSource()');
        {
            $this->log->BeginProfile(Level::Debug, "Markup Compilation");

            try
            {
                $task = new CompilerTask(
                    $this,
                    $this,
                    $this->inputParser,
                    $this->patternService,
                    $this->componentService,
                    $this->log,
                    $src
                );

                if ($task->Run() == InstructionResult::Pass)
                {
                    $this->log->EndProfile();

                    return $this->log->Leave($task->State()->Assembly());
                }
            }
            catch (Exception $ex)
            {
                $this->log->EndProfile();

                return $this->log->LeaveMessage(Level::Emergency, "Exception caught when performing a compilation task: {$ex->getMessage()}", false);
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
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Phpxe\Compiler\Compiler::PushJob()');
        {
            $len = strlen($src);
            $this->log->Log(Level::Notice, "Compiling source markup into file: $file - length = $len");
            $this->jobs []= new CompilerJob($file,
                new CompilerTask(
                    $this,
                    $this,
                    $this->inputParser,
                    $this->patternService,
                    $this->componentService,
                    $this->log,
                    $src
                )
            );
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
        $this->log->Enter(Level::Debug, 'Acidtumbleweed\Phpxe\Compiler\Compiler::ParseJobs()');
        {
            $completed = 0;

            // Iterate jobs and tick them til completion, pop any that finish until the jobs are done
            do
            {
                // Reset with each iteration, the first pending task will set this to false
                $progress = true;

                for ($i = 0; $i < count($this->jobs); ++$i)
                {
                    $mask = 1 << $i;

                    // If this task is already complete, ignore it
                    if ($completed & $mask)
                        continue;

                    $task = $this->jobs[$i]->task;

                    if (!$task instanceof CompilerTask)
                        return $this->log->LogInstruction(Level::Error, false, 'Invalid task submitted to the compiler');

                    $this->log->Log(Level::Debug, "Attempting to run the task at index $i...");

                    switch ($task->Run(false))
                    {
                        case InstructionResult::Pass:
                            if (!$task->PipelineEntry()->Exporter()->ExportAssembly($task->State()->Assembly(), $this->jobs[$i]->file))
                                return $this->log->LogInstruction(Level::Error, false, "Failed to write to file {$this->jobs[$i]->file}");
                            $this->log->Log(Level::Notice, "Completed the task and exported for index $i");
                            $completed |= $mask;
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
}
