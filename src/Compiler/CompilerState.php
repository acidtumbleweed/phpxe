<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\AssemblyHeap;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\HtmlInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\PopInstruction;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStackEntry;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;
use Acidtumbleweed\Jetson\Component\ComponentRegistry;
use Acidtumbleweed\Jetson\Component\IComponentService;

/**
 * A CompilerState represents a CompilerTask's current state and its data. This allows
 * compiler to be able to support multiple tasks simultaneously.
 */
final class CompilerState implements ICompilerState
{
    /**
     * Used to build HTML markup in between custom components and patterns.
     * @var HtmlInstruction|null
     */
    private ?HtmlInstruction $html = null;

    /**
     * Keeps track of the last element parsed by the compiler.
     * @var ParsedElement|null
     */
    private ?ParsedElement $lastElement = null;

    /**
     * As the task processes, its array of instructions are built until the assembly is made.
     * @var array
     */
    private array $instructions = [];

    /**
     * As the task processes, its components are registered until the assembly is made.
     * @var ComponentRegistry
     */
    private ComponentRegistry $components;

    /**
     * Manages variables and conditions for this assembly.
     * @var AssemblyHeap
     */
    private AssemblyHeap $heap;

    /**
     * The final product of the compiler task. Built once the task is complete.
     * @var Assembly|null
     */
    private ?Assembly $assembly = null;

    /**
     * Maps instructions to their types.
     * @var array
     */
    private array $instructionTypeMap = [];

    /**
     * The primary constructor for a CompilerState object which primes it for the task.
     */
    public function __construct()
    {
        $this->components = new ComponentRegistry();
    }

    /**
     * @inheritDoc
     */
    public function Assembly(): ?Assembly
    {
        return $this->assembly;
    }

    /**
     * @inheritDoc
     */
    public function ComponentRegistry(): ComponentRegistry
    {
        return $this->components;
    }

    /**
     * @inheritDoc
     */
    public function LastElement(): ?ParsedElement
    {
        return $this->lastElement;
    }

    /**
     * Processes the next element in the markup and everything in-between until completion.
     * @param ICompilerContext $com
     * @return InstructionResult
     */
    public function Tick(ICompilerContext $com): InstructionResult
    {
        // If we are already at the end, there is no need to process further
        if ($com->Parser()->IsEnd())
            return InstructionResult::Pass;

        // Attempt to read the next element in the markup
        $element = $com->Parser()->NextParsedElement(false);

        // If there are any gaps between elements, include it as raw text
        $this->_EchoElementGap($this->lastElement, $element === false ? null : $element, $com);

        if ($element !== false)
        {
            // Event handlers depending on the type of closure on the element
            switch($element->Type())
            {
                case ParsedElementType::Begin:
                case ParsedElementType::Singular:
                    {
                        $result = $this->_OnNewElement($element, $com);

                        if ($result == InstructionResult::Fail || $result == InstructionResult::Exception)
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::Tick(): Failed to parse end element - {$element->Name()} with type {$element->Type()}");
                    }
                    break;

                case ParsedElementType::End:
                    {
                        $result = $this->_OnEndElement($element, $com);

                        if ($result == InstructionResult::Fail || $result == InstructionResult::Exception)
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::Tick(): Failed to parse end element - {$element->Name()}");
                    }
                    break;
            }

            // Keep our last updated element tracked
            $this->lastElement = $element;
        }

        $result = $com->Parser()->IsEnd() ? InstructionResult::Pass : InstructionResult::Pending;

        // Wait until we pass to build assembly
        if ($result != InstructionResult::Pass)
            return $result;

        // Create and cache the assembly now that everything is packaged up
        $this->assembly = new Assembly($this->instructions, $this->components, $this->heap);

        return $result;
    }

    /**
     * Potentially creates an Echo instruction for any portion of text in between
     * elements in the markup.
     * @param ParsedElement|null $previous
     * @param ParsedElement|null $current
     * @param ICompilerContext $com
     * @return void
     */
    private function _EchoElementGap(?ParsedElement $previous, ?ParsedElement $current, ICompilerContext $com): void
    {
        if ($previous == null && $current == null)
        {
            if (strlen($com->Task()->Source()) > 0)
                $this->_AppendText($com->Task()->Source(), $com);
        }
        elseif ($previous == null)
        {
            if ($current->Start() > 0)
                $this->_AppendText(substr($com->Task()->Source(), 0, $current->Start()), $com);
        }
        elseif ($current == null)
        {
            $start = $previous->End() + 1;
            $length = strlen($com->Task()->Source());

            if ($start < $length)
                $this->_AppendText(substr($com->Task()->Source(), $start, $length - $start), $com);
        }
        else
        {
            $start = $previous->End() + 1;

            if ($start < $current->Start())
                $this->_AppendText(substr($com->Task()->Source(), $start, $current->Start() - $start), $com);
        }
    }

    /**
     * Callback when a new element is parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return InstructionResult
     */
    private function _OnNewElement(ParsedElement $element, ICompilerContext $com): InstructionResult
    {
        // If a pattern is currently on the stack, it should process this as a child
        if (!$this->_AttemptPatternOnBeginChildElement($element, $com))
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): _AttemptPatternOnBeginChildElement failed for instruction at element - {$element->Name()}");

        // First, attempt to retrieve an instruction that represents this element
        $instruction = $this->_ProcessElementInstruction($element, $com);

        if ($instruction === false)
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Failed to process element instruction - {$element->Name()}");

        // Validate the instruction type
        if ($instruction instanceof IInstruction)
        {
            // Only need to add non-Html instructions since those are managed already
            // But we should still account for their types so pushing & popping can be ignored
            if ($instruction instanceof HtmlInstruction)
            {
                // Only Html elements will be stored as true, so we can differentiate easily
                if (!array_key_exists($element->Name(), $this->instructionTypeMap))
                    $this->instructionTypeMap[$element->Name()] = true;
            }
            else
            {
                // Add the new instruction for this element
                $this->_AddInstruction($instruction, $com);

                // If this instruction can contain children, we need to update the stack
                if ($instruction instanceof IInstructionArray)
                {
                    // Register this element's type in case we haven't yet, this way we can easily reference it later
                    if (!array_key_exists($element->Name(), $this->instructionTypeMap))
                        $this->instructionTypeMap[$element->Name()] = CompilerStacks::Array->value;

                    // If this is a beginning element, we need to push it onto the stack
                    if ($element->Type() == ParsedElementType::Begin)
                    {
                        if (!$com->Stack()->Push(CompilerStacks::Array->value, $element->Name(), $instruction))
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Failed to push instruction onto the stack (Array) - {$element->Name()}");
                    }
                    else
                    {
                        // Otherwise, add a pop instruction for the compiler for singular elements, since we don't need them on the stack
                        $this->_AddInstruction(new PopInstruction(CompilerStacks::Array), $com);
                    }
                }
                else
                {
                    // Only permit begin elements on types that permit having children
                    if ($element->Type() == ParsedElementType::Begin)
                        return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Element must be an instruction Array for the ability to have child elements - {$element->Name()}");
                }
            }
        }
        else
        {
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Not a valid IInstruction from element - {$element->Name()}");
        }

        return InstructionResult::Pass;
    }

    /**
     * Callback when an end element is parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return InstructionResult
     */
    private function _OnEndElement(ParsedElement $element, ICompilerContext $com): InstructionResult
    {
        // If this element represents a pattern, handle ending and popping it
        if ($com->Task()->HasPattern($element->Name()))
        {
            if ($this->_AttemptPatternEnd($element, $com) === false)
                return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Failed to pop the pattern - {$element->Name()}");

            return InstructionResult::Pass;
        }

        if (!array_key_exists($element->Name(), $this->instructionTypeMap))
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Popping an element that hasn't been pushed - {$element->Name()}");

        // If a pattern is currently on the stack, it may need to know its child is done processing
        if (!$this->_AttemptPatternOnEndChildElement($element, $com))
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): _AttemptPatternOnEndChildElement failed for instruction at element - {$element->Name()}");

        $compilerStack = $this->instructionTypeMap[$element->Name()];

        // If this was a Html instruction, ignore it
        if ($compilerStack === true)
        {
            $this->_AppendHtml($element, $com);

            return InstructionResult::Pass;
        }
        elseif ($compilerStack instanceof CompilerStacks)
        {
            $entry = $com->Stack()->Pop($compilerStack->value);

            if ($entry === false)
                return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): The instruction failed to be retrieved on the stack when we are popping from it - {$element->Name()}");

            if (strstr($entry->id, $element->Name()) != 0)
                return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Popping mismatched elements - Element: {$element->Name()} Stack: {$entry->id}");

            // Add a pop instruction for the compiler
            $this->_AddInstruction(new PopInstruction($compilerStack), $com);

            return InstructionResult::Pass;
        }

        return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Invalid compiler stack type on end element detected - Element: {$element->Name()}");
    }

    /**
     * Attempts to process the element currently being parsed, depending on its type.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|bool
     */
    private function _ProcessElementInstruction(ParsedElement $element, ICompilerContext $com): IInstruction|bool
    {
        // Check to see if this element is represented by a pattern
        if ($com->Task()->HasPattern($element->Name()))
            return $this->_OnNewPattern($element, $com);

        // Check to see if this element is represented by a component
        elseif ($this->_IsComponent($com->Components(), $element->Name()))
            return $this->_OnNewComponent($element, $com);

        // Since this is just HTML, append it to the current HTML instruction
        return $this->_AppendHtml($element, $com);
    }

    /**
     * Appends Html to the last Html element if it exists or creates a new one
     * on the stack.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction
     */
    private function _AppendHtml(ParsedElement $element, ICompilerContext $com): IInstruction
    {
        if ($this->html == null)
        {
            $this->html = new HtmlInstruction();
            $this->_AddInstruction($this->html, $com);
        }

        $this->html->AppendParsedElement($element);

        return $this->html;
    }

    /**
     * Appends raw text to the Html markup, which typically represents the values within elements.
     * @param string $text
     * @param ICompilerContext $com
     * @return void
     */
    private function _AppendText(string $text, ICompilerContext $com): void
    {
        if ($this->html == null)
        {
            $this->html = new HtmlInstruction();
            $this->_AddInstruction($this->html, $com);
        }

        $this->html->AppendText($text);
    }

    /**
     * Resets the current Html element being appended to, forcing
     * a new one to be created if needed.
     * @return void
     */
    private function _EndHtml(): void
    {
        $this->html = null;
    }

    /**
     * Callback when a new pattern is being parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|false
     */
    private function _OnNewPattern(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $pattern = $com->Task()->GetPattern($element->Name());

        if ($pattern instanceof IPattern)
        {
            // Push the current pattern onto the stack
            if (!$com->Stack()->Push(CompilerStacks::Pattern->value, $element->Name(), $pattern))
                return false;

            return $pattern->OnBeginParse($element, $com);
        }

        return false;
    }

    /**
     * Callback when a new component is being parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|false
     */
    private function _OnNewComponent(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $instruction = $this->_RegisterComponentInstruction($element, $com);

        if ($instruction === false)
            return false;

        return $instruction;
    }

    /**
     * Adds an instruction and pushes it onto a stack if necessary.
     * @param IInstruction $instruction
     * @param ICompilerContext $com
     * @return void
     */
    private function _AddInstruction(IInstruction $instruction, ICompilerContext $com): void
    {
        if (!($instruction instanceof HtmlInstruction))
            $this->_EndHtml();

        // There is no array instruction on the stack, append to the root instruction array
        if ($com->Stack()->Count(CompilerStacks::Array->value) == 0)
            $this->instructions []= $instruction;

        // Otherwise, get the current array on the stack and append the instruction to it instead
        else
        {
            $top = $com->Stack()->Peek(CompilerStacks::Array->value);

            if ($top instanceof IInstructionArray)
                $top->AppendInstruction($instruction);
        }
    }

    /**
     * Checks to see if the specified name is mapped to a component.
     * @param IComponentService $componentService
     * @param string $name
     * @return bool
     */
    private function _IsComponent(IComponentService $componentService, string $name): bool
    {
        return $componentService->HasType($name);
    }

    /**
     * Registers a new component instruction after validating all the inputs.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|false
     */
    private function _RegisterComponentInstruction(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        // First, attempt to push this component by name and hope we get a valid index returned
        $index = $this->components->PushComponent($com->Components(), $element->Name());

        // Validate the result, anything else is valid
        if ($index === false)
            return false;

        return new ComponentInstruction($index);
    }

    /**
     * Attempts to retrieve the current pattern on the stack or false if one doesn't exist.
     * @param ICompilerContext $com
     * @param bool $isLastType If true, will only return the last stack if it exists and is the last type pushed.
     * @return IPattern|false
     */
    function _GetCurrentPattern(ICompilerContext $com, bool $isLastType = false): IPattern|false
    {
        if ($isLastType && $com->Stack()->LastStack() != CompilerStacks::Pattern)
            return false;

        $entry = $com->Stack()->Peek(CompilerStacks::Pattern->value);

        if ($entry instanceof CompilerStackEntry)
            if ($entry->value instanceof IPattern)
                return $entry->value;

        return false;
    }

    /**
     * If a pattern is pushed onto the stack, it will invoke its child element begin callback.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     */
    private function _AttemptPatternOnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        $pattern = $this->_GetCurrentPattern($com, true);

        // It's okay if there's no pattern at this point
        if ($pattern === false)
            return true;

        ;if (!$pattern->OnBeginChildElement($element, $com))
            return false;

        return true;
    }

    /**
     * if a pattern is pushed onto the stack, it will invoke its child element end callback.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     */
    private function _AttemptPatternOnEndChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        $pattern = $this->_GetCurrentPattern($com, true);

        if ($pattern === false)
            return true;

        if (!$pattern->OnEndChildElement($element, $com))
            return false;

        return true;
    }

    /**
     * Attempts to invoke the pattern end parse callback when detected in the markup.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     */
    private function _AttemptPatternEnd(ParsedElement $element, ICompilerContext $com): bool
    {
        $pattern = $this->_GetCurrentPattern($com);

        // TODO: Fail here & log it, if we should be attempting to pop a pattern that hasn't been pushed
        if ($pattern === false)
            return false;

        if (!$pattern->OnEndParse($element, $com))
            return false;

        return true;
    }

    /**
     * A helper method for returning errors to the user.
     * @param string $message
     * @return InstructionResult
     */
    private function _LogFailure(string $message): InstructionResult
    {
        //TODO: Better method for logging
        echo "<p>$message</p>";
        return InstructionResult::Fail;
    }
}
