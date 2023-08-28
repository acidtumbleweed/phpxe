# Jetson
 Jetson is an open source Html parser & lightweight compiler that exports a series of instructions to an assembly that can be invoked.

## Compile an Assembly From a Source File
The compiler breaks down the input source markup into individual instructions, packing them into an Assembly which can be later invoked.
```
$compiler = new Compiler(ROOT, COMPILER_CONFIG);

// You can use a literal string or the contents of a file
$assembly = $compiler->CompileSource(
    file_get_contents(TEMPLATE_FILE)
);

// Export the assembly that was compiled
(new SerializedExporter())->ExportAssembly($assembly, EXPORT_FILE);
```
## Export an Assembly
To avoid needing to recompile the source every time it's requested, you can export an Assembly to a file to be imported later.
```
// Export the assembly that was compiled
(new SerializedExporter())->ExportAssembly($assembly, EXPORT_FILE);
```
## Load an Assembly (With APCu Caching)
Import an assembly from a file or from a cache if available. This can reduce the request time as it will result in less imports from the disk.
```
function apcuAvailable(): bool
{
    return function_exists('apcu_enabled') && apcu_enabled();
}

function loadAssembly(): Assembly|false
{
    $apcuAvailable = apcuAvailable();

    // We can only attempt to load the assembly from the cache if the id exists
    if ($apcuAvailable && apcu_exists(CACHE_ID))
    {
        $assembly = apcu_fetch(CACHE_ID);
    }

    // if the cache failed to hit, manually load it and then attempt to cache it
    if (!(isset($assembly) && ($assembly instanceof Assembly)))
    {
        $assembly = (new SerializedImporter())->ImportAssembly(EXPORT_FILE);

        // This can fail for whatever reason so it should be accounted for
        if ($assembly === false)
            return false;

        if ($apcuAvailable)
        {
            if (apcu_store(CACHE_ID, $assembly) !== true)
                echo '<h3 style="color: red">CACHE STORAGE FAILED!</h3>';
        }
    }

    return $assembly;
}
```
## Execute an Assembly
This is where all the magic happens.
```
// Execute the assembly which should generate a response to the client
$assembly->Execute(ASSEMBLY_ROOT);
```
