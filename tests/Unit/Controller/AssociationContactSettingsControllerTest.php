<?php

declare(strict_types=1);

namespace Manuxi\SuluAssociationContactBundle\Tests\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use FOS\RestBundle\View\ViewHandlerInterface;
use Manuxi\SuluAssociationContactBundle\Controller\Admin\AssociationContactSettingsController;
use Manuxi\SuluAssociationContactBundle\Entity\AssociationContactSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[CoversClass(AssociationContactSettingsController::class)]
class AssociationContactSettingsControllerTest extends TestCase
{
    public function testPutStoresValidValues(): void
    {
        $settings = new AssociationContactSettings();
        $settings->setToggleBreadcrumbs(true);
        $settings->setPageMembersActive('old');

        $response = $this->createController($settings, 1)->putAction($this->createRequest([
            'id' => '-',
            'toggleHeader' => true,
            'toggleHero' => false,
            'toggleBreadcrumbs' => null,
            'pageMembers' => '0192f0c1-0000-7000-8000-000000000000',
            'pageMembersActive' => null,
        ]));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($settings->getToggleHeader());
        self::assertFalse($settings->getToggleHero());
        self::assertNull($settings->getToggleBreadcrumbs());
        self::assertSame('0192f0c1-0000-7000-8000-000000000000', $settings->getPageMembers());
        self::assertNull($settings->getPageMembersActive());
    }

    #[DataProvider('provideInvalidData')]
    public function testPutRejectsInvalidValues(array $data): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->createController(new AssociationContactSettings(), 0)->putAction($this->createRequest($data));
    }

    public static function provideInvalidData(): iterable
    {
        yield 'toggle as text' => [['toggleHeader' => 'maybe']];
        yield 'toggle as number' => [['toggleHero' => 2]];
        yield 'toggle as array' => [['toggleBreadcrumbs' => [true]]];
        yield 'page as number' => [['pageMembers' => 1]];
        yield 'page as array' => [['pageMembersGuest' => ['a']]];
        yield 'page too long' => [['pageMembersBoard' => str_repeat('a', 256)]];
    }

    private function createRequest(array $data): Request
    {
        return new Request(content: json_encode($data, \JSON_THROW_ON_ERROR));
    }

    private function createController(
        AssociationContactSettings $settings,
        int $expectedFlushes,
    ): AssociationContactSettingsController {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findOneBy')->willReturn($settings);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->expects(self::exactly($expectedFlushes))->method('flush');

        return new AssociationContactSettingsController(
            $entityManager,
            $this->createMock(ViewHandlerInterface::class),
        );
    }
}
