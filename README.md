# Jetson
 Jetson is an open source Html parser & lightweight compiler that exports a series of instructions to an assembly that can be invoked. Jetson also provides users with the ability to define their own custom components and instructions that can be reused at a low cost.

## Compile an Assembly From a Source File
The compiler breaks down the input source markup into individual instructions, packing them into an Assembly which can be later invoked.
```
$compiler = new Compiler(ROOT, COMPILER_CONFIG);

// You can use a literal string or the contents of a file
$assembly = $compiler->CompileSource(
    file_get_contents(TEMPLATE_FILE)
);
```
* ROOT: The root path for your Jetson project instance (typically "__DIR__" if from your index).
* COMPILER_CONFIG: The full path to the compiler configuration file on your server.
* TEMPLATE_FILE: The full path to a file that includes some HTML markup.
## Export an Assembly
To avoid needing to recompile the source every time it's requested, you can export an Assembly to a file to be imported later.
```
// Export the assembly that was compiled
(new SerializedExporter())->ExportAssembly($assembly, EXPORT_FILE);
```
* EXPORT_FILE: The file in which the generated assembly will be exported to on the server.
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
* CACHE_ID: The unique ID used to identify this assembly within the APCu cache.
## Execute an Assembly
This is where all the magic happens.
```
// Execute the assembly which should generate a response to the client
$assembly->Execute(ASSEMBLY_ROOT);
```
* ASSEMBLY_ROOT: This is the root path to where all the assemblies are exported to for a given project. When an assembly is executed, it uses this root path when referencing any other assemblies not embedded.
