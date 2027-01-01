<?php

declare(strict_types=1);

/*
 * This file is part of the "phpstan-typo3-dead-code" Composer package.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\PhpStanTypo3DeadCode;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function dirname;
use function in_array;
use function is_array;

/**
 * Locates the configuration directories and the files below them that the providers and the result cache read.
 */
final class ConfigurationFiles
{
    private const array DEPENDENCY_DIRECTORIES = ['vendor', 'node_modules', '.git'];

    private const array SKIPPED_DIRECTORIES = [...self::DEPENDENCY_DIRECTORIES, 'Tests', 'Resources'];

    /** @var list<string>|null */
    private ?array $discoveredDirectories = null;

    /**
     * @param list<string> $analysedPaths
     */
    public function __construct(
        private readonly array $analysedPaths,
        private readonly string $currentWorkingDirectory,
        private readonly ?string $configurationDirectory,
    ) {}

    /**
     * @return list<string>
     */
    public function configurationFiles(): array
    {
        $files = [];
        foreach ($this->configurationDirectories() as $directory) {
            foreach (['ext_localconf.php', 'ext_tables.php', 'ext_typoscript_setup.typoscript', 'ext_typoscript_constants.typoscript', 'ext_conf_template.txt'] as $name) {
                $path = dirname($directory).'/'.$name;
                if (is_file($path)) {
                    $files[] = $path;
                }
            }

            $files = [...$files, ...$this->filesIn($directory, ['php', 'typoscript', 'tsconfig', 'xml', 'txt', 'yaml'])];
        }

        return $files;
    }

    /**
     * @return list<string>
     */
    public function templateFiles(): array
    {
        $files = [];
        foreach ($this->configurationDirectories() as $directory) {
            // Plain-text FluidEmail templates are .txt.
            $files = [...$files, ...$this->filesIn(dirname($directory).'/Resources/Private', ['html', 'txt'])];
        }

        return $files;
    }

    /**
     * @param list<string> $extensions
     *
     * @return list<string>
     */
    private function filesIn(string $directory, array $extensions): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $file): bool => !$file->isDir() || !in_array($file->getFilename(), self::DEPENDENCY_DIRECTORIES, true),
        ));
        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo && in_array($file->getExtension(), $extensions, true)) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    // PHPStan often runs from a subdirectory such as Tests/CGL, so the working directory says little.
    // The analysed paths are what the project already points PHPStan at: a Configuration directory itself, or a
    // directory such as packages/ that holds extensions.
    /**
     * @return list<string>
     */
    private function configurationDirectories(): array
    {
        if (null !== $this->configurationDirectory) {
            return [$this->configurationDirectory];
        }

        return $this->discoveredDirectories ??= $this->discoverConfigurationDirectories();
    }

    /**
     * @return list<string>
     */
    private function discoverConfigurationDirectories(): array
    {
        $directories = [];
        foreach ($this->analysedPaths as $path) {
            if (!is_dir($path)) {
                continue;
            }

            if ('Configuration' === basename($path)) {
                $directories[] = $path;
            } else {
                array_push($directories, ...$this->extensionConfigurationDirectories($path));
            }
        }

        return [] !== $directories ? array_values(array_unique($directories)) : [$this->currentWorkingDirectory.'/Configuration'];
    }

    /**
     * @return list<string>
     */
    private function extensionConfigurationDirectories(string $directory): array
    {
        // A symlinked extension is followed once, so a link back to a parent directory cannot loop.
        $visited = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS),
                static function (SplFileInfo $file) use (&$visited): bool {
                    $real = $file->getRealPath();
                    if (!$file->isDir() || in_array($file->getFilename(), self::SKIPPED_DIRECTORIES, true) || false === $real || isset($visited[$real])) {
                        return false;
                    }

                    return $visited[$real] = true;
                },
            ),
            RecursiveIteratorIterator::SELF_FIRST,
            RecursiveIteratorIterator::CATCH_GET_CHILD,
        );

        $directories = [];
        foreach ($iterator as $file) {
            // A namespace folder such as Classes/Configuration has no extension next to it.
            if ($file instanceof SplFileInfo && 'Configuration' === $file->getFilename() && $this->isExtension(dirname($file->getPathname()))) {
                $directories[] = $file->getPathname();
            }
        }

        return $directories;
    }

    private function isExtension(string $directory): bool
    {
        if (is_file($directory.'/ext_emconf.php')) {
            return true;
        }

        $composer = is_file($directory.'/composer.json') ? json_decode((string) file_get_contents($directory.'/composer.json'), true) : null;

        return is_array($composer) && 'typo3-cms-extension' === ($composer['type'] ?? null);
    }
}
