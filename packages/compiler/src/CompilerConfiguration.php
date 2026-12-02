<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\CursorInstruction;
use Acidtumbleweed\Phpxe\Compiler\Component\ComponentDefinition;
use Acidtumbleweed\Phpxe\Compiler\Input\Factories\AttributeSpreadInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\Factories\VariableInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\ChildrenPattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\CursorPattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\ElseIfPattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\ElsePattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\ForEachPattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\IfPattern;
use Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns\SlotPattern;
use Acidtumbleweed\Phpxe\Parser\ParserOptions;

/**
 * What the compiler knows: input syntax, reserved elements (patterns) and components.
 *
 * Example phpxe.json (paths are relative to the file):
 * {
 *     "componentDirectory": "components",          // every components/<name>.html becomes <name>
 *     "embedComponents": false,                    // default for components without an "embed" setting
 *     "components": {
 *         "card": "App\\Components\\CardCompiler",  // class implementing ICompilerComponent or with #[Template]
 *         "badge": { "template": "ui/badge.html", "embed": true },
 *         "post": { "class": "App\\Components\\Post", "template": "ui/post.html" }
 *     },
 *     "patterns": { "markdown": "App\\Patterns\\MarkdownPattern" },
 *     "inputs": { "<>": { "factory": "App\\Inputs\\TranslationFactory", "pattern": "/^[a-z.]+$/" } }
 * }
 */
final class CompilerConfiguration
{
    public ParserOptions $parser;

    /** @var array<string, IInputFactory> Keyed by delimiter pair. */
    private array $inputs = [];

    /** @var array<string, IPattern> Keyed by element name. */
    private array $patterns = [];

    /** @var array<string, ComponentDefinition> Keyed by element name. */
    private array $components = [];

    public function __construct()
    {
        $this->parser = new ParserOptions();
        $this->inputs = [
            '{}' => new VariableInputFactory(),
            '()' => new AttributeSpreadInputFactory(),
        ];
        $this->patterns = [
            'if' => new IfPattern(),
            'elseif' => new ElseIfPattern(),
            'else' => new ElsePattern(),
            'foreach' => new ForEachPattern(),
            'children' => new ChildrenPattern(),
            'slot' => new SlotPattern(),
            'is_first' => new CursorPattern(CursorInstruction::FIRST),
            'is_last' => new CursorPattern(CursorInstruction::LAST),
            'is_at' => new CursorPattern(CursorInstruction::AT),
        ];
    }

    public static function FromFile(string $file): self
    {
        $json = is_file($file) ? file_get_contents($file) : false;
        $data = $json === false ? null : json_decode($json, true);
        if (!is_array($data))
            throw new CompileException("Invalid or unreadable compiler configuration '$file'.");
        return self::FromArray($data, dirname(realpath($file)));
    }

    public static function FromArray(array $data, ?string $baseDir = null): self
    {
        $baseDir ??= getcwd();
        $resolve = fn(string $path) => ComponentDefinition::IsAbsolute($path) ? $path : $baseDir . DIRECTORY_SEPARATOR . $path;
        $config = new self();
        $embedDefault = (bool)($data['embedComponents'] ?? false);

        if (isset($data['componentDirectory']))
            $config->DiscoverComponents($resolve($data['componentDirectory']), $embedDefault);

        foreach ($data['components'] ?? [] as $name => $entry)
        {
            $entry = is_string($entry) ? ['class' => $entry] : $entry;
            $embed = (bool)($entry['embed'] ?? $embedDefault);
            $template = isset($entry['template']) ? $resolve($entry['template']) : null;

            if (isset($entry['class']))
                $config->AddComponent(ComponentDefinition::FromClass($name, $entry['class'], $template, $embed));
            elseif ($template !== null)
                $config->AddComponent(ComponentDefinition::FromTemplateFile($name, $template, $embed));
            else
                throw new CompileException("Component '$name' needs a \"class\" or a \"template\".");
        }

        foreach ($data['patterns'] ?? [] as $name => $class)
            $config->AddPattern($name, self::Instantiate($class, IPattern::class));

        foreach ($data['inputs'] ?? [] as $delimiters => $entry)
            $config->AddInput($delimiters, self::Instantiate($entry['factory'], IInputFactory::class), $entry['pattern'] ?? '/^[A-Za-z_][\w.\-]*$/');

        return $config;
    }

    // region Components

    public function AddComponent(ComponentDefinition $definition): self
    {
        if (isset($this->patterns[$definition->name]))
            throw new CompileException("Component name '$definition->name' is reserved by a pattern.");
        $this->components[$definition->name] = $definition;
        return $this;
    }

    /** Registers every *.html file in $directory (recursively) as a template-only component named after the file. */
    public function DiscoverComponents(string $directory, bool $embed = false): self
    {
        if (!is_dir($directory))
            throw new CompileException("Component directory '$directory' does not exist.");

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file)
            if ($file->getExtension() === 'html')
                $this->AddComponent(ComponentDefinition::FromTemplateFile($file->getBasename('.html'), $file->getPathname(), $embed));

        return $this;
    }

    public function Component(string $name): ?ComponentDefinition
    {
        return $this->components[$name] ?? null;
    }

    /** @return array<string, ComponentDefinition> */
    public function Components(): array
    {
        return $this->components;
    }

    // endregion

    public function AddPattern(string $name, IPattern $pattern): self
    {
        $this->patterns[$name] = $pattern;
        return $this;
    }

    public function Pattern(string $name): ?IPattern
    {
        return $this->patterns[$name] ?? null;
    }

    public function AddInput(string $delimiters, IInputFactory $factory, string $handlePattern = '/^[A-Za-z_][\w.\-]*$/'): self
    {
        $this->parser = $this->parser->WithInput($delimiters, $handlePattern);
        $this->inputs[$delimiters] = $factory;
        return $this;
    }

    public function InputFactory(string $delimiters): ?IInputFactory
    {
        return $this->inputs[$delimiters] ?? null;
    }

    private static function Instantiate(string $class, string $interface): object
    {
        if (!class_exists($class) || !is_a($class, $interface, true))
            throw new CompileException("'$class' must be an existing class implementing $interface.");
        return new $class();
    }
}
