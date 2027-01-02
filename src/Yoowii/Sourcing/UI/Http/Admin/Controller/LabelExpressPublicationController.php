<?php

declare(strict_types=1);

namespace App\Yoowii\Sourcing\UI\Http\Admin\Controller;

use App\Yoowii\Sourcing\Application\LabelExpressPublicationService;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMINISTRATION_ACCESS')]
final class LabelExpressPublicationController extends AbstractController
{
    #[Route('/labelexpress/mappings/{id}/publish', name: 'yoowii_admin_labelexpress_mapping_publish', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function __invoke(int $id, Request $request, EntityManagerInterface $entityManager, CsrfTokenManagerInterface $csrf, LabelExpressPublicationService $publication): Response
    {
        $mapping = $entityManager->find(SupplierProductMappingVersion::class, $id);
        if (!$mapping instanceof SupplierProductMappingVersion) {
            throw $this->createNotFoundException();
        }
        $submittedToken = $request->request->get('_token');
        if (!$csrf->isTokenValid(new CsrfToken('publish_labelexpress_mapping_' . $id, is_string($submittedToken) ? $submittedToken : ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $published = $publication->publish($mapping, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
            $this->addFlash('success', $published ? 'Contrôle du devis réussi : le mapping Label Express est publié.' : 'Ce mapping Label Express est déjà publié.');
        } catch (\DomainException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        } catch (\Throwable) {
            $this->addFlash('danger', 'La publication Label Express a échoué. Vérifiez la configuration et réessayez.');
        }

        return $this->redirectToRoute('yoowii_admin_sourcing_dashboard', ['section' => 'mappings']);
    }
}
