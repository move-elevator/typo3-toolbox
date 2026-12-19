<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\ViewHelpers\Vite;

use MoveElevator\Typo3Toolbox\Domain\Repository\ContentRepository;
use MoveElevator\Typo3Toolbox\Utility\CastUtility;
use MoveElevator\Typo3Toolbox\Vite\EntryAsset;
use MoveElevator\Typo3Toolbox\Vite\EntryResolver;
use Praetorius\ViteAssetCollector\Service\ViteService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\PathUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Renders the CSS of a component or content element through Vite. The CSS is inlined when the
 * content element is the first on the page (or critical="true"), otherwise preloaded as a file
 * with rel="preload" and data-js="preloaded-style", which the frontend flips to a stylesheet.
 *
 *   <tb:vite.css identifier="Splide" type="vendor" data="{data}"/>
 *   <tb:vite.css identifier="Button" type="component" critical="true"/>
 *   <tb:vite.css identifier="Hero" type="contentblock" block="heroHeader" data="{data}"/>
 *   <tb:vite.css identifier="Critical" entry="EXT:site/Resources/Private/Scss/Critical.scss" critical="true"/>
 */
final class CssViewHelper extends AbstractViewHelper
{
    public function __construct(
        private readonly ViteService $viteService,
        private readonly AssetCollector $assetCollector,
        private readonly ContentRepository $contentRepository,
        private readonly EntryResolver $entryResolver,
    ) {
    }

    #[\Override]
    public function initializeArguments(): void
    {
        $this->registerArgument('identifier', 'string', 'Asset collector identifier, ensures the CSS is only added once.', true);
        $this->registerArgument('type', 'string', 'Entry pattern used to derive the entry from the identifier, e.g. "component", "vendor" or "contentblock".');
        $this->registerArgument('block', 'string', 'Content block folder name, fills {block} in the entry pattern.');
        $this->registerArgument('entry', 'string', 'Explicit Vite entrypoint (source scss), overrides the type derivation.');
        $this->registerArgument('data', 'mixed', 'Content element record; needs uid, pid, colPos and sys_language_uid.');
        $this->registerArgument('critical', 'bool', 'Always inline the stylesheet into the <head>.', false, false);
    }

    #[\Override]
    public function render(): string
    {
        $entry = $this->resolveEntry();
        $identifier = CastUtility::toString($this->arguments['identifier']);

        if ($this->viteService->useDevServer()) {
            $this->viteService->addAssetsFromDevServer(
                $this->viteService->determineDevServer($this->getRequest()),
                $entry,
                ['priority' => false, 'useNonce' => true],
            );

            return '';
        }

        $manifest = $this->viteService->getDefaultManifestFile();

        if ((bool)$this->arguments['critical'] || $this->isFirstOnPage()) {
            $this->addInlineCss($manifest, $entry, $identifier);
        } else {
            $this->addPreloadedCss($manifest, $entry, $identifier);
        }

        return '';
    }

    private function resolveEntry(): string
    {
        $entry = CastUtility::toString($this->arguments['entry'] ?? null);
        if ('' !== $entry) {
            return $entry;
        }

        return $this->entryResolver->resolve(
            EntryAsset::Css,
            CastUtility::toString($this->arguments['type'] ?? null),
            CastUtility::toString($this->arguments['identifier']),
            CastUtility::toString($this->arguments['block'] ?? null),
        );
    }

    /**
     * Elements rendered on another page (shortcut, reference) have no determinable position and
     * are therefore never treated as first.
     */
    private function isFirstOnPage(): bool
    {
        $data = $this->getRecordData();
        $currentPageId = $this->getRequest()->getAttribute('frontend.page.information')?->getId();
        $pageId = CastUtility::toInt($data['pid'] ?? null);

        if ([] === $data || null === $currentPageId || $pageId !== $currentPageId) {
            return false;
        }

        $position = $this->contentRepository->getFirstContentElementId(
            $pageId,
            CastUtility::toInt($data['uid'] ?? null),
            CastUtility::toInt($data['colPos'] ?? null),
            CastUtility::toInt($data['sys_language_uid'] ?? null),
        );

        return 1 === $position;
    }

    /**
     * @return array<string, mixed>
     */
    private function getRecordData(): array
    {
        $record = $this->arguments['data'] ?? null;

        if ($record instanceof RecordInterface) {
            return $record->getRawRecord()?->toArray() ?? $record->toArray();
        }

        return CastUtility::toRecord($record);
    }

    private function addInlineCss(string $manifest, string $entry, string $identifier): void
    {
        $file = $this->viteService->getAssetPathFromManifest($manifest, $entry, false);

        if (!is_readable($file)) {
            return;
        }

        $content = file_get_contents($file);

        if (false === $content) {
            return;
        }

        $this->assetCollector->addInlineStyleSheet(
            $identifier,
            $this->resolveAssetUrls($content, $this->viteService->getAssetPathFromManifest($manifest, $entry)),
            ['media' => 'screen'],
            ['priority' => true, 'csp' => true],
        );
    }

    /**
     * The public-relative file path lets TYPO3 resolve the resource and add the site's path prefix
     * itself; the prefixed web path from the manifest can not be resolved back to a file.
     */
    private function addPreloadedCss(string $manifest, string $entry, string $identifier): void
    {
        $this->assetCollector->addStyleSheet(
            $identifier,
            $this->publicRelativePath($this->viteService->getAssetPathFromManifest($manifest, $entry, false)),
            ['rel' => 'preload', 'as' => 'style', 'data-js' => 'preloaded-style'],
            ['priority' => false, 'noscript' => true, 'csp' => true],
        );
    }

    /**
     * The built CSS references assets relative to its own file. Inlined into the page, those URLs
     * would resolve against the page URL, so they are made absolute based on the stylesheet's web path.
     */
    private function resolveAssetUrls(string $content, string $styleSheetWebPath): string
    {
        $base = PathUtility::dirname($styleSheetWebPath) . '/';
        $pattern = '#url\(\s*([\'"]?)(?<url>(?![\'"]?(?:/|\#|data:|[a-z][a-z0-9+.\-]*:))[^\'")]+)#i';

        return preg_replace_callback(
            $pattern,
            static fn (array $matches): string => sprintf(
                'url(%s%s',
                $matches[1],
                PathUtility::getCanonicalPath($base . $matches['url']),
            ),
            $content,
        ) ?? $content;
    }

    private function publicRelativePath(string $absolutePath): string
    {
        $publicPath = Environment::getPublicPath() . '/';

        return str_starts_with($absolutePath, $publicPath)
            ? substr($absolutePath, strlen($publicPath))
            : $absolutePath;
    }

    private function getRequest(): ServerRequestInterface
    {
        $request = $this->renderingContext?->getAttribute(ServerRequestInterface::class);

        return $request ?? throw new \LogicException('tb:vite.css needs a request in the rendering context.', 1766131201);
    }
}
