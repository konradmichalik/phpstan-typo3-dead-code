# Usage

Ways to load the provider into PHPStan, including a PHPStan project in a subdirectory.

## Load the provider with the extension installer

With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) installed, there is nothing more to do: the detector and the [provider](../rules.neon) are included automatically.

## Load the provider by hand

1. Include both rule files and analyse the extension's code and configuration:

    ```yaml
    # phpstan.neon

    includes:
      - %rootDir%/../../shipmonk/dead-code-detector/rules.neon
      - %rootDir%/../../konradmichalik/phpstan-typo3-dead-code/rules.neon

    parameters:
      paths:
        - Classes
        - Configuration
        - ext_localconf.php
    ```

1. Run PHPStan:

    ```bash
    vendor/bin/phpstan analyse
    ```

Route targets and callbacks from the [configuration directory](configuration.md#configurationdirectory) now count as used. Real PHP calls in `ext_localconf.php` only count when the file is analysed.

## Run PHPStan from a subdirectory

If PHPStan lives in its own project, for example `Tests/CGL`:

1. Analyse the extension's paths relative to that project:

    ```yaml
    # Tests/CGL/phpstan.neon

    parameters:
      paths:
        - ../../Classes
        - ../../Configuration
        - ../../ext_localconf.php
    ```

    The provider finds the configuration through the analysed `Configuration` path, or through the extensions below an analysed directory such as `packages/`. Without either it falls back to `Configuration/` in the working directory, which is the wrong place here, and every route target and callback is reported. Alternatively, set [`configurationDirectory`](configuration.md#configurationdirectory).

1. Pass the extension's autoloader:

    ```bash
    vendor/bin/phpstan analyse --autoload-file=../../vendor/autoload.php
    ```

    `--autoload-file` makes the detector recognise overrides of the extension's own dependencies. In a trial `bootstrapFiles` did not help, the command line option did.

With both in place the result matched a run from the project root on four extensions.
