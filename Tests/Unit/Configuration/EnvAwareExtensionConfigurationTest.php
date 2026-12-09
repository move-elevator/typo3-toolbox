<?php

declare(strict_types=1);

namespace MoveElevator\Typo3Toolbox\Tests\Unit\Configuration;

use MoveElevator\Typo3Toolbox\Configuration\EnvAwareExtensionConfiguration;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class EnvAwareExtensionConfigurationTest extends UnitTestCase
{
    private const array CONFIGURATION = [
        'apiKey' => '%env(TOOLBOX_TEST_API_KEY)%',
        'apiUrl' => 'https://%env(TOOLBOX_TEST_HOST)%/v1',
        'missing' => '%env(TOOLBOX_TEST_MISSING)%',
        'enabled' => '1',
        'service' => ['token' => '%env(TOOLBOX_TEST_API_KEY)%'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['example'] = self::CONFIGURATION;
        putenv('TOOLBOX_TEST_API_KEY=dummy-api-key');
        putenv('TOOLBOX_TEST_HOST=api.example.com');
        putenv('TOOLBOX_TEST_MISSING');
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['example']);
        putenv('TOOLBOX_TEST_API_KEY');
        putenv('TOOLBOX_TEST_HOST');
        parent::tearDown();
    }

    #[Test]
    public function placeholdersAreResolvedForASinglePath(): void
    {
        $configuration = new EnvAwareExtensionConfiguration();

        self::assertSame('dummy-api-key', $configuration->get('example', 'apiKey'));
        self::assertSame('https://api.example.com/v1', $configuration->get('example', 'apiUrl'));
        self::assertSame('dummy-api-key', $configuration->get('example', 'service/token'));
    }

    #[Test]
    public function placeholdersAreResolvedInTheWholeConfiguration(): void
    {
        self::assertSame(
            [
                'apiKey' => 'dummy-api-key',
                'apiUrl' => 'https://api.example.com/v1',
                'missing' => '',
                'enabled' => '1',
                'service' => ['token' => 'dummy-api-key'],
            ],
            new EnvAwareExtensionConfiguration()->get('example'),
        );
    }

    #[Test]
    public function placeholdersStayUnresolvedInTheGlobalConfiguration(): void
    {
        new EnvAwareExtensionConfiguration()->get('example');

        self::assertSame(self::CONFIGURATION, $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['example']);
    }
}
