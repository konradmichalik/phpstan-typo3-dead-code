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

namespace TYPO3\CMS\Core\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final class WebhookMessage
{
    public function __construct(public string $identifier, public string $description, public string $method = 'createFromEvent') {}
}
