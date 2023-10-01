<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\Attributes\DynamicElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Element\ElementClosure;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Input\IInputStatic;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Exception;

/**
 * The HtmlInstruction is very similar to an EchoInstruction but at compile time,
 * it is used to differentiate between regular text and actual HTML elements.
 */
final class HtmlInstruction implements IInstruction
{
    /**
     * The HTML markup that gets compiled from the various ParsedElements being converted
     * to markup for this instruction.
     * @var string
     */
    private string $html = '';

    /**
     * For each attribute with a dynamic input, we need to partition them out so that they can
     * be properly retrieved at request time.
     * @var array
     */
    private array $inputs = [];

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $inst = new HtmlInstruction();
        $inst->html = $arr['html'];
        $inst->inputs = $arr['inputs'];
        return $inst;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function Process(IAssemblyContext $asm): InstructionResult
    {
        // If there are no dynamic inputs, this is all pure html
        if (count($this->inputs) == 0)
            echo $this->html;

        // Otherwise, we need to split up our html and inputs, so they can
        // be presented in the correct order.
        else
        {
            $head = 0;

            // Each entry defines a split in the html and the input that should be
            // placed in between. This pretty mainly represents any custom inputs used for
            // attributes in html elements. For example: <p :NameInput=:ValueInput></p>
            // Where on the backend, you could set them to: NameInput ("class"
            foreach ($this->inputs as $entry)
            {
                $type  = $entry[0];
                $start = $entry[1];
                $input = $entry[2];

                if (!($input instanceof IInput))
                    return InstructionResult::Fail;

                $result = InputFetcher::Fetch($asm, $input);

                // This input can be ignored
                if ($result === true)
                    continue;

                if ($result === false)
                    return InstructionResult::Fail;

                if ($result instanceof IVariable)
                {
                    if (!$result->HasValue())
                        return InstructionResult::Fail;

                    $result = ($result instanceof StringVariable) ? $result->GetValue() : strval($result->GetValue());
                }

                // First, render any leading html
                if ($start > 0)
                    echo substr($this->html, $head, $start-$head);

                // The result should be a string always at this point
                // Type 0 = attribute, so we need to surround it with quotes.
                // The type field allows us to support more later, if needed.
                if ($type != 0)
                    echo "\"$result\"";
                else
                    echo $result;

                $head = $start;
            }

            // If there is any html after the last input, don't forget it!
            $remainder = strlen($this->html)-$head;

            if ($remainder > 0)
                echo substr($this->html, $head, $remainder);
        }

        return InstructionResult::Pass;
    }

    /**
     * Appends raw text to the Html markup source. This is usually the values within elements.
     * @param string $text
     * @return void
     */
    public function AppendText(string $text): void
    {
        $this->html .= $text;
    }

    /**
     * Appends markup to this instruction by converting a parsed element to a string that can be echoed.
     * @param IInput $nameInput
     * @param ElementAttribute[] $attributes
     * @param DynamicElementAttribute[] $dynamicAttributes
     * @param ElementClosure $closure
     * @return void
     * @throws Exception
     */
    public function AppendParsedElement(IInput $nameInput, array $attributes, array $dynamicAttributes, ElementClosure $closure): void
    {
        $this->html .= '<';

        if ($closure == ElementClosure::End)
            $this->html .= '/';

        // If the name is static just append it to the html
        if ($nameInput instanceof IInputStatic)
            $this->html .= $nameInput->GetStatic();
        // Otherwise we need to inject a dynamic input for the name to be processed at request
        elseif ($nameInput instanceof IInputDynamic)
            $this->_InjectInput($nameInput);
        // All inputs must be static or dynamic!
        else throw new Exception('[FATAL] Invalid input type for parsed element name.');

        // Attributes all have static names but potentially dynamic or static values (or no value)
        foreach ($attributes as $name => $attr)
        {
            if (!$attr instanceof ElementAttribute)
                throw new Exception("[FATAL] Attribute not a valid type for $name.");

            // Always lead with the name
            $this->html .= " $name";
            // Then add any potential values
            $this->_InjectAttributeValues($attr->Values());
        }

        // Dynamic attributes all have dynamic names but potentially dynamic or static values (or no value)
        foreach ($dynamicAttributes as $attr)
        {
            if (!$attr instanceof DynamicElementAttribute)
                throw new Exception('[FATAL] Attribute not a valid type.');

            // Always lead with a space
            $this->html .= ' ';

            // First, add the name input (we can safely assume it's dynamic) then its attributes
            $this->_InjectInput($attr->name);
            $this->_InjectAttributeValues($attr->attribute->Values());
        }

        if ($closure == ElementClosure::Single)
            $this->html .= " /";

        $this->html .= '>';
    }

    /**
     * Sticks an Input into the Html where it is present.
     * @param IInput $input
     * @param int $type
     * @return void
     */
    private function _InjectInput(IInput $input, int $type = 0): void
    {
        // The order is type, start, input
        $this->inputs []= [$type, strlen($this->html), $input];
    }

    /**
     * Appends all the attribute values with a space in-between each, so that it is presented to the
     * markup properly.
     * @param array|bool $values
     * @return void
     * @throws Exception
     */
    private function _InjectAttributeValues(array|bool $values): void
    {
        if (is_array($values) && count($values) > 0)
        {
            $this->html .= '="';

            $first = false;

            foreach ($values as $value)
            {
                if ($first)
                    $this->html .= ' ';
                else
                    $first = true;

                // If the value is dynamic, we need to inject the input for it
                if ($value instanceof IInputDynamic)
                    $this->_InjectInput($value);
                // If it's static, then we can just append its value to the html markup
                elseif ($value instanceof IInputStatic)
                    $this->html .= $value->GetStatic();
                // Otherwise this is an invalid type
                else throw new Exception('[FATAL] Invalid input type detected.');
            }

            $this->html .= '"';
        }
    }
}
