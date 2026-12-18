# phpxe-compiler

Compiles phpxe markup into assemblies for the phpxe runtime. Install it as a dev dependency:

```bash
composer require --dev acidtumbleweed/phpxe-compiler
vendor/bin/phpxe build pages build --config=phpxe.json   # --format=native|php|pxe
vendor/bin/phpxe check pages                              # compile everything, write nothing
vendor/bin/phpxe --help
```

Exit codes: 0, 1 for a compile error (file, line and column named), 2 for a wrong command line. Unknown
`phpxe.json` keys are printed as warnings.

See the [phpxe README](../../README.md).
