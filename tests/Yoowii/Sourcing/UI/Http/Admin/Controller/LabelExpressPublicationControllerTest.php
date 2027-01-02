<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Sourcing\UI\Http\Admin\Controller;

use App\Yoowii\Sourcing\Application\LabelExpressPublicationPolicy;
use App\Yoowii\Sourcing\Application\LabelExpressPublicationService;
use App\Yoowii\Sourcing\Domain\FixedSupplierRouter;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Repository\SupplierRouteRepository;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use App\Yoowii\Sourcing\UI\Http\Admin\Controller\LabelExpressPublicationController;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class LabelExpressPublicationControllerTest extends TestCase
{
    public function testInvalidCsrfCannotTriggerPublicationOrSupplierCall(): void
    {
        $provider = new SupplierProduct(new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api), 'LABEL-1', 'Étiquettes');
        $mapping = new SupplierProductMappingVersion($provider, 'PRINT_LABELS', 'v1', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], new \DateTimeImmutable('-1 day'));
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('find')->willReturn($mapping);
        $em->expects(self::never())->method('getRepository');
        $routes = $this->createMock(SupplierRouteRepository::class);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');
        $service = new LabelExpressPublicationService($em, $routes, new LabelExpressPublicationPolicy(new FixedSupplierRouter()), $bus);
        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn(false);
        $request = Request::create('/', 'POST', ['_token' => 'invalid']);
        $this->expectException(AccessDeniedException::class);

        (new LabelExpressPublicationController())(7, $request, $em, $csrf, $service);
    }
}
