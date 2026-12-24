<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit\Resources;

use Manuxi\SuluAssociationContactBundle\Entity\AssociationContactSettings;
use Manuxi\SuluAssociationContactBundle\Entity\Contact;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The admin turns null in a response into undefined, and only then applies a default_value.
 * A default on a field that is never null has no effect.
 */
#[CoversNothing]
class FormDefaultsTest extends TestCase
{
    #[DataProvider('provideForms')]
    public function testDefaultValuesBelongToFieldsThatCanBeEmpty(string $form, object $entity): void
    {
        $fields = $this->findFieldsWithDefault($form);

        self::assertNotEmpty($fields);
        foreach ($fields as $field) {
            $getter = method_exists($entity, 'get' . ucfirst($field)) ? 'get' . ucfirst($field) : 'is' . ucfirst($field);

            self::assertNull($entity->$getter(), sprintf('The default of "%s" is never applied.', $field));
        }
    }

    public static function provideForms(): iterable
    {
        yield 'contact' => ['association_contact', new Contact()];
        yield 'settings' => ['association_contact_settings', new AssociationContactSettings()];
    }

    public function testMemberStatusHasNoDefault(): void
    {
        // A contact without a status must not get one just by saving the tab.
        self::assertNotContains('memberStatus', $this->findFieldsWithDefault('association_contact'));
    }

    /**
     * @return list<string>
     */
    private function findFieldsWithDefault(string $form): array
    {
        $xml = simplexml_load_file(__DIR__ . '/../../../src/Resources/config/forms/' . $form . '.xml');
        $xml->registerXPathNamespace('s', 'http://schemas.sulu.io/template/template');

        return array_map(
            static fn (\SimpleXMLElement $property): string => (string) $property['name'],
            $xml->xpath('//s:property[s:params/s:param[@name="default_value"]]'),
        );
    }
}
