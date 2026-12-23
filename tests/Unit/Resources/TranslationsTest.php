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
        foreach (glob(self::RESOURCES . '/config/{forms,lists}/*.xml', GLOB_BRACE) as $file) {
            preg_match_all(
                '/(?:<title>|translation=")(association_contact\.[a-z_.]+)/',
                file_get_contents($file),
                $matches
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

    public function testMemberStatusFieldHasNoIneffectiveDefault(): void
    {
        $form = simplexml_load_file(self::RESOURCES . '/config/forms/association_contact.xml');
        $form->registerXPathNamespace('s', 'http://schemas.sulu.io/template/template');

        self::assertCount(1, $form->xpath('//s:property[@name="memberStatus"]//s:param[@name="values"]'));
        self::assertCount(0, $form->xpath('//s:property[@name="memberStatus"]//s:param[@name="default_value"]'));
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
