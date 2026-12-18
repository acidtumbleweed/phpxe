# phpxe-compiler

Compiles phpxe markup into assemblies for the phpxe runtime. Install it as a dev dependency:

```bash
composer require --dev acidtumbleweed/phpxe-compiler
vendor/bin/phpxe build pages build --config=phpxe.json   # --format=native|php|pxe
vendor/bin/phpxe check pages                              # compile everything, write nothing
vendor/bin/phpxe build pages build --watch               # build again whenever a template or phpxe.json changes
vendor/bin/phpxe check pages --json                      # one JSON object per run, for editors and tools
vendor/bin/phpxe --help
```

Exit codes: 0, 1 for a compile error (file, line and column named), 2 for a wrong command line. Unknown
`phpxe.json` keys are printed as warnings (listed under `warnings` with `--json`).

See the [phpxe README](../../README.md).
