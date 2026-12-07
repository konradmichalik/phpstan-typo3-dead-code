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

namespace KonradMichalik\PhpStanTypo3DeadCode;

use PHPStan\Analyser\ResultCache\ResultCacheMetaExtension;

use function hash;
use function hash_file;
use function implode;
use function sort;

/**
 * Collected usages are cached per analysed PHP file, so a changed configuration file or template must invalidate them.
 * Declared as a meta extension, because the file tracking that replaces it needs PHPStan 2.3 and this package supports 2.1.
 */
final class ConfigurationResultCacheMetaExtension implements ResultCacheMetaExtension
{
    public function __construct(
        private readonly ConfigurationFiles $configurationFiles,
        private readonly bool $markFluidAccess,
    ) {}

    public function getKey(): string
    {
        return 'typo3-dead-code-configuration';
    }

    public function getHash(): string
    {
        $files = $this->configurationFiles->configurationFiles();
        if ($this->markFluidAccess) {
            $files = [...$files, ...$this->configurationFiles->templateFiles()];
        }

        sort($files);
        $lines = [];
        foreach ($files as $file) {
            $hash = is_readable($file) ? hash_file('sha256', $file) : false;
            $lines[] = $file."\0".(false === $hash ? 'unreadable' : $hash);
        }

        return hash('sha256', implode("\n", $lines));
    }
}
