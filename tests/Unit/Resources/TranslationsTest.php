<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit\Resources;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

#[CoversNothing]
class TranslationsTest extends TestCase
{
    private const RESOURCES = __DIR__ . '/../../../src/Resources';

    public function testLanguagesHaveTheSameKeys(): void
    {
        self::assertEqualsCanonicalizing($this->loadKeys('de'), $this->loadKeys('en'));
    }

    #[DataProvider('provideLocales')]
    public function testFormAndListLabelsAreTranslated(string $locale): void
    {
        $used = [];
        $files = array_merge(
            glob(self::RESOURCES . '/config/forms/*.xml'),
            glob(self::RESOURCES . '/config/lists/*.xml'),
        );
        foreach ($files as $file) {
            preg_match_all(
                '/(?:<title>|translation=")(association_contact\.[a-z_.]+)/',
                file_get_contents($file),
                $matches,
            );
            $used = array_merge($used, $matches[1]);
        }

        self::assertNotEmpty($used);
        self::assertSame([], array_values(array_diff(array_unique($used), $this->loadKeys($locale))));
    }

    public static function provideLocales(): iterable
    {
        yield 'de' => ['de'];
        yield 'en' => ['en'];
    }

    /**
     * @return list<string>
     */
    private function loadKeys(string $locale): array
    {
        $flatten = static function (array $tree, string $prefix) use (&$flatten): array {
            $keys = [];
            foreach ($tree as $key => $value) {
                // association_contact.additional_data is a plain scalar, everything else nests.
                $keys = \is_array($value)
                    ? array_merge($keys, $flatten($value, $prefix . $key . '.'))
                    : array_merge($keys, [$prefix . $key]);
            }

            return $keys;
        };

        return $flatten(Yaml::parseFile(self::RESOURCES . '/translations/admin.' . $locale . '.yaml'), '');
    }
}
