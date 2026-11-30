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

use KonradMichalik\PhpStanTypo3DeadCode\PhpConfigurationReader;
use PHPUnit\Framework\TestCase;

final class PhpConfigurationReaderTest extends TestCase
{
    public function testReadsRouteTargetsAsFullyQualifiedNames(): void
    {
        $targets = (new PhpConfigurationReader())->read(__DIR__.'/../Fixtures/Project/Configuration/Backend/AjaxRoutes.php');

        self::assertSame([
            ['Fixture\Project\ExampleController', 'list'],
            ['Fixture\Project\ExampleController', 'byString'],
            ['Fixture\Project\ChildController', 'inherited'],
            ['Fixture\Project\TraitController', 'fromTrait'],
            ['fixture\project\examplecontroller', 'CASEINSENSITIVE'],
        ], $targets);
    }

    public function testReadsArrowCallbacksFromTca(): void
    {
        $targets = (new PhpConfigurationReader())->read(__DIR__.'/../Fixtures/Project/Configuration/TCA/tx_example.php');

        self::assertSame([
            ['Fixture\Project\ContextUtility', 'itemsProc'],
            ['Fixture\Project\ContextUtility', 'byTcaString'],
            ['Fixture\Project\ScannedUtility', 'matches'],
        ], $targets);
    }

    public function testReadsDataHandlerHookClassesAsTheirHookMethods(): void
    {
        $targets = (new PhpConfigurationReader())->read(__DIR__.'/../Fixtures/Project/ext_localconf.php');

        self::assertContains(['Fixture\Project\DataHandlerHook', 'processDatamap_afterDatabaseOperations'], $targets);
        self::assertContains(['Fixture\Project\DataHandlerHook', 'processCmdmap_postProcess'], $targets);
        self::assertNotContains(['Fixture\Project\DataHandlerHook', 'notAHook'], $targets);
        // The method list is flat, so a class under any SC_OPTIONS path gets all of it, but only the hook names.
        self::assertContains(['Fixture\Project\ContextUtility', 'moveRecord'], $targets);
        self::assertNotContains(['Fixture\Project\ContextUtility', 'getColor'], $targets);
    }

    public function testReadsTheKeyClassWhenTheValueLooksLikeAClassName(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dead-code');
        self::assertNotFalse($file);
        file_put_contents($file, "<?php \$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tce']['formevals'][\\Fixture\\Project\\FormEvaluation::class] = 'enabled';");

        try {
            self::assertContains(['Fixture\Project\FormEvaluation', 'evaluateFieldValue'], (new PhpConfigurationReader())->read($file));
        } finally {
            unlink($file);
        }
    }

    public function testReadsHookClassesRegisteredAsArrayKey(): void
    {
        $targets = (new PhpConfigurationReader())->read(__DIR__.'/../Fixtures/Project/ext_localconf.php');

        self::assertContains(['Fixture\Project\FormEvaluation', 'evaluateFieldValue'], $targets);
        self::assertContains(['Fixture\Project\FormEvaluation', 'returnFieldJS'], $targets);
        self::assertContains(['Fixture\Project\StringKeyEvaluation', 'evaluateFieldValue'], $targets);
        self::assertNotContains(['Fixture\Project\FormEvaluation', 'notAHook'], $targets);
    }

    public function testSkipsFilesThatCannotBeParsed(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dead-code');
        self::assertNotFalse($file);
        file_put_contents($file, '<?php return [');

        try {
            self::assertSame([], (new PhpConfigurationReader())->read($file));
        } finally {
            unlink($file);
        }
    }

    public function testAcceptsTheUserPrefixAndArgumentOnlyForUserConditions(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dead-code');
        self::assertNotFalse($file);
        file_put_contents($file, "<?php return ['a' => 'Fixture\\Project\\ScannedUtility->matches: some label', 'b' => 'USER:Fixture\\Project\\ScannedUtility->fromSetup:argument'];");

        try {
            self::assertSame([['Fixture\\Project\\ScannedUtility', 'fromSetup']], (new PhpConfigurationReader())->read($file));
        } finally {
            unlink($file);
        }
    }
}
