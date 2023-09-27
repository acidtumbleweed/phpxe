# Jetson
 Jetson is an open-source Html parser & lightweight compiler that exports a series of instructions to an assembly that can be invoked. Jetson also provides users with the ability to define their own custom components and instructions that can be reused at a low cost.
 Here is Jetson markup at a quick glance. These examples showcase the different ways you can interact with your backend:
```
<!-- Named Variables are defined on the back-end but can be presented through the markup using the '[var]' syntax. -->
<site_article style="[article.style]" author_id="[article.author]">
 <!-- These article elements are not known by HTML, they are custom instructions designed in Jetson, allowing you the freedom to create your own additions to the language. -->
	<article_title><[article.title]></article_title>
	<article_contents>
		<[article.contents]>
	</article_contents>
</site_article>
```
Jetson is built with a compiler at its foundation, which allows a vast majority of processing to be offloaded to a compilation step, so that when the assembly is executed, it can perform its exact tasks at hand without having to deduce the markup each time.
## Compile an Assembly from a Source File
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
To avoid needing to recompile the source every time it's requested, you can export an Assembly file to be imported later.
```
// Export the assembly that was compiled
(new SerializedExporter())->ExportAssembly($assembly, EXPORT_FILE);
```
* EXPORT_FILE: The file in which the generated assembly will be exported to the server.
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
## Using Conditional Statements
'If' statements are a rudimentary logical mechanic we use in most programming languages. Html doesn't have a concept of conditional statements like an 'If' because it doesn't have any context of what to compare. With Jetson, we can define conditions on the back end that the front end can respond to with ease. Let's look at the back end first:
### Back End
```
// You should only actually set the condition if it should be true, otherwise, any queries for it will just return false.
$assembly->Conditions()->SetCondition('LoggedIn');
```
Here you can see that once you have an Assembly object, you can manipulate it to alter the output. Let's look at how you can use this in your markup next.
### Front End
Below is a simple example using the 'LoggedIn' condition we set. Remember, by simply not setting it, the value will be false.
```
<if cond="LoggedIn">
    <p>Logged in!</p>
</if>
<if not cond="LoggedIn">
    <p>Logged out!</p>
</if>
```
Notice how we can use the 'not' attribute in the 'if' element. Jetson will break this markup down into instructions that can properly check this and display the proper markup at request-time.
## Working With Inputs
An input is a way users can hook into data provided through the back end. The most common example of this is the Named Variable Input. The way it works is simple, in the back end, you define variables by name and their values. In the front end, those variables can be referenced and used as parameters to components, attributes in Html elements or as just plain text.
### Back End
Like conditionals, Asembly objects provide an interface to set & modify variables:
```
$assembly->Variables()->SetVariable('SiteTitle', new StringVariable('Jetson Web Compiler'));
```
This requires that you pass in a type of IVariable. Out of the box, Jetson supports the following:
* String
* Integer
* Float
* Boolean

Users may also define their own variable types in the configuration. Variables are a serializable type that Jetson uses when communicating between its components & modules. This allows users to use real data types instead of converting to strings for everything. For example, if a variable represents an index, you can use an 'IntVariable' so that its true type and form will be exported rather than a string. That variable can be referenced by the component at request-time without the need to convert it from a string if unnecessary.
### Front End
```
<h1><[SiteTitle]></h1>
<h2><[SubTitle]></h2>
<h3>User Information</h3>
<p>Full Name: <[FirstName]> <[LastName]></p>
<a href="mailto:[Email]"><[Email]></a>
```
Above, you can see it's as easy as using the Named Variable Input syntax: "<[VARIABLE_NAME]>". For the email link, notice how the attributes can also support the Named Variable Input via the syntax "attribute="[VARIABLE_NAME]"".

Note: It's important that these variables are actually defined or there will be an error.
