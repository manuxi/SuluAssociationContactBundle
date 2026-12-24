<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\View\ViewHandlerInterface;
use Manuxi\SuluAssociationContactBundle\Entity\AssociationContactSettings;
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Security\SecuredControllerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[Route('/admin/api')]
class AssociationContactSettingsController extends AbstractRestController implements SecuredControllerInterface
{
    use RequestValueTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        ViewHandlerInterface $viewHandler,
        ?TokenStorageInterface $tokenStorage = null,
    ) {
        parent::__construct($viewHandler, $tokenStorage);
    }

    #[Route(
        '/association-contact-settings/{id}',
        name: 'sulu_association_contact.get_settings',
        defaults: ['id' => '-'],
        methods: ['GET'],
    )]
    public function getAction(): Response
    {
        $entity = $this->entityManager
            ->getRepository(AssociationContactSettings::class)
            ->findOneBy([]);

        return new JsonResponse($this->getDataForEntity($entity ?: new AssociationContactSettings()));
    }

    #[Route(
        '/association-contact-settings/{id}',
        name: 'sulu_association_contact.put_settings',
        defaults: ['id' => '-'],
        methods: ['PUT'],
    )]
    public function putAction(Request $request): Response
    {
        $entity = $this->entityManager
            ->getRepository(AssociationContactSettings::class)
            ->findOneBy([]);

        if (!$entity) {
            $entity = new AssociationContactSettings();
            $this->entityManager->persist($entity);
        }

        $data = $request->toArray();
        $this->mapDataToEntity($data, $entity);
        $this->entityManager->flush();

        return new JsonResponse($this->getDataForEntity($entity));
    }

    /**
     * @return array<string, mixed>
     */
    private function getDataForEntity(AssociationContactSettings $entity): array
    {
        return [
            'id' => $entity->getId() ?? '-',
            'toggleHeader' => $entity->getToggleHeader(),
            'toggleHero' => $entity->getToggleHero(),
            'toggleBreadcrumbs' => $entity->getToggleBreadcrumbs(),
            'pageMembers' => $entity->getPageMembers(),
            'pageMembersActive' => $entity->getPageMembersActive(),
            'pageMembersPassive' => $entity->getPageMembersPassive(),
            'pageMembersHonorary' => $entity->getPageMembersHonorary(),
            'pageMembersSupporting' => $entity->getPageMembersSupporting(),
            'pageMembersFounding' => $entity->getPageMembersFounding(),
            'pageMembersYouth' => $entity->getPageMembersYouth(),
            'pageMembersBoard' => $entity->getPageMembersBoard(),
            'pageMembersProbationary' => $entity->getPageMembersProbationary(),
            'pageMembersExternal' => $entity->getPageMembersExternal(),
            'pageMembersDormant' => $entity->getPageMembersDormant(),
            'pageMembersGuest' => $entity->getPageMembersGuest(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function mapDataToEntity(array $data, AssociationContactSettings $entity): void
    {
        if (\array_key_exists('toggleHeader', $data)) {
            $entity->setToggleHeader(null === $data['toggleHeader'] ? null : $this->readBoolean($data, 'toggleHeader'));
        }

        if (\array_key_exists('toggleHero', $data)) {
            $entity->setToggleHero(null === $data['toggleHero'] ? null : $this->readBoolean($data, 'toggleHero'));
        }

        if (\array_key_exists('toggleBreadcrumbs', $data)) {
            $entity->setToggleBreadcrumbs(null === $data['toggleBreadcrumbs'] ? null : $this->readBoolean($data, 'toggleBreadcrumbs'));
        }

        if (\array_key_exists('pageMembers', $data)) {
            $entity->setPageMembers($this->readString($data, 'pageMembers', 255));
        }

        if (\array_key_exists('pageMembersActive', $data)) {
            $entity->setPageMembersActive($this->readString($data, 'pageMembersActive', 255));
        }

        if (\array_key_exists('pageMembersPassive', $data)) {
            $entity->setPageMembersPassive($this->readString($data, 'pageMembersPassive', 255));
        }

        if (\array_key_exists('pageMembersHonorary', $data)) {
            $entity->setPageMembersHonorary($this->readString($data, 'pageMembersHonorary', 255));
        }

        if (\array_key_exists('pageMembersSupporting', $data)) {
            $entity->setPageMembersSupporting($this->readString($data, 'pageMembersSupporting', 255));
        }

        if (\array_key_exists('pageMembersFounding', $data)) {
            $entity->setPageMembersFounding($this->readString($data, 'pageMembersFounding', 255));
        }

        if (\array_key_exists('pageMembersYouth', $data)) {
            $entity->setPageMembersYouth($this->readString($data, 'pageMembersYouth', 255));
        }

        if (\array_key_exists('pageMembersBoard', $data)) {
            $entity->setPageMembersBoard($this->readString($data, 'pageMembersBoard', 255));
        }

        if (\array_key_exists('pageMembersProbationary', $data)) {
            $entity->setPageMembersProbationary($this->readString($data, 'pageMembersProbationary', 255));
        }

        if (\array_key_exists('pageMembersExternal', $data)) {
            $entity->setPageMembersExternal($this->readString($data, 'pageMembersExternal', 255));
        }

        if (\array_key_exists('pageMembersDormant', $data)) {
            $entity->setPageMembersDormant($this->readString($data, 'pageMembersDormant', 255));
        }

        if (\array_key_exists('pageMembersGuest', $data)) {
            $entity->setPageMembersGuest($this->readString($data, 'pageMembersGuest', 255));
        }
    }

    public function getSecurityContext(): string
    {
        return AssociationContactSettings::SECURITY_CONTEXT;
    }

    public function getLocale(Request $request): ?string
    {
        return $request->query->get('locale');
    }
}
