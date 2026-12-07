# phpxe: notes for Claude

HTML components compiled ahead of time. PHP 8.2+, no runtime dependencies. README.md is the user guide (syntax,
components, compiler, assembly, plugins); this file is the map for changing phpxe itself.

- **Three libraries in one repo** (`packages/*`, one root composer.json that `replace`s them): `parser` (HTML with
  `{variables}` → nodes, `Parser`, `Node\*`, `Value\*`), `compiler` (nodes → an `Assembly`: `Compiler`,
  `CompileContext` walks elements, `Pattern\Patterns\*` = `<if>`, `<foreach>`, `<children>`, `<slot>`…, `Export\*`
  writes build files, `Native\NativeGenerator` turns an assembly into PHP code, `Plugin\PluginDiscovery` reads
  plugins from Composer), `assembly` (the ONLY runtime package: `AssemblyLoader`, `Assembly`, `Context`,
  `Instruction\*`, `Input\*`, `Variable\*`, `Native\Runtime`). The assembly package must never depend on the
  parser or compiler: production installs it alone.
- **Two execution modes that must stay identical**: interpreted (an assembly's instruction graph: each `IInput`'s
  `Resolve()`, each instruction's `Process()`) and native (`NativeGenerator` emits closures that call `Native\Runtime`
  helpers, named `R` in generated code). A new input or instruction = its class (with `RestoresState`, so the `php`
  exporter's `var_export` works) + a branch in `NativeGenerator` (`Value()`, and `Output()` if it prints markup) +
  the matching `Runtime` helper, shared by both modes where possible. Run the suite in both:
  `composer test` and `PHPXE_NATIVE=1 composer test`. Generated code is a public contract with older builds: keep
  old `Runtime` signatures working (see `Runtime::Var`, kept for native ABI 1) and add new helpers instead.
- **Generated code**: every string from a template goes out through `var_export` (`NativeGenerator::Literal`), never
  concatenated into code. Values are escaped with `htmlspecialchars(…, Runtime::ESCAPE_FLAGS, 'UTF-8')`; only
  `HtmlVariable` is written raw.
- **Security lines (keep them)**:
  - Element and attribute names from variables go through `TagNameInput`/`AttributeNameInput` (`Check()`), spread
    keys too: a value can never add attributes or markup.
  - URL attributes (`UrlInput::ATTRIBUTES`, `data` on `<object>`) whose value comes from a variable are wrapped in a
    `UrlInput` by `CompileContext::HtmlElement` and checked by `Runtime::Url`/`IsSafeUrl` (relative, a scheme in
    `Runtime::$urlSchemes`, or a data: image (not SVG)/audio/video; else `Runtime::UNSAFE_URL`). Spreads check the
    same keys. The check decodes character references the way a browser does.
  - `AssemblyLoader::Load` refuses names that aren't a path inside the build (`IsValidName`) before touching disk.
  - Not covered by escaping (documented in README "Escaping"): `on*` attributes, `style`, `<script>`/`<style>` bodies.
  - A build folder is trusted like PHP code (`.php` assemblies are code; `.pxe` is `unserialize`d).
- **Builds**: `Compiler::Build($pages, $out)` mirrors pages/ into build/, exports non-embedded components to
  `com/<name>`, bundles plugin runtime code (`runtime.php`), publishes assets, and records its assemblies in
  `Compiler::BUILD_LIST` (`.phpxe-build.json`); the next build removes listed names that are gone (`RemoveStale`),
  never other files.
- **Errors** name the template and line (`CompileException`, `AssemblyException`, `VariableInput::Undefined`);
  keep messages plain and actionable ("isn't an assembly name: …", "requires a name=\"...\" attribute").
- **Style**: PascalCase methods, `I`-prefixed interfaces, Allman braces, one class per file, a doc comment on every
  class saying what it is for and on anything not obvious. Tests in `tests/` (PHPUnit; `TestCase::Render()` compiles
  and renders in the current mode; `RegressionTest` for security and bug fixes). Benchmarks: `benchmarks/`,
  results in docs/BENCHMARKS.md (rerun after changing generated code or `Runtime`).
- Downstream: xepress, xe-developer and the phpxe-desktop examples use phpxe from `dev-main`; a change to template
  output can break their tests, so run them against a changed phpxe (copy `packages/` into their
  `vendor/acidtumbleweed/phpxe/packages`, rebuild, test, then restore).
