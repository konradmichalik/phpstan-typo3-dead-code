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

use KonradMichalik\PhpStanTypo3DeadCode\TextFileReader;
use PHPUnit\Framework\TestCase;

final class TextFileReaderTest extends TestCase
{
    public function testReadsTypoScriptWithAndWithoutLeadingBackslashAndIgnoresComments(): void
    {
        $functions = (new TextFileReader())->read(__DIR__.'/../Fixtures/Project/Configuration/TypoScript/setup.typoscript');

        self::assertSame([
            ['Fixture\Project\ContextUtility', 'getColor'],
            ['Fixture\Project\ContextUtility', 'leadingBackslash'],
        ], $functions);
    }

    public function testReadsTsConfigWhateverTheKeyIs(): void
    {
        $functions = (new TextFileReader())->read(__DIR__.'/../Fixtures/Project/Configuration/TsConfig/Page.tsconfig');

        self::assertSame([
            ['Fixture\Project\ScannedUtility', 'fromTsConfig'],
            ['Fixture\Project\ScannedUtility', 'fromPostUserFunc'],
        ], $functions);
    }

    public function testReadsFlexFormEntitiesAndIgnoresXmlComments(): void
    {
        $functions = (new TextFileReader())->read(__DIR__.'/../Fixtures/Project/Configuration/FlexForms/Settings.xml');

        self::assertSame([['Fixture\Project\ScannedUtility', 'fromFlexForm']], $functions);
    }

    public function testReadsRootLevelTypoScript(): void
    {
        $functions = (new TextFileReader())->read(__DIR__.'/../Fixtures/Project/ext_typoscript_setup.typoscript');

        self::assertSame([['Fixture\Project\ScannedUtility', 'fromSetup']], $functions);
    }

    public function testIgnoresVariablesAndReadsPlainTextFiles(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dead-code');
        self::assertNotFalse($file);
        file_put_contents($file, "label = {\$foo->bar} \$this->baz\nfunc = Fixture\\Project\\ScannedUtility::fromConf\n");

        try {
            self::assertSame([['Fixture\\Project\\ScannedUtility', 'fromConf']], (new TextFileReader())->read($file));
        } finally {
            unlink($file);
        }
    }
}
