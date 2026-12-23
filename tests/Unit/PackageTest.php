<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit;

use Manuxi\SuluAssociationContactBundle\Entity\AssociationContactSettings;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../';

    public function testComposerJsonNamesSupportChannels(): void
    {
        $composer = json_decode(file_get_contents(self::ROOT . 'composer.json'), true, 512, \JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('issues', $composer['support']);
        self::assertArrayHasKey('source', $composer['support']);
    }

    #[DataProvider('provideDocumentsNamingTheSecurityContext')]
    public function testDocumentsNameTheCurrentSecurityContext(string $file): void
    {
        self::assertStringContainsString(
            AssociationContactSettings::SECURITY_CONTEXT,
            file_get_contents(self::ROOT . $file)
        );
    }

    public static function provideDocumentsNamingTheSecurityContext(): iterable
    {
        yield 'changelog' => ['CHANGELOG.md'];
        yield 'readme en' => ['README.md'];
        yield 'readme de' => ['README.de.md'];
    }

    #[DataProvider('provideControllerExamples')]
    public function testControllerExampleHandlesUnknownIds(string $file): void
    {
        self::assertStringContainsString('if (null === $contact) {', file_get_contents(self::ROOT . $file));
    }

    public static function provideControllerExamples(): iterable
    {
        yield 'en' => ['docs/website-controller.en.md'];
        yield 'de' => ['docs/website-controller.de.md'];
    }
}
