<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\ViewHelpers\Vite;

use MoveElevator\Typo3Toolbox\Utility\CastUtility;
use MoveElevator\Typo3Toolbox\Vite\EntryAsset;
use MoveElevator\Typo3Toolbox\Vite\EntryResolver;
use Praetorius\ViteAssetCollector\Domain\Model\ViteManifest;
use Praetorius\ViteAssetCollector\Service\ViteService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Adds a TypeScript entry built by Vite as module script, plus a modulepreload for every shared chunk.
 * Stylesheets of the entry are left to tb:vite.css, which decides between inline and preload.
 *
 *   <tb:vite.js identifier="Accordion"/>
 *   <tb:vite.js identifier="FormFileService" type="service"/>
 *   <tb:vite.js block="eventList"/>
 *   <tb:vite.js entry="EXT:site/Resources/Private/TypeScript/Index.ts"/>
 */
final class JsViewHelper extends AbstractViewHelper
{
    private const string DEFAULT_TYPE = 'component';
    private const string CONTENT_BLOCK_TYPE = 'contentblock';

    public function __construct(
        private readonly ViteService $viteService,
        private readonly AssetCollector $assetCollector,
        private readonly EntryResolver $entryResolver,
    ) {
    }

    #[\Override]
    public function initializeArguments(): void
    {
        $this->registerArgument('identifier', 'string', 'Fills {identifier} in the entry pattern.');
        $this->registerArgument('type', 'string', 'Entry pattern, e.g. "component" (default, or "contentblock" when "block" is set), "service".');
        $this->registerArgument('block', 'string', 'Content block folder name, fills {block} in the entry pattern.');
        $this->registerArgument('entry', 'string', 'Explicit Vite entrypoint (source ts), overrides identifier, type and block.');
    }

    #[\Override]
    public function render(): string
    {
        $entry = $this->resolveEntry();
        $assetOptions = ['priority' => false, 'useNonce' => true];

        if ($this->viteService->useDevServer()) {
            $this->viteService->addAssetsFromDevServer(
                $this->viteService->determineDevServer($this->getRequest()),
                $entry,
                $assetOptions,
            );

            return '';
        }

        $manifestFile = $this->viteService->getDefaultManifestFile();

        $this->viteService->addAssetsFromManifest($manifestFile, $entry, false, $assetOptions, [], [], false);
        $this->addModulePreloads($manifestFile, $entry);

        return '';
    }

    /**
     * The "URI:" prefix marks the path as a finished URI so TYPO3 does not append a cache-busting
     * query string, like ViteService does for the entry itself. Otherwise the preload href and the
     * URL the entry imports differ and the chunk is fetched twice.
     *
     * No "csp" option on purpose: that would register the chunk under style-src. The chunks are
     * same-origin and script-src already allows them.
     */
    private function addModulePreloads(string $manifestFile, string $entry): void
    {
        $manifest = ViteManifest::fromFile(GeneralUtility::getFileAbsFileName($manifestFile));
        $identifier = $this->findEntryIdentifier($manifest, $manifestFile, $entry);

        if (null === $identifier) {
            return;
        }

        foreach ($manifest->getImportsForEntrypoint($identifier, true) as $import) {
            $this->assetCollector->addStyleSheet(
                'vite:modulepreload:' . $import->file,
                'URI:' . $this->viteService->getAssetPathFromManifest($manifestFile, $import->identifier),
                ['rel' => 'modulepreload'],
                ['priority' => false],
            );
        }
    }

    private function findEntryIdentifier(ViteManifest $manifest, string $manifestFile, string $entry): ?string
    {
        $entryFile = PathUtility::basename($this->viteService->getAssetPathFromManifest($manifestFile, $entry));

        foreach ($manifest->getValidEntrypoints() as $identifier => $item) {
            if (PathUtility::basename($item->file) === $entryFile) {
                return $identifier;
            }
        }

        return null;
    }

    private function resolveEntry(): string
    {
        $entry = CastUtility::toString($this->arguments['entry'] ?? null);
        if ('' !== $entry) {
            return $entry;
        }

        $identifier = CastUtility::toString($this->arguments['identifier'] ?? null);
        $block = CastUtility::toString($this->arguments['block'] ?? null);

        if ('' === $identifier && '' === $block) {
            throw new \InvalidArgumentException('tb:vite.js requires "entry", "identifier" or "block".', 1766131202);
        }

        $type = CastUtility::toString($this->arguments['type'] ?? null);
        if ('' === $type) {
            $type = '' !== $block ? self::CONTENT_BLOCK_TYPE : self::DEFAULT_TYPE;
        }

        return $this->entryResolver->resolve(EntryAsset::Js, $type, $identifier, $block);
    }

    private function getRequest(): ServerRequestInterface
    {
        $request = $this->renderingContext?->getAttribute(ServerRequestInterface::class);

        return $request ?? throw new \LogicException('tb:vite.js needs a request in the rendering context.', 1766131203);
    }
}
