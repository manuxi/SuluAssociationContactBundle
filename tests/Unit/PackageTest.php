<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class PackageTest extends TestCase
{
    public function testComposerJsonNamesSupportChannels(): void
    {
        $composer = json_decode(
            file_get_contents(__DIR__ . '/../../composer.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertArrayHasKey('issues', $composer['support']);
        self::assertArrayHasKey('source', $composer['support']);
    }
}
