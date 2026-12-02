<?php

namespace Bench\Plain;

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $__file, array $__vars): void
{
    unset($__vars['__file'], $__vars['__vars']);
    extract($__vars, EXTR_SKIP);
    include $__file;
}

function capture(string $file, array $vars): string
{
    ob_start();
    render($file, $vars);
    return ob_get_clean();
}
