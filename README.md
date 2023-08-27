# Jetson
 Jetson is an open source Html parser & lightweight compiler that exports a series of instructions to an assembly that can be invoked.

# Compile an Assembly From a Source File
```
$compiler = new Compiler(ROOT, COMPILER_CONFIG);

// You can use a literal string or the contents of a file
$assembly = $compiler->CompileSource(
    file_get_contents(TEMPLATE_FILE)
);

// Export the assembly that was compiled
(new SerializedExporter())->ExportAssembly($assembly, EXPORT_FILE);
```
