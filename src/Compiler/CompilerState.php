<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\IInstructionContext;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Instructions\ComponentInstruction;
use Acidtumbleweed\Jetson\Assembly\Instructions\HtmlInstruction;
use Acidtumbleweed\Jetson\Compiler\Parser\IParser;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;
use Acidtumbleweed\Jetson\Compiler\Stack\IStackMap;
use Acidtumbleweed\Jetson\Component\ComponentRegistry;
use Acidtumbleweed\Jetson\Component\IComponentService;
use Acidtumbleweed\Jetson\Compiler\Parser\IPattern;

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
     * Maps pattern types, so we can keep track of their usage
     * @var array
     */
    private array $patternTypeMap = [];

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
     * @param ICompilerContext $context
     * @param IParser $parser
     * @param IStackMap $stack
     * @param IComponentService $componentService
     * @return InstructionResult
     */
    public function Tick(ICompilerContext $context, IParser $parser, IStackMap $stack, IComponentService $componentService): InstructionResult
    {
        // If we are already at the end, there is no need to process further
        if ($parser->IsEnd())
            return InstructionResult::Pass;

        // Attempt to read the next element in the markup
        $element = $parser->NextParsedElement(false);

        // If there are any gaps between elements, include it as raw text
        $this->_EchoElementGap($context, $stack, $this->lastElement, $element === false ? null : $element);

        if ($element !== false)
        {
            // Event handlers depending on the type of closure on the element
            switch($element->Type())
            {
                case ParsedElementType::Begin:
                case ParsedElementType::Singular:
                    {
                        $result = $this->_OnNewElement($element, $context, $parser, $stack, $componentService);

                        if ($result == InstructionResult::Fail || $result == InstructionResult::Exception)
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::Tick(): Failed to parse end element - {$element->Name()} with type {$element->Type()}", $result);
                    }
                    break;
                case ParsedElementType::End:
                    {
                        $result = $this->_OnEndElement($element, $context, $parser, $stack, $componentService);

                        if ($result == InstructionResult::Fail || $result == InstructionResult::Exception)
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::Tick(): Failed to parse end element - {$element->Name()}", $result);
                    }
                    break;
            }

            // Keep our last updated element tracked
            $this->lastElement = $element;
        }

        $result = $parser->IsEnd() ? InstructionResult::Pass : InstructionResult::Pending;

        // Wait until we pass to build assembly
        if ($result != InstructionResult::Pass)
            return $result;

        // Create and cache the assembly now that everything is packaged up
        $this->assembly = new Assembly($this->instructions, $this->components);

        return $result;
    }

    /**
     * Potentially creates an Echo instruction for any portion of text in between
     * elements in the markup.
     * @param ICompilerContext $context
     * @param IStackMap $stack
     * @param ParsedElement|null $previous
     * @param ParsedElement|null $current
     * @return void
     */
    private function _EchoElementGap(ICompilerContext $context, IStackMap $stack, ?ParsedElement $previous, ?ParsedElement $current): void
    {
        if ($previous == null && $current == null)
        {
            if (strlen($context->Source()) > 0)
                $this->_AppendText($stack, $context->Source());
        }
        elseif ($previous == null)
        {
            if ($current->Start() > 0)
                $this->_AppendText($stack, substr($context->Source(), 0, $current->Start()));
        }
        elseif ($current == null)
        {
            $start = $previous->End() + 1;
            $length = strlen($context->Source());

            if ($start < $length)
                $this->_AppendText($stack, substr($context->Source(), $start, $length - $start));
        }
        else
        {
            $start = $previous->End() + 1;

            if ($start < $current->Start())
                $this->_AppendText($stack, substr($context->Source(), $start, $current->Start() - $start));
        }
    }

    /**
     * Callback when a new element is parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $context
     * @param IParser $parser
     * @param IStackMap $stack
     * @param IComponentService $componentService
     * @return InstructionResult
     */
    private function _OnNewElement(ParsedElement $element, ICompilerContext $context, IParser $parser, IStackMap $stack, IComponentService $componentService): InstructionResult
    {
        // First, attempt to retrieve an instruction that represents this element
        $instruction = $this->_ProcessElementInstruction($element, $context, $parser, $stack, $componentService);

        if ($instruction === false)
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Failed to process element instruction - {$element->Name()}");

        if ($instruction instanceof IInstruction)
        {
            // Only need to add non-Html instructions since those ae managed already
            // But we should still account for their types so pushing & popping can be ignored
            if ($instruction instanceof HtmlInstruction)
            {
                // Only Html elements will be stored as true, so we can differentiate
                if (!array_key_exists($element->Name(), $this->instructionTypeMap))
                    $this->instructionTypeMap[$element->Name()] = true;
            }
            else
            {
                $this->_AddInstruction($stack, $instruction);

                // Only need to push onto the stack if this element has no closure
                if ($element->Type() == ParsedElementType::Begin)
                {
                    if ($instruction instanceof IInstructionArray)
                    {
                        if (!$stack->Push(CompilerStacks::Array->value, $element->Name(), $instruction))
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Failed to push instruction onto the stack (Array) - {$element->Name()}");

                        if (!array_key_exists($element->Name(), $this->instructionTypeMap))
                            $this->instructionTypeMap[$element->Name()] = CompilerStacks::Array->value;
                    }
                    elseif ($instruction instanceof IInstructionContext)
                    {
                        if (!$stack->Push(CompilerStacks::Context->value, $element->Name(), $instruction))
                            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Failed to push instruction onto the stack (Context) - {$element->Name()}");

                        if (!array_key_exists($element->Name(), $this->instructionTypeMap))
                            $this->instructionTypeMap[$element->Name()] = CompilerStacks::Context->value;
                    }
                    else
                    {
                        return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement(): Element must be an instruction Array or Context - {$element->Name()}");
                    }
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
     * @param ICompilerContext $context
     * @param IParser $parser
     * @param IStackMap $stack
     * @param IComponentService $componentService
     * @return InstructionResult
     */
    private function _OnEndElement(ParsedElement $element, ICompilerContext $context, IParser $parser, IStackMap $stack, IComponentService $componentService): InstructionResult
    {
        if (!array_key_exists($element->Name(), $this->instructionTypeMap))
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Popping an element that hasn't been pushed - {$element->Name()}");

        // If this was a Html instruction, ignore it
        if ($this->instructionTypeMap[$element->Name()] === true)
        {
            $this->_AppendHtml($element, $stack);

            return InstructionResult::Pass;
        }

        $entry = $stack->Pop($this->instructionTypeMap[$element->Name()]);

        if ($entry === false)
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): The instruction failed to be retrieved on the stack when we are popping from it - {$element->Name()}");

        if (strstr($entry->id, $element->Name()) != 0)
            return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Popping mismatched elements - Element: {$element->Name()} STack: {$entry->id}");

        if (array_key_exists($entry->id, $this->patternTypeMap))
        {
            $pattern = $stack->Pop(CompilerStacks::Pattern->value);

            if (strstr($pattern->id, $element->Name()) != 0)
                return $this->_LogFailure("Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement(): Popping mismatched pattern elements - Element: {$element->Name()} STack: {$pattern->id}");
        }

        return InstructionResult::Pass;
    }

    /**
     * Attempts to process the element currently being parsed, depending on its type.
     * @param ParsedElement $element
     * @param ICompilerContext $context
     * @param IParser $parser
     * @param IStackMap $stack
     * @param IComponentService $componentService
     * @return IInstruction|bool
     */
    private function _ProcessElementInstruction(ParsedElement $element, ICompilerContext $context, IParser $parser, IStackMap $stack, IComponentService $componentService): IInstruction|bool
    {
        // Check to see if this element is represented by a pattern
        if ($context->HasPattern($element->Name()))
        {
            return $this->_OnNewPattern($element, $context, $parser, $stack);
        }
        // Check to see if this element is represented by a component
        elseif ($this->_IsComponent($componentService, $element->Name()))
        {
            return $this->_OnNewComponent($element, $componentService);
        }

        // Since this is just HTML, append it to the current HTML instruction
        return $this->_AppendHtml($element, $stack);
    }

    /**
     * Appends Html to the last Html element if it exists or creates a new one
     * on the stack.
     * @param ParsedElement $element
     * @param IStackMap $stack
     * @return IInstruction
     */
    private function _AppendHtml(ParsedElement $element, IStackMap $stack): IInstruction
    {
        if ($this->html == null)
        {
            $this->html = new HtmlInstruction();
            $this->_AddInstruction($stack, $this->html);
        }

        $this->html->AppendParsedElement($element);

        return $this->html;
    }

    /**
     * Appends raw text to the Html markup, which typically represents the values within elements.
     * @param CompilerStack $stack
     * @param string $text
     * @return void
     */
    private function _AppendText(CompilerStack $stack, string $text): void
    {
        if ($this->html == null)
        {
            $this->html = new HtmlInstruction();
            $this->_AddInstruction($stack, $this->html);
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
     * @param ICompilerContext $context
     * @param IParser $parser
     * @param IStackMap $stack
     * @return IInstruction|false
     */
    private function _OnNewPattern(ParsedElement $element, ICompilerContext $context, IParser $parser, IStackMap $stack): IInstruction|false
    {
        $pattern = $context->GetPattern($element->Name());

        if ($pattern instanceof IPattern)
        {
            if (!$stack->Push(CompilerStacks::Pattern->value, $element->Name(), $pattern))
                return false;

            if (!array_key_exists($element->Name(), $this->patternTypeMap))
                $this->patternTypeMap[$element->Name()] = true;

            return $pattern->OnBeginParse($element, $context, $parser, $stack);
        }

        return false;
    }

    /**
     * Callback when a new component is being parsed.
     * @param ParsedElement $element
     * @param IComponentService $componentService
     * @return IInstruction|false
     */
    private function _OnNewComponent(ParsedElement $element, IComponentService $componentService): IInstruction|false
    {
        $instruction = $this->_RegisterComponentInstruction($element, $componentService);

        if ($instruction === false)
            return false;

        return $instruction;
    }

    /**
     * Adds an instruction and pushes it onto a stack if necessary.
     * @param IStackMap $stack
     * @param IInstruction $instruction
     * @return void
     */
    private function _AddInstruction(IStackMap $stack, IInstruction $instruction): void
    {
        if (!($instruction instanceof HtmlInstruction))
            $this->_EndHtml();

        // There is no array instruction on the stack, append to the root instruction array
        if ($stack->Count(CompilerStacks::Array->value) == 0)
        {
            $this->instructions []= $instruction;
        }
        // Otherwise, get the current array on the stack and append the instruction to it instead
        else
        {
            $top = $stack->Peek(CompilerStacks::Array->value);

            if ($top instanceof IInstructionArray)
            {
                $top->AppendInstruction($instruction);
            }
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
     * @param IComponentService $componentService
     * @return IInstruction|false
     */
    private function _RegisterComponentInstruction(ParsedElement $element, IComponentService $componentService): IInstruction|false
    {
        // First, attempt to push this component by name and hope we get a valid index returned
        $index = $this->components->PushComponent($componentService, $element->Name());

        // Validate the result, anything else is valid
        if ($index === false)
            return false;

        return new ComponentInstruction($index);
    }

    /**
     * A helper method for returning errors to the user.
     * @param string $message
     * @param InstructionResult $result
     * @return InstructionResult
     */
    private function _LogFailure(string $message, InstructionResult $result = InstructionResult::Fail): InstructionResult
    {
        //TODO: Better method for logging
        echo "<p>$message</p>";
        return InstructionResult::Fail;
    }
}