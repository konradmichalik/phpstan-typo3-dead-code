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

namespace KonradMichalik\PhpStanTypo3DeadCode\Tests;

use KonradMichalik\PhpStanTypo3DeadCode\{ConfigurationFiles, ConfigurationResultCacheMetaExtension};
use PHPUnit\Framework\TestCase;

final class ConfigurationResultCacheMetaExtensionTest extends TestCase
{
    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir().'/dead-code-'.bin2hex(random_bytes(4));
        mkdir($this->project.'/Configuration', recursive: true);
        mkdir($this->project.'/Resources/Private', recursive: true);
        file_put_contents($this->project.'/Configuration/setup.typoscript', "lib.a.userFunc = A->b\n");
        file_put_contents($this->project.'/Resources/Private/Show.html', '<p>{record.title}</p>');
    }

    protected function tearDown(): void
    {
        foreach (['/Configuration/setup.typoscript', '/Configuration/broken.typoscript', '/Resources/Private/Show.html'] as $file) {
            (is_file($this->project.$file) || is_link($this->project.$file)) && unlink($this->project.$file);
        }

        foreach (['/Configuration', '/Resources/Private', '/Resources', ''] as $directory) {
            rmdir($this->project.$directory);
        }
    }

    public function testHashStaysTheSameForAnUnchangedProject(): void
    {
        self::assertSame($this->hash(false), $this->hash(false));
    }

    public function testHashChangesWhenAConfigurationFileChangesOrIsDeleted(): void
    {
        $before = $this->hash(false);

        file_put_contents($this->project.'/Configuration/setup.typoscript', "lib.a.userFunc = A->c\n");
        $changed = $this->hash(false);
        unlink($this->project.'/Configuration/setup.typoscript');
        $deleted = $this->hash(false);

        self::assertNotSame($before, $changed);
        self::assertNotSame($changed, $deleted);
        self::assertNotSame($before, $deleted);
    }

    public function testAnUnreadableFileChangesTheHashInsteadOfBreakingTheRun(): void
    {
        $before = $this->hash(false);

        symlink($this->project.'/missing-target', $this->project.'/Configuration/broken.typoscript');

        self::assertNotSame($before, $this->hash(false));
    }

    public function testTemplatesCountOnlyWhileFluidAccessIsMarked(): void
    {
        $withoutFluid = $this->hash(false);
        $withFluid = $this->hash(true);

        file_put_contents($this->project.'/Resources/Private/Show.html', '<p>{record.subtitle}</p>');

        self::assertSame($withoutFluid, $this->hash(false));
        self::assertNotSame($withFluid, $this->hash(true));
    }

    private function hash(bool $markFluidAccess): string
    {
        return (new ConfigurationResultCacheMetaExtension(new ConfigurationFiles([], $this->project, $this->project.'/Configuration'), $markFluidAccess))->getHash();
    }
}
