<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\CursorInstruction;
use Acidtumbleweed\Phpxe\Assembly\Services;
use Acidtumbleweed\Phpxe\Compiler\Plugin\PluginDiscovery;
use Acidtumbleweed\Phpxe\Compiler\Component\ComponentDefinition;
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
 *     "inputs": { "<>": { "factory": "App\\Inputs\\TranslationFactory", "pattern": "/^[a-z.]+$/" } },
 *     "plugins": "auto",                           // or false, ["vendor/a"], or { "vendor/a": { "prefix": "x-" } }
 *     "pluginDirectories": { "themes/default": { "prefix": "theme-" } },   // plugins not installed by Composer
 *     "publicDirectory": "public"                  // where plugin assets are published by `phpxe build`
 * }
 *
 * A plugin's phpxe.json uses the same keys (paths relative to the plugin), plus:
 *     "prefix": "bulma-",                          // added to its component and pattern names
 *     "componentClass": "Vendor\\Plugin\\Base",   // default runtime class for componentDirectory components
 *     "runtime": { "Vendor\\Plugin\\": "src" },   // PHP namespaces the build bundles into build/runtime
 *     "services": { "plugin.thing": "Vendor\\Plugin\\Thing" },
 *     "assets": "assets"                           // published to <publicDirectory>/plugins/<package>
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

    /** @var array<string, array{directory: string, prefix: string}> */
    private array $plugins = [];

    /** @var array<int, array{package: string, namespace: string, directory: string}> */
    private array $runtime = [];

    /** @var array<string, class-string> */
    private array $services = [];

    /** @var array<string, string> */
    private array $assets = [];

    private ?string $publicDirectory = null;

    /** @var array<string, mixed> Variable name => the value used when a page doesn't set it ("defaults"). */
    private array $defaults = [];

    /** @var string[] Things in the configuration that are probably mistakes (an unknown key); see Warnings(). */
    private array $warnings = [];

    /** The keys a phpxe.json may hold (an app's, and a plugin's). Any other key is reported by Warnings(). */
    public const KEYS = [
        'componentDirectory', 'embedComponents', 'components', 'patterns', 'inputs', 'plugins', 'pluginDirectories',
        'vendorDirectory', 'publicDirectory', 'defaults', 'name', 'prefix', 'componentClass', 'runtime', 'services',
        'assets', 'description',
    ];

    /** The keys one entry of "components" may hold. */
    public const COMPONENT_KEYS = ['class', 'template', 'embed'];

    public function __construct()
    {
        $this->parser = new ParserOptions();
        $this->inputs = [
            '{}' => new VariableInputFactory(),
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
        return self::FromArray($data, dirname(realpath($file) ?: $file));   // realpath() is false inside a phar
    }

    /**
     * Builds a configuration from phpxe.json data. Installed plugins are discovered first (see "plugins"), then the
     * app's own settings are applied, so an app can override any plugin component.
     */
    public static function FromArray(array $data, ?string $baseDir = null): self
    {
        $baseDir ??= getcwd();
        $config = new self();
        $config->Check($data, 'phpxe.json');

        $plugins = $data['plugins'] ?? 'auto';
        if ($plugins !== false && $plugins !== [])
        {
            $vendor = self::Resolve($baseDir, $data['vendorDirectory'] ?? 'vendor');
            foreach (PluginDiscovery::Find($vendor) as $name => $directory)
            {
                $overrides = [];
                if (is_array($plugins))
                {
                    if (array_is_list($plugins) ? !in_array($name, $plugins, true) : !array_key_exists($name, $plugins))
                        continue;
                    $overrides = array_is_list($plugins) ? [] : (array)$plugins[$name];
                }
                $config->AddPlugin($directory, $overrides['prefix'] ?? null, $name);
            }
        }

        // Plugins that live in a folder instead of being installed by Composer (e.g. an app's own theme):
        // ["themes/default"] or { "themes/default": { "prefix": "theme-" } }.
        foreach ($data['pluginDirectories'] ?? [] as $key => $value)
        {
            [$directory, $overrides] = is_int($key) ? [$value, []] : [$key, (array)$value];
            $config->AddPlugin(self::Resolve($baseDir, $directory), $overrides['prefix'] ?? null, $overrides['name'] ?? null);
        }

        if (isset($data['publicDirectory']))
            $config->publicDirectory = self::Resolve($baseDir, $data['publicDirectory']);

        if (isset($data['defaults']))
            $config->SetDefaults((array)$data['defaults']);

        $config->Apply($data, $baseDir, '', 'app');
        return $config;
    }

    // region Defaults

    /**
     * Values for variables an application may leave unset: {comments} with a default of "" renders nothing when a
     * page doesn't set it, instead of stopping with "Undefined variable". The defaults are compiled into the
     * templates, so they cost nothing at runtime. Names without one stay strict, so typos are still caught.
     *
     * @param array<string, null|scalar|array> $defaults Plain values only (they are written into the build).
     */
    public function SetDefaults(array $defaults): self
    {
        foreach ($defaults as $name => $value)
        {
            if (!is_string($name) || !preg_match('/^[A-Za-z_][\w.\-]*$/', $name))
                throw new CompileException("A default needs a variable name, got '$name'.");
            if (!self::IsPlain($value))
                throw new CompileException("The default for {{$name}} must be null, a string, number, bool or array of those.");
            $this->defaults[$name] = $value;
        }
        return $this;
    }

    /** @return array<string, mixed> */
    public function Defaults(): array
    {
        return $this->defaults;
    }

    private static function IsPlain(mixed $value): bool
    {
        if (is_array($value))
        {
            foreach ($value as $item)
                if (!self::IsPlain($item))
                    return false;
            return true;
        }
        return $value === null || is_scalar($value);
    }

    // endregion

    /**
     * Loads a plugin from its directory (the one holding its phpxe.json). Its components and patterns get the
     * plugin's prefix, e.g. "bulma-" turns components/button.html into <bulma-button>.
     */
    public function AddPlugin(string $directory, ?string $prefix = null, ?string $name = null): self
    {
        $file = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . 'phpxe.json';
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        if (!is_array($data))
            throw new CompileException("Plugin at '$directory' has no valid phpxe.json.");

        $name ??= $data['name'] ?? basename($directory);
        $prefix ??= $data['prefix'] ?? '';
        $this->plugins[$name] = ['directory' => $directory, 'prefix' => $prefix];
        $this->Check($data, "$name's phpxe.json");
        $this->Apply($data, $directory, $prefix, $name);
        return $this;
    }

    /**
     * What looks wrong in the configuration without stopping the build: a key that isn't one phpxe reads (a typo
     * such as "componentDirectorie" would otherwise silently do nothing). `phpxe build` prints them.
     *
     * @return string[]
     */
    public function Warnings(): array
    {
        return $this->warnings;
    }

    /** Notes the unknown keys of one phpxe.json (keys starting with "$" or "_" are comments and are left alone). */
    private function Check(array $data, string $file): void
    {
        foreach (array_keys($data) as $key)
            if (is_string($key) && $key !== '' && $key[0] !== '$' && $key[0] !== '_' && !in_array($key, self::KEYS, true))
                $this->warnings[] = "$file: unknown key \"$key\"" . self::Suggestion($key, self::KEYS);

        foreach (is_array($data['components'] ?? null) ? $data['components'] : [] as $name => $entry)
            if (is_array($entry))
                foreach (array_keys($entry) as $key)
                    if (is_string($key) && !in_array($key, self::COMPONENT_KEYS, true))
                        $this->warnings[] = "$file: unknown key \"$key\" in component \"$name\"" . self::Suggestion($key, self::COMPONENT_KEYS);
    }

    /** " (did you mean \"componentDirectory\"?)" when a known key is close enough, else "". */
    private static function Suggestion(string $key, array $known): string
    {
        $best = null;
        $distance = 4;
        foreach ($known as $candidate)
        {
            $d = levenshtein(strtolower($key), strtolower($candidate));
            if ($d < $distance)
                [$best, $distance] = [$candidate, $d];
        }
        return $best === null ? '' : " (did you mean \"$best\"?)";
    }

    /** Applies one package's settings (the app, or a plugin). */
    private function Apply(array $data, string $baseDir, string $prefix, string $package): void
    {
        // Runtime namespaces first: component classes below may live in them.
        foreach ($data['runtime'] ?? [] as $namespace => $directory)
        {
            $entry = ['package' => $package, 'namespace' => rtrim($namespace, '\\') . '\\', 'directory' => self::Resolve($baseDir, $directory)];
            $this->runtime[] = $entry;
            // Make the classes loadable while compiling, for plugins that Composer didn't install.
            self::Autoload($entry['namespace'], $entry['directory']);
        }

        $embedDefault = (bool)($data['embedComponents'] ?? false);

        if (isset($data['componentDirectory']))
            $this->DiscoverComponents(self::Resolve($baseDir, $data['componentDirectory']), $embedDefault, $prefix, $data['componentClass'] ?? null);

        foreach ($data['components'] ?? [] as $name => $entry)
        {
            $name = $prefix . $name;
            $entry = is_string($entry) ? ['class' => $entry] : $entry;
            $embed = (bool)($entry['embed'] ?? $embedDefault);
            $template = isset($entry['template']) ? self::Resolve($baseDir, $entry['template']) : null;

            if (isset($entry['class']))
                $this->AddComponent(ComponentDefinition::FromClass($name, $entry['class'], $template, $embed));
            elseif ($template !== null)
                $this->AddComponent(ComponentDefinition::FromTemplateFile($name, $template, $embed));
            else
                throw new CompileException("Component '$name' needs a \"class\" or a \"template\".");
        }

        foreach ($data['patterns'] ?? [] as $name => $class)
            $this->AddPattern($prefix . $name, self::Instantiate($class, IPattern::class));

        foreach ($data['inputs'] ?? [] as $delimiters => $entry)
            $this->AddInput($delimiters, self::Instantiate($entry['factory'], IInputFactory::class), $entry['pattern'] ?? '/^[A-Za-z_][\w.\-]*$/');


        if (isset($data['services']))
        {
            $this->services = $data['services'] + $this->services;
            Services::Register($data['services']);
        }

        if (isset($data['assets']))
            $this->assets[$package] = self::Resolve($baseDir, $data['assets']);
    }

    // region Packaging

    /** @return array<string, array{directory: string, prefix: string}> Loaded plugins by package name. */
    public function Plugins(): array
    {
        return $this->plugins;
    }

    /** @return array<int, array{package: string, namespace: string, directory: string}> Runtime code to bundle into builds. */
    public function Runtime(): array
    {
        return $this->runtime;
    }

    /** @return array<string, class-string> */
    public function ServiceClasses(): array
    {
        return $this->services;
    }

    /** @return array<string, string> Package name => assets directory, published to the public directory on build. */
    public function Assets(): array
    {
        return $this->assets;
    }

    public function PublicDirectory(): ?string
    {
        return $this->publicDirectory;
    }

    public function SetPublicDirectory(?string $directory): self
    {
        $this->publicDirectory = $directory;
        return $this;
    }

    /** A PSR-4 fallback autoloader for a plugin's runtime namespace (Composer's, if any, takes precedence). */
    private static function Autoload(string $namespace, string $directory): void
    {
        static $registered = [];
        if (isset($registered[$namespace . $directory]))
            return;
        $registered[$namespace . $directory] = true;

        spl_autoload_register(static function (string $class) use ($namespace, $directory): void {
            if (!str_starts_with($class, $namespace))
                return;
            $file = $directory . '/' . str_replace('\\', '/', substr($class, strlen($namespace))) . '.php';
            if (is_file($file))
                require $file;
        });
    }

    private static function Resolve(string $baseDir, string $path): string
    {
        return ComponentDefinition::IsAbsolute($path) ? $path : $baseDir . DIRECTORY_SEPARATOR . $path;
    }

    // endregion

    // region Components

    public function AddComponent(ComponentDefinition $definition): self
    {
        if (isset($this->patterns[$definition->name]))
            throw new CompileException("Component name '$definition->name' is reserved by a pattern.");
        $this->components[$definition->name] = $definition;
        return $this;
    }

    /**
     * Registers every *.html file in $directory (recursively) as a template-only component named after the file,
     * plus an optional prefix.
     */
    public function DiscoverComponents(string $directory, bool $embed = false, string $prefix = '', ?string $class = null): self
    {
        if (!is_dir($directory))
            throw new CompileException("Component directory '$directory' does not exist.");

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file)
            if ($file->getExtension() === 'html')
            {
                $name = $prefix . $file->getBasename('.html');
                $this->AddComponent($class === null
                    ? ComponentDefinition::FromTemplateFile($name, $file->getPathname(), $embed)
                    : ComponentDefinition::FromClass($name, $class, $file->getPathname(), $embed));
            }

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
