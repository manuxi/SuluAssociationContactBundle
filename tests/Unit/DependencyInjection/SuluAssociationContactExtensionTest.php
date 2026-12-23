<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit\DependencyInjection;

use Manuxi\SuluAssociationContactBundle\DependencyInjection\SuluAssociationContactExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\DependencyInjection\Configuration as FrameworkConfiguration;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;

#[CoversClass(SuluAssociationContactExtension::class)]
class SuluAssociationContactExtensionTest extends TestCase
{
    private SuluAssociationContactExtension $extension;

    protected function setUp(): void
    {
        $this->extension = new SuluAssociationContactExtension();
    }

    public function testPrependRegistersSuluAdminConfig(): void
    {
        $container = $this->createMock(ContainerBuilder::class);
        $container->method('hasExtension')->willReturnMap([
            ['sulu_admin', true],
            ['sulu_contact', true],
        ]);

        $prependedConfigs = [];
        $container->method('prependExtensionConfig')
            ->willReturnCallback(function (string $name, array $config) use (&$prependedConfigs) {
                $prependedConfigs[$name][] = $config;
            });

        $this->extension->prepend($container);

        // Check sulu_admin resources
        self::assertArrayHasKey('sulu_admin', $prependedConfigs);
        $adminConfig = $prependedConfigs['sulu_admin'][0];

        self::assertArrayHasKey('resources', $adminConfig);
        self::assertArrayHasKey('association_contact', $adminConfig['resources']);
        self::assertArrayHasKey('association_contact_settings', $adminConfig['resources']);

        self::assertSame(
            'sulu_association_contact.get',
            $adminConfig['resources']['association_contact']['routes']['detail']
        );
        self::assertSame(
            'sulu_association_contact.get_settings',
            $adminConfig['resources']['association_contact_settings']['routes']['detail']
        );

        // Check forms and lists directories
        self::assertArrayHasKey('forms', $adminConfig);
        self::assertArrayHasKey('lists', $adminConfig);
    }

    public function testPrependRegistersContactEntityOverride(): void
    {
        $container = $this->createMock(ContainerBuilder::class);
        $container->method('hasExtension')->willReturnMap([
            ['sulu_admin', false],
            ['sulu_contact', true],
        ]);

        $prependedConfigs = [];
        $container->method('prependExtensionConfig')
            ->willReturnCallback(function (string $name, array $config) use (&$prependedConfigs) {
                $prependedConfigs[$name][] = $config;
            });

        $this->extension->prepend($container);

        self::assertArrayHasKey('sulu_contact', $prependedConfigs);
        $contactConfig = $prependedConfigs['sulu_contact'][0];

        self::assertSame(
            'Manuxi\SuluAssociationContactBundle\Entity\Contact',
            $contactConfig['objects']['contact']['model']
        );
    }

    public function testPrependRegistersTranslations(): void
    {
        $container = $this->createContainerWithFramework();

        $this->extension->prepend($container);

        $configs = $container->getExtensionConfig('framework');

        self::assertCount(1, $configs);
        self::assertSame(['translator'], array_keys($configs[0]));
        self::assertCount(1, $configs[0]['translator']['paths']);
        self::assertDirectoryExists($configs[0]['translator']['paths'][0]);
    }

    public function testPrependKeepsDefaultLocaleOfTheApplication(): void
    {
        $container = $this->createContainerWithFramework();
        $container->loadFromExtension('framework', ['default_locale' => 'de']);

        $this->extension->prepend($container);

        $config = (new Processor())->processConfiguration(
            new FrameworkConfiguration(false),
            $container->getExtensionConfig('framework')
        );

        self::assertSame('de', $config['default_locale']);
        self::assertCount(1, $config['translator']['paths']);
    }

    private function createContainerWithFramework(): ContainerBuilder
    {
        $framework = $this->createMock(ExtensionInterface::class);
        $framework->method('getAlias')->willReturn('framework');

        $container = new ContainerBuilder();
        $container->registerExtension($framework);

        return $container;
    }
}
