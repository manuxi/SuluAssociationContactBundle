<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\View\ViewHandlerInterface;
use Manuxi\SuluAssociationContactBundle\Domain\Event\ContactDataModifiedEvent;
use Manuxi\SuluAssociationContactBundle\Entity\Contact;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\ContactBundle\Admin\ContactAdmin;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Security\SecuredControllerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[Route(path: 'association-contact')]
class AssociationContactController extends AbstractRestController implements SecuredControllerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DomainEventCollectorInterface $domainEventCollector,
        ViewHandlerInterface $viewHandler,
        ?TokenStorageInterface $tokenStorage = null,
    ) {
        parent::__construct($viewHandler, $tokenStorage);
    }

    #[Route(path: '/{id}', methods: ['GET'], name: 'sulu_association_contact.get')]
    public function getAction(int $id): Response
    {
        $contact = $this->findContactOrFail($id);

        return new JsonResponse($this->getDataForEntity($contact));
    }

    #[Route(path: '/{id}', methods: ['PUT'], name: 'sulu_association_contact.put')]
    public function putAction(Request $request, int $id): Response
    {
        $contact = $this->findContactOrFail($id);

        $this->mapDataToEntity($request->request->all(), $contact);

        $this->domainEventCollector->collect(
            new ContactDataModifiedEvent($contact, $request->request->all())
        );

        $this->entityManager->flush();

        return new JsonResponse($this->getDataForEntity($contact));
    }

    private function findContactOrFail(int $id): Contact
    {
        $contact = $this->entityManager->getRepository(ContactInterface::class)->find($id);

        if (!$contact) {
            throw new NotFoundHttpException();
        }

        if (!$contact instanceof Contact) {
            throw new \RuntimeException(\sprintf('Contact entity is not an instance of %s', Contact::class));
        }

        return $contact;
    }

    /**
     * @return array<string, mixed>
     */
    private function getDataForEntity(Contact $entity): array
    {
        return [
            'id' => $entity->getId(),
            'memberStatus' => $entity->getMemberStatus(),
            'memberSince' => $entity->getMemberSince()?->format('Y-m-d'),
            'activeMember' => $entity->isActiveMember(),
            'membershipSuspended' => $entity->isMembershipSuspended(),
            'membershipSuspendedSince' => $entity->getMembershipSuspendedSince()?->format('Y-m-d'),
            'membershipNotes' => $entity->getMembershipNotes(),
            'memberPrefix' => $entity->getMemberPrefix(),
            'memberSuffix' => $entity->getMemberSuffix(),
            'annotations' => $entity->getAnnotations(),
            'motivation' => $entity->getMotivation(),
            'deceased' => $entity->isDeceased(),
            'deceasedDate' => $entity->getDeceasedDate()?->format('Y-m-d'),
            'displayType' => $entity->getDisplayType(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function mapDataToEntity(array $data, Contact $entity): void
    {
        if (\array_key_exists('memberStatus', $data)) {
            $entity->setMemberStatus($this->readString($data, 'memberStatus', 255));
        }

        if (\array_key_exists('activeMember', $data)) {
            $entity->setActiveMember((bool) $data['activeMember']);
        }

        if (\array_key_exists('memberSince', $data)) {
            $entity->setMemberSince($this->readDate($data, 'memberSince'));
        }

        if (\array_key_exists('membershipSuspended', $data)) {
            $entity->setMembershipSuspended((bool) $data['membershipSuspended']);
        }

        if (\array_key_exists('membershipSuspendedSince', $data)) {
            $entity->setMembershipSuspendedSince($this->readDate($data, 'membershipSuspendedSince'));
        }

        if (\array_key_exists('membershipNotes', $data)) {
            $entity->setMembershipNotes($this->readString($data, 'membershipNotes'));
        }

        if (\array_key_exists('memberPrefix', $data)) {
            $entity->setMemberPrefix($this->readString($data, 'memberPrefix', 255));
        }

        if (\array_key_exists('memberSuffix', $data)) {
            $entity->setMemberSuffix($this->readString($data, 'memberSuffix', 255));
        }

        if (\array_key_exists('annotations', $data)) {
            $entity->setAnnotations($this->readString($data, 'annotations'));
        }

        if (\array_key_exists('motivation', $data)) {
            $entity->setMotivation($this->readString($data, 'motivation'));
        }

        if (\array_key_exists('deceased', $data)) {
            $entity->setDeceased((bool) $data['deceased']);
        }

        if (\array_key_exists('deceasedDate', $data)) {
            $entity->setDeceasedDate($this->readDate($data, 'deceasedDate'));
        }

        if (\array_key_exists('displayType', $data)) {
            $entity->setDisplayType($this->readInteger($data, 'displayType'));
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readString(array $data, string $field, ?int $maxLength = null): ?string
    {
        $value = $data[$field];

        if (null !== $value && !\is_string($value)) {
            throw new BadRequestHttpException(\sprintf('"%s" must be a string.', $field));
        }

        if (null !== $value && null !== $maxLength && mb_strlen($value) > $maxLength) {
            throw new BadRequestHttpException(\sprintf('"%s" must not be longer than %d characters.', $field, $maxLength));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readDate(array $data, string $field): ?\DateTimeImmutable
    {
        $value = $data[$field];

        if (null === $value || '' === $value) {
            return null;
        }

        // Only the leading date is relevant, a time sent along with it is accepted.
        if (\is_string($value) && preg_match('/^(\d{4}-\d{2}-\d{2})(?:T\d{2}:\d{2}(?::\d{2})?)?$/D', $value, $matches)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $matches[1]);

            // Rejects dates like 2026-02-31, which would roll over to the next month.
            if ($date && $date->format('Y-m-d') === $matches[1]) {
                return $date;
            }
        }

        throw new BadRequestHttpException(\sprintf('"%s" must be a date in the format YYYY-MM-DD.', $field));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readInteger(array $data, string $field): ?int
    {
        $value = $data[$field];

        if (null === $value) {
            return null;
        }

        if ('' !== $value && false === filter_var($value, \FILTER_VALIDATE_INT)) {
            throw new BadRequestHttpException(\sprintf('"%s" must be an integer.', $field));
        }

        return (int) $value;
    }

    public function getSecurityContext(): string
    {
        return ContactAdmin::CONTACT_SECURITY_CONTEXT;
    }
}
