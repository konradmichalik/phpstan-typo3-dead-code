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

namespace KonradMichalik\PhpStanTypo3DeadCode\Tests\Integration;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function dirname;
use function sprintf;

/**
 * Runs PHPStan on the command line for what the in-process tests cannot reproduce: locating the configuration
 * directory from the neon file, analysedPaths or the working directory, and Extbase known only through scanDirectories.
 */
final class DeadCodeDetectorTest extends TestCase
{
    public function testRelativeConfigurationDirectoryIsResolvedFromTheNeonFile(): void
    {
        self::assertSame(Expectations::DEAD, $this->analyse('phpstan.explicit.neon', sys_get_temp_dir()));
    }

    public function testConfigurationDirectoryIsDerivedFromTheAnalysedPathsWhateverTheWorkingDirectory(): void
    {
        self::assertSame(Expectations::DEAD, $this->analyse('phpstan.derived.neon', sys_get_temp_dir()));
    }

    public function testFallsBackToTheConfigurationDirectoryOfTheWorkingDirectory(): void
    {
        self::assertSame(Expectations::DEAD, $this->analyse('phpstan.fallback.neon', dirname(__DIR__, 2).'/Fixtures/Project'));
    }

    public function testFindsTheExtensionsBelowAnAnalysedDirectory(): void
    {
        // The Classes/Configuration and Tests/Configuration directories are no extensions, their TypoScript is not read.
        self::assertSame([
            'Unused Fixture\Packages\OtherUtility::neverCalled',
            'Unused Fixture\Packages\PackageUtility::decoyMethod',
            'Unused Fixture\Packages\PackageUtility::skippedMethod',
        ], $this->analyse('phpstan.packages.neon', sys_get_temp_dir()));
    }

    public function testFollowsAnExtensionThatIsASymlink(): void
    {
        $packages = sys_get_temp_dir().'/dead-code-'.bin2hex(random_bytes(4));
        $configuration = $packages.'.neon';
        $fixtures = dirname(__DIR__, 2).'/Fixtures/Packages/other_ext';
        mkdir($packages);
        symlink($fixtures, $packages.'/linked_ext');
        file_put_contents($configuration, sprintf(
            "includes:\n\t- %%rootDir%%/../../shipmonk/dead-code-detector/rules.neon\n\t- %s\n\nparameters:\n\tlevel: 0\n\tscanDirectories:\n\t\t- %s\n\tpaths:\n\t\t- %s\n\t\t- %s\n",
            dirname(__DIR__, 3).'/rules.neon',
            dirname(__DIR__, 2).'/Stubs',
            $fixtures.'/Classes',
            $packages,
        ));

        try {
            self::assertSame(['Unused Fixture\\Packages\\OtherUtility::neverCalled'], $this->analyse($configuration, sys_get_temp_dir()));
        } finally {
            unlink($configuration);
            unlink($packages.'/linked_ext');
            rmdir($packages);
        }
    }

    public function testAChangedConfigurationFileIsNotServedFromTheResultCache(): void
    {
        $project = sys_get_temp_dir().'/dead-code-'.bin2hex(random_bytes(4));
        mkdir($project.'/Classes', recursive: true);
        mkdir($project.'/Configuration/TypoScript', recursive: true);
        file_put_contents($project.'/Classes/Utility.php', "<?php\n\nnamespace Fixture\\Cache;\n\nfinal class Utility\n{\n    public function getColor(): string\n    {\n        return 'red';\n    }\n}\n");
        $configuration = $project.'/phpstan.neon';
        file_put_contents($configuration, sprintf(
            "includes:\n\t- %%rootDir%%/../../shipmonk/dead-code-detector/rules.neon\n\t- %s\n\nparameters:\n\tlevel: 0\n\ttmpDir: %s\n\tpaths:\n\t\t- %s\n\ttypo3DeadCode:\n\t\tconfigurationDirectory: %s\n",
            dirname(__DIR__, 3).'/rules.neon',
            $project.'/tmp',
            $project.'/Classes',
            $project.'/Configuration',
        ));
        $setup = $project.'/Configuration/TypoScript/setup.typoscript';

        try {
            file_put_contents($setup, "lib.color.userFunc = Fixture\\Cache\\Utility->getColor\n");
            self::assertSame([], $this->analyse($configuration, sys_get_temp_dir()));

            file_put_contents($setup, "lib.color.value = red\n");
            self::assertSame(['Unused Fixture\\Cache\\Utility::getColor'], $this->analyse($configuration, sys_get_temp_dir()));

            file_put_contents($setup, "lib.color.userFunc = Fixture\\Cache\\Utility->getColor\n");
            self::assertSame([], $this->analyse($configuration, sys_get_temp_dir()));
        } finally {
            self::removeDirectory($project);
        }
    }

    private static function removeDirectory(string $directory): void
    {
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($entries as $entry) {
            if ($entry instanceof SplFileInfo) {
                $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }
        }
        rmdir($directory);
    }

    /**
     * @return list<string>
     */
    private function analyse(string $configuration, ?string $workingDirectory = null): array
    {
        $root = dirname(__DIR__, 3);
        $command = sprintf(
            'cd %s && %s %s analyse -c %s --autoload-file=%s --no-progress --error-format=raw --memory-limit=1G 2>&1',
            escapeshellarg($workingDirectory ?? $root),
            escapeshellarg(\PHP_BINARY),
            escapeshellarg($root.'/vendor/bin/phpstan'),
            escapeshellarg(str_starts_with($configuration, '/') ? $configuration : __DIR__.'/'.$configuration),
            escapeshellarg($root.'/vendor/autoload.php'),
        );

        // PHPStan may print a preamble before the report, so only lines shaped like "file:line:message" count.
        $messages = [];
        foreach (explode("\n", (string) shell_exec($command)) as $line) {
            if (1 === preg_match('/^\S+\.php:\d+:(.+?)( \[identifier=[\w.]+\])?$/', $line, $match)) {
                $messages[] = $match[1];
            }
        }
        sort($messages);

        return $messages;
    }
}
