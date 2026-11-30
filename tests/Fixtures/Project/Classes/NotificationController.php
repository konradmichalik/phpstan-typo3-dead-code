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

use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

final class NotificationController extends ActionController
{
    public function sendAction(Notification $notification, ?int $page = null): void {}

    public function maybeAction(Notification|null $maybe, \stdClass $other): void {}

    public function createAction(AbstractMessage $message): void {}

    protected function resolveAction(HelperArgument $argument): void {}

    public function helper(HelperArgument $argument): void {}
}
