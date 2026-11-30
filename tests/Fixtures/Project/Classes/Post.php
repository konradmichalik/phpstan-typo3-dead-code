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

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

final class Post extends AbstractEntity
{
    public static int $instances = 0;

    public string $title;

    private bool $published;

    /** @var list<string> */
    private array $tags;

    public function getTitle(): string
    {
        return '';
    }

    public function setTitle(string $title): void {}

    public function isPublished(): bool
    {
        return true;
    }

    public function hasTags(): bool
    {
        return true;
    }

    public function addTag(string $tag): void {}

    public function removeTag(string $tag): void {}

    public static function getDefaults(): void {}

    public function reset(): void {}

    public function settle(): void {}
}
