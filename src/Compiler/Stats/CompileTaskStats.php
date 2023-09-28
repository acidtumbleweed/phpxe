<?php

namespace Acidtumbleweed\Jetson\Compiler\Stats;

/**
 * Used to count/track stats for a given compile task.
 */
final class CompileTaskStats
{
    private array $stats = [];

    public function __construct()
    {
        for ($i=0; $i<CompileTaskStat::Count->value; ++$i)
        {
            $this->stats[$i] = 0;
        }
    }

    public function Get(CompileTaskStat $stat): int
    {
        return $this->stats[$stat->value];
    }

    public function AddComponent(): void
    {
        $this->_Increment(CompileTaskStat::Component);
    }

    public function AddStaticInput(): void
    {
        $this->_Increment(CompileTaskStat::InputStatic);
    }

    public function AddDynamicInput(): void
    {
        $this->_Increment(CompileTaskStat::InputDynamic);
    }

    public function AddElement(): void
    {
        $this->_Increment(CompileTaskStat::Element);
    }

    public function AddInstruction(): void
    {
        $this->_Increment(CompileTaskStat::Instruction);
    }

    public function AddPattern(): void
    {
        $this->_Increment(CompileTaskStat::Pattern);
    }

    public function ToHtml(): string
    {
        $html = '<ol>';

        for ($i=0; $i<CompileTaskStat::Count->value; ++$i)
        {
            $count = $this->stats[$i];
            $html .= '<li><strong>';
            $html .= CompileTaskStat::tryFrom($i)->name;
            $html .= ":</strong><p> $count</p>";
            $html .= '</li>';
        }

        $html .= '</ol>';

        return $html;
    }

    private function _Increment(CompileTaskStat $stat): void
    {
        ++$this->stats[$stat->value];
    }
}
