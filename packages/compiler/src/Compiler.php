<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Compiler\Export\IAssemblyExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\SerializedExporter;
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
     * @param string $sourceName Used in error messages, e.g. the file name.
     * @throws CompileException|ParseException
     */
    public function Compile(string $source, string $sourceName = 'source'): Assembly
    {
        return (new CompileContext($this, $sourceName))->Compile($this->parser->Parse($source, $sourceName));
    }

    public function CompileFile(string $file): Assembly
    {
        $source = is_file($file) ? file_get_contents($file) : false;
        if ($source === false)
            throw new CompileException("Can not read '$file'.");
        return $this->Compile($source, $file);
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
            return $this->components[$name] = $this->Compile($definition->Source(), "component <$name> ($definition->origin)");
        }
        finally
        {
            unset($this->compiling[$name]);
        }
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
    public function Build(string $pagesDir, string $outDir, IAssemblyExporter $exporter = new SerializedExporter()): array
    {
        $pagesDir = rtrim($pagesDir, '/\\');
        $outDir = rtrim($outDir, '/\\');
        if (!is_dir($pagesDir))
            throw new CompileException("Pages directory '$pagesDir' does not exist.");

        $built = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pagesDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file)
        {
            if ($file->getExtension() !== 'html')
                continue;

            $relative = substr($file->getPathname(), strlen($pagesDir) + 1);
            $name = str_replace('\\', '/', substr($relative, 0, -strlen('.html')));
            $exporter->ExportAssembly($this->CompileFile($file->getPathname()), $outDir . '/' . $name);
            $built[] = $name;
        }

        foreach ($this->components as $name => $assembly)
        {
            if ($this->configuration->Component($name)?->embed)
                continue;
            $exporter->ExportAssembly($assembly, "$outDir/com/$name");
            $built[] = "com/$name";
        }

        sort($built);
        return $built;
    }
}
