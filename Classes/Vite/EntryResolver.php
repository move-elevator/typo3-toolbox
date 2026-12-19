<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\Vite;

use MoveElevator\Typo3Toolbox\Enumeration\Configuration;
use MoveElevator\Typo3Toolbox\Utility\CastUtility;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Derives a Vite entrypoint from the patterns in
 * $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_toolbox']['vite'][<asset>][<type>],
 * e.g. 'EXT:site/Resources/Private/Scss/Components/{identifier}.scss'.
 */
final readonly class EntryResolver
{
    public function __construct(
        private ExtensionConfiguration $extensionConfiguration,
    ) {
    }

    public function resolve(EntryAsset $asset, string $type, string $identifier, string $block): string
    {
        // Reading the whole configuration instead of the "vite" path: a missing path makes the core
        // write the extension configuration back to settings.php before it throws.
        $configuration = CastUtility::toArray($this->extensionConfiguration->get(Configuration::EXT_KEY->value));
        $viteConfiguration = CastUtility::toArray($configuration['vite'] ?? null);
        $patterns = CastUtility::toArray($viteConfiguration[$asset->value] ?? null);
        $pattern = CastUtility::toString($patterns[$type] ?? null);

        if ('' === $pattern) {
            throw new \InvalidArgumentException(
                sprintf(
                    'No Vite %s entry pattern configured for type "%s", available: %s.',
                    $asset->value,
                    $type,
                    implode(', ', array_keys($patterns)),
                ),
                1766131200,
            );
        }

        return strtr($pattern, ['{identifier}' => $identifier, '{block}' => $block]);
    }
}
