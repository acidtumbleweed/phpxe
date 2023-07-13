<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Component\IComponentRegistry;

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
    private string $_html = '';

    public static function __set_state($arr)
    {
        $inst = new HtmlInstruction();;
        $inst->_html = $arr['_html'];
        return $inst;
    }

    /**
     * @inheritDoc
     */
    function Process(CompilerStack $stack, IComponentRegistry $components): InstructionResult
    {
        echo $this->_html;

        return InstructionResult::Pass;
    }

    /**
     * Appends raw text to the Html markup source. This is usually the values within elements.
     * @param string $text
     * @return void
     */
    function AppendText(string $text): void
    {
        $this->_html .= $text;
    }

    /**
     * Appends markup to this instruction by converting a parsed element to a string that can be echoed.
     * @param ParsedElement $element
     * @return void
     */
    function AppendParsedElement(ParsedElement $element): void
    {
        $string = '<';

        if ($element->Type() == ParsedElementType::End)
        {
            $string .= '/';
        }

        $string .= $element->Name();

        foreach ($element->Attributes() as $name => $value)
        {
            if ($value === true)
            {
                $string .= " $name";
            }
            else
            {
                $string .= " $name=\"$value\"";
            }
        }

        if ($element->Type() == ParsedElementType::Singular)
        {
            $string .= " /";
        }

        $string .= '>';

        $this->_html .= $string;
    }
}
