<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\Condition;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <if cond="{loggedIn}">, <if not cond="{user[admin]}">, <if cond="{page}" eq="home">,
 * <if cond="{cart[count]}" gt="0"> (operators: eq, gt, gte, lt, lte).
 */
final class IfPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        if ($element->closure !== ElementClosure::Open)
            throw $ctx->Error('<if> needs content and a closing </if>', $element);
        return new IfInstruction(self::Condition($element, $ctx));
    }

    public static function Condition(ElementNode $element, CompileContext $ctx): Condition
    {
        $name = $element->Name();
        $subject = $ctx->VariableAttributeInput($element, 'cond', "<$name cond=\"{loggedIn}\">");

        $operators = array_values(array_filter(Condition::OPERATORS, fn($op) => $element->HasAttribute($op)));
        if (count($operators) > 1)
            throw $ctx->Error("<$name> can only use one of " . implode(', ', Condition::OPERATORS), $element);

        $operator = $operators[0] ?? null;
        $operand = $operator === null ? null : $ctx->RequireAttributeInput($element, $operator);

        return new Condition($subject, $operator, $operand, $element->HasAttribute('not'));
    }
}
