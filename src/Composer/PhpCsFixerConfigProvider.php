<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Composer;

use RuntimeException;

/**
 * @php-cs-fixer-ignore Paysera/php_basic_feature_static_methods
 */
class PhpCsFixerConfigProvider
{
    private const DEFAULTS_DIRECTORY = __DIR__ . '/../../defaults/';

    /**
     * @api
     */
    public static function copyPhpCs()
    {
        self::copyIfNewer('php-cs-fixer.php');
        self::copyIfNewer('php-cs-fixer-risky.php');
        self::copyIfNewer('php-cs-fixer-safe.php');
    }

    private static function copyIfNewer(string $fileName): void
    {
        $defaultFile = self::DEFAULTS_DIRECTORY . $fileName;
        $modifiedAt = filemtime($defaultFile);

        if (is_file($fileName) && $modifiedAt <= filemtime($fileName)) {
            return;
        }

        if (!@copy($defaultFile, $fileName)) {
            throw new RuntimeException(sprintf('Failed to copy "%s" to "%s"', $defaultFile, $fileName));
        }

        // Keeps a file that nobody edited older than the default file of the next release
        @touch($fileName, $modifiedAt);
    }
}
