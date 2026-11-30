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

use TYPO3\CMS\Core\Attribute\WebhookMessage;

#[WebhookMessage(identifier: 'fixture/custom', description: 'Named factory', method: 'fromEvent')]
final class CustomWebhookMessage
{
    public static function fromEvent(): self
    {
        return new self();
    }

    public static function createFromEvent(): self
    {
        return new self();
    }
}
