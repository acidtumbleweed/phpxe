<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\Collection;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\Collection\IsAtInstruction;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;
use Monolog\Level;

final class IsAtPattern implements IPattern
{

    /**
     * @inheritDoc
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, 'Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\Collection\IsAtPattern::()');
        {
            if (!$element->HasAttribute('index'))
                return $com->Log()->LeaveMessage(Level::Error, 'An index attribute with the specified iterator index is required for an is_at instruction!', false);

            $index = $element->GetAttribute('index');

            if ($index === false)
                return $com->Log()->LeaveMessage(Level::Error, 'Index attribute exists but failed to retrieve it for an is_at instruction!', false);

            $index = $index->Values()[0];

            if (!($index instanceof IInput))
                return $com->Log()->LeaveMessage(Level::Error, 'The index for an is_at instruction must be an input.', false);
        }
        return $com->Log()->Leave(new IsAtInstruction($index, $element->HasAttribute('not')));
    }

    /**
     * @inheritDoc
     */
    function OnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    function OnEndChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    function OnEndParse(ParsedElement $element, ICompilerContext $com): IInstruction|bool
    {
        return true;
    }
}
