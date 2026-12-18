<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\SerializedImporter;
use Acidtumbleweed\Phpxe\Compiler\Export\IAssemblyExporter;
use Acidtumbleweed\Phpxe\Assembly\Component\IConsumesAttributes;
use Acidtumbleweed\Phpxe\Compiler\Export\Files;
use Acidtumbleweed\Phpxe\Compiler\Export\NativeExporter;
use Acidtumbleweed\Phpxe\Parser\Node\INode;
use Acidtumbleweed\Phpxe\Parser\ParseException;
use Acidtumbleweed\Phpxe\Parser\Parser;

/**
 * Compiles phpxe markup into assemblies.
 *
 *   $compiler = new Compiler(CompilerConfiguration::FromFile('phpxe.json'));
 *   $assembly = $compiler->Compile('<h1>{title}</h1>');          // in memory
 *   $compiler->Build('pages', 'build');                          // a whole site, ready to deploy
 *
 * Each component template is compiled once per Compiler instance and shared by every page that uses it.
 */
final class Compiler
{
    private Parser $parser;

    /** @var array<string, Assembly> Compiled component templates by name. */
    private array $components = [];

    /** @var array<string, true> Components currently being compiled, to detect recursion. */
    private array $compiling = [];

    public function __construct(
        private readonly CompilerConfiguration $configuration = new CompilerConfiguration()
    )
    {
        $this->parser = new Parser($configuration->parser);
    }

    public function Configuration(): CompilerConfiguration
    {
        return $this->configuration;
    }

    /**
     * @param string      $sourceName  Used in compile error messages, e.g. the file name.
     * @param string[]    $consumed    Attributes used by the component's class, left out of {...rest}.
     * @param string|null $runtimeName Names the source in runtime errors ("article.html:12:5"); defaults to $sourceName.
     *                                 It is written into the build, so keep it short and free of server paths.
     * @throws CompileException|ParseException
     */
    public function Compile(string $source, string $sourceName = 'source', array $consumed = [], ?string $runtimeName = null): Assembly
    {
        // A byte order mark (some Windows editors write one) is not part of the page: it would end up inside the output.
        if (str_starts_with($source, "\xEF\xBB\xBF"))
            $source = substr($source, 3);
        return (new CompileContext($this, $sourceName, $consumed, $runtimeName))->Compile($this->parser->Parse($source, $sourceName));
    }

    /** @param string|null $runtimeName See Compile(); defaults to the file's name. */
    public function CompileFile(string $file, ?string $runtimeName = null): Assembly
    {
        $source = is_file($file) ? file_get_contents($file) : false;
        if ($source === false)
            throw new CompileException("Can not read '$file'.");
        return $this->Compile($source, $file, [], $runtimeName ?? basename($file));
    }

    /**
     * Compiles a component's template (once) and returns its assembly.
     */
    public function CompileComponent(string $name, ?INode $usedAt = null, ?CompileContext $usedIn = null): Assembly
    {
        if (isset($this->components[$name]))
            return $this->components[$name];

        if (isset($this->compiling[$name]))
        {
            $chain = implode(' -> ', array_keys($this->compiling)) . " -> $name";
            throw CompileException::At("Component <$name> uses itself ($chain)", $usedAt, $usedIn?->SourceName() ?? '');
        }

        $definition = $this->configuration->Component($name) ?? throw new CompileException("Unknown component '$name'.");

        $this->compiling[$name] = true;
        try
        {
            $class = $definition->runtimeClass;
            $consumed = $class !== null && is_a($class, IConsumesAttributes::class, true) ? $class::ConsumedAttributes() : [];
            $runtimeName = is_file($definition->origin) ? basename(dirname($definition->origin)) . '/' . basename($definition->origin) : "<$name>";
            return $this->components[$name] = $this->Compile($definition->Source(), "component <$name> ($definition->origin)", $consumed, $runtimeName);
        }
        finally
        {
            unset($this->compiling[$name]);
        }
    }

    /**
     * An AssemblyLoader that knows every component compiled so far, for rendering in-memory compiles:
     *   $compiler->Compile($html)->CreateContext($compiler->Loader())->Render();
     */
    public function Loader(): AssemblyLoader
    {
        // Never a folder on disk: a loader with a folder includes its runtime.php, and the system's temporary folder
        // is writable by everyone on a shared host.
        $loader = AssemblyLoader::InMemory();
        foreach ($this->components as $name => $assembly)
            $loader->Register("com/$name", $assembly);
        return $loader;
    }

    /**
     * @return array<string, Assembly> Every component template compiled so far, by name.
     */
    public function CompiledComponents(): array
    {
        return $this->components;
    }

    /**
     * Compiles every *.html page under $pagesDir into $outDir, mirroring the directory structure
     * (pages/blog/post.html -> build/blog/post.pxe), and exports every component that isn't embedded to
     * $outDir/com/<name>. Only $outDir and the phpxe-assembly package need to be deployed.
     *
     * @return string[] The names of the assemblies written (load them with AssemblyLoader::Load()).
     */
    public function Build(string $pagesDir, string $outDir, IAssemblyExporter $exporter = new NativeExporter()): array
    {
        $outDir = rtrim($outDir, '/\\');
        $built = [];
        foreach ($this->CompileAll($pagesDir) as $name => $assembly)
        {
            $exporter->ExportAssembly($assembly, $outDir . '/' . $name);
            $built[] = $name;
        }

        foreach ($this->components as $name => $assembly)
        {
            if ($this->configuration->Component($name)?->embed)
                continue;
            $exporter->ExportAssembly($assembly, "$outDir/com/$name");
            $built[] = "com/$name";
        }

        $this->BundleRuntime($outDir);
        $this->PublishAssets();

        sort($built);
        $this->RemoveStale($outDir, $built);
        return $built;
    }

    /**
     * Compiles every *.html page under $pagesDir (and the components they use) without writing anything: what
     * `phpxe check` does. Pages are named as Build() names them (pages/blog/post.html -> "blog/post"), in a stable
     * order; the components are in CompiledComponents().
     *
     * @return array<string, Assembly> Name => assembly.
     */
    public function CompileAll(string $pagesDir): array
    {
        $pagesDir = rtrim($pagesDir, '/\\');
        if (!is_dir($pagesDir))
            throw new CompileException("Pages directory '$pagesDir' does not exist.");

        $pages = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pagesDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file)
        {
            if ($file->getExtension() !== 'html')
                continue;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($pagesDir) + 1));
            $pages[substr($relative, 0, -strlen('.html'))] = [$file->getPathname(), $relative];
        }
        // Directory iteration order differs between file systems; the same input should give the same build.
        ksort($pages, SORT_STRING);

        $compiled = [];
        foreach ($pages as $name => [$path, $relative])
            $compiled[$name] = $this->CompileFile($path, $relative);
        return $compiled;
    }

    /** The file in a build folder that lists the assemblies the last Build() wrote there. */
    public const BUILD_LIST = '.phpxe-build.json';

    /**
     * Removes the assemblies the previous build wrote to $outDir that this one didn't (a page or component that was
     * deleted or renamed), so they can't be loaded any more, and records what this build wrote. Only names from our
     * own list are touched: other files in the folder, and every file on the first build, are left alone.
     *
     * @param string[] $built
     */
    private function RemoveStale(string $outDir, array $built): void
    {
        $list = "$outDir/" . self::BUILD_LIST;
        $previous = is_file($list) ? json_decode((string)file_get_contents($list), true) : null;
        foreach (is_array($previous['assemblies'] ?? null) ? $previous['assemblies'] : [] as $name)
        {
            if (!is_string($name) || in_array($name, $built, true) || !AssemblyLoader::IsValidName($name))
                continue;
            foreach ([PhpImporter::EXTENSION, SerializedImporter::EXTENSION] as $extension)
                if (is_file("$outDir/$name$extension"))
                    unlink("$outDir/$name$extension");
            // Folders the removed pages leave empty go too (rmdir refuses one that isn't empty).
            for ($dir = dirname("$outDir/$name"); strlen($dir) > strlen($outDir) && @rmdir($dir); $dir = dirname($dir));
        }
        Files::Write($list, json_encode(['assemblies' => $built], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    /**
     * Copies the runtime code that plugins declare into $outDir/runtime and writes $outDir/runtime.php, which
     * autoloads it and registers services. AssemblyLoader includes runtime.php automatically, so a deployed site
     * needs the build folder but not the plugins.
     */
    private function BundleRuntime(string $outDir): void
    {
        $runtime = $this->configuration->Runtime();
        $services = $this->configuration->ServiceClasses();
        $file = "$outDir/runtime.php";

        if ($runtime === [] && $services === [])
        {
            if (is_file($file))
                unlink($file);
            return;
        }

        $map = [];
        foreach ($runtime as $entry)
        {
            $target = 'runtime/' . preg_replace('/[^\w.-]+/', '-', $entry['package']) . '/' . trim(str_replace('\\', '/', $entry['namespace']), '/');
            Files::Copy($entry['directory'], "$outDir/$target", '.php');
            $map[$entry['namespace']] = $target;
        }

        $code = "<?php\n\n// Generated by phpxe build: plugin runtime code and services. Do not edit.\n\n";
        if ($map !== [])
        {
            $code .= "spl_autoload_register(static function (string \$class): void {\n";
            $code .= "    foreach (" . var_export($map, true) . " as \$prefix => \$dir) {\n";
            $code .= "        if (str_starts_with(\$class, \$prefix)) {\n";
            $code .= "            \$file = __DIR__ . '/' . \$dir . '/' . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';\n";
            $code .= "            if (is_file(\$file))\n                require \$file;\n            return;\n        }\n    }\n});\n\n";
        }
        if ($services !== [])
            $code .= "\\Acidtumbleweed\\Phpxe\\Assembly\\Services::Register(" . var_export($services, true) . ");\n";

        Files::Write($file, $code);
    }

    /** Publishes plugin assets to <publicDirectory>/plugins/<package>/. */
    private function PublishAssets(): void
    {
        $public = $this->configuration->PublicDirectory();
        if ($public === null)
            return;

        foreach ($this->configuration->Assets() as $package => $directory)
            Files::Copy($directory, rtrim($public, '/\\') . '/plugins/' . $package);
    }
}
