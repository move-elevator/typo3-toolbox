<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\Tests\Unit\Vite;

use MoveElevator\Typo3Toolbox\Vite\EntryAsset;
use MoveElevator\Typo3Toolbox\Vite\EntryResolver;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class EntryResolverTest extends UnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_toolbox']['vite'] = [
            'css' => [
                'component' => 'EXT:site/Resources/Private/Scss/Components/{identifier}.scss',
                'contentblock' => 'EXT:site/ContentBlocks/ContentElements/{block}/assets/frontend.scss',
            ],
            'js' => [
                'component' => 'EXT:site/Resources/Private/TypeScript/Components/{identifier}.ts',
            ],
        ];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_toolbox']);
        parent::tearDown();
    }

    #[Test]
    public function identifierIsFilledIntoThePatternOfTheType(): void
    {
        self::assertSame(
            'EXT:site/Resources/Private/Scss/Components/Button.scss',
            $this->subject()->resolve(EntryAsset::Css, 'component', 'Button', ''),
        );
        self::assertSame(
            'EXT:site/Resources/Private/TypeScript/Components/Button.ts',
            $this->subject()->resolve(EntryAsset::Js, 'component', 'Button', ''),
        );
    }

    #[Test]
    public function blockIsFilledIntoThePatternOfTheType(): void
    {
        self::assertSame(
            'EXT:site/ContentBlocks/ContentElements/heroHeader/assets/frontend.scss',
            $this->subject()->resolve(EntryAsset::Css, 'contentblock', 'Hero', 'heroHeader'),
        );
    }

    #[Test]
    public function unknownTypeThrowsAnException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1766131200);

        $this->subject()->resolve(EntryAsset::Js, 'contentblock', '', 'heroHeader');
    }

    #[Test]
    public function missingViteConfigurationThrowsAnException(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_toolbox'] = ['systemInformationToolbar' => []];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1766131200);

        $this->subject()->resolve(EntryAsset::Css, 'component', 'Button', '');
    }

    private function subject(): EntryResolver
    {
        return new EntryResolver(new ExtensionConfiguration());
    }
}
