<?php

namespace Acidtumbleweed\Jetson\Compiler\Request;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Compiler\Compiler;
use Acidtumbleweed\Jetson\Component\ComponentService;
use Acidtumbleweed\Jetson\Request\IRequest;

/**
 * The CompileRequestProcessor is responsible for taking in instructions on
 * what to compile and where to put it.
 */
final class CompileRequest implements IRequest
{
    /**
     * @inheritDoc
     */
    function Process(): bool
    {
        // TODO: Gather the specific items to compile from the request
        $instructions = $this->_GetInstructionsFromRequest();

        // Check to see if we even have anything that needs to be compiled
        if (count($instructions) == 0)
        {
            return false;
        }

        $compiler = new Compiler();
        $compilerError = false;

        // TODO: For each item in the request, generate a task
        foreach ($instructions as $instruction)
        {
            // Validate all the inputs as strings first
            if (!is_string($instruction))
            {
                return false;
            }

            // Attempts to parse the source from the instruction into an assembly
            $asm = $compiler->ParseFromSource($instruction);

            // Validate that we even have an assembly
            if ($asm instanceof Assembly)
            {
                if (!$this->_SaveAssembly($asm))
                {
                    // TODO: Log an error but allow the others to process
                    $compilerError = true;
                }
            }
            else
            {
                // TODO: Log an error but allow the others to process
                $compilerError = true;
            }
        }

        return !$compilerError;
    }

    /**
     * @inheritDoc
     */
    function Initialize(): bool
    {
        // The compiler tasks will rely on the component service
        return ComponentService::Initialize();
    }

    /**
     * @inheritDoc
     */
    function CheckPermissions(): string|true
    {
        // TODO: Check to see if this user is whitelisted
        return true;
    }

    /**
     * Attempts to retrieve and parse the instructions for this compile request.
     * @return array
     */
    private function _GetInstructionsFromRequest(): array
    {
        // TODO: Parse the request into an array of instructions of what to compile
        return [];
    }

    /**
     * Attempts to save an assembly to the server so that it may be executed later.
     * @param Assembly $asm
     * @return bool
     */
    private function _SaveAssembly(Assembly $asm): bool
    {
        // TODO: Properly determine the path for the assembly by passing in whatever information is necessary
        return $asm->ToFile($this->_GetAssemblyPath());
    }

    /**
     * Returns the path which an assembly should be exported from.
     * @return string
     */
    private function _GetAssemblyPath(): string
    {
        // TODO: Figure out how to determine where to place assembly files
        return "";
    }
}