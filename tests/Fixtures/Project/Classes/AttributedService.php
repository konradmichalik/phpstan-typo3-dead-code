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

namespace Fixture\Project;

use TYPO3\CMS\Core\Attribute\{AsAllowedCallable, AsEventListener};

final class AttributedService
{
    #[AsEventListener('fixture/listener')]
    public function onEvent(): void {}

    #[AsAllowedCallable]
    public function process(): void {}

    public function notAnEntryPoint(): void {}
}
