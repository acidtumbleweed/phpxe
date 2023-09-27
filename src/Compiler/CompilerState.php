<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Component\IComponent;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Element\ElementClosure;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\HtmlInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\InputInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\PopInstruction;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStackEntry;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Instruction\IPattern;
use Acidtumbleweed\Jetson\Compiler\Instruction\PatternStackEntry;
use Exception;
use Monolog\Level;
use ReflectionClass;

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
     * Maps a component name to an index in the component registry
     * @var int[]
     */
    private array $componentMap = [];

    /**
     * Associates component indices with their name, for use by the compiler only.
     * @var array
     */
    private array $componentNames = [];

    /**
     * A mapping of each component's pattern if they have one defined, not all components may have one.
     * @var IPattern[]
     */
    private array $componentPatterns = [];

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
     * @throws Exception
     */
    public function Tick(ICompilerContext $com): InstructionResult
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::Tick()");
        {
            // If we are already at the end, there is no need to process further
            if ($com->Parser()->IsEnd())
                return $com->Log()->LeaveMessage(Level::Debug, "Parsing already complete for this task state", InstructionResult::Pass);

            // Attempt to read the next element in the markup
            $element = $com->Parser()->NextParsedElement(false);

            // If there are any gaps between elements, include it as raw text
            $this->_EchoElementGap($this->lastElement, $element === false ? null : $element, $com);

            if ($element !== false)
            {
                // If the name for the element is dynamic, we can not process it as a pattern or component, only html!
                if ($element->NameInput() instanceof IInputDynamic)
                {
                    // If this element has any attributes, treat it like Html/markup
                    if ($element->AttributeCount() > 0 || $element->Closure() == ElementClosure::End)
                    {
                        $com->Log()->Log(Level::Debug, "A dynamically-named element has been detected and will be appended as html for element {$element->Name()}.");

                        $this->_AppendHtml($element, $com);
                    }
                    // Otherwise, assume this is an input instruction which could be accessing some data at request
                    else
                    {
                        $com->Log()->Log(Level::Debug, "An input element has been detected and will be appended for element {$element->Name()}.");

                        $this->_AddInstruction(new InputInstruction($element->NameInput()), $com);
                    }
                }
                // Otherwise, process it as normal
                else
                {
                    // Event handlers depending on the type of closure on the element
                    switch ($closure = $element->Closure())
                    {
                        case ElementClosure::Open:
                        case ElementClosure::Single:
                            {
                                $result = $this->_OnNewElement($element, $com);

                                if ($result == InstructionResult::Fail || $result == InstructionResult::Exception)
                                    return $com->Log()->LeaveMessage(Level::Critical, "Failed to parse open or single element - {$element->Name()} with the closure $closure->name", InstructionResult::Fail);
                                else
                                    $com->Log()->Log(Level::Debug, "began parsing a new element - {$element->Name()} with the closure $closure->name");
                            }
                            break;
                        case ElementClosure::End:
                            {
                                $result = $this->_OnEndElement($element, $com);

                                if ($result == InstructionResult::Fail || $result == InstructionResult::Exception)
                                    return $com->Log()->LeaveMessage(Level::Critical, "Failed to parse end element - {$element->Name()}", $result);
                                else
                                    $com->Log()->Log(Level::Debug, "Finished parsing an element and children for - {$element->Name()}");
                            }
                            break;
                    }
                }

                // Keep our last updated element tracked
                $this->lastElement = $element;
            }
            else
                $com->Log()->Log(Level::Notice, "No element found");

            $result = $com->Parser()->IsEnd() ? InstructionResult::Pass : InstructionResult::Pending;

            // Wait until we pass to build assembly
            if ($result != InstructionResult::Pass)
                return $com->Log()->LeaveMessage(Level::Debug, "Result other than Pass has been returned - $result->value", $result);

            $com->Log()->Log(Level::Critical, "Completed an assembly for this task, need to compile the components");

            // This will generate an assembly for each unique component and either embed it to the assembly or export
            // it to a file suing the compiler task's exporter.
            if (!$this->_CompileComponents($com, $this->ComponentRegistry()))
                return $com->Log()->LeaveMessage(Level::Debug, "Failed to compile components for this assembly!", InstructionResult::Fail);

            // The importer will get included with the assembly so that when it is primed, it doesn't have to be fetched.
            // Users will still have to manually create and invoke importers to load and execute assemblies.
            $importer = $com->Task()->PipelineEntry()->Importer();

            // Create and cache the assembly now that everything is packaged up
            $this->assembly = new Assembly($this->instructions, $importer, $this->components);

            return $com->Log()->Leave($result);
        }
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
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_EchoElementGap()");
        {
            if ($previous == null && $current == null)
            {
                $com->Log()->Log(Level::Debug, "No previous or current, appending text entirely");

                if (strlen($com->Task()->Source()) > 0)
                    $this->_AppendText($com->Task()->Source(), $com);
            }
            elseif ($previous == null)
            {
                $com->Log()->Log(Level::Debug, "No previous, appending text range from 0 for {$current->Start()} characters");

                if ($current->Start() > 0)
                    $this->_AppendText(substr($com->Task()->Source(), 0, $current->Start()), $com);
            }
            elseif ($current == null)
            {
                $start = $previous->End() + 1;
                $length = strlen($com->Task()->Source());
                $targetLen = $length - $start;

                $com->Log()->Log(Level::Debug, "No current, appending text range from $start for $targetLen characters");

                if ($start < $length)
                    $this->_AppendText(substr($com->Task()->Source(), $start, $targetLen), $com);
            }
            else
            {
                $start = $previous->End() + 1;

                if ($start < $current->Start())
                    $this->_AppendText(substr($com->Task()->Source(), $start, $current->Start() - $start), $com);
            }
        }
        $com->Log()->Leave();
    }

    /**
     * Callback when a new element is parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return InstructionResult
     * @throws Exception
     */
    private function _OnNewElement(ParsedElement $element, ICompilerContext $com): InstructionResult
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewElement()");
        {
            $name = $element->Name();

            // If a pattern is currently on the stack, it should process this as a child
            if (!$this->_AttemptPatternOnBeginChildElement($element, $com))
                return $com->Log()->LeaveMessage(Level::Error, "_AttemptPatternOnBeginChildElement Failed for instruction at element - $name", InstructionResult::Fail);

            // First, attempt to retrieve an instruction that represents this element
            $instruction = $this->_ProcessElementInstruction($element, $com);

            if ($instruction === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to process element instruction - $name", InstructionResult::Fail);

            // Validate the instruction type
            if ($instruction instanceof IInstruction)
            {
                // Only need to add non-Html instructions since those are managed already
                // But we should still account for their types so pushing & popping can be ignored
                if ($instruction instanceof HtmlInstruction)
                {
                    $com->Log()->Log(Level::Debug, "HtmlInstruction detected - <$name>");

                    // Only Html elements will be stored as true, so we can differentiate easily
                    if (!array_key_exists($name, $this->instructionTypeMap))
                        $this->instructionTypeMap[$name] = true;
                }
                else
                {
                    // Add the new instruction for this element
                    $this->_AddInstruction($instruction, $com);

                    // If this instruction can contain children, we need to update the stack
                    if ($instruction instanceof IInstructionArray)
                    {
                        $com->Log()->Log(Level::Debug, "IInstructionArray detected - <$name>");

                        // Register this element's type in case we haven't yet, this way we can easily reference it later
                        if (!array_key_exists($element->Name(), $this->instructionTypeMap))
                            $this->instructionTypeMap[$name] = ProcessStacks::Array->value;

                        // If this is a beginning element, we need to push it onto the stack
                        if ($element->Closure() == ElementClosure::Open)
                        {
                            $com->Log()->Log(Level::Debug, "Attempting to push this instruction array onto the stack");

                            if (!$com->Stack()->Push(ProcessStacks::Array->value, $name, $instruction))
                                $com->Log()->LeaveMessage(Level::Error, "Failed to push instruction onto the stack (Array) - $name", InstructionResult::Fail);
                        }
                        else
                        {
                            $com->Log()->Log(Level::Debug, "Popping this instruction array off the stack");

                            // Otherwise, add a pop instruction for the compiler for singular elements, since we don't need them on the stack
                            $this->_AddInstruction(new PopInstruction(ProcessStacks::Array), $com);
                        }
                    }
                    else
                    {
                        $com->Log()->Log(Level::Debug, "Non-HtmlInstruction, Non-IInstructionArray detected - $name");

                        // Only permit begin elements on types that permit having children
                        if ($element->Closure() == ElementClosure::Open)
                            return $com->Log()->LeaveMessage(Level::Error, "Element must be an instruction Array for the ability to have child elements - $name", InstructionResult::Fail);
                    }
                }
            }
            else
            {
                return $com->Log()->LeaveMessage(Level::Error, "Not a valid IInstruction from element - $name", InstructionResult::Fail);
            }
        }
        return $com->Log()->Leave(InstructionResult::Pass);
    }

    /**
     * Callback when an end element is parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return InstructionResult
     * @throws Exception
     */
    private function _OnEndElement(ParsedElement $element, ICompilerContext $com): InstructionResult
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_OnEndElement()");
        {
            // If a pattern is currently on the stack, it may need to know its child is done processing
            if (!$this->_AttemptPatternOnEndChildElement($element, $com))
                return $com->Log()->LeaveMessage(Level::Error, "_AttemptPatternOnEndChildElement failed for instruction at element - {$element->Name()}", InstructionResult::Fail);

            // If this element represents a pattern, handle ending and popping it
            if ($com->Patterns()->HasPattern($element->Name()))
            {
                $com->Log()->Log(Level::Debug, "Attempting to end the pattern for - {$element->Name()}");

                if ($this->_AttemptPatternEnd($element, $com) === false)
                    return $com->Log()->LeaveMessage(Level::Error, "_AttemptPatternEnd failed - {$element->Name()}", InstructionResult::Fail);

                return $com->Log()->Leave(InstructionResult::Pass);
            }
            // Otherwise check if this is a component element ending
            elseif ($this->_IsComponent($com, $element->Name()))
            {
                $com->Log()->Log(Level::Debug, "Attempting to end the component for - {$element->Name()}");

                if ($this->_AttemptComponentEnd($element, $com) === false)
                    return $com->Log()->LeaveMessage(Level::Error, "_AttemptComponentEnd failed - {$element->Name()}", InstructionResult::Fail);

                return $com->Log()->Leave(InstructionResult::Pass);
                /*

                return $com->Log()->Leave(InstructionResult::Pass);
                */
            }
            // The type should be appended at this point
            elseif (!array_key_exists($element->Name(), $this->instructionTypeMap))
                return $com->Log()->LeaveMessage(Level::Error, "Popping an element that hasn't been pushed - {$element->Name()}", InstructionResult::Fail);

            // Retrieve the compiler stack for this element
            $compilerStack = $this->instructionTypeMap[$element->Name()];

            // If this was a Html instruction, ignore it
            if ($compilerStack === true)
            {
                $this->_AppendHtml($element, $com);

                return $com->Log()->Leave(InstructionResult::Pass);
            }
            // Otherwise, we need to update the stack and pop the appropriate type
            elseif ($compilerStack instanceof ProcessStacks)
            {
                $com->Log()->Log(Level::Debug, "Popping the stack $compilerStack->name for the element - {$element->Name()}");

                // Attempt to pop the last entry off the stack for this element type
                $entry = $com->Stack()->Pop($compilerStack->value);

                if ($entry === false)
                    return $com->Log()->LeaveMessage(Level::Error, "The instruction failed to be retrieved on the stack when we are popping from it - {$element->Name()}", InstructionResult::Fail);

                if (strstr($entry->id, $element->Name()) != 0)
                    return $com->Log()->LeaveMessage(Level::Error, "Popping mismatched elements - Element: {$element->Name()} Stack: $entry->id", InstructionResult::Fail);

                // Add a pop instruction for the compiler
                $this->_AddInstruction(new PopInstruction($compilerStack), $com);

                return $com->Log()->Leave(InstructionResult::Pass);
            }
        }
        return $com->Log()->LeaveMessage(Level::Error, "Invalid compiler stack type on end element detected - Element: {$element->Name()}", InstructionResult::Fail);
    }

    /**
     * Attempts to process the element currently being parsed, depending on its type.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|bool
     * @throws Exception
     */
    private function _ProcessElementInstruction(ParsedElement $element, ICompilerContext $com): IInstruction|bool
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_ProcessElementInstruction()");
        {
            // Check to see if this element is represented by a pattern
            if ($com->Patterns()->HasPattern($element->Name()))
                return $com->Log()->LeaveMessage(Level::Debug, "Detected a pattern for - {$element->Name()}",
                    $this->_OnNewPattern($element, $com)
                );

            // Check to see if this element is represented by a component
            elseif ($this->_IsComponent($com, $element->Name()))
                return $com->Log()->LeaveMessage(Level::Debug, "Detected a component pattern for - {$element->Name()}",
                    $this->_OnNewComponent($element, $com)
                );
        }
        // Since this is just HTML, append it to the current HTML instruction
        return $com->Log()->LeaveMessage(Level::Debug, "Html detected for - {$element->Name()}",
            $this->_AppendHtml($element, $com)
        );
    }

    /**
     * Appends Html to the last Html element if it exists or creates a new one
     * on the stack.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction
     * @throws Exception
     */
    private function _AppendHtml(ParsedElement $element, ICompilerContext $com): IInstruction
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AppendHtml()");
        {
            if ($this->html == null)
            {
                $com->Log()->Log(Level::Debug, "Starting a new html instruction for this assembly");
                $this->html = new HtmlInstruction();
                $this->_AddInstruction($this->html, $com);
            }
            else
                $com->Log()->Log(Level::Debug, "Appending to an existing html instruction");

            $this->html->AppendParsedElement($element->NameInput(), $element->Attributes(), $element->DynamicAttributes(), $element->Closure());
        }
        return $com->Log()->Leave($this->html);
    }

    /**
     * Appends raw text to the Html markup, which typically represents the values within elements.
     * @param string $text
     * @param ICompilerContext $com
     * @return void
     */
    private function _AppendText(string $text, ICompilerContext $com): void
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AppendText()");
        {
            if ($this->html == null)
            {
                $com->Log()->Log(Level::Debug, "Starting a new html instruction for this assembly");
                $this->html = new HtmlInstruction();
                $this->_AddInstruction($this->html, $com);
            }
            else
                $com->Log()->Log(Level::Debug, "Appending to an existing html instruction");

            $this->html->AppendText($text);
        }
        $com->Log()->Leave();
    }

    /**
     * Resets the current Html element being appended to, forcing
     * a new one to be created if needed.
     * @param ICompilerContext $com
     * @return void
     */
    private function _EndHtml(ICompilerContext $com): void
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_EndHtml()");
        {
            $this->html = null;
        }
        $com->Log()->Leave();
    }

    /**
     * Callback when a new pattern is being parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|false
     * @throws Exception
     */
    private function _OnNewPattern(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewPattern()");
        {
            $pattern = $com->Patterns()->GetPattern($element->Name());

            if ($pattern instanceof IPattern)
            {
                $com->Log()->Log(Level::Debug, "Found a pattern for the element - {$element->Name()}");

                $instruction = $pattern->OnBeginParse($element, $com);

                // Push the current pattern onto the stack
                if (!$com->Stack()->Push(ProcessStacks::Pattern->value, $element->Name(), new PatternStackEntry($pattern, $instruction)))
                    return $com->Log()->LeaveMessage(Level::Error, "Failed to push this pattern onto the stack - {$element->Name()}", false);

                return $com->Log()->Leave($instruction);
            }
        }
        return $com->Log()->LeaveMessage(Level::Error, "Pattern is not a valid type - {$element->Name()}", false);
    }

    /**
     * Callback when a new component is being parsed.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|false
     * @throws Exception
     */
    private function _OnNewComponent(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_OnNewComponent()");
        {
            $instruction = $this->_RegisterComponentInstruction($element, $com);

            if ($instruction === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to register a component instruction for the element - {$element->Name()}", false);
        }
        return $com->Log()->Leave($instruction);
    }

    /**
     * Adds an instruction and pushes it onto a stack if necessary.
     * @param IInstruction $instruction
     * @param ICompilerContext $com
     * @return void
     */
    private function _AddInstruction(IInstruction $instruction, ICompilerContext $com): void
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AddInstruction()");
        {
            if (!($instruction instanceof HtmlInstruction))
            {
                $com->Log()->Log(Level::Debug, "Ending Html, not an HtmlInstruction");
                $this->_EndHtml($com);
            }

            // There is no array instruction on the stack, append to the root instruction array
            if ($com->Stack()->Count(ProcessStacks::Array->value) == 0)
            {
                $com->Log()->Log(Level::Debug, "No arrays on the stack, appending to root array");
                $this->instructions [] = $instruction;
            }

            // Otherwise, get the current array on the stack and append the instruction to it instead
            else
            {
                $com->Log()->Log(Level::Debug, "Array is available on the stack, appending to its children");

                $top = $com->Stack()->Peek(ProcessStacks::Array->value);

                if ($top instanceof ProcessStackEntry && $top->value instanceof IInstructionArray)
                    $top->value->AppendInstruction($instruction);
                else
                    $com->Log()->Log(Level::Error, "The stack provided an invalid type");
            }
        }
        $com->Log()->Leave();
    }

    /**
     * Checks to see if the specified name is mapped to a component.
     * @param ICompilerContext $com
     * @param string $name
     * @return bool
     */
    private function _IsComponent(ICompilerContext $com, string $name): bool
    {
        return $com->ComponentService()->HasComponent($name);
    }

    /**
     * Registers a new component instruction after validating all the inputs.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|false
     * @throws Exception
     */
    private function _RegisterComponentInstruction(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_RegisterComponentInstruction()");
        {
            // Cache the name since we use it everywhere to identify this component
            $name = $element->Name();

            if (!$com->ComponentService()->HasComponent($name))
                return $com->Log()->LeaveMessage(Level::Error, "No component is registered in the service using the name - $name", false);

            // The registry contains the unique components required for the compiled assembly
            $registry = $this->ComponentRegistry();

            // If this component hasn't been mapped, we will need to the first time we encounter it
            $componentMapped = array_key_exists($name, $this->componentMap);

            // If the component has not yet been mapped, push it to the registry and map the name & index
            if (!$componentMapped)
            {
                $metadata = $com->ComponentService()->GetComponentMetaData($name);
                $index = $registry->PushComponentMetaData($metadata);
                $com->Log()->Log(Level::Debug, "Caching name '$name' for component at index $index");
                $this->componentMap[$name] = $index;
                $this->componentNames[$index] = $name;
                if ($metadata->GetPattern() !== false)
                {
                    $com->Log()->Log(Level::Debug, "Detected a pattern for the component with the name - $name | pattern = {$metadata->GetPattern()}");
                    $patternClass = new ReflectionClass($metadata->GetPattern());
                    if (!$patternClass->implementsInterface(IPattern::class))
                        return $com->Log()->LeaveMessage(Level::Error, "Invalid IPattern implementation detected for the component with the name - $name | pattern = {$metadata->GetPattern()}", false);
                    $this->componentPatterns[$name] = $patternClass->newInstance();
                }
            }
            else
            {
                $index = $this->componentMap[$name];
            }

            // If a pattern exists for this component, we will use it to generate the instruction and push onto the pattern stack.
            if (array_key_exists($name, $this->componentPatterns))
            {
                $com->Log()->Log(Level::Debug, "Creating a component instruction via pattern for a component with the name - $name");
                $pattern = $this->componentPatterns[$name];
                $instruction = $pattern->OnBeginParse($element, $com, $index);
                if (!$instruction instanceof ComponentInstruction)
                    return $com->Log()->LeaveMessage(Level::Error, "The pattern for a component did not properly return a ComponentInstruction, which is required - $name", false);
                if (!$com->Stack()->Push(ProcessStacks::Pattern->value, $name, new PatternStackEntry($pattern, $instruction)))
                    return $com->Log()->LeaveMessage(Level::Error, "Failed to push component pattern onto the stack with the name - $name", false);
            }
            // Otherwise, with no pattern defined, do not pass any data onto the instruction
            else
            {
                $com->Log()->Log(Level::Debug, "Creating a component instruction for a component with the name - $name");
                if (count($element->DynamicAttributes()) > 0)
                    $com->Log()->Log(Level::Warning, "Components can not support dynamic attribute names, only static - $name");
                $instruction = new ComponentInstruction($index, $element->Attributes()); //, $element->DynamicAttributes());
            }
        }
        return $com->Log()->Leave($instruction);
    }

    /**
     * @throws Exception
     */
    private function _AttemptComponentEnd(ParsedElement $element, ICompilerContext $com): bool
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AttemptComponentEnd()");
        {
            // First, end the current html
            $this->_EndHtml($com);

            // Cache this, we will use it a few times
            $name = $element->Name();

            // If the component has a pattern, we need to pop it from the stack
            if (array_key_exists($name, $this->componentPatterns))
            {
                $com->Log()->Log(Level::Debug, "Pattern detected for component with the name - $name");

                $pattern = $this->componentPatterns[$name];

                $result = $pattern->OnEndParse($element, $com);

                if ($result === false)
                    return $com->Log()->LeaveMessage(Level::Error, "OnEndParse failed for the pattern on a component with the name - $name", false);
                elseif ($result instanceof IInstruction)
                    $this->_AddInstruction($result, $com);

                $popped = $com->Stack()->Pop(ProcessStacks::Pattern->value);

                if ($popped === false)
                    return $com->Log()->LeaveMessage(Level::Error, "Failed to pop the pattern stack for a component pattern with the component name - $name", false);

                if (strcmp($name, $popped->id) != 0)
                    return $com->Log()->LeaveMessage(Level::Error, "Mismatched stack id when popping component pattern with the name - $name, found $popped->id", false);

                $com->Log()->Log(Level::Debug, "Pushing a pop instruction for a component pattern named - $name");
            }
        }
        return $com->Log()->Leave();
    }

    /**
     * Attempts to retrieve the current pattern on the stack or false if one doesn't exist.
     * @param ICompilerContext $com
     * @return PatternStackEntry|false
     */
    private function _GetCurrentPattern(ICompilerContext $com): PatternStackEntry|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_GetCurrentPattern()");
        {
            $entry = $com->Stack()->Peek(ProcessStacks::Pattern->value);

            if ($entry instanceof ProcessStackEntry)
                if ($entry->value instanceof PatternStackEntry)
                    return $com->Log()->Leave($entry->value);
        }
        return $com->Log()->LeaveMessage(Level::Notice, "Failed to find a valid pattern", false);
    }

    /**
     * If a pattern is pushed onto the stack, it will invoke its child element begin callback.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     * @throws Exception
     */
    private function _AttemptPatternOnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AttemptPatternOnBeginChildElement()");
        {
            $entry = $this->_GetCurrentPattern($com);

            // It's okay if there's no pattern at this point
            if ($entry === false)
                return $com->Log()->Leave();

            if (!$entry instanceof PatternStackEntry)
                return $com->Log()->LeaveMessage(Level::Error, "Invalid PatternStackEntry found", false);

            if (!$entry->pattern->OnBeginChildElement($element, $com))
                return $com->Log()->LeaveMessage(Level::Error, "Failed to invoke OnBeginChildElement() for the pattern - {$element->Name()}", false);
        }
        return $com->Log()->Leave();
    }

    /**
     * if a pattern is pushed onto the stack, it will invoke its child element end callback.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     * @throws Exception
     */
    private function _AttemptPatternOnEndChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AttemptPatternOnEndChildElement()");
        {
            $entry = $this->_GetCurrentPattern($com);

            if ($entry === false)
                return $com->Log()->Leave();

            if (!$entry instanceof PatternStackEntry)
                return $com->Log()->LeaveMessage(Level::Error, "Invalid PatternStackEntry found", false);

            if (!$entry->pattern->OnEndChildElement($element, $com))
                return $com->Log()->LeaveMessage(Level::Error, "Failed to invoke OnEndChildElement() for the pattern - {$element->Name()}", false);
        }
        return $com->Log()->Leave();
    }

    /**
     * Attempts to invoke the pattern end parse callback when detected in the markup.
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     * @throws Exception
     */
    private function _AttemptPatternEnd(ParsedElement $element, ICompilerContext $com): bool
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_AttemptPatternOnEndChildElement()");
        {
            // First, end the current html
            $this->_EndHtml($com);

            // Then get the current pattern on the stack
            $entry = $this->_GetCurrentPattern($com);

            // Fail here & log it, if we should be attempting to pop a pattern that hasn't been pushed
            if ($entry === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to get the current pattern on element end - {$element->Name()}", false);

            if (!$entry instanceof PatternStackEntry)
                return $com->Log()->LeaveMessage(Level::Error, "Invalid PatternStackEntry found", false);

            $result = $entry->pattern->OnEndParse($element, $com);

            if ($result === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to invoke OnEndParse() for the pattern - {$element->Name()}", false);
            elseif ($result instanceof IInstruction)
                $this->_AddInstruction($result, $com);

            // Pop the pattern from the stack
            if ($com->Stack()->Pop(ProcessStacks::Pattern->value) === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to pop a pattern from the stack", false);

            // Pop from the array stack if this is an array
            if ($entry->instruction instanceof IInstructionArray)
            {
                if ($com->Stack()->Pop(ProcessStacks::Array->value) === false)
                    return $com->Log()->LeaveMessage(Level::Error, "Failed to pop an array from the stack", false);

                // Push a pop instruction so the request can be properly executed
                $this->_AddInstruction(new PopInstruction(ProcessStacks::Array), $com);
            }
        }
        return $com->Log()->Leave();
    }

    /**
     * Once the assembly is put together, we need to compile the component assemblies associated with the parent.
     * There are two ways that it can work: the component assembly can be included in the parent assembly or its
     * assembly can be compiled to its own file that can be cached and fetched later on.
     * @param ICompilerContext $com
     * @param IComponentRegistry $components
     * @return bool
     */
    private function _CompileComponents(ICompilerContext $com, IComponentRegistry $components): bool
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerState::_CompileComponents()");
        {
            // The number of components we will be compiling
            $count = $components->Count();

            // The root component export directory
            $root = $com->Compiler()->Configuration()->ExportComponentDirectory();

            for ($i=0; $i<$count; ++$i)
            {
                // Keep a handle to this component's name
                $name = $this->componentNames[$i];

                // Grab a reference to component instance which will process our request
                $component = $components->GetComponentAtIndex($i);

                // Lets us know if this component is meant to be embedded into the assembly or not
                $embedded = $components->GetComponentMetaDataAtIndex($i)->IsEmbedded();

                if ($component instanceof IComponent)
                {
                    // First we will need to compile the markup into its own assembly
                    $template = $com->ComponentService()->GetComponentSourceMarkup($name);

                    if ($template === false)
                    {
                        $com->Log()->Log(Level::Error, "Failed to retrieve markup for the component at index $i with the name $name");
                    }

                    // Either way we will need to compile the component template first
                    $asm = $com->Compiler()->CompileSource($template);

                    // If it fails, we can move on but should log the error
                    if ($asm === false)
                        return $com->Log()->LeaveMessage(Level::Error, "Failed to retrieve the template for the component at index $i with the name $name", false);

                    if ($embedded)
                    {
                        $com->Log()->Log(Level::Debug, "Embedding component assembly at index $i with the name $name");

                        if (!$components->EmbedAssemblyAtIndex($i, $asm))
                            return $com->Log()->LeaveMessage(Level::Error, "Failed to embed the component at index $i with the name $name", false);
                    }
                    else
                    {
                        // Ensure that the root is created so that we can export our files there
                        if (!file_exists($root))
                        {
                            $com->Log()->Log(Level::Notice, "Need to create the component directory: $root");

                            if (!mkdir($root, 0777, true))
                                return $com->Log()->LeaveMessage(Level::Error, "Failed to create the component export directory!", false);
                        }

                        $filename = $root . $name;

                        $com->Log()->Log(Level::Notice, "Attempting to export the component at index $i with the name $name to the file '$filename'");

                        if (!$com->Task()->PipelineEntry()->Exporter()->ExportAssembly($asm, $filename))
                            return $com->Log()->LeaveMessage(Level::Error, "Failed to export the component at index $i with the name $name to the file '$filename'", false);
                    }
                }
                else
                    $com->Log()->Log(Level::Error, "Failed to find proper IComponent instance at index $i with the name $name");
            }
        }
        return $com->Log()->Leave();
    }
}
