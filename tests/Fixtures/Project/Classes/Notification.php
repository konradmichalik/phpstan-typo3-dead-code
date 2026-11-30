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

final class Notification
{
    public function setTemplate(string $template): void {}

    public function setRecipients(array $recipients): void {}

    public function getTemplate(): string
    {
        return '';
    }

    public function notASetter(): void {}
}
