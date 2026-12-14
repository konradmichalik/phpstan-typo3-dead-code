<div align="center">

![icon](icon.png)

# PHPStan TYPO3 dead code

[![Coverage](https://img.shields.io/coverallsCoverage/github/konradmichalik/phpstan-typo3-dead-code?logo=coveralls)](https://coveralls.io/github/konradmichalik/phpstan-typo3-dead-code)
[![CGL](https://img.shields.io/github/actions/workflow/status/konradmichalik/phpstan-typo3-dead-code/cgl.yml?label=cgl&logo=github)](https://github.com/konradmichalik/phpstan-typo3-dead-code/actions/workflows/cgl.yml)
[![Tests](https://img.shields.io/github/actions/workflow/status/konradmichalik/phpstan-typo3-dead-code/tests.yml?label=tests&logo=github)](https://github.com/konradmichalik/phpstan-typo3-dead-code/actions/workflows/tests.yml)
[![Supported PHP Versions](https://img.shields.io/packagist/dependency-v/konradmichalik/phpstan-typo3-dead-code/php?logo=php)](https://packagist.org/packages/konradmichalik/phpstan-typo3-dead-code)

</div>

TYPO3 entry points for [`shipmonk/dead-code-detector`](https://github.com/shipmonk-rnd/dead-code-detector). The detector has no TYPO3 support, so it reports everything TYPO3 calls from configuration instead of PHP code. A route target such as `FacetsModalController::configuration` is only named in `Configuration/Backend/AjaxRoutes.php`, and the detector reports it as unused.

> [!WARNING]
> The 0.x versions are still in development. Options and behaviour may change between minor versions.

## ✨ Features

- [**Configuration entry points**](docs/reference.md#entry-points): route targets, TCA callbacks, TypoScript, TSconfig and FlexForm callbacks, `Services.yaml` listener methods and factories, and hooks registered below `SC_OPTIONS` count as used
- [**Container and Extbase conventions**](docs/reference.md#entry-points): Extbase actions are not reported, and by default neither are constructors, `inject*` methods and `initializeObject`
- [**Event and Fluid support**](docs/configuration.md#markeventapi): keep the public API of dispatched events (on by default) and, with [`markFluidAccess`](docs/configuration.md#markfluidaccess), the members read in Fluid templates (opt-in)
- [**Fully qualified matching**](docs/background.md#how-entry-points-are-found): class names are resolved, so two classes with the same short name do not cover each other

## 🔥 Installation

### Requirements

- PHP 8.2, 8.3, 8.4, 8.5 or 8.6
- PHPStan 2.1.41 or newer
- [`shipmonk/dead-code-detector`](https://github.com/shipmonk-rnd/dead-code-detector) `^1.4`, so 1.4 or newer below 2.0 (installed automatically as a dependency)
- `typo3/class-alias-loader` 1.2.1 or newer, if installed. Older versions hide `vendor/` from the detector, which then reports every override of a TYPO3 method as unused

### Composer

[![Packagist](https://img.shields.io/packagist/v/konradmichalik/phpstan-typo3-dead-code?label=version&logo=packagist)](https://packagist.org/packages/konradmichalik/phpstan-typo3-dead-code)
[![Packagist Downloads](https://img.shields.io/packagist/dt/konradmichalik/phpstan-typo3-dead-code?color=brightgreen)](https://packagist.org/packages/konradmichalik/phpstan-typo3-dead-code)

```bash
composer require --dev konradmichalik/phpstan-typo3-dead-code
```

## 🚀 Quick start

With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) the detector and the provider are included automatically. Point PHPStan at the extension's code and configuration:

```yaml
# phpstan.neon

parameters:
  paths:
    - Classes
    - Configuration
    - ext_localconf.php
```

```bash
vendor/bin/phpstan analyse
```

```php
// Configuration/Backend/AjaxRoutes.php
'target' => FacetsModalController::class . '::configuration', // FacetsModalController::configuration counts as used
```

See [Usage](docs/usage.md) for the manual setup and for running PHPStan from a subdirectory such as `Tests/CGL`.

## 📚 Documentation

| Chapter | What's inside |
| --- | --- |
| [Usage](docs/usage.md) | Loading the provider with the extension installer or by hand, running PHPStan from a subdirectory |
| [Configuration](docs/configuration.md) | All options below `typo3DeadCode` with type, default and example |
| [Reference](docs/reference.md) | Every entry point the provider marks as used |
| [Background](docs/background.md) | How entry points are found, the result cache, and what is not covered |

## 🧑‍💻 Contributing

Please have a look at [`CONTRIBUTING.md`](CONTRIBUTING.md).

## ⭐ License

This project is licensed under [GNU General Public License 3.0 (or later)](LICENSE.md).
