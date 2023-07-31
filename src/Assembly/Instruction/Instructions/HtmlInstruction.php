<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Parser\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ElementClosure;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Shared\Input\IInput;
use Acidtumbleweed\Jetson\Shared\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Shared\Input\IInputStatic;
use Acidtumbleweed\Jetson\Shared\Input\InputFetcher;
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

    public static function __set_state($arr)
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
    function Process(IAssemblyContext $asm): InstructionResult
    {
        // If there are no dynamic inputs, this is all pure html
        if (count($this->inputs) == 0)
            echo $this->html;

        // Otherwise, we need to split up our html and inputs so they can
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
                $type = $entry[0];
                $start = $entry[1];
                $input = $entry[2];

                if (!($input instanceof IInput))
                    return InstructionResult::Fail;

                $result = InputFetcher::Fetch($asm->InputContext(), $input);

                if ($result === false)
                    return InstructionResult::Fail;

                // First, render any leading html
                if ($start > 0)
                    echo substr($this->html, $head, $start-$head);

                // The result should be a string always at this point
                // Type 0 = attribute, so we need to surround it with quotes.
                // The type field allows us to support more later, if needed.
                if ($type == 0)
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
    function AppendText(string $text): void
    {
        $this->html .= $text;
    }

    /**
     * Appends markup to this instruction by converting a parsed element to a string that can be echoed.
     * @param ParsedElement $element
     * @return void
     * @throws Exception
     */
    function AppendParsedElement(ParsedElement $element): void
    {
        $string = '<';

        if ($element->Closure() == ElementClosure::End)
            $string .= '/';

        $string .= $element->Name();

        foreach ($element->Attributes() as $name => $attr)
        {
            if (!$attr instanceof ElementAttribute)
                throw new Exception('[FATAL] Attribute not a valid type.');

            $value = $attr->Value();

            if ($value === true)
                $string .= " $name";
            elseif ($value instanceof IInputStatic)
                $string .= " {$value->GetStatic()}";
            elseif (!($value instanceof IInputDynamic))
                throw new Exception('[FATAL] Invalid input type detected.');
            else
            {
                // Each input is accompanied by its start index in the html.
                // This allows us to combine the html into one string still.
                $this->inputs []= [0, strlen($this->html)-1, $value];
            }
        }

        if ($element->Closure() == ElementClosure::Single)
            $string .= " /";

        $this->html .= $string . '>';
    }
}
