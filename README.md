# utm.codes - Drupal

[![PHPUnit Tests](https://img.shields.io/github/actions/workflow/status/asdfdotdev/utm.codes-Drupal/phpunit.yml?style=for-the-badge&logo=github&logoColor=white&label=PHPUnit)](https://github.com/asdfdotdev/utm.codes-Drupal/actions)

[![semgrep Tests](https://img.shields.io/github/actions/workflow/status/asdfdotdev/utm.codes-Drupal/semgrep.yml?style=for-the-badge&logo=github&logoColor=white&label=Semgrep)](https://github.com/asdfdotdev/utm.codes-Drupal/actions)
[![phpstan Tests](https://img.shields.io/github/actions/workflow/status/asdfdotdev/utm.codes-Drupal/phpstan.yml?style=for-the-badge&logo=github&logoColor=white&label=PHPStan)](https://github.com/asdfdotdev/utm.codes-Drupal/actions)
[![phpcs Tests](https://img.shields.io/github/actions/workflow/status/asdfdotdev/utm.codes-Drupal/phpcs.yml?style=for-the-badge&logo=github&logoColor=white&label=PHPCS)](https://github.com/asdfdotdev/utm.codes-Drupal/actions)

Welcome to the development repository for utm.codes, a Drupal module that makes creating analytics friendly marketing links quick and easy.

For more information about this module [visit us at utm.codes](https://utm.codes).

utm.codes can be installed with composer. To learn more check out [utm.codes on Drupal.org](https://www.drupal.org/project/utm_dot_codes).

### Compatibility

[![Drupal Compatibility](https://img.shields.io/badge/Drupal-11.4%20--%2012.0-0678BE?style=for-the-badge&logo=drupal&logoColor=white)](https://www.drupal.org/)
[![PHP Compatibility](https://img.shields.io/badge/PHP-8.4%20--%208.5-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net/)

utm.codes is developed for and tested with the following versions of Drupal and PHP.

- Drupal 11.4, 11.5, and 12.0
- PHP 8.4 and 8.5

## Branches

**main** - Contains the latest usable code and will mirror the code available from Drupal.org.

**development** - This branch will at times be more experimental and may contain incomplete and/or untested ideas. Please reference latest commit messages for further details. This branch should be used for development only and not deployed to a production environment.

## Repository Contents

```
├── assets
│   ├── js
│   └── pcss
├── config
├── css
├── js
├── src
├── templates
└── tests
```

- **assets** - Static resource build files used to compile module JavaScript and CSS
- **config** - Module config and schema
- **css** - Compiled admin styleshets used by our module
- **js** - Compiled admin JavaScript files used by our module
- **src** - Module source
- **templates** - Module templates
- **tests** - Module tests

## Build Process

For details on our staic build, please [reference the build README](./assets/README.md).

## Tests

For details on running our test suite, please [reference the tests README](./tests/README.md).

## Quality Tools

For details on the PHPCS, PHPStan, and Semgrep audits being performed on utm.codes please [reference our Github actions](https://github.com/asdfdotdev/utm.codes-Drupal/actions)

## Providing Feedback

If you'd like to contribute to utm.codes please reference our [contributing](./.github/CONTRIBUTING.md) and [code of conduct](./.github/CODE_OF_CONDUCT.md) guides.
