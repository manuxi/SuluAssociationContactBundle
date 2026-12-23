<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use FOS\RestBundle\View\ViewHandlerInterface;
use Manuxi\SuluAssociationContactBundle\Content\Select\ContactStatusSelect;
use Manuxi\SuluAssociationContactBundle\Controller\Admin\AssociationContactController;
use Manuxi\SuluAssociationContactBundle\Entity\Contact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\ContactBundle\Entity\Contact as SuluContact;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

#[CoversClass(AssociationContactController::class)]
class AssociationContactControllerTest extends TestCase
{
    public function testPutStoresValidValues(): void
    {
        $contact = $this->createContact();
        $entityManager = $this->createEntityManager($contact);
        $entityManager->expects(self::once())->method('flush');

        $response = $this->createController($entityManager)->putAction(new Request([], [
            'memberStatus' => 'AM',
            'memberSince' => '2020-02-29',
            'membershipSuspendedSince' => '2024-01-31',
            'activeMember' => true,
            'membershipSuspended' => 'false',
            'deceased' => null,
            'deceasedDate' => '',
            'displayType' => '2',
        ]), 1);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('AM', $contact->getMemberStatus());
        self::assertSame('2020-02-29 00:00:00', $contact->getMemberSince()->format('Y-m-d H:i:s'));
        self::assertSame('2024-01-31 00:00:00', $contact->getMembershipSuspendedSince()->format('Y-m-d H:i:s'));
        self::assertNull($contact->getDeceasedDate());
        self::assertSame(2, $contact->getDisplayType());
        self::assertTrue($contact->isActiveMember());
        self::assertFalse($contact->isMembershipSuspended());
        self::assertFalse($contact->isDeceased());
    }

    public function testPutClearsValuesSentAsNull(): void
    {
        $contact = $this->createContact();
        $contact->setMemberStatus('AM');
        $contact->setMemberSince(new \DateTimeImmutable('2020-01-01'));
        $contact->setDisplayType(2);

        $this->createController($this->createEntityManager($contact))->putAction(new Request([], [
            'memberStatus' => null,
            'memberSince' => null,
            'displayType' => null,
        ]), 1);

        self::assertNull($contact->getMemberStatus());
        self::assertNull($contact->getMemberSince());
        self::assertNull($contact->getDisplayType());
    }

    public function testStoredTranslationKeyIsReadAndSavedAsAbbreviation(): void
    {
        $contact = $this->createContact();
        $contact->setMemberStatus('association_contact.status.short.active');
        $controller = $this->createController($this->createEntityManager($contact));

        $data = json_decode($controller->getAction(1)->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('AM', $data['memberStatus']);

        $controller->putAction(new Request([], ['memberStatus' => 'association_contact.status.short.active']), 1);
        self::assertSame('AM', $contact->getMemberStatus());
    }

    public function testPutKeepsAnOutdatedStatusThatIsSentBackUnchanged(): void
    {
        $contact = $this->createContact();
        $contact->setMemberStatus('OLD');

        $this->createController($this->createEntityManager($contact))
            ->putAction(new Request([], ['memberStatus' => 'OLD', 'memberPrefix' => 'Dr.']), 1);

        self::assertSame('OLD', $contact->getMemberStatus());
        self::assertSame('Dr.', $contact->getMemberPrefix());
    }

    #[DataProvider('provideInvalidData')]
    public function testPutRejectsInvalidValues(array $data): void
    {
        $entityManager = $this->createEntityManager($this->createContact());
        $entityManager->expects(self::never())->method('flush');

        $this->expectException(BadRequestHttpException::class);

        $this->createController($entityManager)->putAction(new Request([], $data), 1);
    }

    public static function provideInvalidData(): iterable
    {
        yield 'unreadable date' => [['memberSince' => 'soon']];
        yield 'relative date' => [['memberSince' => 'tomorrow']];
        yield 'day does not exist' => [['deceasedDate' => '2026-02-31']];
        yield 'date with time' => [['memberSince' => '2026-01-01T00:00:00']];
        yield 'date with null byte' => [['memberSince' => "2026-01-01\0"]];
        yield 'date as array' => [['membershipSuspendedSince' => ['2026-01-01']]];
        yield 'status as array' => [['memberStatus' => ['AM']]];
        yield 'status as number' => [['memberStatus' => 1]];
        yield 'status not offered' => [['memberStatus' => 'XY']];
        yield 'notes as array' => [['membershipNotes' => ['x']]];
        yield 'display type as text' => [['displayType' => 'full']];
        yield 'display type as array' => [['displayType' => [2]]];
        yield 'display type out of range' => [['displayType' => 3]];
        yield 'display type as boolean' => [['displayType' => true]];
        yield 'display type empty' => [['displayType' => '']];
        yield 'boolean as text' => [['activeMember' => 'maybe']];
        yield 'boolean as array' => [['membershipSuspended' => [true]]];
        yield 'boolean as number' => [['deceased' => 2]];
    }

    private function createContact(): Contact
    {
        $contact = new Contact();
        (new \ReflectionProperty(SuluContact::class, 'id'))->setValue($contact, 1);

        return $contact;
    }

    private function createEntityManager(Contact $contact): EntityManagerInterface
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('find')->willReturn($contact);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return $entityManager;
    }

    private function createController(EntityManagerInterface $entityManager): AssociationContactController
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id): string => 'association_contact.status.short.active' === $id ? 'AM' : $id,
        );

        return new AssociationContactController(
            $entityManager,
            $this->createMock(DomainEventCollectorInterface::class),
            new ContactStatusSelect($translator),
            $this->createMock(ViewHandlerInterface::class),
        );
    }
}
