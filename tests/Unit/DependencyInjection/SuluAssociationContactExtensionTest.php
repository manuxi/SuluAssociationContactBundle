<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit\DependencyInjection;

use Manuxi\SuluAssociationContactBundle\Content\Select\ContactStatusSelect;
use Manuxi\SuluAssociationContactBundle\Controller\Admin\AssociationContactController;
use Manuxi\SuluAssociationContactBundle\DependencyInjection\SuluAssociationContactExtension;
use Manuxi\SuluAssociationContactBundle\SuluAssociationContactBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\DependencyInjection\FrameworkExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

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

    public function testServiceArgumentsMatchTheControllerConstructor(): void
    {
        $container = new ContainerBuilder();
        $this->extension->load([], $container);

        $arguments = $container->getDefinition(AssociationContactController::class)->getArguments();
        $parameters = (new \ReflectionClass(AssociationContactController::class))->getConstructor()->getParameters();

        self::assertCount(\count($parameters), $arguments);
        self::assertSame(ContactStatusSelect::class, (string) $arguments[2]);
        self::assertSame(ContactStatusSelect::class, (string) $parameters[2]->getType());
    }

    public function testPrependLeavesTheFrameworkConfigurationAlone(): void
    {
        $container = $this->createContainerWithFramework();
        $container->loadFromExtension('framework', ['default_locale' => 'de']);

        $this->extension->prepend($container);

        self::assertSame([['default_locale' => 'de']], $container->getExtensionConfig('framework'));
    }

    public function testSymfonyLoadsTheBundleTranslationsOnItsOwn(): void
    {
        $bundle = new SuluAssociationContactBundle();
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.debug' => false,
            'kernel.environment' => 'test',
            'kernel.runtime_environment' => 'test',
            'kernel.build_id' => 'test',
            'kernel.container_class' => 'TestContainer',
            'kernel.charset' => 'UTF-8',
            'kernel.project_dir' => sys_get_temp_dir(),
            'kernel.build_dir' => sys_get_temp_dir(),
            'kernel.cache_dir' => sys_get_temp_dir(),
            'kernel.share_dir' => sys_get_temp_dir(),
            'kernel.logs_dir' => sys_get_temp_dir(),
            'kernel.bundles' => ['SuluAssociationContactBundle' => SuluAssociationContactBundle::class],
            'kernel.bundles_metadata' => ['SuluAssociationContactBundle' => [
                'path' => $bundle->getPath(),
                'namespace' => $bundle->getNamespace(),
            ]],
        ]));

        // No translator.paths here: only what Symfony finds by itself.
        (new FrameworkExtension())->load([['translator' => ['enabled' => true]]], $container);

        $options = $container->getDefinition('translator.default')->getArgument(4);
        $files = array_map(
            static fn (string $file): string => str_replace('\\', '/', $file),
            array_merge(...array_values($options['resource_files'])),
        );

        foreach (['de', 'en'] as $locale) {
            $expected = str_replace('\\', '/', $bundle->getPath()) . '/Resources/translations/admin.' . $locale . '.yaml';

            self::assertContains($expected, $files);
        }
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
