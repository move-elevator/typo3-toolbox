<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\Configuration;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Resolves the placeholders only on read: TYPO3 writes $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']
 * back to settings.php, so a value resolved there would persist the secret.
 */
final readonly class EnvAwareExtensionConfiguration extends ExtensionConfiguration
{
    private const string PLACEHOLDER = '/%env\(([A-Za-z0-9_]+)\)%/';

    public function get(string $extension, string $path = ''): mixed
    {
        return $this->resolve(parent::get($extension, $path));
    }

    private function resolve(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map($this->resolve(...), $value);
        }
        if (!is_string($value)) {
            return $value;
        }

        return preg_replace_callback(
            self::PLACEHOLDER,
            static fn (array $match): string => (string)getenv($match[1]),
            $value,
        );
    }
}
