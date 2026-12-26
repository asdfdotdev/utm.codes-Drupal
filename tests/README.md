# utm.codes Drupal: Tests

utm.codes includes a test suite containing tests and test modules.

## Contents

```
└── tests
   ├── modules
   └── src
```

- **modules** - Link shortener and social option test modules
- **tests** - PHPUnit tests for our module

## Compatibility

### PHPUnit Tests

PHPUnit tests are actively developed for and run with the PHPUnit versions recommended for the version of Drupal/PHP in use.

For details on the specific versions we use for each workflow please [reference our Github actions](https://github.com/asdfdotdev/utm.codes-Drupal/actions)

### Other Quality Tools

Our GitHub actions [run a variety of quality tools](https://github.com/asdfdotdev/utm.codes-Drupal/actions) and some config files for these services are included in our project repo.

- PHP_CodeSniffer v3.x
- PHPStan v2.x (See /phpstan.neon for details)
- Semgrep v1.x (See /.semgrep.yml for details)
