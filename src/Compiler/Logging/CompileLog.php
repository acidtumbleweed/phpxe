<?php

namespace Acidtumbleweed\Jetson\Compiler\Logging;

use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

/**
 * This is a utility class that the compiler uses to log its actions and errors.
 */
final class CompileLog
{
    /**
     * @var Logger The Monolog logger object
     */
    private Logger $logger;

    /**
     * @var StreamHandler The stream for the logger
     */
    private StreamHandler $stream;

    /**
     * @var string[] A stack representing the current function/state on the stack.
     */
    private array $entryStack = [];

    /**
     * The primary constructor for the CompileLog which instantiates a Monolog logger & stream, pointing
     * to the specified file.
     * @param string $file The file which the logs should be written to.
     */
    public function __construct(string $file)
    {
        $this->logger = new Logger('Jetson Compiler Logs');
        $this->logger->pushHandler($this->stream = new StreamHandler($file));
    }

    /**
     * Logs a message to the specified level.
     * @param Level $level
     * @param string $message
     * @return void
     */
    public function Log(Level $level, string $message): void
    {
        $count = count($this->entryStack);

        if ($count > 0)
        {
            $entry = $this->entryStack[$count-1];
            $prefix = "[$entry[1]] ";
        }
        else
            $prefix = '';

        $this->logger->log($level, "$prefix$message");
    }

    /**
     * Logs a message and returns the result. This is a nice way of being able to return with logging errors
     * or notices.
     * @param Level $level
     * @param InstructionResult|bool $result
     * @param string $msg
     * @return InstructionResult|bool
     */
    public function LogInstruction(Level $level, InstructionResult|bool $result, string $msg): InstructionResult|bool
    {
        $this->Log($level, $msg);
        $this->Leave();
        return $result;
    }

    /**
     * Marks the entry of a new state or function, which will be the prefix of all the following logs until a new one
     * is pushed or this one is popped.
     * @param Level $level
     * @param string $entry
     * @return void
     */
    public function Enter(Level $level, string $entry): void
    {
        $this->Log($level, "> ENTERING: $entry");
        $this->entryStack[] = [$level, $entry];
    }

    /**
     * Pops the current entry on the stack.
     * @param mixed $result
     * @return mixed
     */
    public function Leave(mixed $result = true): mixed
    {
        $arr = array_pop($this->entryStack);
        $this->Log($arr[0], "> LEAVING: $arr[1]");
        return $result;
    }

    /**
     * An alternative of Leave() that also prints a message on the way out.
     * @param Level $level
     * @param string $msg
     * @param mixed $result
     * @return mixed
     */
    public function LeaveMessage(Level $level, string $msg, mixed $result = true): mixed
    {
        $this->Log($level, $msg);
        return $this->Leave($result);
    }

    private array $profTimes = [];
    private array $profNames = [];
    private array $profLevel = [];

    /**
     * @param Level $level
     * @param string $name
     * @return void
     */
    public final function BeginProfile(Level $level, string $name): void
    {
        $this->profTimes[] = microtime(true);
        $this->profNames[] = $name;
        $this->profLevel[] = $level;
    }

    /**
     * @return void
     */
    public final function EndProfile(): void
    {
        $size = count($this->profTimes);

        if ($size == 0)
            return;

        $time   = array_pop($this->profTimes);
        $name   = array_pop($this->profNames);
        $level  = array_pop($this->profLevel);

        if ($time == null || $name == null || $level == null)
            return;

        $time = microtime(true)-$time;

        $this->Log($level, "Profile results for $name = $time");
    }
}
